<?php
// transactions.php - Quản lý Giao dịch Thu / Chi, Chuyển ví, Lọc đa tiêu chí & Phân trang
require_once __DIR__ . '/users/check_user_status.php';

$user_id = (int)$_SESSION['user_id'];
$user_data = get_current_user_data();

// Giữ lại query filter khi redirect sau POST
$redirect_qs = trim($_POST['return_query'] ?? '');
$redirect_url = 'transactions.php' . ($redirect_qs !== '' ? '?' . ltrim($redirect_qs, '?') : '');

// XỬ LÝ POST: THÊM / SỬA / XÓA GIAO DỊCH (100% Prepared Statements, Transaction + FOR UPDATE, CSRF, int VND)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token()) {
        $_SESSION['flash_error'] = 'Phiên biểu mẫu hết hạn hoặc CSRF token không hợp lệ!';
        header("Location: $redirect_url");
        exit();
    }

    $action = $_POST['action'];

    // 1. Thêm giao dịch mới (INCOME hoặc EXPENSE)
    if ($action === 'add_transaction') {
        $type = ($_POST['transaction_type'] ?? '') === 'INCOME' ? 'INCOME' : 'EXPENSE';
        $amount = parse_vnd_int($_POST['amount'] ?? 0);
        $wallet_id = (int)($_POST['wallet_id'] ?? 0);
        $category_id = (int)($_POST['category_id'] ?? 0);
        $date_raw = trim($_POST['transaction_date'] ?? '');
        $date = $date_raw !== '' ? date('Y-m-d H:i:s', strtotime($date_raw)) : date('Y-m-d H:i:s');
        $note = trim($_POST['note'] ?? '');

        if ($amount <= 0) {
            $_SESSION['flash_error'] = 'Số tiền giao dịch phải lớn hơn 0 ₫!';
        } else {
            $con->begin_transaction();
            try {
                // Khóa ví thuộc user
                $w_stmt = $con->prepare("SELECT * FROM wallets WHERE wallet_id = ? AND user_id = ? FOR UPDATE");
                $w_stmt->bind_param("ii", $wallet_id, $user_id);
                $w_stmt->execute();
                $wallet = $w_stmt->get_result()->fetch_assoc();
                if (!$wallet) {
                    throw new RuntimeException('Ví tiền không hợp lệ hoặc không thuộc quyền sở hữu của bạn!');
                }

                // Kiểm tra danh mục hợp lệ & đúng loại
                $c_stmt = $con->prepare("SELECT category_id, category_type FROM categories WHERE category_id = ? AND (user_id IS NULL OR user_id = ?)");
                $c_stmt->bind_param("ii", $category_id, $user_id);
                $c_stmt->execute();
                $cat = $c_stmt->get_result()->fetch_assoc();
                if (!$cat) {
                    throw new InvalidArgumentException('Danh mục không tồn tại!');
                }
                if ($cat['category_type'] !== $type) {
                    throw new InvalidArgumentException('Danh mục không khớp loại giao dịch (Khoản Chi phải chọn danh mục Chi, Khoản Thu chọn danh mục Thu)!');
                }

                // Chặn chi vượt số dư ví
                if ($type === 'EXPENSE' && (int)$wallet['balance'] < $amount) {
                    throw new InvalidArgumentException('Số dư ví [' . $wallet['wallet_name'] . '] không đủ (' . format_vnd($wallet['balance']) . ') cho khoản chi ' . format_vnd($amount) . '!');
                }

                // Thêm giao dịch
                $stmt = $con->prepare("INSERT INTO transactions (user_id, wallet_id, category_id, amount, transaction_type, transaction_date, note) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iiiisss", $user_id, $wallet_id, $category_id, $amount, $type, $date, $note);
                $stmt->execute();

                // Cập nhật số dư ví
                $delta = ($type === 'EXPENSE') ? -$amount : $amount;
                $upd_w = $con->prepare("UPDATE wallets SET balance = balance + ? WHERE wallet_id = ? AND user_id = ?");
                $upd_w->bind_param("iii", $delta, $wallet_id, $user_id);
                $upd_w->execute();

                $con->commit();
                $_SESSION['flash_success'] = 'Ghi nhận giao dịch thành công!';

                // Đồng bộ cảnh báo ngân sách
                if ($type === 'EXPENSE') {
                    $alert = sync_budgets_after_tx_change($user_id, [[
                        'category_id' => $category_id,
                        'month'       => (int)date('m', strtotime($date)),
                        'year'        => (int)date('Y', strtotime($date)),
                    ]]);
                    if ($alert && $alert['alert_level'] === 'RED') {
                        $_SESSION['flash_error'] = $alert['message'];
                    } elseif ($alert && $alert['alert_level'] === 'YELLOW') {
                        $_SESSION['flash_warning'] = $alert['message'];
                    }
                }
            } catch (Throwable $e) {
                $con->rollback();
                $_SESSION['flash_error'] = 'Lỗi lưu giao dịch: ' . $e->getMessage();
            }
        }
        header("Location: $redirect_url");
        exit();
    }

    // 2. Sửa giao dịch (bao gồm cả sửa giao dịch thường và sửa chuyển ví đồng bộ 2 ví)
    if ($action === 'edit_transaction') {
        $tx_id = (int)($_POST['transaction_id'] ?? 0);
        $amount = parse_vnd_int($_POST['amount'] ?? 0);
        $date_raw = trim($_POST['transaction_date'] ?? '');
        $date = $date_raw !== '' ? date('Y-m-d H:i:s', strtotime($date_raw)) : date('Y-m-d H:i:s');
        $note = trim($_POST['note'] ?? '');

        if ($amount <= 0) {
            $_SESSION['flash_error'] = 'Số tiền phải lớn hơn 0 ₫!';
            header("Location: $redirect_url");
            exit();
        }

        $con->begin_transaction();
        try {
            $t_stmt = $con->prepare("SELECT * FROM transactions WHERE transaction_id = ? AND user_id = ? FOR UPDATE");
            $t_stmt->bind_param("ii", $tx_id, $user_id);
            $t_stmt->execute();
            $old_tx = $t_stmt->get_result()->fetch_assoc();
            if (!$old_tx) {
                throw new RuntimeException('Không tìm thấy giao dịch hoặc bạn không có quyền sửa!');
            }

            if ($old_tx['transaction_type'] === 'SETTLEMENT' || !empty($old_tx['group_expense_id'])) {
                throw new InvalidArgumentException('Giao dịch được liên kết từ Nhóm chi tiêu — vui lòng chỉnh sửa trực tiếp trong trang Chi tiết nhóm!');
            }

            // Nếu là Chuyển ví (TRANSFER) -> sửa số tiền/ngày/ghi chú đồng bộ cho CẢ 2 VẾ và kiểm tra số dư ví nguồn!
            if ($old_tx['transaction_type'] === 'TRANSFER' && !empty($old_tx['transfer_group_id'])) {
                $tg_id = $old_tx['transfer_group_id'];
                $pair_stmt = $con->prepare("SELECT * FROM transactions WHERE transfer_group_id = ? AND user_id = ? FOR UPDATE");
                $pair_stmt->bind_param("si", $tg_id, $user_id);
                $pair_stmt->execute();
                $pair = $pair_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                if (count($pair) !== 2) {
                    throw new RuntimeException('Dữ liệu cặp chuyển ví không đầy đủ!');
                }

                $out_tx = null;
                $in_tx = null;
                foreach ($pair as $p) {
                    if ($p['transfer_direction'] === 'OUT') $out_tx = $p;
                    else $in_tx = $p;
                }
                if (!$out_tx || !$in_tx) {
                    throw new RuntimeException('Không xác định được chiều chuyển ví!');
                }

                $w_ids = [(int)$out_tx['wallet_id'], (int)$in_tx['wallet_id']];
                sort($w_ids, SORT_NUMERIC);
                $wl_stmt = $con->prepare("SELECT * FROM wallets WHERE wallet_id IN (?, ?) AND user_id = ? FOR UPDATE");
                $wl_stmt->bind_param("iii", $w_ids[0], $w_ids[1], $user_id);
                $wl_stmt->execute();
                $wl_res = $wl_stmt->get_result();
                $w_map = [];
                while ($wr = $wl_res->fetch_assoc()) $w_map[(int)$wr['wallet_id']] = $wr;

                $old_amt = (int)$out_tx['amount'];
                $from_wid = (int)$out_tx['wallet_id'];
                $to_wid = (int)$in_tx['wallet_id'];

                // Số dư ví nguồn sau khi hoàn trả số tiền cũ
                $avail_from = (int)$w_map[$from_wid]['balance'] + $old_amt;
                $avail_to   = (int)$w_map[$to_wid]['balance'] - $old_amt;
                if ($avail_from < $amount) {
                    throw new InvalidArgumentException('Số dư ví nguồn không đủ sau khi điều chỉnh chuyển ví!');
                }
                if ($avail_to + $amount < 0) {
                    throw new InvalidArgumentException('Không thể điều chỉnh vì số dư ví nhận bị âm!');
                }

                $delta = $amount - $old_amt;
                $u1 = $con->prepare("UPDATE wallets SET balance = balance - ? WHERE wallet_id = ? AND user_id = ?");
                $u1->bind_param("iii", $delta, $from_wid, $user_id);
                $u1->execute();

                $u2 = $con->prepare("UPDATE wallets SET balance = balance + ? WHERE wallet_id = ? AND user_id = ?");
                $u2->bind_param("iii", $delta, $to_wid, $user_id);
                $u2->execute();

                $upd_pair = $con->prepare("UPDATE transactions SET amount = ?, transaction_date = ?, note = ? WHERE transfer_group_id = ? AND user_id = ?");
                $upd_pair->bind_param("isssi", $amount, $date, $note, $tg_id, $user_id);
                $upd_pair->execute();

                $con->commit();
                $_SESSION['flash_success'] = 'Đã cập nhật giao dịch chuyển ví đồng bộ trên cả 2 ví!';
                header("Location: $redirect_url");
                exit();
            }

            // Giao dịch INCOME / EXPENSE thông thường
            $type = ($_POST['transaction_type'] ?? '') === 'INCOME' ? 'INCOME' : 'EXPENSE';
            $wallet_id = (int)($_POST['wallet_id'] ?? 0);
            $category_id = (int)($_POST['category_id'] ?? 0);

            // Kiểm tra danh mục hợp lệ & khớp loại
            $c_stmt = $con->prepare("SELECT category_id, category_type FROM categories WHERE category_id = ? AND (user_id IS NULL OR user_id = ?)");
            $c_stmt->bind_param("ii", $category_id, $user_id);
            $c_stmt->execute();
            $cat = $c_stmt->get_result()->fetch_assoc();
            if (!$cat || $cat['category_type'] !== $type) {
                throw new InvalidArgumentException('Danh mục không tồn tại hoặc không khớp với loại giao dịch!');
            }

            $old_wid = (int)$old_tx['wallet_id'];
            $old_amt = (int)$old_tx['amount'];
            $old_type = $old_tx['transaction_type'];
            $old_cid = (int)$old_tx['category_id'];
            $old_m = (int)date('m', strtotime($old_tx['transaction_date']));
            $old_y = (int)date('Y', strtotime($old_tx['transaction_date']));

            // Khóa ví cũ và ví mới
            if ($old_wid === $wallet_id) {
                $wl_stmt = $con->prepare("SELECT * FROM wallets WHERE wallet_id = ? AND user_id = ? FOR UPDATE");
                $wl_stmt->bind_param("ii", $wallet_id, $user_id);
            } else {
                $w_ids = [$old_wid, $wallet_id];
                sort($w_ids, SORT_NUMERIC);
                $wl_stmt = $con->prepare("SELECT * FROM wallets WHERE wallet_id IN (?, ?) AND user_id = ? FOR UPDATE");
                $wl_stmt->bind_param("iii", $w_ids[0], $w_ids[1], $user_id);
            }
            $wl_stmt->execute();
            $wl_res = $wl_stmt->get_result();
            $w_map = [];
            while ($wr = $wl_res->fetch_assoc()) $w_map[(int)$wr['wallet_id']] = $wr;

            if (!isset($w_map[$old_wid]) || !isset($w_map[$wallet_id])) {
                throw new RuntimeException('Ví tiền không hợp lệ!');
            }

            // Tính toán số dư dự kiến sau khi hoàn tác cũ và áp dụng mới
            $sim_bal_old = (int)$w_map[$old_wid]['balance'] + ($old_type === 'EXPENSE' ? $old_amt : -$old_amt);
            if ($old_wid === $wallet_id) {
                $sim_bal_new = $sim_bal_old + ($type === 'EXPENSE' ? -$amount : $amount);
                if ($sim_bal_new < 0) {
                    throw new InvalidArgumentException('Số dư ví không đủ sau khi cập nhật giao dịch (sẽ bị âm ' . format_vnd($sim_bal_new) . ')!');
                }
            } else {
                if ($sim_bal_old < 0) {
                    throw new InvalidArgumentException('Không thể chuyển ví vì hoàn tác giao dịch sẽ làm ví cũ bị âm!');
                }
                $sim_bal_new = (int)$w_map[$wallet_id]['balance'] + ($type === 'EXPENSE' ? -$amount : $amount);
                if ($sim_bal_new < 0) {
                    throw new InvalidArgumentException('Số dư ví mới không đủ để trừ khoản chi ' . format_vnd($amount) . '!');
                }
            }

            // 1. Hoàn tác ảnh hưởng cũ
            $rev_delta = ($old_type === 'EXPENSE') ? $old_amt : -$old_amt;
            $u_old = $con->prepare("UPDATE wallets SET balance = balance + ? WHERE wallet_id = ? AND user_id = ?");
            $u_old->bind_param("iii", $rev_delta, $old_wid, $user_id);
            $u_old->execute();

            // 2. Áp dụng ảnh hưởng mới
            $new_delta = ($type === 'EXPENSE') ? -$amount : $amount;
            $u_new = $con->prepare("UPDATE wallets SET balance = balance + ? WHERE wallet_id = ? AND user_id = ?");
            $u_new->bind_param("iii", $new_delta, $wallet_id, $user_id);
            $u_new->execute();

            // 3. Cập nhật bản ghi giao dịch
            $up = $con->prepare("UPDATE transactions SET wallet_id = ?, category_id = ?, amount = ?, transaction_type = ?, transaction_date = ?, note = ? WHERE transaction_id = ? AND user_id = ?");
            $up->bind_param("iiisssii", $wallet_id, $category_id, $amount, $type, $date, $note, $tx_id, $user_id);
            $up->execute();

            $con->commit();
            $_SESSION['flash_success'] = 'Cập nhật giao dịch thành công!';

            // 4. Tính lại ngân sách cho CẢ tháng/danh mục cũ VÀ tháng/danh mục mới
            $affected = [];
            if ($old_type === 'EXPENSE') {
                $affected[] = ['category_id' => $old_cid, 'month' => $old_m, 'year' => $old_y];
            }
            if ($type === 'EXPENSE') {
                $affected[] = [
                    'category_id' => $category_id,
                    'month'       => (int)date('m', strtotime($date)),
                    'year'        => (int)date('Y', strtotime($date)),
                ];
            }
            $alert = sync_budgets_after_tx_change($user_id, $affected);
            if ($alert && $alert['alert_level'] === 'RED') {
                $_SESSION['flash_error'] = $alert['message'];
            } elseif ($alert && $alert['alert_level'] === 'YELLOW') {
                $_SESSION['flash_warning'] = $alert['message'];
            }
        } catch (Throwable $e) {
            $con->rollback();
            $_SESSION['flash_error'] = 'Lỗi cập nhật: ' . $e->getMessage();
        }
        header("Location: $redirect_url");
        exit();
    }

    // 3. Xóa giao dịch (hỗ trợ cả hoàn tác đồng bộ 2 ví khi xóa TRANSFER + tính lại ngân sách)
    if ($action === 'delete_transaction') {
        $tx_id = (int)($_POST['transaction_id'] ?? 0);

        $con->begin_transaction();
        try {
            $t_stmt = $con->prepare("SELECT * FROM transactions WHERE transaction_id = ? AND user_id = ? FOR UPDATE");
            $t_stmt->bind_param("ii", $tx_id, $user_id);
            $t_stmt->execute();
            $old_tx = $t_stmt->get_result()->fetch_assoc();
            if (!$old_tx) {
                throw new RuntimeException('Giao dịch không tồn tại!');
            }

            if ($old_tx['transaction_type'] === 'SETTLEMENT' || !empty($old_tx['group_expense_id'])) {
                throw new InvalidArgumentException('Giao dịch được liên kết từ Nhóm chi tiêu — vui lòng xóa từ trang Chi tiết nhóm để giữ đồng bộ!');
            }

            if ($old_tx['transaction_type'] === 'TRANSFER' && !empty($old_tx['transfer_group_id'])) {
                $tg_id = $old_tx['transfer_group_id'];
                $pair_stmt = $con->prepare("SELECT * FROM transactions WHERE transfer_group_id = ? AND user_id = ? FOR UPDATE");
                $pair_stmt->bind_param("si", $tg_id, $user_id);
                $pair_stmt->execute();
                $pair = $pair_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

                foreach ($pair as $p) {
                    $p_wid = (int)$p['wallet_id'];
                    $p_amt = (int)$p['amount'];
                    $rev = ($p['transfer_direction'] === 'OUT') ? $p_amt : -$p_amt;

                    $w_lock = $con->prepare("SELECT balance FROM wallets WHERE wallet_id = ? AND user_id = ? FOR UPDATE");
                    $w_lock->bind_param("ii", $p_wid, $user_id);
                    $w_lock->execute();
                    $w_cur = (int)$w_lock->get_result()->fetch_assoc()['balance'];
                    if ($w_cur + $rev < 0) {
                        throw new InvalidArgumentException('Không thể hoàn tác chuyển ví vì số dư ví nhận hiện tại không đủ!');
                    }

                    $u_w = $con->prepare("UPDATE wallets SET balance = balance + ? WHERE wallet_id = ? AND user_id = ?");
                    $u_w->bind_param("iii", $rev, $p_wid, $user_id);
                    $u_w->execute();
                }

                $del_pair = $con->prepare("DELETE FROM transactions WHERE transfer_group_id = ? AND user_id = ?");
                $del_pair->bind_param("si", $tg_id, $user_id);
                $del_pair->execute();

                $con->commit();
                $_SESSION['flash_success'] = 'Đã xóa giao dịch chuyển ví và hoàn tác số dư cả 2 ví!';
                header("Location: $redirect_url");
                exit();
            }

            $old_wid = (int)$old_tx['wallet_id'];
            $old_amt = (int)$old_tx['amount'];
            $old_type = $old_tx['transaction_type'];
            $old_cid = (int)$old_tx['category_id'];
            $old_m = (int)date('m', strtotime($old_tx['transaction_date']));
            $old_y = (int)date('Y', strtotime($old_tx['transaction_date']));

            $w_lock = $con->prepare("SELECT balance FROM wallets WHERE wallet_id = ? AND user_id = ? FOR UPDATE");
            $w_lock->bind_param("ii", $old_wid, $user_id);
            $w_lock->execute();
            $w_cur = (int)$w_lock->get_result()->fetch_assoc()['balance'];

            $rev = ($old_type === 'EXPENSE') ? $old_amt : -$old_amt;
            if ($w_cur + $rev < 0) {
                throw new InvalidArgumentException('Không thể xóa khoản thu này vì sẽ làm số dư ví bị âm!');
            }

            $u_w = $con->prepare("UPDATE wallets SET balance = balance + ? WHERE wallet_id = ? AND user_id = ?");
            $u_w->bind_param("iii", $rev, $old_wid, $user_id);
            $u_w->execute();

            $del = $con->prepare("DELETE FROM transactions WHERE transaction_id = ? AND user_id = ?");
            $del->bind_param("ii", $tx_id, $user_id);
            $del->execute();

            $con->commit();
            $_SESSION['flash_success'] = 'Đã xóa giao dịch và hoàn trả số dư ví!';

            if ($old_type === 'EXPENSE') {
                sync_budgets_after_tx_change($user_id, [[
                    'category_id' => $old_cid,
                    'month'       => $old_m,
                    'year'        => $old_y,
                ]]);
            }
        } catch (Throwable $e) {
            $con->rollback();
            $_SESSION['flash_error'] = 'Lỗi xóa giao dịch: ' . $e->getMessage();
        }
        header("Location: $redirect_url");
        exit();
    }
}

