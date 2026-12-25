<?php
// budgets.php - Quản lý Hạn mức Ngân sách & Cảnh báo vượt ngưỡng (Một nguồn sự thật + CSRF + Prepared Statements)
require_once __DIR__ . '/users/check_user_status.php';

$user_id = (int)$_SESSION['user_id'];
$user_data = get_current_user_data();

$selected_month = isset($_GET['month']) ? max(1, min(12, (int)$_GET['month'])) : (int)date('m');
$selected_year  = isset($_GET['year']) ? max(2020, min(2035, (int)$_GET['year'])) : (int)date('Y');

// XỬ LÝ POST: THÊM / SỬA / XÓA NGÂN SÁCH
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token()) {
        $_SESSION['flash_error'] = 'Phiên biểu mẫu hết hạn hoặc CSRF token không hợp lệ!';
        header("Location: budgets.php?month=$selected_month&year=$selected_year");
        exit();
    }

    $action = $_POST['action'];

    if ($action === 'add_budget') {
        $category_id = (int)($_POST['category_id'] ?? 0);
        $amount = parse_vnd_int($_POST['amount'] ?? 0);
        $b_month = max(1, min(12, (int)($_POST['budget_month'] ?? $selected_month)));
        $b_year = max(2020, min(2035, (int)($_POST['budget_year'] ?? $selected_year)));

        if ($amount <= 0) {
            $_SESSION['flash_error'] = 'Hạn mức ngân sách phải lớn hơn 0 ₫!';
        } else {
            // Kiểm tra danh mục thuộc loại EXPENSE
            $c_stmt = $con->prepare("SELECT category_id FROM categories WHERE category_id = ? AND category_type = 'EXPENSE'");
            $c_stmt->bind_param("i", $category_id);
            $c_stmt->execute();
            if (!$c_stmt->get_result()->fetch_assoc()) {
                $_SESSION['flash_error'] = 'Chỉ được thiết lập ngân sách cho Danh mục Chi tiêu!';
            } else {
                $chk = $con->prepare("SELECT budget_id FROM budgets WHERE user_id = ? AND category_id = ? AND budget_month = ? AND budget_year = ?");
                $chk->bind_param("iiii", $user_id, $category_id, $b_month, $b_year);
                $chk->execute();
                $existing = $chk->get_result()->fetch_assoc();

                if ($existing) {
                    $stmt = $con->prepare("UPDATE budgets SET amount = ? WHERE budget_id = ? AND user_id = ?");
                    $stmt->bind_param("iii", $amount, $existing['budget_id'], $user_id);
                    $stmt->execute();
                    $_SESSION['flash_success'] = 'Cập nhật định mức ngân sách thành công!';
                } else {
                    $stmt = $con->prepare("INSERT INTO budgets (user_id, category_id, amount, budget_month, budget_year, last_alert_level) VALUES (?, ?, ?, ?, ?, 'NONE')");
                    $stmt->bind_param("iiiii", $user_id, $category_id, $amount, $b_month, $b_year);
                    $stmt->execute();
                    $_SESSION['flash_success'] = 'Thiết lập hạn mức ngân sách mới thành công!';
                }
                sync_budgets_after_tx_change($user_id, [['category_id' => $category_id, 'month' => $b_month, 'year' => $b_year]]);
            }
        }
        header("Location: budgets.php?month=$b_month&year=$b_year");
        exit();
    }

    if ($action === 'edit_budget') {
        $bid = (int)($_POST['budget_id'] ?? 0);
        $amount = parse_vnd_int($_POST['amount'] ?? 0);

        if ($amount > 0) {
            $b_stmt = $con->prepare("SELECT category_id, budget_month, budget_year FROM budgets WHERE budget_id = ? AND user_id = ?");
            $b_stmt->bind_param("ii", $bid, $user_id);
            $b_stmt->execute();
            $b_row = $b_stmt->get_result()->fetch_assoc();
            if ($b_row) {
                $stmt = $con->prepare("UPDATE budgets SET amount = ? WHERE budget_id = ? AND user_id = ?");
                $stmt->bind_param("iii", $amount, $bid, $user_id);
                $stmt->execute();
                sync_budgets_after_tx_change($user_id, [[
                    'category_id' => (int)$b_row['category_id'],
                    'month'       => (int)$b_row['budget_month'],
                    'year'        => (int)$b_row['budget_year'],
                ]]);
                $_SESSION['flash_success'] = 'Cập nhật hạn mức thành công!';
            }
        } else {
            $_SESSION['flash_error'] = 'Hạn mức phải lớn hơn 0 ₫!';
        }
        header("Location: budgets.php?month=$selected_month&year=$selected_year");
        exit();
    }

    if ($action === 'delete_budget') {
        $bid = (int)($_POST['budget_id'] ?? 0);
        $del = $con->prepare("DELETE FROM budgets WHERE budget_id = ? AND user_id = ?");
        $del->bind_param("ii", $bid, $user_id);
        $del->execute();
        $_SESSION['flash_success'] = 'Đã xóa hạn mức ngân sách!';
        header("Location: budgets.php?month=$selected_month&year=$selected_year");
        exit();
    }
}

