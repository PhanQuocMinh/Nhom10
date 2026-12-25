<?php
// models/budget_functions.php - Một nguồn sự thật cho Ngân sách & Cảnh báo theo chuyển bậc trạng thái

/**
 * Tính trạng thái ngưỡng ngân sách thuần số nguyên, đảm bảo 100% nhất quán giữa Dashboard, Budgets và Alerts
 */
function evaluate_budget_level(int $spent, int $limit): array {
    if ($limit <= 0) {
        return ['percentage' => 0.0, 'percentage_int' => 0, 'status' => 'SAFE', 'alert_level' => 'NONE'];
    }
    $pct_exact = round(($spent / $limit) * 100, 1);
    $pct_int = (int)round(($spent / $limit) * 100);

    // So sánh nhân chéo số nguyên tránh sai số float (ví dụ 79.999% không bị làm tròn thành 80% nếu chưa đủ 80%)
    if ($spent * 100 >= $limit * 100) {
        return ['percentage' => $pct_exact, 'percentage_int' => $pct_int, 'status' => 'DANGER', 'alert_level' => 'RED'];
    }
    if ($spent * 100 >= $limit * 80) {
        return ['percentage' => $pct_exact, 'percentage_int' => $pct_int, 'status' => 'WARNING', 'alert_level' => 'YELLOW'];
    }
    return ['percentage' => $pct_exact, 'percentage_int' => $pct_int, 'status' => 'SAFE', 'alert_level' => 'NONE'];
}

/**
 * Thứ tự cấp độ cảnh báo để phát hiện chuyển ngưỡng tăng bậc
 */
function budget_alert_rank(string $level): int {
    return match ($level) {
        'RED' => 2,
        'YELLOW' => 1,
        default => 0,
    };
}

/**
 * Tính và trả về thông tin ngân sách của 1 (user, category, month, year).
 * Chỉ tính khoản EXPENSE (loại trừ TRANSFER / SETTLEMENT).
 * Nếu $sync_alert = true: cập nhật last_alert_level và chỉ tạo thông báo khi tăng sang ngưỡng mới cao hơn.
 */
