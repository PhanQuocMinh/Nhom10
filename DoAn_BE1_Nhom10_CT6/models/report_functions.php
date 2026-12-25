<?php
// models/report_functions.php - Một nguồn sự thật cho Số dư ví, Thống kê Thu/Chi, Biểu đồ, 50/30/20 & Báo cáo

/**
 * Kiểm toán tính nhất quán số dư của một ví:
 * balance == initial_balance + tổng thu - tổng chi + chuyển ví vào - chuyển ví ra + quyết toán vào - quyết toán ra
 */
function audit_wallet_consistency(int $wallet_id): array {
    global $con;

    $w_stmt = $con->prepare("SELECT wallet_id, user_id, wallet_name, balance, initial_balance FROM wallets WHERE wallet_id = ?");
    $w_stmt->bind_param("i", $wallet_id);
    $w_stmt->execute();
    $w = $w_stmt->get_result()->fetch_assoc();
    if (!$w) {
        return ['exists' => false, 'is_consistent' => false, 'diff' => 0];
    }

    $q = $con->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN transaction_type = 'INCOME' THEN amount ELSE 0 END), 0) AS total_income,
            COALESCE(SUM(CASE WHEN transaction_type = 'EXPENSE' THEN amount ELSE 0 END), 0) AS total_expense,
            COALESCE(SUM(CASE WHEN transaction_type = 'TRANSFER' AND transfer_direction = 'IN' THEN amount ELSE 0 END), 0) AS transfer_in,
            COALESCE(SUM(CASE WHEN transaction_type = 'TRANSFER' AND transfer_direction = 'OUT' THEN amount ELSE 0 END), 0) AS transfer_out,
            COALESCE(SUM(CASE WHEN transaction_type = 'SETTLEMENT' AND transfer_direction = 'IN' THEN amount ELSE 0 END), 0) AS settle_in,
            COALESCE(SUM(CASE WHEN transaction_type = 'SETTLEMENT' AND transfer_direction = 'OUT' THEN amount ELSE 0 END), 0) AS settle_out
        FROM transactions
        WHERE wallet_id = ?
    ");
    $q->bind_param("i", $wallet_id);
    $q->execute();
    $agg = $q->get_result()->fetch_assoc();

    $initial = (int)$w['initial_balance'];
    $expected = $initial
        + (int)$agg['total_income']
        - (int)$agg['total_expense']
        + (int)$agg['transfer_in']
        - (int)$agg['transfer_out']
        + (int)$agg['settle_in']
        - (int)$agg['settle_out'];
    $actual = (int)$w['balance'];
    $diff = $actual - $expected;

    return [
        'exists'          => true,
        'wallet_id'       => (int)$w['wallet_id'],
        'wallet_name'     => $w['wallet_name'],
        'initial_balance' => $initial,
        'actual_balance'  => $actual,
        'expected_balance'=> $expected,
        'diff'            => $diff,
        'is_consistent'   => ($diff === 0),
        'breakdown'       => [
            'income'       => (int)$agg['total_income'],
            'expense'      => (int)$agg['total_expense'],
            'transfer_in'  => (int)$agg['transfer_in'],
            'transfer_out' => (int)$agg['transfer_out'],
            'settle_in'    => (int)$agg['settle_in'],
            'settle_out'   => (int)$agg['settle_out'],
        ],
    ];
}

/**
 * Thống kê tài chính tổng quan cho User theo khoảng ngày (mặc định tháng hiện tại Asia/Ho_Chi_Minh).
 * Tuyệt đối LOẠI TRỪ TRANSFER và SETTLEMENT khỏi Thu/Chi.
 */
