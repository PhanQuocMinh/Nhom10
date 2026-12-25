<?php
// models/group_functions.php - Một nguồn sự thật cho Chi tiêu nhóm (Splitwise), Greedy Debt Simplification, Quyết toán 2 bước & Thành viên

/**
 * Kiểm tra tư cách thành viên của $user_id trong $group_id
 */
function get_group_membership(int $group_id, int $user_id): ?array {
    global $con;
    $stmt = $con->prepare("
        SELECT m.*, g.group_name, g.group_desc, g.invite_code, g.created_by
        FROM group_members m
        JOIN groups_table g ON m.group_id = g.group_id
        WHERE m.group_id = ? AND m.user_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $group_id, $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/**
 * HÀM CHIA TIỀN DUY NHẤT (Đồng bộ 100% với hàm JavaScript splitExpense() ở client)
 *
 * Quy tắc:
 * - Mọi số tiền là int VND.
 * - Sắp cố định danh sách thành viên chia theo user_id ASC (loại trùng).
 * - Phần dư (0 <= dư < N) dồn cho người trả ($paid_by) nếu nằm trong danh sách chia;
 *   ngược lại dồn cho người đầu tiên theo user_id ASC.
 * - Hỗ trợ:
 *   + EQUAL: base = intdiv(total, N), dư = total - base * N
 *   + PERCENTAGE: tối đa 2 chữ số thập phân, tổng = 100.00%, mỗi người floor(total * % / 100), dư dồn như trên
 *   + EXACT: tổng các phần phải khớp chính xác total (lệch 1đ cũng từ chối và báo thiếu/thừa)
 */
function split_expense_amounts(int $total_amount, string $split_type, int $paid_by, array $member_ids, array $inputs = []): array {
    if ($total_amount <= 0) {
        throw new InvalidArgumentException("Tổng số tiền khoản chi phải lớn hơn 0 ₫!");
    }

    $clean_ids = array_values(array_unique(array_map('intval', $member_ids)));
    $clean_ids = array_values(array_filter($clean_ids, fn($id) => $id > 0));
    if (empty($clean_ids)) {
        throw new InvalidArgumentException("Phải chọn ít nhất 1 thành viên tham gia chia tiền!");
    }

    // Sắp cố định theo user_id ASC để kết quả luôn tất định
    sort($clean_ids, SORT_NUMERIC);
    $n = count($clean_ids);

    // Xác định người nhận phần dư (người trả nếu thuộc danh sách chia, ngược lại là người đầu tiên theo user_id ASC)
    $remainder_uid = in_array($paid_by, $clean_ids, true) ? $paid_by : $clean_ids[0];
    $splits = [];
    $remainder = 0;

    if ($split_type === 'EQUAL') {
        $base = intdiv($total_amount, $n);
        $remainder = $total_amount - ($base * $n);
        foreach ($clean_ids as $uid) {
            $amt = $base + ($uid === $remainder_uid ? $remainder : 0);
            $pct = round(($amt / $total_amount) * 100, 2);
            $splits[$uid] = ['amount' => $amt, 'percentage' => $pct];
        }
    } elseif ($split_type === 'PERCENTAGE') {
        // Dùng basis points (100.00% = 10000 bp) để tránh sai số float
        $bp_map = [];
        $total_bp = 0;
        foreach ($clean_ids as $uid) {
            $raw_pct = $inputs[$uid] ?? 0;
            if (!is_numeric($raw_pct) || (float)$raw_pct < 0) {
                throw new InvalidArgumentException("Phần trăm chia không được âm!");
            }
            $pct_float = (float)$raw_pct;
            if (round($pct_float, 2) != $pct_float && abs(round($pct_float, 2) - $pct_float) > 0.0001) {
                throw new InvalidArgumentException("Tỷ lệ phần trăm tối đa 2 chữ số thập phân!");
            }
            $bp = (int)round($pct_float * 100);
            $bp_map[$uid] = $bp;
            $total_bp += $bp;
        }
        if ($total_bp !== 10000) {
            $pct_sum = number_format($total_bp / 100, 2, '.', '');
            throw new InvalidArgumentException("Tổng phần trăm hiện tại là {$pct_sum}%, bắt buộc phải bằng đúng 100%!");
        }

        $sum_floor = 0;
        foreach ($clean_ids as $uid) {
            $amt = intdiv($total_amount * $bp_map[$uid], 10000);
            $splits[$uid] = [
                'amount'     => $amt,
                'percentage' => round($bp_map[$uid] / 100, 2),
            ];
            $sum_floor += $amt;
        }
        $remainder = $total_amount - $sum_floor;
        if ($remainder !== 0) {
            $splits[$remainder_uid]['amount'] += $remainder;
        }
    } elseif ($split_type === 'EXACT') {
        $sum_exact = 0;
        foreach ($clean_ids as $uid) {
            $amt = parse_vnd_int($inputs[$uid] ?? 0);
            if ($amt < 0) {
                throw new InvalidArgumentException("Số tiền chia cho thành viên không được âm!");
            }
            $sum_exact += $amt;
            $splits[$uid] = [
                'amount'     => $amt,
                'percentage' => round(($amt / $total_amount) * 100, 2),
            ];
        }
        if ($sum_exact !== $total_amount) {
            $diff = $total_amount - $sum_exact;
            if ($diff > 0) {
                throw new InvalidArgumentException("Tổng tiền chia (" . format_vnd($sum_exact) . ") chưa khớp tổng chi (" . format_vnd($total_amount) . "): đang THIẾU " . format_vnd($diff) . "!");
            } else {
                throw new InvalidArgumentException("Tổng tiền chia (" . format_vnd($sum_exact) . ") vượt tổng chi (" . format_vnd($total_amount) . "): đang THỪA " . format_vnd(abs($diff)) . "!");
            }
        }
    } else {
        throw new InvalidArgumentException("Hình thức chia tiền không hợp lệ!");
    }

    return [
        'splits'            => $splits,
        'remainder'         => $remainder,
        'remainder_user_id' => $remainder_uid,
        'total_amount'      => $total_amount,
    ];
}

/**
 * Tính Net Balance của mọi thành viên trong nhóm (toàn bộ bằng int VND):
 * Net(u) = Σ đã trả + Σ settlement COMPLETED (from = u) - Σ phải chịu - Σ settlement COMPLETED (to = u)
 */
function calculate_group_balances(int $group_id): array {
    global $con;

    $m_stmt = $con->prepare("
        SELECT m.user_id, m.role, m.joined_at, u.username, u.user_email, u.user_image,
               u.bank_bin, u.bank_name, u.bank_account_no, u.bank_account_name
        FROM group_members m
        JOIN user_table u ON m.user_id = u.user_id
        WHERE m.group_id = ?
        ORDER BY m.user_id ASC
    ");
    $m_stmt->bind_param("i", $group_id);
    $m_stmt->execute();
    $m_res = $m_stmt->get_result();

    $members = [];
    $net_map = [];
    while ($m = $m_res->fetch_assoc()) {
        $uid = (int)$m['user_id'];
        $members[$uid] = $m;
        $net_map[$uid] = 0;
    }

    // 1. Cộng khoản đã trả, trừ khoản phải chịu
    $e_stmt = $con->prepare("SELECT expense_id, paid_by, amount FROM group_expenses WHERE group_id = ?");
    $e_stmt->bind_param("i", $group_id);
    $e_stmt->execute();
    $e_res = $e_stmt->get_result();

    $sp_stmt = $con->prepare("SELECT user_id, amount FROM expense_splits WHERE expense_id = ?");
    while ($exp = $e_res->fetch_assoc()) {
        $paid_by = (int)$exp['paid_by'];
        if (isset($net_map[$paid_by])) {
            $net_map[$paid_by] += (int)$exp['amount'];
        }
        $eid = (int)$exp['expense_id'];
        $sp_stmt->bind_param("i", $eid);
        $sp_stmt->execute();
        $sp_res = $sp_stmt->get_result();
        while ($sp = $sp_res->fetch_assoc()) {
            $suid = (int)$sp['user_id'];
            if (isset($net_map[$suid])) {
                $net_map[$suid] -= (int)$sp['amount'];
            }
        }
    }

    // 2. Điều chỉnh theo settlements COMPLETED
    $st_stmt = $con->prepare("SELECT from_user_id, to_user_id, amount FROM settlements WHERE group_id = ? AND status = 'COMPLETED'");
    $st_stmt->bind_param("i", $group_id);
    $st_stmt->execute();
    $st_res = $st_stmt->get_result();
    while ($st = $st_res->fetch_assoc()) {
        $from = (int)$st['from_user_id'];
        $to   = (int)$st['to_user_id'];
        $amt  = (int)$st['amount'];
        if (isset($net_map[$from])) $net_map[$from] += $amt;
        if (isset($net_map[$to]))   $net_map[$to]   -= $amt;
    }

    $member_balances = [];
    $sum_net = 0;
    foreach ($net_map as $uid => $net) {
        $sum_net += $net;
        $member_balances[] = [
            'user'        => $members[$uid],
            'net_balance' => $net,
        ];
    }

    return [
        'members'            => $members,
        'net_map'            => $net_map,
        'member_balances'    => $member_balances,
        'sum_net'            => $sum_net,
        'is_invariant_valid' => ($sum_net === 0),
    ];
}

/**
 * Thuật toán Greedy Debt Simplification (số nguyên int, tie-break cố định theo user_id ASC)
 */
function solve_greedy_debt($group_id): array {
    $bal = calculate_group_balances((int)$group_id);
    $members = $bal['members'];
    $net_map = $bal['net_map'];

    $debtors = [];
    $creditors = [];
    foreach ($net_map as $uid => $net) {
        if ($net < 0) {
            $debtors[] = ['user' => $members[$uid], 'user_id' => $uid, 'amount' => abs($net)];
        } elseif ($net > 0) {
            $creditors[] = ['user' => $members[$uid], 'user_id' => $uid, 'amount' => $net];
        }
    }

    // Tie-break cố định theo user_id ASC để kết quả luôn tất định khi chạy lại nhiều lần
    usort($debtors, fn($a, $b) => ($b['amount'] <=> $a['amount']) ?: ($a['user_id'] <=> $b['user_id']));
    usort($creditors, fn($a, $b) => ($b['amount'] <=> $a['amount']) ?: ($a['user_id'] <=> $b['user_id']));

    $proposed_settlements = [];
    $i = 0;
    $j = 0;
    while ($i < count($debtors) && $j < count($creditors)) {
        $debtor = &$debtors[$i];
        $creditor = &$creditors[$j];

        $settle_amount = min($debtor['amount'], $creditor['amount']);
        if ($settle_amount > 0) {
            $proposed_settlements[] = [
                'from_user' => $debtor['user'],
                'to_user'   => $creditor['user'],
                'amount'    => $settle_amount,
            ];
        }

        $debtor['amount'] -= $settle_amount;
        $creditor['amount'] -= $settle_amount;

        if ($debtor['amount'] === 0) $i++;
        if ($creditor['amount'] === 0) $j++;
    }

    return [
        'member_balances'      => $bal['member_balances'],
        'net_map'              => $net_map,
        'sum_net'              => $bal['sum_net'],
        'is_invariant_valid'   => $bal['is_invariant_valid'],
        'proposed_settlements' => $proposed_settlements,
        'is_balanced'          => empty($proposed_settlements),
    ];
}

/**
 * Thêm khoản chi nhóm (kèm kiểm tra thành viên, joined_at, DB transaction, và liên kết chi tiêu cá nhân nếu chọn)
 */
function create_group_expense(
    int $group_id,
    int $actor_user_id,
    int $paid_by,
    int $amount,
    string $description,
    string $split_type,
    string $expense_date,
    array $selected_members,
    array $split_inputs = [],
    bool $record_personal = false,
    int $personal_wallet_id = 0,
    int $personal_category_id = 0
): int {
    global $con;

    $description = trim($description);
    if ($description === '') {
        throw new InvalidArgumentException("Nội dung khoản chi không được để trống!");
    }

    // Kiểm tra người trả và tất cả người tham gia phải là thành viên của nhóm
    $m_stmt = $con->prepare("SELECT user_id, joined_at FROM group_members WHERE group_id = ?");
    $m_stmt->bind_param("i", $group_id);
    $m_stmt->execute();
    $m_res = $m_stmt->get_result();
    $group_members_map = [];
    while ($m = $m_res->fetch_assoc()) {
        $group_members_map[(int)$m['user_id']] = $m['joined_at'];
    }

    if (!isset($group_members_map[$actor_user_id])) {
        throw new RuntimeException("Bạn không phải thành viên của nhóm này!");
    }
    if (!isset($group_members_map[$paid_by])) {
        throw new InvalidArgumentException("Người trả tiền không phải là thành viên của nhóm!");
    }

    $exp_ts = strtotime($expense_date);
    foreach ($selected_members as $uid) {
        $uid = (int)$uid;
        if (!isset($group_members_map[$uid])) {
            throw new InvalidArgumentException("Thành viên ID #$uid không thuộc nhóm này!");
        }
        $joined_ts = strtotime($group_members_map[$uid]);
        if ($exp_ts !== false && $joined_ts !== false && $exp_ts < $joined_ts - 60) {
            throw new InvalidArgumentException("Thành viên ID #$uid gia nhập nhóm sau thời điểm khoản chi này, không thể chia khoản chi cũ cho họ!");
        }
    }

    $split_res = split_expense_amounts($amount, $split_type, $paid_by, $selected_members, $split_inputs);

    $con->begin_transaction();
    try {
        $ins = $con->prepare("INSERT INTO group_expenses (group_id, paid_by, created_by, amount, description, split_type, expense_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ins->bind_param("iiiisss", $group_id, $paid_by, $actor_user_id, $amount, $description, $split_type, $expense_date);
        $ins->execute();
        $expense_id = (int)$con->insert_id;

        $sp_ins = $con->prepare("INSERT INTO expense_splits (expense_id, user_id, amount, percentage) VALUES (?, ?, ?, ?)");
        foreach ($split_res['splits'] as $uid => $sp) {
            $sp_amt = $sp['amount'];
            $sp_pct = $sp['percentage'];
            $sp_ins->bind_param("iiid", $expense_id, $uid, $sp_amt, $sp_pct);
            $sp_ins->execute();
        }

        // Liên kết ghi phần của tôi vào chi tiêu cá nhân (nếu được chọn & actor nằm trong danh sách chịu tiền)
        if ($record_personal && isset($split_res['splits'][$actor_user_id]) && $split_res['splits'][$actor_user_id]['amount'] > 0) {
            $my_share = $split_res['splits'][$actor_user_id]['amount'];
            sync_personal_expense_from_group($actor_user_id, $expense_id, $my_share, $description, $expense_date, $personal_wallet_id, $personal_category_id);
        }

        // Thông báo cho các thành viên khác chịu tiền trong khoản chi
        $noti_ins = $con->prepare("INSERT INTO notifications (user_id, title, message, type, target_url, is_read) VALUES (?, ?, ?, 'DEBT_REMINDER', ?, 0)");
        $target_url = "group_details.php?id=$group_id";
        foreach ($split_res['splits'] as $uid => $sp) {
            if ($uid === $actor_user_id) continue;
            $n_title = 'Khoản chi nhóm mới';
            $n_msg = "Nhóm vừa phát sinh khoản chi \"$description\" (" . format_vnd($amount) . "), phần của bạn: " . format_vnd($sp['amount']) . ".";
            $noti_ins->bind_param("isss", $uid, $n_title, $n_msg, $target_url);
            $noti_ins->execute();
        }

        $con->commit();
        return $expense_id;
    } catch (Throwable $e) {
        $con->rollback();
        throw $e;
    }
}

/**
 * Sửa khoản chi nhóm (chỉ người tạo hoặc Trưởng nhóm) -> tính lại expense_splits, Net và đồng bộ giao dịch cá nhân liên kết
 */
function update_group_expense(
    int $group_id,
    int $expense_id,
    int $actor_user_id,
    int $paid_by,
    int $amount,
    string $description,
    string $split_type,
    string $expense_date,
    array $selected_members,
    array $split_inputs = []
): void {
    global $con;

    $membership = get_group_membership($group_id, $actor_user_id);
    if (!$membership) {
        throw new RuntimeException("Bạn không có quyền truy cập nhóm này!");
    }

    $e_stmt = $con->prepare("SELECT * FROM group_expenses WHERE expense_id = ? AND group_id = ? FOR UPDATE");
    $e_stmt->bind_param("ii", $expense_id, $group_id);
    $e_stmt->execute();
    $old_exp = $e_stmt->get_result()->fetch_assoc();
    if (!$old_exp) {
        throw new InvalidArgumentException("Không tìm thấy khoản chi nhóm!");
    }

    $creator_id = (int)($old_exp['created_by'] ?: $old_exp['paid_by']);
    if ($membership['role'] !== 'LEADER' && $creator_id !== $actor_user_id) {
        throw new RuntimeException("Chỉ người tạo khoản chi hoặc Trưởng nhóm mới được phép sửa!");
    }

    $m_stmt = $con->prepare("SELECT user_id FROM group_members WHERE group_id = ?");
    $m_stmt->bind_param("i", $group_id);
    $m_stmt->execute();
    $m_res = $m_stmt->get_result();
    $valid_members = [];
    while ($m = $m_res->fetch_assoc()) $valid_members[(int)$m['user_id']] = true;

    if (!isset($valid_members[$paid_by])) {
        throw new InvalidArgumentException("Người trả tiền không thuộc nhóm!");
    }
    foreach ($selected_members as $uid) {
        if (!isset($valid_members[(int)$uid])) {
            throw new InvalidArgumentException("Thành viên ID #" . (int)$uid . " không thuộc nhóm!");
        }
    }

    $split_res = split_expense_amounts($amount, $split_type, $paid_by, $selected_members, $split_inputs);

    $con->begin_transaction();
    try {
        $upd = $con->prepare("UPDATE group_expenses SET paid_by = ?, amount = ?, description = ?, split_type = ?, expense_date = ?, updated_at = NOW() WHERE expense_id = ? AND group_id = ?");
        $upd->bind_param("iisssii", $paid_by, $amount, $description, $split_type, $expense_date, $expense_id, $group_id);
        $upd->execute();

        $del_sp = $con->prepare("DELETE FROM expense_splits WHERE expense_id = ?");
        $del_sp->bind_param("i", $expense_id);
        $del_sp->execute();

        $sp_ins = $con->prepare("INSERT INTO expense_splits (expense_id, user_id, amount, percentage) VALUES (?, ?, ?, ?)");
        foreach ($split_res['splits'] as $uid => $sp) {
            $sp_amt = $sp['amount'];
            $sp_pct = $sp['percentage'];
            $sp_ins->bind_param("iiid", $expense_id, $uid, $sp_amt, $sp_pct);
            $sp_ins->execute();
        }

        // Đồng bộ cập nhật các giao dịch cá nhân đang liên kết với group_expense_id này
        $linked_q = $con->prepare("SELECT * FROM transactions WHERE group_expense_id = ? FOR UPDATE");
        $linked_q->bind_param("i", $expense_id);
        $linked_q->execute();
        $linked_rows = $linked_q->get_result()->fetch_all(MYSQLI_ASSOC);
        $affected_budgets = [];
        foreach ($linked_rows as $ltx) {
            $l_uid = (int)$ltx['user_id'];
            $l_wid = (int)$ltx['wallet_id'];
            $l_old_amt = (int)$ltx['amount'];
            $l_tid = (int)$ltx['transaction_id'];
            $l_cid = (int)$ltx['category_id'];
            $old_m = (int)date('m', strtotime($ltx['transaction_date']));
            $old_y = (int)date('Y', strtotime($ltx['transaction_date']));
            $affected_budgets[] = ['category_id' => $l_cid, 'month' => $old_m, 'year' => $old_y];

            if (isset($split_res['splits'][$l_uid]) && $split_res['splits'][$l_uid]['amount'] > 0) {
                $new_share = $split_res['splits'][$l_uid]['amount'];
                $delta = $new_share - $l_old_amt;
                if ($delta !== 0) {
                    $w_upd = $con->prepare("UPDATE wallets SET balance = balance - ? WHERE wallet_id = ? AND user_id = ?");
                    $w_upd->bind_param("iii", $delta, $l_wid, $l_uid);
                    $w_upd->execute();
                }
                $new_note = "[Nhóm #$group_id] Phần chi: $description";
                $t_upd = $con->prepare("UPDATE transactions SET amount = ?, transaction_date = ?, note = ? WHERE transaction_id = ?");
                $t_upd->bind_param("issi", $new_share, $expense_date, $new_note, $l_tid);
                $t_upd->execute();
                $affected_budgets[] = ['category_id' => $l_cid, 'month' => (int)date('m', strtotime($expense_date)), 'year' => (int)date('Y', strtotime($expense_date))];
                sync_budgets_after_tx_change($l_uid, $affected_budgets);
            } else {
                // User không còn chịu phần trong khoản chi -> hoàn tiền và xóa giao dịch cá nhân
                $w_upd = $con->prepare("UPDATE wallets SET balance = balance + ? WHERE wallet_id = ? AND user_id = ?");
                $w_upd->bind_param("iii", $l_old_amt, $l_wid, $l_uid);
                $w_upd->execute();
                $t_del = $con->prepare("DELETE FROM transactions WHERE transaction_id = ?");
                $t_del->bind_param("i", $l_tid);
                $t_del->execute();
                sync_budgets_after_tx_change($l_uid, $affected_budgets);
            }
        }

        $con->commit();
    } catch (Throwable $e) {
        $con->rollback();
        throw $e;
    }
}

/**
 * Xóa khoản chi nhóm (chỉ người tạo hoặc Trưởng nhóm) -> xóa splits, đồng bộ hoàn trả giao dịch cá nhân liên kết
 */
function delete_group_expense(int $group_id, int $expense_id, int $actor_user_id): void {
    global $con;

    $membership = get_group_membership($group_id, $actor_user_id);
    if (!$membership) {
        throw new RuntimeException("Bạn không có quyền truy cập nhóm này!");
    }

    $con->begin_transaction();
    try {
        $e_stmt = $con->prepare("SELECT * FROM group_expenses WHERE expense_id = ? AND group_id = ? FOR UPDATE");
        $e_stmt->bind_param("ii", $expense_id, $group_id);
        $e_stmt->execute();
        $old_exp = $e_stmt->get_result()->fetch_assoc();
        if (!$old_exp) {
            throw new InvalidArgumentException("Không tìm thấy khoản chi nhóm!");
        }

        $creator_id = (int)($old_exp['created_by'] ?: $old_exp['paid_by']);
        if ($membership['role'] !== 'LEADER' && $creator_id !== $actor_user_id) {
            throw new RuntimeException("Chỉ người tạo khoản chi hoặc Trưởng nhóm mới được phép xóa!");
        }

        // Hoàn tác các giao dịch cá nhân đang liên kết với group_expense_id này
        $linked_q = $con->prepare("SELECT * FROM transactions WHERE group_expense_id = ? FOR UPDATE");
        $linked_q->bind_param("i", $expense_id);
        $linked_q->execute();
        $linked_rows = $linked_q->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($linked_rows as $ltx) {
            $l_uid = (int)$ltx['user_id'];
            $l_wid = (int)$ltx['wallet_id'];
            $l_amt = (int)$ltx['amount'];
            $l_tid = (int)$ltx['transaction_id'];
            $l_cid = (int)$ltx['category_id'];
            $l_m   = (int)date('m', strtotime($ltx['transaction_date']));
            $l_y   = (int)date('Y', strtotime($ltx['transaction_date']));

            $w_upd = $con->prepare("UPDATE wallets SET balance = balance + ? WHERE wallet_id = ? AND user_id = ?");
            $w_upd->bind_param("iii", $l_amt, $l_wid, $l_uid);
            $w_upd->execute();

            $t_del = $con->prepare("DELETE FROM transactions WHERE transaction_id = ?");
            $t_del->bind_param("i", $l_tid);
            $t_del->execute();

            sync_budgets_after_tx_change($l_uid, [['category_id' => $l_cid, 'month' => $l_m, 'year' => $l_y]]);
        }

        $del = $con->prepare("DELETE FROM group_expenses WHERE expense_id = ? AND group_id = ?");
        $del->bind_param("ii", $expense_id, $group_id);
        $del->execute();

        $con->commit();
    } catch (Throwable $e) {
        $con->rollback();
        throw $e;
    }
}

/**
 * Helper ghi phần chi của cá nhân vào bảng transactions (đã gọi trong transaction của create_group_expense)
 */
function sync_personal_expense_from_group(int $user_id, int $group_expense_id, int $my_share, string $description, string $expense_date, int $wallet_id = 0, int $category_id = 0): void {
    global $con;

    // Tìm ví hợp lệ (ưu tiên ví được chọn, không thì ví mặc định)
    if ($wallet_id > 0) {
        $w_stmt = $con->prepare("SELECT wallet_id, balance FROM wallets WHERE wallet_id = ? AND user_id = ? FOR UPDATE");
        $w_stmt->bind_param("ii", $wallet_id, $user_id);
    } else {
        $w_stmt = $con->prepare("SELECT wallet_id, balance FROM wallets WHERE user_id = ? ORDER BY is_default DESC, wallet_id ASC LIMIT 1 FOR UPDATE");
        $w_stmt->bind_param("i", $user_id);
    }
    $w_stmt->execute();
    $wallet = $w_stmt->get_result()->fetch_assoc();
    if (!$wallet) {
        throw new InvalidArgumentException("Không tìm thấy ví cá nhân để ghi nhận phần chi tiêu!");
    }
    $wid = (int)$wallet['wallet_id'];
    if ((int)$wallet['balance'] < $my_share) {
        throw new InvalidArgumentException("Số dư ví cá nhân không đủ để trừ phần chi của bạn (" . format_vnd($my_share) . ")!");
    }

    // Kiểm tra danh mục EXPENSE hợp lệ
    if ($category_id > 0) {
        $c_stmt = $con->prepare("SELECT category_id FROM categories WHERE category_id = ? AND category_type = 'EXPENSE'");
        $c_stmt->bind_param("i", $category_id);
        $c_stmt->execute();
        $cat = $c_stmt->get_result()->fetch_assoc();
    } else {
        $cat = null;
    }
    if (!$cat) {
        $cat = $con->query("SELECT category_id FROM categories WHERE category_type = 'EXPENSE' ORDER BY category_id ASC LIMIT 1")->fetch_assoc();
    }
    $cid = (int)$cat['category_id'];

    $note = "[Chi tiêu nhóm] Phần của tôi: $description";
    $ins = $con->prepare("INSERT INTO transactions (user_id, wallet_id, category_id, amount, transaction_type, group_expense_id, transaction_date, note) VALUES (?, ?, ?, ?, 'EXPENSE', ?, ?, ?)");
    $ins->bind_param("iiiiiss", $user_id, $wid, $cid, $my_share, $group_expense_id, $expense_date, $note);
    $ins->execute();

    $w_upd = $con->prepare("UPDATE wallets SET balance = balance - ? WHERE wallet_id = ? AND user_id = ?");
    $w_upd->bind_param("iii", $my_share, $wid, $user_id);
    $w_upd->execute();

    sync_budgets_after_tx_change($user_id, [[
        'category_id' => $cid,
        'month'       => (int)date('m', strtotime($expense_date)),
        'year'        => (int)date('Y', strtotime($expense_date)),
    ]]);
}

/**
 * Bước 1 Quyết toán: Tạo yêu cầu trả nợ (PENDING) - cho phép trả một phần, chặn vượt nợ, chặn trùng PENDING
 */
function create_settlement(int $group_id, int $actor_user_id, int $from_uid, int $to_uid, int $amount, string $method = 'VIETQR', string $note = ''): int {
    global $con;

    if ($amount <= 0) {
        throw new InvalidArgumentException("Số tiền quyết toán phải lớn hơn 0 ₫!");
    }
    if ($from_uid === $to_uid) {
        throw new InvalidArgumentException("Người trả và người nhận phải khác nhau!");
    }

    $membership = get_group_membership($group_id, $actor_user_id);
    if (!$membership) {
        throw new RuntimeException("Bạn không thuộc nhóm chi tiêu này!");
    }
    if ($actor_user_id !== $from_uid && $membership['role'] !== 'LEADER') {
        throw new RuntimeException("Chỉ người trả nợ hoặc Trưởng nhóm mới có thể gửi yêu cầu thanh toán!");
    }
    if (!get_group_membership($group_id, $from_uid) || !get_group_membership($group_id, $to_uid)) {
        throw new InvalidArgumentException("Người trả hoặc người nhận không phải thành viên của nhóm!");
    }

    $con->begin_transaction();
    try {
        // Kiểm tra trùng PENDING cùng cặp
        $dup = $con->prepare("SELECT settlement_id FROM settlements WHERE group_id = ? AND from_user_id = ? AND to_user_id = ? AND status = 'PENDING' FOR UPDATE");
        $dup->bind_param("iii", $group_id, $from_uid, $to_uid);
        $dup->execute();
        if ($dup->get_result()->num_rows > 0) {
            throw new InvalidArgumentException("Đã có một yêu cầu trả nợ đang chờ xác nhận giữa hai thành viên này!");
        }

        // Kiểm tra số nợ thực tế hiện tại
        $bal = calculate_group_balances($group_id);
        $from_net = $bal['net_map'][$from_uid] ?? 0;
        $to_net   = $bal['net_map'][$to_uid] ?? 0;

        if ($from_net >= 0) {
            throw new InvalidArgumentException("Thành viên này hiện không còn nợ trong nhóm!");
        }
        if ($to_net <= 0) {
            throw new InvalidArgumentException("Người nhận hiện không phải chủ nợ trong nhóm!");
        }
        $max_debt = abs($from_net);
        if ($amount > $max_debt) {
            throw new InvalidArgumentException("Số tiền trả (" . format_vnd($amount) . ") vượt quá số tiền đang nợ (" . format_vnd($max_debt) . ")!");
        }
        if ($amount > $to_net) {
            throw new InvalidArgumentException("Số tiền trả (" . format_vnd($amount) . ") vượt quá số tiền người nhận được thu (" . format_vnd($to_net) . ")!");
        }

        $ref = 'SETTLE-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $con->prepare("INSERT INTO settlements (group_id, from_user_id, to_user_id, amount, payment_method, status, transaction_ref, note) VALUES (?, ?, ?, ?, ?, 'PENDING', ?, ?)");
        $stmt->bind_param("iiiisss", $group_id, $from_uid, $to_uid, $amount, $method, $ref, $note);
        $stmt->execute();
        $sid = (int)$con->insert_id;

        // Gửi thông báo cho người nhận vào xác nhận
        $n_stmt = $con->prepare("INSERT INTO notifications (user_id, title, message, type, target_url, is_read) VALUES (?, 'Có khoản trả nợ chờ xác nhận', ?, 'DEBT_REMINDER', ?, 0)");
        $n_msg = "Thành viên đã gửi thanh toán " . format_vnd($amount) . " (Mã: $ref). Vui lòng kiểm tra và xác nhận đã nhận tiền.";
        $n_url = "group_details.php?id=$group_id";
        $n_stmt->bind_param("iss", $to_uid, $n_msg, $n_url);
        $n_stmt->execute();

        $con->commit();
        return $sid;
    } catch (Throwable $e) {
        $con->rollback();
        throw $e;
    }
}

/**
 * Bước 2 Quyết toán: Người nhận xác nhận đã nhận tiền -> PENDING chuyển sang COMPLETED, tính lại Net & Greedy
 */
function confirm_settlement(int $group_id, int $settlement_id, int $actor_user_id, int $receiver_wallet_id = 0): void {
    global $con;

    $con->begin_transaction();
    try {
        $s_stmt = $con->prepare("SELECT * FROM settlements WHERE settlement_id = ? AND group_id = ? FOR UPDATE");
        $s_stmt->bind_param("ii", $settlement_id, $group_id);
        $s_stmt->execute();
        $st = $s_stmt->get_result()->fetch_assoc();
        if (!$st) {
            throw new InvalidArgumentException("Không tìm thấy giao dịch quyết toán!");
        }
        if ($st['status'] !== 'PENDING') {
            throw new InvalidArgumentException("Giao dịch quyết toán này đã được xử lý trước đó!");
        }

        $to_uid = (int)$st['to_user_id'];
        $from_uid = (int)$st['from_user_id'];
        if ($actor_user_id !== $to_uid) {
            throw new RuntimeException("Chỉ người thụ hưởng (người nhận tiền) mới có quyền xác nhận đã nhận tiền!");
        }

        $amt = (int)$st['amount'];
        $bal = calculate_group_balances($group_id);
        $from_net = $bal['net_map'][$from_uid] ?? 0;
        $to_net   = $bal['net_map'][$to_uid] ?? 0;
        if ($from_net >= 0 || $amt > abs($from_net) || $amt > $to_net) {
            throw new InvalidArgumentException("Số dư công nợ đã thay đổi khiến khoản thanh toán vượt quá số nợ hiện tại!");
        }

        $upd = $con->prepare("UPDATE settlements SET status = 'COMPLETED', confirmed_by = ?, confirmed_at = NOW(), settled_at = NOW() WHERE settlement_id = ?");
        $upd->bind_param("ii", $actor_user_id, $settlement_id);
        $upd->execute();

        // Tùy chọn cập nhật số dư ví cá nhân (loại SETTLEMENT - bị loại trừ khỏi thống kê thu/chi)
        if ($receiver_wallet_id > 0) {
            $w_stmt = $con->prepare("SELECT wallet_id FROM wallets WHERE wallet_id = ? AND user_id = ? FOR UPDATE");
            $w_stmt->bind_param("ii", $receiver_wallet_id, $to_uid);
            $w_stmt->execute();
            if ($w_stmt->get_result()->fetch_assoc()) {
                $cat = $con->query("SELECT category_id FROM categories ORDER BY category_id ASC LIMIT 1")->fetch_assoc();
                $cid = (int)$cat['category_id'];
                $note = "[Quyết toán nhóm #$group_id] Nhận tiền trả nợ (Mã: {$st['transaction_ref']})";
                $ins_tx = $con->prepare("INSERT INTO transactions (user_id, wallet_id, category_id, amount, transaction_type, transfer_direction, group_settlement_id, transaction_date, note) VALUES (?, ?, ?, ?, 'SETTLEMENT', 'IN', ?, NOW(), ?)");
                $ins_tx->bind_param("iiiiis", $to_uid, $receiver_wallet_id, $cid, $amt, $settlement_id, $note);
                $ins_tx->execute();

                $w_upd = $con->prepare("UPDATE wallets SET balance = balance + ? WHERE wallet_id = ? AND user_id = ?");
                $w_upd->bind_param("iii", $amt, $receiver_wallet_id, $to_uid);
                $w_upd->execute();
            }
        }

        // Thông báo cho người trả
        $n_stmt = $con->prepare("INSERT INTO notifications (user_id, title, message, type, target_url, is_read) VALUES (?, 'Thanh toán nợ đã được xác nhận', ?, 'SYSTEM', ?, 0)");
        $n_msg = "Người nhận đã xác nhận nhận đủ " . format_vnd($amt) . " (Mã: {$st['transaction_ref']}).";
        $n_url = "group_details.php?id=$group_id";
        $n_stmt->bind_param("iss", $from_uid, $n_msg, $n_url);
        $n_stmt->execute();

        $con->commit();
    } catch (Throwable $e) {
        $con->rollback();
        throw $e;
    }
}

/**
 * Từ chối / Hủy lệnh quyết toán PENDING (Người nhận hoặc Người trả/Trưởng nhóm)
 */
function reject_settlement(int $group_id, int $settlement_id, int $actor_user_id): void {
    global $con;
    $membership = get_group_membership($group_id, $actor_user_id);
    if (!$membership) {
        throw new RuntimeException("Không có quyền truy cập nhóm!");
    }

    $con->begin_transaction();
    try {
        $s_stmt = $con->prepare("SELECT * FROM settlements WHERE settlement_id = ? AND group_id = ? FOR UPDATE");
        $s_stmt->bind_param("ii", $settlement_id, $group_id);
        $s_stmt->execute();
        $st = $s_stmt->get_result()->fetch_assoc();
        if (!$st || $st['status'] !== 'PENDING') {
            throw new InvalidArgumentException("Chỉ có thể hủy/từ chối yêu cầu đang chờ xác nhận!");
        }
        if ($actor_user_id !== (int)$st['to_user_id'] && $actor_user_id !== (int)$st['from_user_id'] && $membership['role'] !== 'LEADER') {
            throw new RuntimeException("Bạn không có quyền hủy yêu cầu thanh toán này!");
        }

        $upd = $con->prepare("UPDATE settlements SET status = 'REJECTED', confirmed_by = ?, confirmed_at = NOW() WHERE settlement_id = ?");
        $upd->bind_param("ii", $actor_user_id, $settlement_id);
        $upd->execute();
        $con->commit();
    } catch (Throwable $e) {
        $con->rollback();
        throw $e;
    }
}

/**
 * Rời nhóm hoặc Xóa thành viên khỏi nhóm (chỉ cho phép khi Net Balance == 0, Trưởng nhóm phải chuyển quyền trước khi rời)
 */
function remove_or_leave_group(int $group_id, int $target_user_id, int $actor_user_id): void {
    global $con;
    $actor_mem = get_group_membership($group_id, $actor_user_id);
    $target_mem = get_group_membership($group_id, $target_user_id);
    if (!$actor_mem || !$target_mem) {
        throw new InvalidArgumentException("Thành viên không tồn tại trong nhóm!");
    }

    if ($actor_user_id !== $target_user_id && $actor_mem['role'] !== 'LEADER') {
        throw new RuntimeException("Chỉ Trưởng nhóm mới có quyền xóa thành viên khác!");
    }
    if ($target_mem['role'] === 'LEADER') {
        throw new InvalidArgumentException("Trưởng nhóm không thể rời nhóm khi chưa chuyển quyền Trưởng nhóm cho thành viên khác!");
    }

    $bal = calculate_group_balances($group_id);
    $net = $bal['net_map'][$target_user_id] ?? 0;
    if ($net !== 0) {
        throw new InvalidArgumentException("Không thể rời/xóa thành viên khi số dư công nợ ròng chưa bằng 0 (Hiện tại: " . format_vnd($net) . ")!");
    }

    $del = $con->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
    $del->bind_param("ii", $group_id, $target_user_id);
    $del->execute();
}

/**
 * Chuyển quyền Trưởng nhóm
 */
function transfer_group_leadership(int $group_id, int $current_leader_id, int $new_leader_id): void {
    global $con;
    $cur = get_group_membership($group_id, $current_leader_id);
    $next = get_group_membership($group_id, $new_leader_id);
    if (!$cur || $cur['role'] !== 'LEADER') {
        throw new RuntimeException("Chỉ Trưởng nhóm hiện tại mới được chuyển quyền!");
    }
    if (!$next || $current_leader_id === $new_leader_id) {
        throw new InvalidArgumentException("Thành viên nhận quyền không hợp lệ!");
    }

    $con->begin_transaction();
    try {
        $s1 = $con->prepare("UPDATE group_members SET role = 'MEMBER' WHERE group_id = ? AND user_id = ?");
        $s1->bind_param("ii", $group_id, $current_leader_id);
        $s1->execute();

        $s2 = $con->prepare("UPDATE group_members SET role = 'LEADER' WHERE group_id = ? AND user_id = ?");
        $s2->bind_param("ii", $group_id, $new_leader_id);
        $s2->execute();

        $s3 = $con->prepare("UPDATE groups_table SET created_by = ? WHERE group_id = ?");
        $s3->bind_param("ii", $new_leader_id, $group_id);
        $s3->execute();

        $con->commit();
    } catch (Throwable $e) {
        $con->rollback();
        throw $e;
    }
}
?>
