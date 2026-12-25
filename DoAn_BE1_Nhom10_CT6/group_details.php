<?php
// group_details.php - Chi tiết Nhóm (Splitwise chuẩn: 3 chế độ chia + Preview JS/PHP + Greedy + Quyết toán 2 bước + Thành viên)
require_once __DIR__ . '/users/check_user_status.php';

$user_id = (int)$_SESSION['user_id'];
$user_data = get_current_user_data();

$group_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Kiểm tra quyền thành viên trong nhóm (100% Prepared Statement)
$membership = get_group_membership($group_id, $user_id);
if (!$membership) {
    $_SESSION['flash_error'] = 'Bạn không có quyền truy cập vào nhóm chi tiêu này!';
    header("Location: groups.php");
    exit();
}

// XỬ LÝ POST (Tất cả kèm CSRF token)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token()) {
        $_SESSION['flash_error'] = 'Phiên biểu mẫu hết hạn hoặc CSRF token không hợp lệ!';
        header("Location: group_details.php?id=$group_id");
        exit();
    }

    $action = $_POST['action'];

    // 1. Thêm khoản chi chung của nhóm (EQUAL / PERCENTAGE / EXACT + tùy chọn ghi phần của tôi vào chi tiêu cá nhân)
    if ($action === 'add_group_expense') {
        try {
            $desc = trim($_POST['description'] ?? '');
            $amount = parse_vnd_int($_POST['amount'] ?? 0);
            $paid_by = (int)($_POST['paid_by'] ?? 0);
            $split_type = $_POST['split_type'] ?? 'EQUAL';
            $date_raw = trim($_POST['expense_date'] ?? '');
            $exp_date = $date_raw !== '' ? date('Y-m-d H:i:s', strtotime($date_raw)) : date('Y-m-d H:i:s');
            $selected_members = $_POST['members'] ?? [];

            $inputs = [];
            if ($split_type === 'PERCENTAGE') {
                $inputs = $_POST['percent_amounts'] ?? [];
            } elseif ($split_type === 'EXACT') {
                $inputs = $_POST['exact_amounts'] ?? [];
            }

            $record_personal = isset($_POST['record_personal']) && $_POST['record_personal'] === '1';
            $personal_wallet_id = (int)($_POST['personal_wallet_id'] ?? 0);
            $personal_category_id = (int)($_POST['personal_category_id'] ?? 0);

            create_group_expense(
                $group_id,
                $user_id,
                $paid_by,
                $amount,
                $desc,
                $split_type,
                $exp_date,
                $selected_members,
                $inputs,
                $record_personal,
                $personal_wallet_id,
                $personal_category_id
            );

            $_SESSION['flash_success'] = "Ghi nhận khoản chi \"$desc\" (" . format_vnd($amount) . ") thành công!";
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header("Location: group_details.php?id=$group_id");
        exit();
    }

    // 2. Sửa khoản chi nhóm
    if ($action === 'edit_group_expense') {
        try {
            $expense_id = (int)($_POST['expense_id'] ?? 0);
            $desc = trim($_POST['description'] ?? '');
            $amount = parse_vnd_int($_POST['amount'] ?? 0);
            $paid_by = (int)($_POST['paid_by'] ?? 0);
            $split_type = $_POST['split_type'] ?? 'EQUAL';
            $date_raw = trim($_POST['expense_date'] ?? '');
            $exp_date = $date_raw !== '' ? date('Y-m-d H:i:s', strtotime($date_raw)) : date('Y-m-d H:i:s');
            $selected_members = $_POST['members'] ?? [];

            $inputs = [];
            if ($split_type === 'PERCENTAGE') {
                $inputs = $_POST['percent_amounts'] ?? [];
            } elseif ($split_type === 'EXACT') {
                $inputs = $_POST['exact_amounts'] ?? [];
            }

            update_group_expense(
                $group_id,
                $expense_id,
                $user_id,
                $paid_by,
                $amount,
                $desc,
                $split_type,
                $exp_date,
                $selected_members,
                $inputs
            );

            $_SESSION['flash_success'] = 'Đã cập nhật khoản chi nhóm và tính lại công nợ!';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header("Location: group_details.php?id=$group_id");
        exit();
    }

    // 3. Xóa khoản chi nhóm
    if ($action === 'delete_group_expense') {
        try {
            $expense_id = (int)($_POST['expense_id'] ?? 0);
            delete_group_expense($group_id, $expense_id, $user_id);
            $_SESSION['flash_success'] = 'Đã xóa khoản chi nhóm và tính lại số dư công nợ!';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header("Location: group_details.php?id=$group_id");
        exit();
    }

    // 4. Bước 1 Quyết toán: Người trả gửi yêu cầu trả nợ (cho phép trả một phần -> PENDING)
    if ($action === 'create_settlement') {
        try {
            $from_uid = (int)($_POST['from_user_id'] ?? 0);
            $to_uid   = (int)($_POST['to_user_id'] ?? 0);
            $amt      = parse_vnd_int($_POST['settle_amount'] ?? 0);
            $method   = in_array($_POST['payment_method'] ?? '', ['CASH', 'VIETQR', 'VNPAY'], true) ? $_POST['payment_method'] : 'VIETQR';
            $note     = trim($_POST['settle_note'] ?? '');

            create_settlement($group_id, $user_id, $from_uid, $to_uid, $amt, $method, $note);
            $_SESSION['flash_success'] = 'Đã gửi yêu cầu trả nợ ' . format_vnd($amt) . ' — đang chờ người nhận xác nhận!';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header("Location: group_details.php?id=$group_id#debts");
        exit();
    }

    // 5. Bước 2 Quyết toán: Người nhận xác nhận đã nhận tiền (-> COMPLETED)
    if ($action === 'confirm_settlement') {
        try {
            $sid = (int)($_POST['settlement_id'] ?? 0);
            $wallet_id = (int)($_POST['receiver_wallet_id'] ?? 0);
            confirm_settlement($group_id, $sid, $user_id, $wallet_id);
            $_SESSION['flash_success'] = 'Đã xác nhận nhận tiền thành công! Công nợ nhóm đã được cập nhật.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header("Location: group_details.php?id=$group_id#debts");
        exit();
    }

    // 6. Từ chối / Hủy lệnh quyết toán PENDING
    if ($action === 'reject_settlement') {
        try {
            $sid = (int)($_POST['settlement_id'] ?? 0);
            reject_settlement($group_id, $sid, $user_id);
            $_SESSION['flash_info'] = 'Đã hủy/từ chối yêu cầu quyết toán.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header("Location: group_details.php?id=$group_id#debts");
        exit();
    }

    // 7. Rời nhóm / Xóa thành viên
    if ($action === 'leave_group' || $action === 'remove_member') {
        try {
            $target_uid = ($action === 'leave_group') ? $user_id : (int)($_POST['target_user_id'] ?? 0);
            remove_or_leave_group($group_id, $target_uid, $user_id);
            if ($action === 'leave_group') {
                $_SESSION['flash_success'] = 'Bạn đã rời khỏi nhóm chi tiêu thành công.';
                header("Location: groups.php");
                exit();
            }
            $_SESSION['flash_success'] = 'Đã xóa thành viên khỏi nhóm!';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header("Location: group_details.php?id=$group_id");
        exit();
    }

    // 8. Chuyển quyền Trưởng nhóm
    if ($action === 'transfer_leadership') {
        try {
            $new_leader_id = (int)($_POST['new_leader_id'] ?? 0);
            transfer_group_leadership($group_id, $user_id, $new_leader_id);
            $_SESSION['flash_success'] = 'Đã chuyển quyền Trưởng nhóm thành công!';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header("Location: group_details.php?id=$group_id");
        exit();
    }
}

// LẤY DỮ LIỆU HIỂN THỊ (100% Prepared Statements)
$m_stmt = $con->prepare("
    SELECT m.*, u.username, u.user_email, u.user_mobile
    FROM group_members m
    JOIN user_table u ON m.user_id = u.user_id
    WHERE m.group_id = ?
    ORDER BY m.user_id ASC
");
$m_stmt->bind_param("i", $group_id);
$m_stmt->execute();
$members_list = $m_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$e_stmt = $con->prepare("
    SELECT e.*, u.username AS payer_name
    FROM group_expenses e
    JOIN user_table u ON e.paid_by = u.user_id
    WHERE e.group_id = ?
    ORDER BY e.expense_date DESC, e.expense_id DESC
");
$e_stmt->bind_param("i", $group_id);
$e_stmt->execute();
$expenses_rows = $e_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Lấy chi tiết splits từng khoản chi để hiển thị & nạp vào Modal Sửa
$sp_stmt = $con->prepare("SELECT s.*, u.username FROM expense_splits s JOIN user_table u ON s.user_id = u.user_id WHERE s.expense_id = ? ORDER BY s.user_id ASC");
$expense_splits_map = [];
foreach ($expenses_rows as $exp) {
    $eid = (int)$exp['expense_id'];
    $sp_stmt->bind_param("i", $eid);
    $sp_stmt->execute();
    $expense_splits_map[$eid] = $sp_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Chạy thuật toán Greedy Debt Simplification (Một nguồn sự thật)
$debt_solution = solve_greedy_debt($group_id);

// Lịch sử quyết toán (kèm PENDING & COMPLETED)
$s_stmt = $con->prepare("
    SELECT s.*, u1.username AS from_name, u2.username AS to_name
    FROM settlements s
    JOIN user_table u1 ON s.from_user_id = u1.user_id
    JOIN user_table u2 ON s.to_user_id = u2.user_id
    WHERE s.group_id = ?
    ORDER BY (s.status = 'PENDING') DESC, s.settled_at DESC, s.settlement_id DESC
");
$s_stmt->bind_param("i", $group_id);
$s_stmt->execute();
$settlements_rows = $s_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$has_completed_settlement = false;
$pending_settlements = [];
foreach ($settlements_rows as $sr) {
    if ($sr['status'] === 'COMPLETED') $has_completed_settlement = true;
    if ($sr['status'] === 'PENDING') $pending_settlements[] = $sr;
}

// Ví & danh mục EXPENSE cá nhân để hỗ trợ tùy chọn D7 (ghi phần của tôi / nhận vào ví)
$uw_stmt = $con->prepare("SELECT wallet_id, wallet_name, balance FROM wallets WHERE user_id = ? ORDER BY is_default DESC, wallet_name ASC");
$uw_stmt->bind_param("i", $user_id);
$uw_stmt->execute();
$my_wallets = $uw_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$uc_stmt = $con->prepare("SELECT category_id, category_name FROM categories WHERE category_type = 'EXPENSE' AND (user_id IS NULL OR user_id = ?) ORDER BY category_name ASC");
$uc_stmt->bind_param("i", $user_id);
$uc_stmt->execute();
$my_exp_categories = $uc_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = 'Chi tiết nhóm ' . $membership['group_name'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="main-content py-4">
    <div class="container-fluid px-lg-4">

        <!-- Breadcrumb & Group Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="index.php">Tổng quan</a></li>
                        <li class="breadcrumb-item"><a href="groups.php">Nhóm chi tiêu</a></li>
                        <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($membership['group_name']) ?></li>
                    </ol>
                </nav>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h3 class="fw-bold text-dark mb-0"><?= htmlspecialchars($membership['group_name']) ?></h3>
                    <span class="badge bg-secondary font-monospace">Mã mời: <?= htmlspecialchars($membership['invite_code']) ?></span>
                    <span class="badge <?= $membership['role'] === 'LEADER' ? 'bg-danger' : 'bg-primary' ?>">
                        <?= $membership['role'] === 'LEADER' ? 'Trưởng nhóm' : 'Thành viên' ?>
                    </span>
                </div>
                <p class="text-muted small mb-0 mt-1"><?= htmlspecialchars($membership['group_desc'] ?: 'Không có mô tả') ?></p>
            </div>
            <div>
                <button type="button" class="btn btn-warning fw-semibold text-dark shadow-sm px-3" onclick="openAddExpenseModal()">
                    <i class="bi bi-plus-circle-fill me-1"></i> Thêm Khoản Chi Chung
                </button>
            </div>
        </div>

        <?php require_once __DIR__ . '/includes/alerts.php'; ?>

        <?php if (!$debt_solution['is_invariant_valid']): ?>
            <div class="alert alert-danger fw-bold">
                <i class="bi bi-exclamation-octagon-fill me-1"></i> CẢNH BÁO KIỂM TOÁN: Tổng Net Balance cả nhóm đang lệch <?= format_vnd($debt_solution['sum_net']) ?>!
            </div>
        <?php endif; ?>

        <!-- Cảnh báo yêu cầu xác nhận nhận tiền PENDING -->
        <?php foreach ($pending_settlements as $ps_pend): ?>
            <?php if ((int)$ps_pend['to_user_id'] === $user_id): ?>
                <div class="alert alert-warning border-warning shadow-sm d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                    <div>
                        <div class="fw-bold text-dark">
                            <i class="bi bi-cash-coin text-success me-1"></i>
                            <?= htmlspecialchars($ps_pend['from_name']) ?> báo đã chuyển trả bạn <strong><?= format_vnd($ps_pend['amount']) ?></strong> (Mã: <code><?= htmlspecialchars($ps_pend['transaction_ref']) ?></code>)
                        </div>
                        <div class="small text-muted">Hãy kiểm tra tài khoản ngân hàng của bạn và bấm xác nhận để trừ công nợ nhóm.</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <form action="group_details.php?id=<?= $group_id ?>" method="POST" class="d-flex gap-2 align-items-center">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="confirm_settlement">
                            <input type="hidden" name="settlement_id" value="<?= $ps_pend['settlement_id'] ?>">
                            <select name="receiver_wallet_id" class="form-select form-select-sm" style="width: 185px;" title="Tùy chọn cộng tiền vào ví cá nhân (không tính vào Thu nhập)">
                                <option value="0">-- Không cộng vào ví --</option>
                                <?php foreach ($my_wallets as $mw): ?>
                                    <option value="<?= $mw['wallet_id'] ?>">+ Cộng ví: <?= htmlspecialchars($mw['wallet_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-success btn-sm fw-semibold text-nowrap">
                                <i class="bi bi-check-circle-fill me-1"></i> Xác nhận đã nhận
                            </button>
                        </form>
                        <form action="group_details.php?id=<?= $group_id ?>" method="POST" onsubmit="return confirm('Từ chối yêu cầu thanh toán này?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reject_settlement">
                            <input type="hidden" name="settlement_id" value="<?= $ps_pend['settlement_id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Từ chối</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <!-- Tabs Điều Hướng -->
        <ul class="nav nav-pills mb-4 gap-2" id="groupTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-semibold" id="expenses-tab" data-bs-toggle="pill" data-bs-target="#expensesPane" type="button">
                    <i class="bi bi-receipt me-1"></i> Khoản Chi Chung (<?= count($expenses_rows) ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" id="debts-tab" data-bs-toggle="pill" data-bs-target="#debtsPane" type="button">
                    <i class="bi bi-calculator-fill me-1"></i> Đề Xuất Trả Nợ (Greedy)
                    <?php if (!$debt_solution['is_balanced']): ?>
                        <span class="badge bg-danger ms-1"><?= count($debt_solution['proposed_settlements']) ?> lệnh</span>
                    <?php endif; ?>
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" id="history-tab" data-bs-toggle="pill" data-bs-target="#historyPane" type="button">
                    <i class="bi bi-clock-history me-1"></i> Lịch Sử Quyết Toán (<?= count($settlements_rows) ?>)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-semibold" id="members-tab" data-bs-toggle="pill" data-bs-target="#membersPane" type="button">
                    <i class="bi bi-people me-1"></i> Thành Viên (<?= count($members_list) ?>)
                </button>
            </li>
        </ul>

        <div class="tab-content" id="groupTabsContent">

            <!-- TAB 1: DANH SÁCH CÁC KHOẢN CHI CHUNG -->
            <div class="tab-pane fade show active" id="expensesPane" role="tabpanel">
                <div class="card card-custom border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th class="ps-3">Thời gian</th>
                                    <th>Khoản chi &amp; Chi tiết chia</th>
                                    <th>Người trả trước</th>
                                    <th>Kiểu chia</th>
                                    <th class="text-end">Tổng số tiền (₫)</th>
                                    <th class="text-end pe-3">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($expenses_rows)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            Chưa có khoản chi chung nào trong nhóm này.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($expenses_rows as $exp): ?>
                                        <?php
                                            $eid = (int)$exp['expense_id'];
                                            $splits = $expense_splits_map[$eid] ?? [];
                                            $creator_id = (int)($exp['created_by'] ?: $exp['paid_by']);
                                            $can_modify = ($membership['role'] === 'LEADER' || $creator_id === $user_id);
                                        ?>
                                        <tr>
                                            <td class="ps-3 small text-muted">
                                                <?= date('d/m/Y H:i', strtotime($exp['expense_date'])) ?>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($exp['description']) ?></div>
                                                <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                                                    <?php
                                                        $sp_labels = array_map(fn($s) => htmlspecialchars($s['username']) . ': ' . format_vnd($s['amount']), $splits);
                                                        echo implode(' &bull; ', $sp_labels);
                                                    ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                                    <i class="bi bi-person-fill me-1"></i><?= htmlspecialchars($exp['payer_name']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-secondary border">
                                                    <?= $exp['split_type'] === 'EQUAL' ? 'Chia đều' : ($exp['split_type'] === 'PERCENTAGE' ? 'Theo %' : 'Chỉ định') ?>
                                                </span>
                                            </td>
                                            <td class="text-end fw-bold fs-6 text-danger">
                                                <?= format_vnd($exp['amount']) ?>
                                            </td>
                                            <td class="text-end pe-3 text-nowrap">
                                                <?php if ($can_modify): ?>
                                                    <button class="btn btn-outline-secondary btn-sm"
                                                            onclick='openEditExpenseModal(<?= htmlspecialchars(json_encode(["expense" => $exp, "splits" => $splits]), ENT_QUOTES, "UTF-8") ?>)'
                                                            title="Sửa khoản chi">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <form action="group_details.php?id=<?= $group_id ?>" method="POST" class="d-inline"
                                                          onsubmit="return confirm('<?= $has_completed_settlement ? 'CẢNH BÁO: Nhóm đã có quyết toán hoàn tất trước đó! Xóa khoản chi này sẽ tính lại toàn bộ công nợ. Tiếp tục?' : 'Bạn chắc chắn muốn xóa khoản chi này?' ?>');">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete_group_expense">
                                                        <input type="hidden" name="expense_id" value="<?= $eid ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Xóa khoản chi">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="small text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 2: THUẬT TOÁN GREEDY & ĐỀ XUẤT THANH TOÁN TỐI ƯU -->
            <div class="tab-pane fade" id="debtsPane" role="tabpanel">
                <div class="row">
                    <!-- Cột trái: Bảng Net Balance của từng thành viên -->
                    <div class="col-lg-5 mb-4">
                        <div class="card card-custom p-4 shadow-sm border-0">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h5 class="fw-bold text-dark mb-0"><i class="bi bi-wallet2 text-primary me-2"></i>Bảng Số Dư Ròng (Net)</h5>
                                <span class="badge <?= $debt_solution['is_invariant_valid'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger' ?>">
                                    &Sigma; Net = <?= format_vnd($debt_solution['sum_net']) ?>
                                </span>
                            </div>
                            <p class="text-muted small mb-3">
                                Net(u) = Đã trả + Đã trả nợ (COMPLETED) &minus; Phải chịu &minus; Đã nhận nợ (COMPLETED)
                            </p>
                            <div class="list-group list-group-flush">
                                <?php foreach ($debt_solution['member_balances'] as $mb): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar-circle bg-secondary small" style="width: 32px; height: 32px;">
                                                <?= strtoupper(substr($mb['user']['username'], 0, 1)) ?>
                                            </div>
                                            <span class="fw-semibold text-dark"><?= htmlspecialchars($mb['user']['username']) ?></span>
                                        </div>
                                        <div class="text-end">
                                            <?php if ($mb['net_balance'] > 0): ?>
                                                <span class="fw-bold text-success">+<?= format_vnd($mb['net_balance']) ?></span>
                                                <div class="small text-success" style="font-size: 0.75rem;">(Được nhận lại)</div>
                                            <?php elseif ($mb['net_balance'] < 0): ?>
                                                <span class="fw-bold text-danger"><?= format_vnd($mb['net_balance']) ?></span>
                                                <div class="small text-danger" style="font-size: 0.75rem;">(Đang nợ)</div>
                                            <?php else: ?>
                                                <span class="fw-semibold text-secondary">0 ₫</span>
                                                <div class="small text-muted" style="font-size: 0.75rem;">(Đã cân bằng)</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Cột phải: Lệnh đề xuất chuyển khoản tối ưu (Greedy Debt Matching) -->
                    <div class="col-lg-7">
                        <div class="card card-custom p-4 shadow-sm border-0">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold text-dark mb-0"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Lệnh Thanh Toán Đề Xuất (Tối đa N &minus; 1)</h5>
                            </div>

                            <?php if ($debt_solution['is_balanced']): ?>
                                <div class="alert alert-success d-flex align-items-center gap-3 p-4 my-3" role="alert">
                                    <i class="bi bi-check-circle-fill fs-1 text-success"></i>
                                    <div>
                                        <h5 class="fw-bold mb-1">Tất Cả Khoản Nợ Đã Được Cân Bằng!</h5>
                                        <p class="mb-0 small">Không còn thành viên nào cần phải thanh toán nợ cho nhau trong nhóm này.</p>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info border small mb-3">
                                    <i class="bi bi-info-circle me-1"></i> Thuật toán Tham lam (Greedy) đã tối ưu số giao dịch cần thực hiện. Hỗ trợ trả <strong>một phần</strong> hoặc trả toàn bộ qua xác nhận 2 bước.
                                </div>

                                <div class="d-flex flex-column gap-3">
                                    <?php foreach ($debt_solution['proposed_settlements'] as $ps): ?>
                                        <?php 
                                            $from_u = $ps['from_user'];
                                            $to_u   = $ps['to_user'];
                                            $transfer_note = "DOANBE1 NHOM{$group_id} TRA NO";
                                            $qr_info = get_user_default_qr((int)$to_u['user_id'], (int)$ps['amount'], $transfer_note);
                                            $can_initiate = ($user_id === (int)$from_u['user_id'] || $membership['role'] === 'LEADER');
                                            // Kiểm tra có lệnh PENDING cùng cặp chưa
                                            $has_pending_pair = false;
                                            foreach ($pending_settlements as $p_row) {
                                                if ((int)$p_row['from_user_id'] === (int)$from_u['user_id'] && (int)$p_row['to_user_id'] === (int)$to_u['user_id']) {
                                                    $has_pending_pair = true;
                                                    break;
                                                }
                                            }
                                        ?>
                                        <div class="card border p-3 rounded-3 shadow-sm bg-light">
                                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                                                <div>
                                                    <div class="mb-1">
                                                        <strong class="text-danger"><?= htmlspecialchars($from_u['username']) ?></strong>
                                                        <span class="text-muted mx-1">trả</span>
                                                        <strong class="text-success"><?= htmlspecialchars($to_u['username']) ?></strong>
                                                        <strong class="text-primary ms-1"><?= format_vnd($ps['amount']) ?></strong>
                                                    </div>
                                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                                        <?php if ($qr_info['has_qr']): ?>
                                                            <span class="badge bg-white text-secondary border">
                                                                <i class="bi bi-bank me-1"></i><?= htmlspecialchars($qr_info['bank_name']) ?> - <?= htmlspecialchars($qr_info['account_no']) ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                                <i class="bi bi-exclamation-circle me-1"></i>Người nhận chưa cài đặt Mã QR
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <div class="d-flex flex-wrap gap-2">
                                                    <?php if ($qr_info['has_qr']): ?>
                                                        <button class="btn btn-primary btn-sm fw-semibold" onclick="openVietQRModal('<?= htmlspecialchars(addslashes($qr_info['account_name'])) ?>', '<?= htmlspecialchars(addslashes($qr_info['bank_name'])) ?>', '<?= htmlspecialchars(addslashes($qr_info['account_no'])) ?>', <?= (int)$ps['amount'] ?>, '<?= htmlspecialchars(addslashes($transfer_note)) ?>', '<?= htmlspecialchars(addslashes($qr_info['qr_url'])) ?>')">
                                                            <i class="bi bi-qr-code me-1"></i> Mã VietQR
                                                        </button>
                                                    <?php else: ?>
                                                        <?php if ((int)$to_u['user_id'] === $user_id): ?>
                                                            <a href="qr_codes.php" class="btn btn-warning btn-sm fw-semibold text-dark">
                                                                <i class="bi bi-plus-circle me-1"></i> Thêm Mã QR
                                                            </a>
                                                        <?php endif; ?>
                                                        <button class="btn btn-outline-primary btn-sm fw-semibold" onclick="openQuickGroupQrModal('<?= htmlspecialchars(addslashes($to_u['username'])) ?>', <?= (int)$ps['amount'] ?>, '<?= htmlspecialchars(addslashes($transfer_note)) ?>')">
                                                            <i class="bi bi-lightning-charge me-1"></i> Tạo QR Nhanh
                                                        </button>
                                                    <?php endif; ?>

                                                    <?php if ($has_pending_pair): ?>
                                                        <span class="badge bg-warning text-dark align-self-center px-2 py-2">
                                                            <i class="bi bi-hourglass-split me-1"></i>Đang chờ xác nhận
                                                        </span>
                                                    <?php elseif ($can_initiate): ?>
                                                        <button type="button" class="btn btn-outline-success btn-sm fw-semibold"
                                                                onclick="openSettleModal(<?= (int)$from_u['user_id'] ?>, '<?= htmlspecialchars(addslashes($from_u['username'])) ?>', <?= (int)$to_u['user_id'] ?>, '<?= htmlspecialchars(addslashes($to_u['username'])) ?>', <?= (int)$ps['amount'] ?>)">
                                                            <i class="bi bi-send-check me-1"></i> Gửi Thanh Toán
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: LỊCH SỬ QUYẾT TOÁN -->
            <div class="tab-pane fade" id="historyPane" role="tabpanel">
                <div class="card card-custom border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th class="ps-3">Thời gian</th>
                                    <th>Người chuyển</th>
                                    <th>Người nhận</th>
                                    <th>Trạng thái</th>
                                    <th>Phương thức / Mã</th>
                                    <th class="text-end">Số tiền</th>
                                    <th class="text-end pe-3">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($settlements_rows)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">
                                            Chưa có khoản quyết toán nào được ghi nhận.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($settlements_rows as $s): ?>
                                        <tr>
                                            <td class="ps-3 small text-muted"><?= date('d/m/Y H:i', strtotime($s['settled_at'])) ?></td>
                                            <td class="fw-semibold text-danger"><?= htmlspecialchars($s['from_name']) ?></td>
                                            <td class="fw-semibold text-success"><?= htmlspecialchars($s['to_name']) ?></td>
                                            <td>
                                                <?php if ($s['status'] === 'COMPLETED'): ?>
                                                    <span class="badge bg-success">Đã hoàn tất</span>
                                                <?php elseif ($s['status'] === 'PENDING'): ?>
                                                    <span class="badge bg-warning text-dark">Chờ người nhận xác nhận</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Đã hủy/Từ chối</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($s['payment_method']) ?></span>
                                                <code class="ms-1 small"><?= htmlspecialchars($s['transaction_ref']) ?></code>
                                            </td>
                                            <td class="text-end fw-bold text-primary"><?= format_vnd($s['amount']) ?></td>
                                            <td class="text-end pe-3">
                                                <?php if ($s['status'] === 'PENDING'): ?>
                                                    <?php if ((int)$s['to_user_id'] === $user_id): ?>
                                                        <form action="group_details.php?id=<?= $group_id ?>" method="POST" class="d-inline">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="confirm_settlement">
                                                            <input type="hidden" name="settlement_id" value="<?= $s['settlement_id'] ?>">
                                                            <button type="submit" class="btn btn-success btn-sm">Xác nhận đã nhận</button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <?php if ((int)$s['to_user_id'] === $user_id || (int)$s['from_user_id'] === $user_id || $membership['role'] === 'LEADER'): ?>
                                                        <form action="group_details.php?id=<?= $group_id ?>" method="POST" class="d-inline">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="reject_settlement">
                                                            <input type="hidden" name="settlement_id" value="<?= $s['settlement_id'] ?>">
                                                            <button type="submit" class="btn btn-outline-danger btn-sm">Hủy</button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="small text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 4: QUẢN LÝ THÀNH VIÊN -->
            <div class="tab-pane fade" id="membersPane" role="tabpanel">
                <div class="card card-custom border-0 shadow-sm p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="bi bi-people-fill text-primary me-2"></i>Danh Sách Thành Viên Nhóm</h5>
                        <?php if ($membership['role'] !== 'LEADER'): ?>
                            <form action="group_details.php?id=<?= $group_id ?>" method="POST" onsubmit="return confirm('Bạn muốn rời nhóm? (Chỉ rời được khi Net Balance = 0 ₫)');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="leave_group">
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-box-arrow-right me-1"></i> Rời khỏi nhóm
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Thành viên</th>
                                    <th>Vai trò</th>
                                    <th>Ngày tham gia</th>
                                    <th class="text-end">Số dư công nợ (Net)</th>
                                    <th class="text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($members_list as $m): ?>
                                    <?php
                                        $muid = (int)$m['user_id'];
                                        $mnet = $debt_solution['net_map'][$muid] ?? 0;
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($m['username']) ?></div>
                                            <div class="small text-muted"><?= htmlspecialchars($m['user_email']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge <?= $m['role'] === 'LEADER' ? 'bg-danger' : 'bg-primary-subtle text-primary border' ?>">
                                                <?= $m['role'] === 'LEADER' ? 'Trưởng nhóm' : 'Thành viên' ?>
                                            </span>
                                        </td>
                                        <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($m['joined_at'])) ?></td>
                                        <td class="text-end fw-bold <?= $mnet > 0 ? 'text-success' : ($mnet < 0 ? 'text-danger' : 'text-secondary') ?>">
                                            <?= ($mnet > 0 ? '+' : '') . format_vnd($mnet) ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($membership['role'] === 'LEADER' && $muid !== $user_id): ?>
                                                <form action="group_details.php?id=<?= $group_id ?>" method="POST" class="d-inline" onsubmit="return confirm('Chuyển quyền Trưởng nhóm cho thành viên này?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="transfer_leadership">
                                                    <input type="hidden" name="new_leader_id" value="<?= $muid ?>">
                                                    <button type="submit" class="btn btn-outline-primary btn-sm" title="Chuyển quyền Trưởng nhóm">
                                                        <i class="bi bi-award"></i> Chuyển quyền
                                                    </button>
                                                </form>
                                                <form action="group_details.php?id=<?= $group_id ?>" method="POST" class="d-inline" onsubmit="return confirm('Xóa thành viên này khỏi nhóm? (Chỉ xóa được khi Net = 0 ₫)');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="remove_member">
                                                    <input type="hidden" name="target_user_id" value="<?= $muid ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm" <?= $mnet !== 0 ? 'disabled title="Chỉ xóa được khi Net = 0"' : 'title="Xóa khỏi nhóm"' ?>>
                                                        <i class="bi bi-person-x"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="small text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

<!-- MODAL THÊM / SỬA KHOẢN CHI CHUNG (Dùng chung hàm JS splitExpense() khớp 100% PHP) -->
<div class="modal fade" id="groupExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold" id="geModalTitle"><i class="bi bi-receipt me-2"></i>Thêm Khoản Chi Chung Của Nhóm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="group_details.php?id=<?= $group_id ?>" method="POST" id="groupExpenseForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="geAction" value="add_group_expense">
                <input type="hidden" name="expense_id" id="geExpenseId" value="">
                <div class="modal-body p-4">
                    <?php if ($has_completed_settlement): ?>
                        <div id="geEditSettleWarn" class="alert alert-warning small py-2 d-none">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Lưu ý:</strong> Nhóm đã có quyết toán hoàn tất trước đó. Việc sửa khoản chi sẽ tính lại Net Balance của mọi thành viên.
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-7 mb-3">
                            <label class="form-label fw-semibold">Nội Dung Chi Tiêu <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="description" id="geDesc" required placeholder="vd: Tiền phòng homestay, Tiền ăn lẩu gà...">
                        </div>
                        <div class="col-md-5 mb-3">
                            <label class="form-label fw-semibold">Tổng Số Tiền (₫) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-lg fw-bold" name="amount" id="geAmount" min="1" step="1" required placeholder="0" oninput="renderSplitPreview()">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Người Đã Trả Trước <span class="text-danger">*</span></label>
                            <select class="form-select" name="paid_by" id="gePaidBy" required onchange="renderSplitPreview()">
                                <?php foreach ($members_list as $m): ?>
                                    <option value="<?= $m['user_id'] ?>" <?= (int)$m['user_id'] === $user_id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($m['username']) ?> <?= (int)$m['user_id'] === $user_id ? '(Tôi)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Hình Thức Phân Bổ</label>
                            <select class="form-select" name="split_type" id="geSplitType" onchange="toggleSplitMode()">
                                <option value="EQUAL" selected>Chia đều (Equal)</option>
                                <option value="PERCENTAGE">Chia theo % (Percentage)</option>
                                <option value="EXACT">Số tiền cụ thể (Exact)</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Thời Gian Chi</label>
                            <input type="datetime-local" class="form-control" name="expense_date" id="geDate" value="<?= date('Y-m-d\TH:i') ?>" onchange="renderSplitPreview()">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Thành Viên Tham Gia Chia Tiền &amp; Xem Trước Số Tiền</label>
                        <div class="border rounded-3 p-3 bg-light">
                            <?php foreach ($members_list as $m): ?>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom border-white">
                                    <div class="form-check flex-grow-1 mb-0">
                                        <input class="form-check-input ge-member-check" type="checkbox" name="members[]" value="<?= $m['user_id'] ?>" id="ge-mem-<?= $m['user_id'] ?>" checked onchange="renderSplitPreview()">
                                        <label class="form-check-label fw-semibold text-dark" for="ge-mem-<?= $m['user_id'] ?>">
                                            <?= htmlspecialchars($m['username']) ?>
                                        </label>
                                    </div>
                                    <div class="ge-percent-wrap d-none" style="width: 110px;">
                                        <div class="input-group input-group-sm">
                                            <input type="number" class="form-control text-end ge-percent-input" data-uid="<?= $m['user_id'] ?>" name="percent_amounts[<?= $m['user_id'] ?>]" step="0.01" min="0" max="100" value="0" oninput="renderSplitPreview()">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </div>
                                    <div class="ge-exact-wrap d-none" style="width: 140px;">
                                        <input type="number" class="form-control form-control-sm text-end ge-exact-input" data-uid="<?= $m['user_id'] ?>" name="exact_amounts[<?= $m['user_id'] ?>]" min="0" step="1" value="0" oninput="renderSplitPreview()">
                                    </div>
                                    <div class="text-end fw-bold text-primary ge-preview-amt" id="ge-preview-<?= $m['user_id'] ?>" style="min-width: 115px;">
                                        0 ₫
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <div id="gePreviewSummary" class="small mt-2 fw-semibold text-secondary"></div>
                        </div>
                    </div>

                    <!-- Tùy chọn D7: Ghi phần của tôi vào chi tiêu cá nhân -->
                    <div id="gePersonalSyncBox" class="p-3 bg-primary-subtle rounded-3 border border-primary-subtle">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="record_personal" value="1" id="geRecordPersonal" onchange="document.getElementById('gePersonalOptions').classList.toggle('d-none', !this.checked)">
                            <label class="form-check-label fw-semibold text-dark" for="geRecordPersonal">
                                Ghi phần của tôi vào chi tiêu cá nhân (chỉ trừ đúng phần chia của tôi, không tính cả hóa đơn)
                            </label>
                        </div>
                        <div id="gePersonalOptions" class="row g-2 mt-2 d-none">
                            <div class="col-md-6">
                                <select class="form-select form-select-sm" name="personal_wallet_id">
                                    <?php foreach ($my_wallets as $mw): ?>
                                        <option value="<?= $mw['wallet_id'] ?>"><?= htmlspecialchars($mw['wallet_name']) ?> (<?= format_vnd($mw['balance']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <select class="form-select form-select-sm" name="personal_category_id">
                                    <?php foreach ($my_exp_categories as $mc): ?>
                                        <option value="<?= $mc['category_id'] ?>"><?= htmlspecialchars($mc['category_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-warning fw-semibold text-dark" id="geSubmitBtn">Lưu Khoản Chi Nhóm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL GỬI THANH TOÁN NỢ (Hỗ trợ trả một phần) -->
<div class="modal fade" id="settlePartialModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-send-check me-2"></i>Gửi Thanh Toán Trả Nợ</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="group_details.php?id=<?= $group_id ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_settlement">
                <input type="hidden" name="from_user_id" id="settleFromUid">
                <input type="hidden" name="to_user_id" id="settleToUid">
                <div class="modal-body p-4">
                    <div class="alert alert-light border small mb-3">
                        <div>Người trả: <strong class="text-danger" id="settleFromName"></strong></div>
                        <div>Người nhận: <strong class="text-success" id="settleToName"></strong></div>
                        <div>Số nợ đề xuất tối đa: <strong class="text-primary" id="settleMaxDisplay"></strong></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số Tiền Trả Lần Này (₫) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control form-control-lg fw-bold" name="settle_amount" id="settleAmountInput" min="1" step="1" required>
                        <div class="form-text">Bạn có thể nhập số tiền nhỏ hơn để trả một phần (không được vượt số đang nợ).</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phương thức thanh toán</label>
                        <select class="form-select" name="payment_method">
                            <option value="VIETQR" selected>Chuyển khoản VietQR</option>
                            <option value="CASH">Tiền mặt</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Ghi chú</label>
                        <input type="text" class="form-control" name="settle_note" placeholder="vd: Đã chuyển khoản qua Techcombank">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-success fw-semibold">Gửi Yêu Cầu Xác Nhận</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL VIETQR THANH TOÁN NHANH -->
<div class="modal fade" id="vietQRModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-qr-code me-2"></i>Thanh Toán Nợ Nhóm VietQR NAPAS247</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="small text-muted mb-2">Mã QR tạo động theo đúng tài khoản ngân hàng của người thụ hưởng:</p>
                <div class="p-2 border rounded-3 bg-white d-inline-block shadow-sm mb-3">
                    <img id="qrImageElement" src="" alt="VietQR" class="img-fluid" style="max-height: 270px;">
                </div>
                <div class="fw-bold fs-4 text-success mb-2" id="qrAmountDisplay">0 ₫</div>
                <div class="bg-light p-3 rounded-3 text-start border small mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted"><i class="bi bi-bank me-1"></i>Ngân hàng:</span>
                        <strong class="text-dark" id="qrBankDisplay"></strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted"><i class="bi bi-person me-1"></i>Chủ tài khoản:</span>
                        <strong class="text-primary text-uppercase" id="qrReceiverName"></strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted"><i class="bi bi-credit-card me-1"></i>Số tài khoản:</span>
                        <div class="d-flex align-items-center gap-1">
                            <strong class="font-monospace text-dark" id="qrAccountNoDisplay"></strong>
                            <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" onclick="copyText('qrAccountNoDisplay', 'số tài khoản')"><i class="bi bi-clipboard text-secondary"></i></button>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted"><i class="bi bi-chat-text me-1"></i>Nội dung CK:</span>
                        <div class="d-flex align-items-center gap-1">
                            <strong class="font-monospace text-danger" id="qrNoteDisplay"></strong>
                            <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" onclick="copyText('qrNoteDisplay', 'nội dung chuyển khoản')"><i class="bi bi-clipboard text-secondary"></i></button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TẠO QR NHANH CHO THÀNH VIÊN MỚI CHƯA CÓ QR -->
<div class="modal fade" id="quickGroupQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Tạo QR Trả Nợ Nhanh</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="small text-muted mb-3">
                    Thành viên <strong class="text-dark" id="qgReceiverLabel"></strong> chưa cài đặt mã QR mặc định. Nhập nhanh thông tin ngân hàng để tạo mã quét ngay:
                </p>
                <input type="hidden" id="qgAmountVal">
                <input type="hidden" id="qgNoteVal">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Ngân hàng người nhận</label>
                    <select class="form-select form-select-sm" id="qgBankBin">
                        <?php foreach (get_vietnam_banks_list() as $b): ?>
                            <option value="<?= $b['bin'] ?>"><?= htmlspecialchars($b['name']) ?> (<?= htmlspecialchars($b['code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Số tài khoản người nhận</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control font-monospace" id="qgAccNo" placeholder="Nhập số tài khoản...">
                        <button class="btn btn-primary fw-semibold" type="button" onclick="generateQuickGroupQr()">Tạo Mã QR</button>
                    </div>
                </div>
                <div id="qgPreviewBox" class="text-center bg-light p-3 rounded-3 border d-none">
                    <img id="qgPreviewImg" src="" alt="Quick Group VietQR" class="img-fluid rounded bg-white p-1 shadow-sm" style="max-height: 230px;">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script>
const GROUP_MEMBERS_MAP = <?= json_encode(array_column($members_list, 'username', 'user_id'), JSON_UNESCAPED_UNICODE) ?>;

/**
 * HÀM CHIA TIỀN JAVASCRIPT (Khớp 100% logic với split_expense_amounts() trong PHP)
 */
function splitExpense(totalAmount, splitType, paidBy, memberIds, inputs) {
    const cleanIds = [...new Set(memberIds.map(id => parseInt(id, 10)).filter(id => id > 0))].sort((a, b) => a - b);
    if (!totalAmount || totalAmount <= 0 || cleanIds.length === 0) {
        return { valid: false, error: 'Vui lòng nhập số tiền > 0 và chọn ít nhất 1 thành viên.', splits: {}, remainder: 0, remainderUid: null };
    }
    const n = cleanIds.length;
    const remUid = cleanIds.includes(paidBy) ? paidBy : cleanIds[0];
    const splits = {};
    let remainder = 0;

    if (splitType === 'EQUAL') {
        const base = Math.floor(totalAmount / n);
        remainder = totalAmount - (base * n);
        for (const uid of cleanIds) {
            splits[uid] = base + (uid === remUid ? remainder : 0);
        }
        return { valid: true, splits, remainder, remainderUid: remUid };
    }

    if (splitType === 'PERCENTAGE') {
        let totalBp = 0;
        const bpMap = {};
        for (const uid of cleanIds) {
            const val = parseFloat(inputs[uid] ?? 0);
            if (isNaN(val) || val < 0) return { valid: false, error: 'Phần trăm không được âm.', splits: {}, remainder: 0, remainderUid: remUid };
            const bp = Math.round(val * 100);
            bpMap[uid] = bp;
            totalBp += bp;
        }
        if (totalBp !== 10000) {
            return { valid: false, error: `Tổng phần trăm hiện là ${(totalBp / 100).toFixed(2)}% (phải bằng đúng 100%).`, splits: {}, remainder: 0, remainderUid: remUid };
        }
        let sumFloor = 0;
        for (const uid of cleanIds) {
            const amt = Math.floor((totalAmount * bpMap[uid]) / 10000);
            splits[uid] = amt;
            sumFloor += amt;
        }
        remainder = totalAmount - sumFloor;
        if (remainder !== 0) splits[remUid] += remainder;
        return { valid: true, splits, remainder, remainderUid: remUid };
    }

    if (splitType === 'EXACT') {
        let sumExact = 0;
        for (const uid of cleanIds) {
            const amt = parseInt(inputs[uid] ?? 0, 10) || 0;
            if (amt < 0) return { valid: false, error: 'Số tiền không được âm.', splits: {}, remainder: 0, remainderUid: remUid };
            splits[uid] = amt;
            sumExact += amt;
        }
        const diff = totalAmount - sumExact;
        if (diff !== 0) {
            const msg = diff > 0 ? `Còn THIẾU ${diff.toLocaleString('vi-VN')} ₫` : `Đang THỪA ${Math.abs(diff).toLocaleString('vi-VN')} ₫`;
            return { valid: false, error: `Tổng chia chưa khớp: ${msg}.`, splits, remainder: 0, remainderUid: remUid };
        }
        return { valid: true, splits, remainder: 0, remainderUid: remUid };
    }

    return { valid: false, error: 'Kiểu chia không hợp lệ.', splits: {}, remainder: 0, remainderUid: remUid };
}

function toggleSplitMode() {
    const type = document.getElementById('geSplitType').value;
    document.querySelectorAll('.ge-percent-wrap').forEach(el => el.classList.toggle('d-none', type !== 'PERCENTAGE'));
    document.querySelectorAll('.ge-exact-wrap').forEach(el => el.classList.toggle('d-none', type !== 'EXACT'));
    renderSplitPreview();
}

function renderSplitPreview() {
    const total = parseInt(document.getElementById('geAmount').value, 10) || 0;
    const paidBy = parseInt(document.getElementById('gePaidBy').value, 10) || 0;
    const type = document.getElementById('geSplitType').value;
    const memberIds = [];
    const inputs = {};

    document.querySelectorAll('.ge-member-check').forEach(cb => {
        const uid = parseInt(cb.value, 10);
        const pEl = document.getElementById('ge-preview-' + uid);
        if (cb.checked) {
            memberIds.push(uid);
            if (type === 'PERCENTAGE') {
                inputs[uid] = document.querySelector(`.ge-percent-input[data-uid="${uid}"]`).value;
            } else if (type === 'EXACT') {
                inputs[uid] = document.querySelector(`.ge-exact-input[data-uid="${uid}"]`).value;
            }
        } else if (pEl) {
            pEl.textContent = '0 ₫';
        }
    });

    const res = splitExpense(total, type, paidBy, memberIds, inputs);
    memberIds.forEach(uid => {
        const pEl = document.getElementById('ge-preview-' + uid);
        if (pEl) pEl.textContent = ((res.splits[uid] ?? 0)).toLocaleString('vi-VN') + ' ₫';
    });

    const sumEl = document.getElementById('gePreviewSummary');
    if (!res.valid) {
        sumEl.className = 'small mt-2 fw-semibold text-danger';
        sumEl.textContent = res.error;
    } else if (res.remainder > 0 && res.remainderUid) {
        sumEl.className = 'small mt-2 fw-semibold text-success';
        sumEl.textContent = `Tổng khớp ${total.toLocaleString('vi-VN')} ₫ • Phần dư ${res.remainder.toLocaleString('vi-VN')} ₫ dồn cho ${GROUP_MEMBERS_MAP[res.remainderUid] || ('User #' + res.remainderUid)}.`;
    } else {
        sumEl.className = 'small mt-2 fw-semibold text-success';
        sumEl.textContent = `Tổng chia khớp chính xác ${total.toLocaleString('vi-VN')} ₫.`;
    }
}

function openAddExpenseModal() {
    document.getElementById('geModalTitle').innerHTML = '<i class="bi bi-receipt me-2"></i>Thêm Khoản Chi Chung Của Nhóm';
    document.getElementById('geAction').value = 'add_group_expense';
    document.getElementById('geExpenseId').value = '';
    document.getElementById('geDesc').value = '';
    document.getElementById('geAmount').value = '';
    document.getElementById('geSplitType').value = 'EQUAL';
    document.getElementById('geDate').value = '<?= date('Y-m-d\TH:i') ?>';
    document.getElementById('gePersonalSyncBox').classList.remove('d-none');
    const warnEl = document.getElementById('geEditSettleWarn');
    if (warnEl) warnEl.classList.add('d-none');

    document.querySelectorAll('.ge-member-check').forEach(cb => cb.checked = true);
    document.querySelectorAll('.ge-percent-input').forEach(i => i.value = 0);
    document.querySelectorAll('.ge-exact-input').forEach(i => i.value = 0);
    toggleSplitMode();
    new bootstrap.Modal(document.getElementById('groupExpenseModal')).show();
}

function openEditExpenseModal(payload) {
    const exp = payload.expense;
    const splits = payload.splits || [];
    document.getElementById('geModalTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Sửa Khoản Chi Nhóm';
    document.getElementById('geAction').value = 'edit_group_expense';
    document.getElementById('geExpenseId').value = exp.expense_id;
    document.getElementById('geDesc').value = exp.description;
    document.getElementById('geAmount').value = exp.amount;
    document.getElementById('gePaidBy').value = exp.paid_by;
    document.getElementById('geSplitType').value = exp.split_type;
    document.getElementById('geDate').value = exp.expense_date.replace(' ', 'T').substring(0, 16);
    document.getElementById('gePersonalSyncBox').classList.add('d-none');
    const warnEl = document.getElementById('geEditSettleWarn');
    if (warnEl) warnEl.classList.remove('d-none');

    const splitMap = {};
    splits.forEach(s => splitMap[parseInt(s.user_id, 10)] = s);

    document.querySelectorAll('.ge-member-check').forEach(cb => {
        const uid = parseInt(cb.value, 10);
        cb.checked = !!splitMap[uid];
        document.querySelector(`.ge-percent-input[data-uid="${uid}"]`).value = splitMap[uid] ? splitMap[uid].percentage : 0;
        document.querySelector(`.ge-exact-input[data-uid="${uid}"]`).value = splitMap[uid] ? splitMap[uid].amount : 0;
    });
    toggleSplitMode();
    new bootstrap.Modal(document.getElementById('groupExpenseModal')).show();
}

function openSettleModal(fromUid, fromName, toUid, toName, maxAmount) {
    document.getElementById('settleFromUid').value = fromUid;
    document.getElementById('settleFromName').textContent = fromName;
    document.getElementById('settleToUid').value = toUid;
    document.getElementById('settleToName').textContent = toName;
    document.getElementById('settleMaxDisplay').textContent = maxAmount.toLocaleString('vi-VN') + ' ₫';
    const inp = document.getElementById('settleAmountInput');
    inp.value = maxAmount;
    inp.max = maxAmount;
    new bootstrap.Modal(document.getElementById('settlePartialModal')).show();
}

function openVietQRModal(receiver, bankName, accountNo, amount, note, qrUrl) {
    document.getElementById('qrReceiverName').textContent = receiver;
    document.getElementById('qrBankDisplay').textContent = bankName;
    document.getElementById('qrAccountNoDisplay').textContent = accountNo;
    document.getElementById('qrAmountDisplay').textContent = formatMoneyVND(amount);
    document.getElementById('qrNoteDisplay').textContent = note;
    document.getElementById('qrImageElement').src = qrUrl;
    new bootstrap.Modal(document.getElementById('vietQRModal')).show();
}

function copyText(elementId, label) {
    const text = document.getElementById(elementId).textContent.trim();
    if (text) {
        navigator.clipboard.writeText(text).then(() => alert('Đã sao chép ' + label + ': ' + text));
    }
}

function openQuickGroupQrModal(receiverName, amount, note) {
    document.getElementById('qgReceiverLabel').textContent = receiverName;
    document.getElementById('qgAmountVal').value = amount;
    document.getElementById('qgNoteVal').value = note;
    document.getElementById('qgAccNo').value = '';
    document.getElementById('qgPreviewBox').classList.add('d-none');
    new bootstrap.Modal(document.getElementById('quickGroupQrModal')).show();
}

function generateQuickGroupQr() {
    const bin = document.getElementById('qgBankBin').value;
    const acc = document.getElementById('qgAccNo').value.trim();
    const name = document.getElementById('qgReceiverLabel').textContent.trim();
    const amount = document.getElementById('qgAmountVal').value;
    const note = document.getElementById('qgNoteVal').value;
    if (!acc) { alert('Vui lòng nhập số tài khoản của người nhận!'); return; }
    document.getElementById('qgPreviewImg').src = `https://img.vietqr.io/image/${bin}-${acc}-compact2.png?amount=${Math.round(amount)}&addInfo=${encodeURIComponent(note)}&accountName=${encodeURIComponent(name)}`;
    document.getElementById('qgPreviewBox').classList.remove('d-none');
}

// Tự mở Tab Đề xuất nợ nếu URL có #debts
document.addEventListener('DOMContentLoaded', () => {
    if (window.location.hash === '#debts') {
        const debtsTab = document.getElementById('debts-tab');
        if (debtsTab) new bootstrap.Tab(debtsTab).show();
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