function get_user_stats(int $user_id, ?string $from_date = null, ?string $to_date = null): array {
    global $con;

    // 1. Tổng số dư các ví (kiểu int VND)
    $w_stmt = $con->prepare("SELECT COALESCE(SUM(balance), 0) AS total_balance FROM wallets WHERE user_id = ?");
    $w_stmt->bind_param("i", $user_id);
    $w_stmt->execute();
    $total_balance = (int)$w_stmt->get_result()->fetch_assoc()['total_balance'];

    // 2. Khoảng thời gian mặc định là tháng hiện tại theo Asia/Ho_Chi_Minh
    $current_month = (int)date('m');
    $current_year = (int)date('Y');
    $from = $from_date ?: date('Y-m-01');
    $to   = $to_date ?: date('Y-m-t');

    $stmt = $con->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN transaction_type = 'INCOME' THEN amount ELSE 0 END), 0) AS period_income,
            COALESCE(SUM(CASE WHEN transaction_type = 'EXPENSE' THEN amount ELSE 0 END), 0) AS period_expense
        FROM transactions
        WHERE user_id = ?
          AND transaction_type IN ('INCOME', 'EXPENSE')
          AND DATE(transaction_date) >= ?
          AND DATE(transaction_date) <= ?
    ");
    $stmt->bind_param("iss", $user_id, $from, $to);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    $monthly_income = (int)$res['period_income'];
    $monthly_expense = (int)$res['period_expense'];
    $net_savings = $monthly_income - $monthly_expense;
    $savings_rate = $monthly_income > 0 ? (int)round(($net_savings / $monthly_income) * 100) : 0;

    return [
        'total_balance'   => $total_balance,
        'monthly_income'  => $monthly_income,
        'monthly_expense' => $monthly_expense,
        'net_savings'     => $net_savings,
        'savings_rate'    => $savings_rate,
        'month'           => $current_month,
        'year'            => $current_year,
        'from_date'       => $from,
        'to_date'         => $to,
    ];
}

/**
 * Truy vấn giao dịch theo bộ lọc đa tiêu chí (100% Prepared Statements) dùng chung cho:
 * transactions.php, export_excel.php, export_pdf.php
 * - Tổng Thu/Chi luôn tính trên TOÀN BỘ kết quả lọc (không phụ thuộc phân trang) và LOẠI TRỪ TRANSFER/SETTLEMENT.
 */
function get_transactions_filtered(int $user_id, array $filters = [], ?int $limit = null, int $offset = 0): array {
    global $con;

    $where = ["t.user_id = ?"];
    $types = "i";
    $params = [$user_id];

    $type = $filters['type'] ?? 'ALL';
    if (in_array($type, ['INCOME', 'EXPENSE', 'TRANSFER', 'SETTLEMENT'], true)) {
        $where[] = "t.transaction_type = ?";
        $types .= "s";
        $params[] = $type;
    }

    $wallet_id = $filters['wallet_id'] ?? 'ALL';
    if ($wallet_id !== 'ALL' && $wallet_id !== '' && is_numeric($wallet_id)) {
        $where[] = "t.wallet_id = ?";
        $types .= "i";
        $params[] = (int)$wallet_id;
    }

    $category_id = $filters['category_id'] ?? 'ALL';
    if ($category_id !== 'ALL' && $category_id !== '' && is_numeric($category_id)) {
        $where[] = "t.category_id = ?";
        $types .= "i";
        $params[] = (int)$category_id;
    }

    $from_date = trim((string)($filters['from_date'] ?? ''));
    if ($from_date !== '') {
        $where[] = "DATE(t.transaction_date) >= ?";
        $types .= "s";
        $params[] = $from_date;
    }

    $to_date = trim((string)($filters['to_date'] ?? ''));
    if ($to_date !== '') {
        $where[] = "DATE(t.transaction_date) <= ?";
        $types .= "s";
        $params[] = $to_date;
    }

    $search = trim((string)($filters['search'] ?? ''));
    if ($search !== '') {
        $where[] = "(t.note LIKE ? OR c.category_name LIKE ?)";
        $types .= "ss";
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }

    $where_sql = implode(' AND ', $where);

    // 1. Tính tổng trên TOÀN BỘ kết quả lọc (chỉ tính INCOME / EXPENSE thật sự)
    $sum_sql = "
        SELECT
            COUNT(*) AS total_count,
            COALESCE(SUM(CASE WHEN t.transaction_type = 'INCOME' THEN t.amount ELSE 0 END), 0) AS sum_income,
            COALESCE(SUM(CASE WHEN t.transaction_type = 'EXPENSE' THEN t.amount ELSE 0 END), 0) AS sum_expense
        FROM transactions t
        JOIN categories c ON t.category_id = c.category_id
        WHERE $where_sql
    ";
    $sum_stmt = $con->prepare($sum_sql);
    $sum_stmt->bind_param($types, ...$params);
    $sum_stmt->execute();
    $sum_row = $sum_stmt->get_result()->fetch_assoc();

    $sum_income = (int)$sum_row['sum_income'];
    $sum_expense = (int)$sum_row['sum_expense'];
    $total_count = (int)$sum_row['total_count'];

    // 2. Lấy danh sách dòng (có hoặc không phân trang)
    $list_sql = "
        SELECT t.*, w.wallet_name, rw.wallet_name AS related_wallet_name,
               c.category_name, c.category_icon, c.category_color, c.category_type, c.budget_group
        FROM transactions t
        JOIN wallets w ON t.wallet_id = w.wallet_id
        LEFT JOIN wallets rw ON t.related_wallet_id = rw.wallet_id
        JOIN categories c ON t.category_id = c.category_id
        WHERE $where_sql
        ORDER BY t.transaction_date DESC, t.transaction_id DESC
    ";
    $list_types = $types;
    $list_params = $params;
    if ($limit !== null && $limit > 0) {
        $list_sql .= " LIMIT ? OFFSET ?";
        $list_types .= "ii";
        $list_params[] = $limit;
        $list_params[] = max(0, $offset);
    }

    $list_stmt = $con->prepare($list_sql);
    $list_stmt->bind_param($list_types, ...$list_params);
    $list_stmt->execute();
    $rows = $list_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    return [
        'rows'        => $rows,
        'total_count' => $total_count,
        'sum_income'  => $sum_income,
        'sum_expense' => $sum_expense,
        'net'         => $sum_income - $sum_expense,
    ];
}

