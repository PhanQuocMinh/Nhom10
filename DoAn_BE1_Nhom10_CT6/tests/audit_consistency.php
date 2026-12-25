<?php
/**
 * tests/audit_consistency.php
 * Kiểm toán tính nhất quán toàn bộ dữ liệu trong CSDL personal_finance.
 * Chạy trực tiếp bằng CLI: php tests/audit_consistency.php
 */
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("Forbidden\n");
}

require_once __DIR__ . '/../models/connect.php';
require_once __DIR__ . '/../models/functions.php';

echo "====================================================================\n";
echo "  AUDIT CONSISTENCY CHECK - PERSONAL FINANCE TRACKER\n";
echo "====================================================================\n";

$pass = 0;
$fail = 0;

function audit_check(string $label, bool $ok, string $detail = ''): void {
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "[PASS] $label\n";
    } else {
        $fail++;
        echo "[FAIL] $label" . ($detail !== '' ? " -> $detail" : '') . "\n";
    }
}

// 1. Bất biến 1: Mọi ví có balance == initial_balance + thu - chi ± transfer ± settlement
echo "\n[1] Kiểm toán số dư toàn bộ ví (wallets vs transactions):\n";
$wallets_res = $con->query("SELECT wallet_id, user_id, wallet_name FROM wallets ORDER BY wallet_id ASC");
while ($w = $wallets_res->fetch_assoc()) {
    $wid = (int)$w['wallet_id'];
    $res = audit_wallet_consistency($wid);
    $ok = $res['is_consistent'] === true && $res['diff'] === 0;
    audit_check(
        "Wallet #$wid ({$w['wallet_name']}, user {$w['user_id']})",
        $ok,
        "actual={$res['actual_balance']}, expected={$res['expected_balance']}, diff={$res['diff']}"
    );
}

// 2. Bất biến 2: Mọi khoản chi nhóm có SUM(expense_splits.amount) === group_expenses.amount
echo "\n[2] Kiểm toán tổng chia từng khoản chi nhóm (group_expenses vs expense_splits):\n";
$ge_res = $con->query("
    SELECT ge.expense_id, ge.group_id, ge.description, ge.amount,
           COALESCE(SUM(es.amount), 0) AS split_sum,
           COUNT(es.split_id) AS split_cnt
    FROM group_expenses ge
    LEFT JOIN expense_splits es ON ge.expense_id = es.expense_id
    GROUP BY ge.expense_id
    ORDER BY ge.expense_id ASC
");
if ($ge_res->num_rows === 0) {
    echo "  (Chưa có khoản chi nhóm nào trong CSDL)\n";
}
while ($ge = $ge_res->fetch_assoc()) {
    $eid = (int)$ge['expense_id'];
    $amt = (int)$ge['amount'];
    $sum = (int)$ge['split_sum'];
    $cnt = (int)$ge['split_cnt'];
    audit_check(
        "GroupExpense #$eid (group {$ge['group_id']}: {$ge['description']})",
        $cnt > 0 && $amt === $sum,
        "amount=$amt, split_sum=$sum, diff=" . ($amt - $sum) . ", splits=$cnt"
    );
}

// 3. Bất biến 3: Tổng Net của mọi nhóm phải bằng 0
echo "\n[3] Kiểm toán Net Balance từng nhóm (SUM(Net) == 0):\n";
$gr_res = $con->query("SELECT group_id, group_name FROM groups_table ORDER BY group_id ASC");
while ($g = $gr_res->fetch_assoc()) {
    $gid = (int)$g['group_id'];
    $bal = calculate_group_balances($gid);
    audit_check(
        "Group #$gid ({$g['group_name']})",
        $bal['is_invariant_valid'] === true && $bal['sum_net'] === 0,
        "sum_net={$bal['sum_net']}"
    );
}

// 4. Bất biến 4: Cặp chuyển ví TRANSFER luôn đủ 2 đầu OUT/IN cùng số tiền và loại trừ khỏi thống kê thu/chi
echo "\n[4] Kiểm toán cặp giao dịch chuyển ví (TRANSFER pairs):\n";
$tr_res = $con->query("
    SELECT transfer_group_id,
           COUNT(*) AS cnt,
           SUM(CASE WHEN transfer_direction = 'OUT' THEN amount ELSE 0 END) AS out_amt,
           SUM(CASE WHEN transfer_direction = 'IN' THEN amount ELSE 0 END) AS in_amt
    FROM transactions
    WHERE transaction_type = 'TRANSFER'
    GROUP BY transfer_group_id
");
while ($tr = $tr_res->fetch_assoc()) {
    $ok = ((int)$tr['cnt'] === 2) && ((int)$tr['out_amt'] === (int)$tr['in_amt']) && ((int)$tr['out_amt'] > 0);
    audit_check(
        "Transfer pair {$tr['transfer_group_id']}",
        $ok,
        "cnt={$tr['cnt']}, out={$tr['out_amt']}, in={$tr['in_amt']}"
    );
}

// 5. Bất biến 5: % Ngân sách & cấp độ cảnh báo khớp công thức (EXPENSE thuần / hạn mức)
echo "\n[5] Kiểm toán ngân sách & trạng thái cảnh báo:\n";
$b_res = $con->query("SELECT budget_id, user_id, category_id, budget_month, budget_year, amount, last_alert_level FROM budgets ORDER BY budget_id ASC");
while ($b = $b_res->fetch_assoc()) {
    $st = get_budget_status((int)$b['user_id'], (int)$b['category_id'], (int)$b['budget_month'], (int)$b['budget_year'], false);
    $ok = $st !== null && $st['limit'] === (int)$b['amount'];
    $level_match = $st && ($st['alert_level'] === ($b['last_alert_level'] ?? 'NONE'));
    audit_check(
        "Budget #{$b['budget_id']} (user {$b['user_id']}, cat {$b['category_id']}, T{$b['budget_month']}/{$b['budget_year']})",
        $ok && $level_match,
        $st ? "pct={$st['percentage']}%, computed_level={$st['alert_level']}, stored_level=" . ($b['last_alert_level'] ?? 'NONE') : 'null'
    );
}

// 6. Bất biến 6: Tính nhất quán giữa các module (get_user_stats vs get_transactions_filtered)
echo "\n[6] Kiểm toán Single Source of Truth (Dashboard vs Reports vs Filter):\n";
$u_res = $con->query("SELECT user_id, username FROM user_table ORDER BY user_id ASC");
$m_from = date('Y-m-01');
$m_to = date('Y-m-t');
while ($u = $u_res->fetch_assoc()) {
    $uid = (int)$u['user_id'];
    $stats = get_user_stats($uid, $m_from, $m_to);
    $filt = get_transactions_filtered($uid, ['from_date' => $m_from, 'to_date' => $m_to], null, 0);
    $ok = ($stats['monthly_income'] === $filt['sum_income'])
       && ($stats['monthly_expense'] === $filt['sum_expense'])
       && ($stats['net_savings'] === $filt['net']);
    audit_check(
        "Stats consistency User #$uid ({$u['username']}, $m_from..$m_to)",
        $ok,
        "stats=({$stats['monthly_income']}/{$stats['monthly_expense']}), filter=({$filt['sum_income']}/{$filt['sum_expense']})"
    );
}

echo "\n====================================================================\n";
echo "  AUDIT RESULT: $pass PASSED / $fail FAILED\n";
echo "====================================================================\n";
exit($fail === 0 ? 0 : 1);