// Lấy toàn bộ thẻ ngân sách qua hàm dùng chung (Một nguồn sự thật với Dashboard)
$budget_summary = get_user_budgets_for_month($user_id, $selected_month, $selected_year);
$budget_cards = $budget_summary['cards'];
$total_budget = $budget_summary['total_budget'];
$total_spent = $budget_summary['total_spent'];
$total_remaining = $budget_summary['total_remaining'];
$alert_count = $budget_summary['alert_count'];

// Lấy danh mục Chi tiêu (EXPENSE) để lập ngân sách
$exp_cat_stmt = $con->prepare("SELECT * FROM categories WHERE category_type = 'EXPENSE' AND (user_id IS NULL OR user_id = ?) ORDER BY category_name ASC");
$exp_cat_stmt->bind_param("i", $user_id);
$exp_cat_stmt->execute();
$expense_categories = $exp_cat_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = 'Quản lý ngân sách & Cảnh báo';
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
                        <li class="breadcrumb-item active" aria-current="page">Ngân sách</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Hạn Mức Ngân Sách Chi Tiêu</h3>
            </div>
            <div class="d-flex align-items-center gap-2">
                <form action="budgets.php" method="GET" class="d-flex gap-2 align-items-center">
                    <select name="month" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $selected_month === $m ? 'selected' : '' ?>>Tháng <?= $m ?></option>
                        <?php endfor; ?>
                    </select>
                    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php for ($y = 2025; $y <= 2027; $y++): ?>
                            <option value="<?= $y ?>" <?= $selected_year === $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </form>

                <button type="button" class="btn btn-warning fw-semibold text-dark shadow-sm" data-bs-toggle="modal" data-bs-target="#addBudgetModal">
                    <i class="bi bi-plus-circle-fill me-1"></i> Thiết Lập Ngân Sách
                </button>
            </div>
        </div>

        <?php require_once __DIR__ . '/includes/alerts.php'; ?>

        <!-- 4 Thẻ Tổng Quan Ngân Sách Tháng -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom p-3 border-start border-4 border-primary">
                    <span class="text-muted small fw-semibold">TỔNG ĐỊNH MỨC THÁNG <?= $selected_month ?>/<?= $selected_year ?></span>
                    <div class="fs-4 fw-bold text-primary mt-1"><?= format_vnd($total_budget) ?></div>
                    <div class="small text-muted mt-1"><?= count($budget_cards) ?> danh mục đã lập</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom p-3 border-start border-4 border-danger">
                    <span class="text-muted small fw-semibold">THỰC CHI CÁC DANH MỤC</span>
                    <div class="fs-4 fw-bold text-danger mt-1"><?= format_vnd($total_spent) ?></div>
                    <div class="small text-muted mt-1">Đạt <strong><?= $total_budget > 0 ? round(($total_spent / $total_budget) * 100, 1) : 0 ?>%</strong> hạn mức (không tính chuyển ví)</div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom p-3 border-start border-4 <?= $total_remaining >= 0 ? 'border-success' : 'border-danger' ?>">
                    <span class="text-muted small fw-semibold"><?= $total_remaining >= 0 ? 'DỰ PHÒNG CÒN LẠI' : 'ĐÃ VƯỢT QUÁ' ?></span>
                    <div class="fs-4 fw-bold <?= $total_remaining >= 0 ? 'text-success' : 'text-danger' ?> mt-1">
                        <?= format_vnd(abs($total_remaining)) ?>
                    </div>
                    <div class="small text-muted mt-1"><?= $total_remaining >= 0 ? 'Trong tầm kiểm soát' : 'Cần cắt giảm chi tiêu!' ?></div>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom p-3 border-start border-4 border-warning">
                    <span class="text-muted small fw-semibold">CẢNH BÁO CHI TIÊU</span>
                    <div class="fs-4 fw-bold text-warning mt-1"><?= $alert_count ?> Danh Mục</div>
                    <div class="small text-muted mt-1">Chạm mốc &ge; 80% hoặc 100%</div>
                </div>
            </div>
        </div>

        <!-- Danh Sách Thẻ Ngân Sách Từng Danh Mục -->
        <div class="row g-4">
            <?php if (empty($budget_cards)): ?>
                <div class="col-12">
                    <div class="card card-custom p-5 text-center text-muted">
                        <i class="bi bi-pie-chart fs-1 text-secondary mb-3"></i>
                        <h5>Chưa có ngân sách nào được thiết lập trong Tháng <?= $selected_month ?>/<?= $selected_year ?></h5>
                        <p class="small text-muted">Hãy thiết lập định mức chi tiêu cho các danh mục (Ăn uống, Giải trí, Hóa đơn...) để kiểm soát dòng tiền tốt hơn.</p>
                        <div>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBudgetModal">
                                <i class="bi bi-plus-lg me-1"></i> Thiết Lập Ngân Sách Đầu Tiên
                            </button>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($budget_cards as $b): ?>
                    <?php
                        $bar_class = $b['status'] === 'DANGER' ? 'bg-danger' : ($b['status'] === 'WARNING' ? 'bg-warning text-dark' : 'bg-success');
                        $badge_class = $b['status'] === 'DANGER' ? 'bg-danger text-white' : ($b['status'] === 'WARNING' ? 'bg-warning text-dark' : 'bg-success-subtle text-success border border-success-subtle');
                        $status_label = $b['status'] === 'DANGER' ? 'VƯỢT HẠN MỨC' : ($b['status'] === 'WARNING' ? 'Cảnh báo 80%' : 'An toàn');
                    ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="card card-custom h-100 p-4 shadow-sm border <?= $b['status'] === 'DANGER' ? 'border-danger border-2' : '' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge rounded-circle p-2" style="background-color: <?= $b['category_color'] ?: '#3b82f6' ?>20; color: <?= $b['category_color'] ?: '#3b82f6' ?>;">
                                        <i class="bi <?= $b['category_icon'] ?: 'bi-tag' ?> fs-5"></i>
                                    </span>
                                    <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($b['category_name']) ?></h5>
                                </div>
                                <span class="badge <?= $badge_class ?> px-2 py-1">
                                    <?= $status_label ?>
                                </span>
                            </div>

                            <div class="d-flex justify-content-between align-items-baseline mb-2">
                                <div>
                                    <span class="small text-muted">Đã chi:</span>
                                    <span class="fw-bold fs-5 text-dark ms-1"><?= format_vnd($b['spent']) ?></span>
                                </div>
                                <div class="text-end">
                                    <span class="small text-muted">Hạn mức:</span>
                                    <span class="fw-semibold text-secondary ms-1"><?= format_vnd($b['limit']) ?></span>
                                </div>
                            </div>

                            <div class="progress mb-2" style="height: 12px; border-radius: 6px;">
                                <div class="progress-bar <?= $bar_class ?>" role="progressbar" style="width: <?= min(100, $b['percentage']) ?>%;" aria-valuenow="<?= $b['percentage'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>

                            <div class="d-flex justify-content-between small text-muted mb-3">
                                <span>Tiến độ: <strong><?= $b['percentage'] ?>%</strong></span>
                                <?php if ($b['remaining'] >= 0): ?>
                                    <span class="text-success fw-semibold">Còn lại: <?= format_vnd($b['remaining']) ?></span>
                                <?php else: ?>
                                    <span class="text-danger fw-bold">Vượt: +<?= format_vnd(abs($b['remaining'])) ?></span>
                                <?php endif; ?>
                            </div>

                            <hr class="my-2 text-muted">

                            <div class="d-flex justify-content-end gap-2 pt-2">
                                <button class="btn btn-outline-secondary btn-sm" onclick="openEditBudgetModal(<?= $b['budget_id'] ?>, '<?= htmlspecialchars(addslashes($b['category_name'])) ?>', <?= $b['limit'] ?>)" title="Điều chỉnh hạn mức">
                                    <i class="bi bi-pencil me-1"></i> Điều chỉnh
                                </button>
                                <form action="budgets.php?month=<?= $selected_month ?>&year=<?= $selected_year ?>" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa ngân sách này?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_budget">
                                    <input type="hidden" name="budget_id" value="<?= $b['budget_id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Xóa">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- MODAL THIẾT LẬP NGÂN SÁCH MỚI -->