// BỘ LỌC ĐA TIÊU CHÍ & PHÂN TRANG (Một nguồn sự thật từ get_transactions_filtered)
$filter_type = isset($_GET['type']) && in_array($_GET['type'], ['INCOME', 'EXPENSE', 'TRANSFER'], true) ? $_GET['type'] : 'ALL';
$filter_wallet = isset($_GET['wallet_id']) && $_GET['wallet_id'] !== '' && $_GET['wallet_id'] !== 'ALL' && is_numeric($_GET['wallet_id']) ? (int)$_GET['wallet_id'] : 'ALL';
$filter_category = isset($_GET['category_id']) && $_GET['category_id'] !== '' && $_GET['category_id'] !== 'ALL' && is_numeric($_GET['category_id']) ? (int)$_GET['category_id'] : 'ALL';
$filter_from_date = isset($_GET['from_date']) ? trim($_GET['from_date']) : date('Y-m-01');
$filter_to_date = isset($_GET['to_date']) ? trim($_GET['to_date']) : date('Y-m-t');
$filter_search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 15;
$offset = ($page - 1) * $per_page;

$filters = [
    'type'        => $filter_type,
    'wallet_id'   => $filter_wallet,
    'category_id' => $filter_category,
    'from_date'   => $filter_from_date,
    'to_date'     => $filter_to_date,
    'search'      => $filter_search,
];

