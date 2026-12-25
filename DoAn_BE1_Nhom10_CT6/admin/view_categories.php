<?php
// admin/view_categories.php - Quản lý danh mục chuẩn hệ thống + budget_group (50/30/20) + CSRF + Ràng buộc xóa
require_once __DIR__ . '/check_admin.php';

$flash_msg = '';
$flash_type = '';

// XỬ LÝ POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token()) {
        $flash_msg = 'CSRF token không hợp lệ!';
        $flash_type = 'danger';
    } else {
        $action = $_POST['action'];

        if ($action === 'add_category') {
            $c_name = trim($_POST['category_name'] ?? '');
            $c_type = ($_POST['category_type'] ?? '') === 'INCOME' ? 'INCOME' : 'EXPENSE';
            $b_group = in_array($_POST['budget_group'] ?? '', ['NEEDS', 'WANTS', 'SAVINGS'], true) ? $_POST['budget_group'] : 'WANTS';
            $c_icon = trim($_POST['category_icon'] ?? 'bi-tag-fill');
            $c_color = trim($_POST['category_color'] ?? '#3B82F6');

            if ($c_name !== '') {
                $stmt = $con->prepare("INSERT INTO categories (category_name, category_type, budget_group, category_icon, category_color, is_system) VALUES (?, ?, ?, ?, ?, 1)");
                $stmt->bind_param("sssss", $c_name, $c_type, $b_group, $c_icon, $c_color);
                if ($stmt->execute()) {
                    $flash_msg = "Thêm danh mục chuẩn \"$c_name\" thành công!";
                    $flash_type = 'success';
                } else {
                    $flash_msg = 'Lỗi thêm danh mục: ' . $con->error;
                    $flash_type = 'danger';
                }
            }
        }

        if ($action === 'edit_category') {
            $cid = (int)($_POST['category_id'] ?? 0);
            $c_name = trim($_POST['category_name'] ?? '');
            $c_type = ($_POST['category_type'] ?? '') === 'INCOME' ? 'INCOME' : 'EXPENSE';
            $b_group = in_array($_POST['budget_group'] ?? '', ['NEEDS', 'WANTS', 'SAVINGS'], true) ? $_POST['budget_group'] : 'WANTS';
            $c_icon = trim($_POST['category_icon'] ?? 'bi-tag-fill');
            $c_color = trim($_POST['category_color'] ?? '#3B82F6');

            if ($c_name !== '') {
                $stmt = $con->prepare("UPDATE categories SET category_name = ?, category_type = ?, budget_group = ?, category_icon = ?, category_color = ? WHERE category_id = ?");
                $stmt->bind_param("sssssi", $c_name, $c_type, $b_group, $c_icon, $c_color, $cid);
                if ($stmt->execute()) {
                    $flash_msg = 'Cập nhật danh mục thành công!';
                    $flash_type = 'success';
                }
            }
        }

        if ($action === 'delete_category') {
            $cid = (int)($_POST['category_id'] ?? 0);
            // Kiểm tra giao dịch VÀ ngân sách liên kết trước khi xóa
            $tx_stmt = $con->prepare("SELECT COUNT(*) AS total FROM transactions WHERE category_id = ?");
            $tx_stmt->bind_param("i", $cid);
            $tx_stmt->execute();
            $tx_cnt = (int)$tx_stmt->get_result()->fetch_assoc()['total'];

            $bg_stmt = $con->prepare("SELECT COUNT(*) AS total FROM budgets WHERE category_id = ?");
            $bg_stmt->bind_param("i", $cid);
            $bg_stmt->execute();
            $bg_cnt = (int)$bg_stmt->get_result()->fetch_assoc()['total'];

            if ($tx_cnt > 0 || $bg_cnt > 0) {
                $flash_msg = "Không thể xóa! Đang có $tx_cnt giao dịch và $bg_cnt ngân sách liên kết với danh mục này.";
                $flash_type = 'danger';
            } else {
                $del = $con->prepare("DELETE FROM categories WHERE category_id = ?");
                $del->bind_param("i", $cid);
                $del->execute();
                $flash_msg = 'Đã xóa danh mục thành công!';
                $flash_type = 'success';
            }
        }
    }
}