<div class="modal fade" id="addBudgetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-pie-chart-fill me-2"></i>Thiết Lập Ngân Sách Mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="budgets.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_budget">
                <div class="modal-body p-4">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Tháng</label>
                            <select class="form-select" name="budget_month" required>
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?= $m ?>" <?= $selected_month === $m ? 'selected' : '' ?>>Tháng <?= $m ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Năm</label>
                            <select class="form-select" name="budget_year" required>
                                <?php for ($y = 2025; $y <= 2027; $y++): ?>
                                    <option value="<?= $y ?>" <?= $selected_year === $y ? 'selected' : '' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Danh Mục Chi Tiêu <span class="text-danger">*</span></label>
                        <select class="form-select" name="category_id" required>
                            <?php foreach ($expense_categories as $ec): ?>
                                <option value="<?= $ec['category_id'] ?>">
                                    <?= htmlspecialchars($ec['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Hạn Mức Định Mức (₫) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control form-control-lg fw-bold" name="amount" min="10000" step="10000" required placeholder="vd: 3000000">
                        <div class="form-text">Hệ thống tự động cảnh báo một lần mỗi khi vượt ngưỡng &ge; 80% (Vàng) và &ge; 100% (Đỏ).</div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-warning fw-semibold text-dark">Lưu Ngân Sách</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL SỬA HẠN MỨC -->
<div class="modal fade" id="editBudgetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Điều Chỉnh Hạn Mức Ngân Sách</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="budgets.php?month=<?= $selected_month ?>&year=<?= $selected_year ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_budget">
                <input type="hidden" name="budget_id" id="editBudgetId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Danh Mục</label>
                        <input type="text" class="form-control bg-light" id="editCategoryName" readonly disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Hạn Mức Mới (₫) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control form-control-lg fw-bold" name="amount" id="editBudgetAmount" min="10000" step="10000" required>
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
function openEditBudgetModal(id, catName, amount) {
    document.getElementById('editBudgetId').value = id;
    document.getElementById('editCategoryName').value = catName;
    document.getElementById('editBudgetAmount').value = amount;
    new bootstrap.Modal(document.getElementById('editBudgetModal')).show();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