function get_budget_status(int $user_id, int $category_id, ?int $month = null, ?int $year = null, bool $sync_alert = false): ?array {
    global $con;

    $month = $month ?: (int)date('m');
    $year  = $year ?: (int)date('Y');

    $b_stmt = $con->prepare("
        SELECT b.*, c.category_name, c.category_icon, c.category_color
        FROM budgets b
        JOIN categories c ON b.category_id = c.category_id
        WHERE b.user_id = ? AND b.category_id = ? AND b.budget_month = ? AND b.budget_year = ?
        LIMIT 1
    ");
    $b_stmt->bind_param("iiii", $user_id, $category_id, $month, $year);
    $b_stmt->execute();
    $budget = $b_stmt->get_result()->fetch_assoc();
    if (!$budget) {
        return null;
    }

    $exp_stmt = $con->prepare("
        SELECT COALESCE(SUM(amount), 0) AS spent_amount
        FROM transactions
        WHERE user_id = ? AND category_id = ?
          AND transaction_type = 'EXPENSE'
          AND MONTH(transaction_date) = ? AND YEAR(transaction_date) = ?
    ");
    $exp_stmt->bind_param("iiii", $user_id, $category_id, $month, $year);
    $exp_stmt->execute();
    $spent = (int)$exp_stmt->get_result()->fetch_assoc()['spent_amount'];

    $limit = (int)$budget['amount'];
    $remaining = $limit - $spent;
    $eval = evaluate_budget_level($spent, $limit);
    $new_level = $eval['alert_level'];

    $alert_message = '';
    if ($new_level === 'RED') {
        $alert_message = "Cảnh báo ĐỎ: Danh mục \"{$budget['category_name']}\" (T$month/$year) đã chi " . format_vnd($spent) . " (đạt {$eval['percentage']}% hạn mức " . format_vnd($limit) . ")!";
    } elseif ($new_level === 'YELLOW') {
        $alert_message = "Cảnh báo VÀNG: Danh mục \"{$budget['category_name']}\" (T$month/$year) đã chi " . format_vnd($spent) . " (đạt {$eval['percentage']}%, còn lại " . format_vnd($remaining) . ")!";
    }

    if ($sync_alert) {
        $old_level = $budget['last_alert_level'] ?? 'NONE';
        $old_rank = budget_alert_rank($old_level);
        $new_rank = budget_alert_rank($new_level);

        if ($new_rank !== $old_rank) {
            if ($new_rank > $old_rank && $new_level !== 'NONE') {
                $title = $new_level === 'RED' ? 'Cảnh báo ngân sách đỏ!' : 'Cảnh báo ngân sách vàng';
                $target_url = "budgets.php?month=$month&year=$year";
                $ins = $con->prepare("INSERT INTO notifications (user_id, title, message, type, target_url, is_read) VALUES (?, ?, ?, 'BUDGET_ALERT', ?, 0)");
                $ins->bind_param("isss", $user_id, $title, $alert_message, $target_url);
                $ins->execute();
            }
            $upd = $con->prepare("UPDATE budgets SET last_alert_level = ?, alert_updated_at = NOW() WHERE budget_id = ?");
            $upd->bind_param("si", $new_level, $budget['budget_id']);
            $upd->execute();
        }
    }

    return [
        'budget_id'      => (int)$budget['budget_id'],
        'category_id'    => $category_id,
        'category_name'  => $budget['category_name'],
        'category_icon'  => $budget['category_icon'],
        'category_color' => $budget['category_color'],
        'budget_month'   => $month,
        'budget_year'    => $year,
        'limit'          => $limit,
        'amount'         => $limit,
        'spent'          => $spent,
        'remaining'      => $remaining,
        'percentage'     => $eval['percentage'],
        'percentage_int' => $eval['percentage_int'],
        'status'         => $eval['status'],
        'alert_level'    => $new_level,
        'message'        => $alert_message,
    ];
}

/**
 * Alias tương thích ngược cho code/test cũ, đồng bộ ngưỡng thông báo theo trạng thái
 */
function check_budget_threshold($user_id, $category_id, $month = null, $year = null, bool $sync_alert = true) {
    return get_budget_status((int)$user_id, (int)$category_id, $month ? (int)$month : null, $year ? (int)$year : null, $sync_alert);
}

/**
 * Lấy toàn bộ thẻ ngân sách của 1 tháng (dùng chung cho Dashboard index.php và budgets.php)
 */
function get_user_budgets_for_month(int $user_id, int $month, int $year): array {
    global $con;

    $stmt = $con->prepare("
        SELECT b.budget_id, b.category_id
        FROM budgets b
        WHERE b.user_id = ? AND b.budget_month = ? AND b.budget_year = ?
        ORDER BY b.amount DESC
    ");
    $stmt->bind_param("iii", $user_id, $month, $year);
    $stmt->execute();
    $res = $stmt->get_result();

    $cards = [];
    $total_budget = 0;
    $total_spent = 0;
    $alert_count = 0;

    while ($row = $res->fetch_assoc()) {
        $b = get_budget_status($user_id, (int)$row['category_id'], $month, $year, false);
        if (!$b) continue;

        $total_budget += $b['limit'];
        $total_spent += $b['spent'];
        if ($b['alert_level'] !== 'NONE') {
            $alert_count++;
        }
        $cards[] = $b;
    }

    return [
        'cards'           => $cards,
        'total_budget'    => $total_budget,
        'total_spent'     => $total_spent,
        'total_remaining' => $total_budget - $total_spent,
        'alert_count'     => $alert_count,
    ];
}

/**
 * Tính lại & đồng bộ cảnh báo ngân sách cho tập danh sách các (category_id, month, year) bị ảnh hưởng
 */
function sync_budgets_after_tx_change(int $user_id, array $affected_keys): ?array {
    $seen = [];
    $latest_alert = null;
    foreach ($affected_keys as $k) {
        $cid = (int)($k['category_id'] ?? 0);
        $m   = (int)($k['month'] ?? 0);
        $y   = (int)($k['year'] ?? 0);
        if ($cid <= 0 || $m <= 0 || $y <= 0) continue;
        $sig = "$cid-$m-$y";
        if (isset($seen[$sig])) continue;
        $seen[$sig] = true;

        $res = get_budget_status($user_id, $cid, $m, $y, true);
        if ($res && $res['alert_level'] !== 'NONE') {
            $latest_alert = $res;
        }
    }
    return $latest_alert;
}
?>