/**
 * Lấy dữ liệu biểu đồ Chart.js (Donut theo khoảng chọn, Bar 6 tháng đầy đủ, Line 14 ngày đầy đủ)
 * Toàn bộ là số nguyên int VND, loại trừ TRANSFER và SETTLEMENT.
 */
function get_charts_data(int $user_id, ?string $from_date = null, ?string $to_date = null): array {
    global $con;

    $from = $from_date ?: date('Y-m-01');
    $to   = $to_date ?: date('Y-m-t');

    // 1. Donut Chart: Chi tiêu theo danh mục trong khoảng [from, to]
    $cat_stmt = $con->prepare("
        SELECT c.category_name, c.category_color, COALESCE(SUM(t.amount), 0) AS total_amount
        FROM transactions t
        JOIN categories c ON t.category_id = c.category_id
        WHERE t.user_id = ?
          AND t.transaction_type = 'EXPENSE'
          AND DATE(t.transaction_date) >= ?
          AND DATE(t.transaction_date) <= ?
        GROUP BY c.category_id, c.category_name, c.category_color
        HAVING total_amount > 0
        ORDER BY total_amount DESC
    ");
    $cat_stmt->bind_param("iss", $user_id, $from, $to);
    $cat_stmt->execute();
    $cat_res = $cat_stmt->get_result();

    $donut_labels = [];
    $donut_data = [];
    $donut_colors = [];
    while ($row = $cat_res->fetch_assoc()) {
        $donut_labels[] = $row['category_name'];
        $donut_data[] = (int)$row['total_amount'];
        $donut_colors[] = $row['category_color'] ?: '#3B82F6';
    }

    // 2. Bar Chart: Thu nhập vs Chi tiêu đúng 6 tháng gần nhất (dùng first day of month để tránh lỗi ngày 31)
    $bar_labels = [];
    $bar_income = [];
    $bar_expense = [];
    $first_of_this_month = new DateTimeImmutable(date('Y-m-01'), new DateTimeZone('Asia/Ho_Chi_Minh'));
    $month_stmt = $con->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN transaction_type = 'INCOME' THEN amount ELSE 0 END), 0) AS sum_inc,
            COALESCE(SUM(CASE WHEN transaction_type = 'EXPENSE' THEN amount ELSE 0 END), 0) AS sum_exp
        FROM transactions
        WHERE user_id = ?
          AND transaction_type IN ('INCOME', 'EXPENSE')
          AND MONTH(transaction_date) = ?
          AND YEAR(transaction_date) = ?
    ");

    for ($i = 5; $i >= 0; $i--) {
        $dt = $first_of_this_month->modify("-$i months");
        $m = (int)$dt->format('n');
        $y = (int)$dt->format('Y');
        $bar_labels[] = "T$m/$y";

        $month_stmt->bind_param("iii", $user_id, $m, $y);
        $month_stmt->execute();
        $m_row = $month_stmt->get_result()->fetch_assoc();
        $bar_income[] = (int)$m_row['sum_inc'];
        $bar_expense[] = (int)$m_row['sum_exp'];
    }

    // 3. Line Chart: Xu hướng chi tiêu 14 ngày gần nhất theo Asia/Ho_Chi_Minh (ngày không có GD = 0)
    $line_labels = [];
    $line_data = [];
    $today = new DateTimeImmutable(date('Y-m-d'), new DateTimeZone('Asia/Ho_Chi_Minh'));
    $day_stmt = $con->prepare("
        SELECT COALESCE(SUM(amount), 0) AS sum_day
        FROM transactions
        WHERE user_id = ?
          AND transaction_type = 'EXPENSE'
          AND DATE(transaction_date) = ?
    ");

    for ($i = 13; $i >= 0; $i--) {
        $dt = $today->modify("-$i days");
        $d_sql = $dt->format('Y-m-d');
        $line_labels[] = $dt->format('d/m');

        $day_stmt->bind_param("is", $user_id, $d_sql);
        $day_stmt->execute();
        $line_data[] = (int)$day_stmt->get_result()->fetch_assoc()['sum_day'];
    }

    return [
        'donut' => ['labels' => $donut_labels, 'data' => $donut_data, 'colors' => $donut_colors],
        'bar'   => ['labels' => $bar_labels, 'income' => $bar_income, 'expense' => $bar_expense],
        'line'  => ['labels' => $line_labels, 'data' => $line_data],
    ];
}