$tx_result = get_transactions_filtered($user_id, $filters, $per_page, $offset);
$tx_rows = $tx_result['rows'];
$total_records = $tx_result['total_count'];
$total_pages = max(1, (int)ceil($total_records / $per_page));
$filter_sum_income = $tx_result['sum_income'];
$filter_sum_expense = $tx_result['sum_expense'];
$filter_net = $tx_result['net'];

// Chuỗi query để giữ nguyên bộ lọc khi chuyển trang hoặc redirect POST
$filter_qs_params = [
    'from_date'   => $filter_from_date,
    'to_date'     => $filter_to_date,
    'type'        => $filter_type,
    'wallet_id'   => $filter_wallet,
    'category_id' => $filter_category,
    'search'      => $filter_search,
];
$current_query_string = http_build_query(array_merge($filter_qs_params, ['page' => $page]));

// Lấy danh sách Ví & Danh mục
$w_stmt = $con->prepare("SELECT * FROM wallets WHERE user_id = ? ORDER BY is_default DESC, wallet_name ASC");
$w_stmt->bind_param("i", $user_id);
$w_stmt->execute();
$all_wallets = $w_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$c_stmt = $con->prepare("SELECT * FROM categories WHERE user_id IS NULL OR user_id = ? ORDER BY category_type ASC, category_name ASC");
$c_stmt->bind_param("i", $user_id);
$c_stmt->execute();
$all_categories = $c_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = 'Quản lý giao dịch thu chi';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="main-content py-4">
    <div class="container-fluid px-lg-4">

        <!-- Breadcrumb & Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="index.php">Tổng quan</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Giao dịch</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Quản Lý Giao Dịch Thu & Chi</h3>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="export_excel.php?<?= htmlspecialchars(http_build_query($filter_qs_params)) ?>" class="btn btn-outline-success fw-semibold shadow-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Xuất Excel theo lọc
                </a>
                <button type="button" class="btn btn-warning fw-semibold text-dark shadow-sm px-3" data-bs-toggle="modal" data-bs-target="#addTransactionModal">
                    <i class="bi bi-plus-circle-fill me-1"></i> Ghi Giao Dịch Mới
                </button>
            </div>
        </div>

        <?php require_once __DIR__ . '/includes/alerts.php'; ?>

        <!-- 3 Thẻ Tổng Hợp Bộ Lọc (Tính trên TOÀN BỘ kết quả lọc, loại trừ Chuyển ví) -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card card-custom p-3 border-start border-4 border-success">
                    <span class="text-muted small fw-semibold">TỔNG THU THEO BỘ LỌC</span>
                    <div class="fs-4 fw-bold text-success mt-1">+<?= format_vnd($filter_sum_income) ?></div>
                    <div class="small text-muted" style="font-size: 0.72rem;">Loại trừ giao dịch chuyển ví &amp; quyết toán</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-custom p-3 border-start border-4 border-danger">
                    <span class="text-muted small fw-semibold">TỔNG CHI THEO BỘ LỌC</span>
                    <div class="fs-4 fw-bold text-danger mt-1">-<?= format_vnd($filter_sum_expense) ?></div>
                    <div class="small text-muted" style="font-size: 0.72rem;">Loại trừ giao dịch chuyển ví &amp; quyết toán</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-custom p-3 border-start border-4 border-primary">
                    <span class="text-muted small fw-semibold">CHÊNH LỆCH RÒNG</span>
                    <div class="fs-4 fw-bold <?= $filter_net >= 0 ? 'text-primary' : 'text-danger' ?> mt-1">
                        <?= ($filter_net >= 0 ? '+' : '') . format_vnd($filter_net) ?>
                    </div>
                    <div class="small text-muted" style="font-size: 0.72rem;">Trên toàn bộ <?= $total_records ?> bản ghi khớp bộ lọc</div>
                </div>
            </div>
        </div>

        <!-- Khung Bộ Lọc Đa Tiêu Chí -->
        <div class="card card-custom p-4 mb-4">
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-funnel text-primary me-2"></i>Bộ Lọc Tìm Kiếm Giao Dịch</h6>
            <form action="transactions.php" method="GET" class="row g-3">
                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted">Từ ngày</label>
                    <input type="date" class="form-control form-control-sm" name="from_date" value="<?= htmlspecialchars($filter_from_date) ?>">
                </div>
                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted">Đến ngày</label>
                    <input type="date" class="form-control form-control-sm" name="to_date" value="<?= htmlspecialchars($filter_to_date) ?>">
                </div>
                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted">Loại</label>
                    <select class="form-select form-select-sm" name="type">
                        <option value="ALL" <?= $filter_type === 'ALL' ? 'selected' : '' ?>>Tất cả</option>
                        <option value="INCOME" <?= $filter_type === 'INCOME' ? 'selected' : '' ?>>Khoản Thu (+)</option>
                        <option value="EXPENSE" <?= $filter_type === 'EXPENSE' ? 'selected' : '' ?>>Khoản Chi (-)</option>
                        <option value="TRANSFER" <?= $filter_type === 'TRANSFER' ? 'selected' : '' ?>>Chuyển ví</option>
                    </select>
                </div>
                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted">Ví tiền</label>
                    <select class="form-select form-select-sm" name="wallet_id">
                        <option value="ALL" <?= $filter_wallet === 'ALL' ? 'selected' : '' ?>>Tất cả ví</option>
                        <?php foreach ($all_wallets as $w): ?>
                            <option value="<?= $w['wallet_id'] ?>" <?= ($filter_wallet !== 'ALL' && (int)$filter_wallet === (int)$w['wallet_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($w['wallet_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted">Danh mục</label>
                    <select class="form-select form-select-sm" name="category_id">
                        <option value="ALL" <?= $filter_category === 'ALL' ? 'selected' : '' ?>>Tất cả danh mục</option>
                        <?php foreach ($all_categories as $c): ?>
                            <option value="<?= $c['category_id'] ?>" <?= ($filter_category !== 'ALL' && (int)$filter_category === (int)$c['category_id']) ? 'selected' : '' ?>>
                                <?= $c['category_type'] === 'INCOME' ? '[Thu]' : '[Chi]' ?> <?= htmlspecialchars($c['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted">Từ khóa</label>
                    <input type="text" class="form-control form-control-sm" name="search" placeholder="Ghi chú, tên..." value="<?= htmlspecialchars($filter_search) ?>">
                </div>
                <div class="col-12 d-flex justify-content-end gap-2">
                    <a href="transactions.php" class="btn btn-outline-secondary btn-sm">Đặt lại</a>
                    <button type="submit" class="btn btn-primary btn-sm px-4"><i class="bi bi-search me-1"></i> Áp Dụng Lọc</button>
                </div>
            </form>
        </div>

        <!-- Bảng Danh Sách Giao Dịch -->
        <div class="card card-custom shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-list-task me-2 text-primary"></i>Danh Sách Giao Dịch (<?= $total_records ?> bản ghi &bull; Trang <?= $page ?>/<?= $total_pages ?>)</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th class="ps-3">Thời gian</th>
                            <th>Danh mục / Loại</th>
                            <th>Ví nguồn</th>
                            <th>Ghi chú</th>
                            <th class="text-end">Số tiền (₫)</th>
                            <th class="text-end pe-3">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tx_rows)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                    Không tìm thấy giao dịch nào phù hợp với bộ lọc hiện tại.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tx_rows as $t): ?>
                                <?php
                                    $tx_type = $t['transaction_type'];
                                    $is_transfer = ($tx_type === 'TRANSFER');
                                    $is_settle = ($tx_type === 'SETTLEMENT');
                                    $is_positive = ($tx_type === 'INCOME') || (($is_transfer || $is_settle) && $t['transfer_direction'] === 'IN');
                                ?>
                                <tr>
                                    <td class="ps-3 small text-muted">
                                        <div class="fw-semibold text-dark"><?= date('d/m/Y', strtotime($t['transaction_date'])) ?></div>
                                        <div style="font-size: 0.75rem;"><?= date('H:i', strtotime($t['transaction_date'])) ?></div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($is_transfer): ?>
                                                <span class="badge rounded-circle p-2 bg-info-subtle text-info">
                                                    <i class="bi bi-arrow-left-right"></i>
                                                </span>
                                                <div>
                                                    <span class="badge bg-info text-dark">Chuyển ví</span>
                                                    <div class="small text-muted" style="font-size: 0.72rem;">
                                                        <?= $t['transfer_direction'] === 'OUT' ? 'Chuyển đi' : 'Nhận vào' ?>
                                                    </div>
                                                </div>
                                            <?php elseif ($is_settle): ?>
                                                <span class="badge rounded-circle p-2 bg-secondary-subtle text-secondary">
                                                    <i class="bi bi-people-fill"></i>
                                                </span>
                                                <span class="badge bg-secondary">Quyết toán nhóm</span>
                                            <?php else: ?>
                                                <span class="badge rounded-circle p-2" style="background-color: <?= $t['category_color'] ?: '#3b82f6' ?>20; color: <?= $t['category_color'] ?: '#3b82f6' ?>;">
                                                    <i class="bi <?= $t['category_icon'] ?: 'bi-tag' ?>"></i>
                                                </span>
                                                <span class="fw-semibold text-dark"><?= htmlspecialchars($t['category_name']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($t['wallet_name']) ?></span>
                                        <?php if (!empty($t['related_wallet_name'])): ?>
                                            <div class="small text-muted" style="font-size: 0.72rem;">
                                                <?= $t['transfer_direction'] === 'OUT' ? '&rarr; ' : '&larr; ' ?><?= htmlspecialchars($t['related_wallet_name']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="text-secondary small"><?= htmlspecialchars($t['note'] ?: '-') ?></span>
                                        <?php if (!empty($t['group_expense_id'])): ?>
                                            <span class="badge bg-warning-subtle text-dark border ms-1" style="font-size: 0.68rem;">Từ nhóm</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end fw-bold fs-6 <?= ($is_transfer || $is_settle) ? 'text-primary' : ($is_positive ? 'text-success' : 'text-danger') ?>">
                                        <?= ($is_positive ? '+' : '-') . format_vnd($t['amount']) ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <?php if (!$is_settle && empty($t['group_expense_id'])): ?>
                                            <button class="btn btn-outline-secondary btn-sm" onclick='openEditTxModal(<?= htmlspecialchars(json_encode($t), ENT_QUOTES, "UTF-8") ?>)' title="Sửa giao dịch">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form action="transactions.php" method="POST" class="d-inline" onsubmit="return confirm('<?= $is_transfer ? 'Xóa giao dịch chuyển ví sẽ hoàn tác số dư CẢ HAI ví. Tiếp tục?' : 'Bạn có chắc chắn muốn xóa giao dịch này không?' ?>');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_transaction">
                                                <input type="hidden" name="transaction_id" value="<?= $t['transaction_id'] ?>">
                                                <input type="hidden" name="return_query" value="<?= htmlspecialchars($current_query_string) ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Xóa">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="small text-muted fst-italic">Đồng bộ nhóm</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Phân trang giữ nguyên toàn bộ tham số bộ lọc -->
            <?php if ($total_pages > 1): ?>
                <div class="card-footer bg-white py-3 d-flex justify-content-between align-items-center">
                    <span class="small text-muted">Hiển thị <?= count($tx_rows) ?> / <?= $total_records ?> bản ghi</span>
                    <nav aria-label="Phân trang giao dịch">
                        <ul class="pagination pagination-sm mb-0">
                            <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                                <?php $page_url = 'transactions.php?' . http_build_query(array_merge($filter_qs_params, ['page' => $p])); ?>
                                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= htmlspecialchars($page_url) ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- MODAL THÊM GIAO DỊCH MỚI -->
<div class="modal fade" id="addTransactionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle-fill me-2"></i>Ghi Giao Dịch Mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="transactions.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_transaction">
                <input type="hidden" name="return_query" value="<?= htmlspecialchars($current_query_string) ?>">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Loại Giao Dịch <span class="text-danger">*</span></label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="transaction_type" id="typeExpense" value="EXPENSE" checked onchange="toggleCategories('categorySelect', 'EXPENSE')">
                            <label class="btn btn-outline-danger fw-semibold" for="typeExpense"><i class="bi bi-arrow-up-right me-1"></i> Khoản Chi (-)</label>

                            <input type="radio" class="btn-check" name="transaction_type" id="typeIncome" value="INCOME" onchange="toggleCategories('categorySelect', 'INCOME')">
                            <label class="btn btn-outline-success fw-semibold" for="typeIncome"><i class="bi bi-arrow-down-left me-1"></i> Khoản Thu (+)</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số Tiền (₫) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control form-control-lg fw-bold text-dark" name="amount" min="1000" step="1000" required placeholder="0">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Ví Tiền <span class="text-danger">*</span></label>
                            <select class="form-select" name="wallet_id" required>
                                <?php foreach ($all_wallets as $w): ?>
                                    <option value="<?= $w['wallet_id'] ?>" <?= $w['is_default'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($w['wallet_name']) ?> (<?= format_vnd($w['balance']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Danh Mục <span class="text-danger">*</span></label>
                            <select class="form-select" name="category_id" id="categorySelect" required>
                                <?php foreach ($all_categories as $c): ?>
                                    <option value="<?= $c['category_id'] ?>" data-type="<?= $c['category_type'] ?>">
                                        <?= htmlspecialchars($c['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Thời Gian Giao Dịch</label>
                        <input type="datetime-local" class="form-control" name="transaction_date" value="<?= date('Y-m-d\TH:i') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ghi Chú</label>
                        <input type="text" class="form-control" name="note" placeholder="vd: Ăn trưa phở cuốn, đổ xăng...">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-warning fw-semibold text-dark">Lưu Giao Dịch</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL SỬA GIAO DỊCH -->
<div class="modal fade" id="editTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Sửa Giao Dịch</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="transactions.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_transaction">
                <input type="hidden" name="transaction_id" id="editTxId">
                <input type="hidden" name="return_query" value="<?= htmlspecialchars($current_query_string) ?>">
                <div class="modal-body p-4">
                    <div id="editTransferNotice" class="alert alert-info small py-2 d-none">
                        <i class="bi bi-arrow-left-right me-1"></i> Đang sửa giao dịch <strong>Chuyển ví</strong>: thay đổi số tiền/ngày sẽ đồng bộ cả 2 ví.
                    </div>
                    <div id="editNormalFields">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Loại Giao Dịch</label>
                            <select class="form-select" name="transaction_type" id="editTxType" onchange="toggleCategories('editTxCategory', this.value)">
                                <option value="EXPENSE">Khoản Chi (-)</option>
                                <option value="INCOME">Khoản Thu (+)</option>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Ví Tiền</label>
                                <select class="form-select" name="wallet_id" id="editTxWallet">
                                    <?php foreach ($all_wallets as $w): ?>
                                        <option value="<?= $w['wallet_id'] ?>"><?= htmlspecialchars($w['wallet_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Danh Mục</label>
                                <select class="form-select" name="category_id" id="editTxCategory">
                                    <?php foreach ($all_categories as $c): ?>
                                        <option value="<?= $c['category_id'] ?>" data-type="<?= $c['category_type'] ?>"><?= htmlspecialchars($c['category_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số Tiền (₫)</label>
                        <input type="number" class="form-control form-control-lg fw-bold" name="amount" id="editTxAmount" min="1000" step="1000" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Thời Gian</label>
                        <input type="datetime-local" class="form-control" name="transaction_date" id="editTxDate">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ghi Chú</label>
                        <input type="text" class="form-control" name="note" id="editTxNote">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu Thay Đổi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleCategories(selectId, type, keepCurrent = false) {
    const select = document.getElementById(selectId);
    if (!select) return;
    let firstMatch = null;
    let currentStillValid = false;
    for (let opt of select.options) {
        if (opt.getAttribute('data-type') === type) {
            opt.style.display = '';
            opt.disabled = false;
            if (!firstMatch) firstMatch = opt;
            if (keepCurrent && opt.value === select.value) currentStillValid = true;
        } else {
            opt.style.display = 'none';
            opt.disabled = true;
        }
    }
    if (!currentStillValid && firstMatch) {
        select.value = firstMatch.value;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    toggleCategories('categorySelect', 'EXPENSE');
});

function openEditTxModal(tx) {
    document.getElementById('editTxId').value = tx.transaction_id;
    document.getElementById('editTxAmount').value = tx.amount;
    document.getElementById('editTxDate').value = tx.transaction_date.replace(' ', 'T').substring(0, 16);
    document.getElementById('editTxNote').value = tx.note || '';

    const isTransfer = (tx.transaction_type === 'TRANSFER');
    document.getElementById('editTransferNotice').classList.toggle('d-none', !isTransfer);
    document.getElementById('editNormalFields').classList.toggle('d-none', isTransfer);

    if (!isTransfer) {
        document.getElementById('editTxType').value = tx.transaction_type;
        document.getElementById('editTxWallet').value = tx.wallet_id;
        toggleCategories('editTxCategory', tx.transaction_type, false);
        document.getElementById('editTxCategory').value = tx.category_id;
    }
    new bootstrap.Modal(document.getElementById('editTxModal')).show();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