$categories_rows = $con->query("
    SELECT c.*,
           (SELECT COUNT(*) FROM transactions t WHERE t.category_id = c.category_id) AS tx_count,
           (SELECT COUNT(*) FROM budgets b WHERE b.category_id = c.category_id) AS budget_count
    FROM categories c
    ORDER BY c.category_type ASC, c.category_name ASC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Danh Mục - Admin Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background-color: #f1f5f9; }
        .admin-nav { background-color: #0f172a; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark admin-nav sticky-top py-3">
    <div class="container-fluid px-lg-4">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-shield-lock text-danger fs-4"></i>
            <span>ADMIN <span class="text-danger">PORTAL</span></span>
        </a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto ms-lg-3">
                <li class="nav-item"><a class="nav-link text-light" href="index.php"><i class="bi bi-speedometer2 me-1"></i> Tổng quan</a></li>
                <li class="nav-item"><a class="nav-link text-light" href="list_users.php"><i class="bi bi-people me-1"></i> Người dùng</a></li>
                <li class="nav-item"><a class="nav-link active fw-semibold" href="view_categories.php"><i class="bi bi-tags me-1"></i> Quản lý Danh mục</a></li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center gap-3">
                <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="../index.php" target="_blank"><i class="bi bi-box-arrow-up-right me-1"></i> Xem Giao Diện User</a></li>
                <li class="nav-item"><a class="btn btn-danger btn-sm" href="admin_logout.php"><i class="bi bi-box-arrow-right me-1"></i> Đăng xuất</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid px-lg-4 py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">Quản Lý Danh Mục Chuẩn Hệ Thống</h3>
            <p class="text-muted small mb-0">Cấu hình danh mục Thu/Chi &amp; Nhóm quy tắc 50/30/20 (<code>NEEDS</code> / <code>WANTS</code> / <code>SAVINGS</code>)</p>
        </div>
        <div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                <i class="bi bi-plus-lg me-1"></i> Thêm Danh Mục Mới
            </button>
        </div>
    </div>

    <?php if (!empty($flash_msg)): ?>
        <div class="alert alert-<?= $flash_type ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-info-circle-fill me-1"></i> <?= htmlspecialchars($flash_msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">ID</th>
                        <th>Biểu tượng &amp; Tên danh mục</th>
                        <th>Loại</th>
                        <th>Nhóm 50/30/20</th>
                        <th>Màu sắc</th>
                        <th>Liên kết dữ liệu</th>
                        <th class="text-end pe-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories_rows as $c): ?>
                        <?php $is_in_use = ((int)$c['tx_count'] > 0 || (int)$c['budget_count'] > 0); ?>
                        <tr>
                            <td class="ps-3 fw-bold">#<?= $c['category_id'] ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge rounded-circle p-2" style="background-color: <?= $c['category_color'] ?>25; color: <?= $c['category_color'] ?>;">
                                        <i class="bi <?= $c['category_icon'] ?: 'bi-tag' ?> fs-5"></i>
                                    </span>
                                    <span class="fw-semibold text-dark"><?= htmlspecialchars($c['category_name']) ?></span>
                                </div>
                            </td>
                            <td>
                                <?php if ($c['category_type'] === 'INCOME'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Khoản Thu (+)</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Khoản Chi (-)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $c['budget_group'] === 'NEEDS' ? 'bg-primary' : ($c['budget_group'] === 'SAVINGS' ? 'bg-success' : 'bg-warning text-dark') ?>">
                                    <?= htmlspecialchars($c['budget_group'] ?? 'WANTS') ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="d-inline-block rounded-circle border" style="width: 18px; height: 18px; background-color: <?= $c['category_color'] ?>;"></span>
                                    <code><?= $c['category_color'] ?></code>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= $c['tx_count'] ?> GD &bull; <?= $c['budget_count'] ?> NS</span>
                            </td>
                            <td class="text-end pe-3">
                                <button class="btn btn-outline-secondary btn-sm" onclick='openEditCatModal(<?= htmlspecialchars(json_encode($c), ENT_QUOTES, "UTF-8") ?>)' title="Sửa">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if (!$is_in_use): ?>
                                    <form action="view_categories.php" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa danh mục này?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_category">
                                        <input type="hidden" name="category_id" value="<?= $c['category_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Xóa">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- MODAL THÊM DANH MỤC -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-lg me-2"></i>Thêm Danh Mục Mới</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="view_categories.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_category">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên Danh Mục <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="category_name" required placeholder="vd: Du lịch, Thú cưng...">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Loại Danh Mục</label>
                            <select class="form-select" name="category_type" required>
                                <option value="EXPENSE">Khoản Chi Tiêu (-)</option>
                                <option value="INCOME">Khoản Thu Nhập (+)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Nhóm 50/30/20</label>
                            <select class="form-select" name="budget_group" required>
                                <option value="NEEDS">Thiết yếu (NEEDS - 50%)</option>
                                <option value="WANTS" selected>Mong muốn (WANTS - 30%)</option>
                                <option value="SAVINGS">Tiết kiệm (SAVINGS - 20%)</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Icon Bootstrap</label>
                        <input type="text" class="form-control" name="category_icon" value="bi-tag-fill" placeholder="bi-cup-hot-fill, bi-airplane...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mã Màu Sắc</label>
                        <input type="color" class="form-control form-control-color w-100" name="category_color" value="#3B82F6">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu Danh Mục</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL SỬA DANH MỤC -->
<div class="modal fade" id="editCatModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Sửa Danh Mục</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="view_categories.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_category">
                <input type="hidden" name="category_id" id="editCatId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên Danh Mục</label>
                        <input type="text" class="form-control" name="category_name" id="editCatName" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Loại Danh Mục</label>
                            <select class="form-select" name="category_type" id="editCatType" required>
                                <option value="EXPENSE">Khoản Chi Tiêu (-)</option>
                                <option value="INCOME">Khoản Thu Nhập (+)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Nhóm 50/30/20</label>
                            <select class="form-select" name="budget_group" id="editBudgetGroup" required>
                                <option value="NEEDS">Thiết yếu (NEEDS - 50%)</option>
                                <option value="WANTS">Mong muốn (WANTS - 30%)</option>
                                <option value="SAVINGS">Tiết kiệm (SAVINGS - 20%)</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Icon Bootstrap</label>
                        <input type="text" class="form-control" name="category_icon" id="editCatIcon" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mã Màu Sắc</label>
                        <input type="color" class="form-control form-control-color w-100" name="category_color" id="editCatColor">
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
function openEditCatModal(cat) {
    document.getElementById('editCatId').value = cat.category_id;
    document.getElementById('editCatName').value = cat.category_name;
    document.getElementById('editCatType').value = cat.category_type;
    document.getElementById('editBudgetGroup').value = cat.budget_group || 'WANTS';
    document.getElementById('editCatIcon').value = cat.category_icon || 'bi-tag-fill';
    document.getElementById('editCatColor').value = cat.category_color || '#3B82F6';
    new bootstrap.Modal(document.getElementById('editCatModal')).show();
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