/**
 * Phân tích thói quen tiêu dùng theo Quy tắc 50/30/20 dựa trên cột categories.budget_group (không hard-code tên).
 * Loại trừ hoàn toàn TRANSFER và SETTLEMENT.
 */
function get_habit_analysis(int $user_id, ?string $from_date = null, ?string $to_date = null): array {
    global $con;

    $from = $from_date ?: date('Y-m-01');
    $to   = $to_date ?: date('Y-m-t');

    // Tổng thu và chi trong kỳ
    $stats = get_user_stats($user_id, $from, $to);
    $total_income = $stats['monthly_income'];
    $total_expense = $stats['monthly_expense'];

    // Top 3 danh mục chi nhiều nhất
    $top_stmt = $con->prepare("
        SELECT c.category_name, COALESCE(SUM(t.amount), 0) AS amount
        FROM transactions t
        JOIN categories c ON t.category_id = c.category_id
        WHERE t.user_id = ?
          AND t.transaction_type = 'EXPENSE'
          AND DATE(t.transaction_date) >= ?
          AND DATE(t.transaction_date) <= ?
        GROUP BY c.category_id, c.category_name
        HAVING amount > 0
        ORDER BY amount DESC
        LIMIT 3
    ");
    $top_stmt->bind_param("iss", $user_id, $from, $to);
    $top_stmt->execute();
    $top_res = $top_stmt->get_result();

    $top_categories = [];
    while ($row = $top_res->fetch_assoc()) {
        $amt = (int)$row['amount'];
        $pct = $total_expense > 0 ? (int)round(($amt / $total_expense) * 100) : 0;
        $top_categories[] = [
            'name'       => $row['category_name'],
            'amount'     => $amt,
            'percentage' => $pct,
        ];
    }

    // Số ngày đã trôi qua trong kỳ (nếu kỳ chứa hôm nay -> từ from đến hôm nay; nếu kỳ quá khứ -> từ from đến to)
    $tz = new DateTimeZone('Asia/Ho_Chi_Minh');
    $dt_from = new DateTimeImmutable($from, $tz);
    $dt_to = new DateTimeImmutable($to, $tz);
    $dt_today = new DateTimeImmutable(date('Y-m-d'), $tz);
    $effective_end = ($dt_to > $dt_today && $dt_from <= $dt_today) ? $dt_today : $dt_to;
    $days_elapsed = ($effective_end >= $dt_from) ? ((int)$dt_from->diff($effective_end)->days + 1) : 1;
    $days_elapsed = max(1, $days_elapsed);
    $daily_avg = (int)intdiv($total_expense, $days_elapsed);

    // So sánh với kỳ trước liền kề (cùng độ dài hoặc tháng trước)
    $prev_from = $dt_from->modify('-1 month')->format('Y-m-d');
    $prev_to = $dt_to->modify('-1 month')->format('Y-m-d');
    $prev_stats = get_user_stats($user_id, $prev_from, $prev_to);
    $prev_expense = $prev_stats['monthly_expense'];
    $diff_expense = $total_expense - $prev_expense;
    $percent_change = $prev_expense > 0 ? (int)round(($diff_expense / $prev_expense) * 100) : 0;

    // Phân bổ 50/30/20 dựa vào cột categories.budget_group
    $bg_stmt = $con->prepare("
        SELECT c.budget_group, COALESCE(SUM(t.amount), 0) AS amount
        FROM transactions t
        JOIN categories c ON t.category_id = c.category_id
        WHERE t.user_id = ?
          AND t.transaction_type = 'EXPENSE'
          AND DATE(t.transaction_date) >= ?
          AND DATE(t.transaction_date) <= ?
        GROUP BY c.budget_group
    ");
    $bg_stmt->bind_param("iss", $user_id, $from, $to);
    $bg_stmt->execute();
    $bg_res = $bg_stmt->get_result();

    $needs_amount = 0;
    $wants_amount = 0;
    $savings_cat_amount = 0;
    while ($r = $bg_res->fetch_assoc()) {
        if ($r['budget_group'] === 'NEEDS') {
            $needs_amount += (int)$r['amount'];
        } elseif ($r['budget_group'] === 'SAVINGS') {
            $savings_cat_amount += (int)$r['amount'];
        } else {
            $wants_amount += (int)$r['amount'];
        }
    }

    // Tiết kiệm = Thặng dư ròng (Thu - Chi) + Các khoản chi vào danh mục Tiết kiệm/Đầu tư (nếu có)
    $net_surplus = max(0, $total_income - $total_expense);
    $savings_amount = $net_surplus + $savings_cat_amount;

    $needs_pct = $total_income > 0 ? (int)round(($needs_amount / $total_income) * 100) : 0;
    $wants_pct = $total_income > 0 ? (int)round(($wants_amount / $total_income) * 100) : 0;
    $savings_pct = $total_income > 0 ? (int)round(($savings_amount / $total_income) * 100) : 0;

    $advice = "Bạn đang duy trì tỷ lệ tài chính cân bằng và ổn định.";
    if ($total_income === 0 && $total_expense > 0) {
        $advice = "Chưa ghi nhận thu nhập trong kỳ này; hãy bổ sung nguồn thu để hệ thống đánh giá tỷ lệ 50/30/20 chính xác.";
    } elseif ($wants_pct > 30) {
        $advice = "Cảnh báo: Bạn đang chi cho Nhóm Mong muốn (WANTS) chiếm $wants_pct% thu nhập (vượt chuẩn 30%). Hãy tiết chế chi tiêu không thiết yếu.";
    } elseif ($savings_pct >= 20) {
        $advice = "Rất tốt! Tỷ lệ tích lũy đạt $savings_pct% thu nhập (đạt chuẩn >= 20%). Hãy tiếp tục duy trì kỷ luật tài chính.";
    } elseif ($needs_pct > 65) {
        $advice = "Chi phí Thiết yếu (NEEDS) đang chiếm $needs_pct% thu nhập. Hãy cân nhắc tối ưu các khoản cố định hàng tháng.";
    }

    return [
        'top_categories' => $top_categories,
        'daily_avg'      => $daily_avg,
        'days_elapsed'   => $days_elapsed,
        'comparison'     => [
            'current'        => $total_expense,
            'prev'           => $prev_expense,
            'diff'           => $diff_expense,
            'percent_change' => $percent_change,
        ],
        'rule_50_30_20'  => [
            'needs_amount'       => $needs_amount,
            'needs_pct'          => $needs_pct,
            'wants_amount'       => $wants_amount,
            'wants_pct'          => $wants_pct,
            'savings_amount'     => $savings_amount,
            'savings_cat_amount' => $savings_cat_amount,
            'savings_pct'        => $savings_pct,
            'advice'             => $advice,
        ],
    ];
}

/**
 * Thống kê tổng quan dùng chung cho Admin Portal
 */
function get_admin_system_stats(): array {
    global $con;
    return [
        'total_users'        => (int)$con->query("SELECT COUNT(*) AS c FROM user_table")->fetch_assoc()['c'],
        'active_users'       => (int)$con->query("SELECT COUNT(*) AS c FROM user_table WHERE user_status = 'active'")->fetch_assoc()['c'],
        'blocked_users'      => (int)$con->query("SELECT COUNT(*) AS c FROM user_table WHERE user_status = 'blocked'")->fetch_assoc()['c'],
        'total_wallets'      => (int)$con->query("SELECT COUNT(*) AS c FROM wallets")->fetch_assoc()['c'],
        'total_transactions' => (int)$con->query("SELECT COUNT(*) AS c FROM transactions WHERE transaction_type IN ('INCOME','EXPENSE')")->fetch_assoc()['c'],
        'total_groups'       => (int)$con->query("SELECT COUNT(*) AS c FROM groups_table")->fetch_assoc()['c'],
    ];
}
?>
