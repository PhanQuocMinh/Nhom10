<?php
// admin/list_users.php - Quản lý Người dùng, Khóa/Mở khóa kèm CSRF & Nhật ký admin_logs
require_once __DIR__ . '/check_admin.php';

$admin_id = (int)$_SESSION['admin_id'];
$flash_msg = '';
$flash_type = '';

// Xử lý Khóa / Mở khóa tài khoản
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['target_user_id'])) {
    if (!verify_csrf_token()) {
        $flash_msg = 'CSRF token không hợp lệ!';
        $flash_type = 'danger';
    } else {
        $target_uid = (int)$_POST['target_user_id'];
        $act = $_POST['action'];
        $reason = trim($_POST['reason'] ?? '');

        if ($act === 'block' || $act === 'unblock') {
            $new_status = ($act === 'block') ? 'blocked' : 'active';
            $log_action = ($act === 'block') ? 'BLOCK_USER' : 'UNBLOCK_USER';
            if ($reason === '') {
                $reason = ($act === 'block') ? 'Quản trị viên tạm khóa tài khoản' : 'Quản trị viên mở khóa tài khoản';
            }

            $con->begin_transaction();
            try {
                $stmt = $con->prepare("UPDATE user_table SET user_status = ? WHERE user_id = ?");
                $stmt->bind_param("si", $new_status, $target_uid);
                $stmt->execute();

                $log_stmt = $con->prepare("INSERT INTO admin_logs (admin_id, target_user_id, action, reason) VALUES (?, ?, ?, ?)");
                $log_stmt->bind_param("iiss", $admin_id, $target_uid, $log_action, $reason);
                $log_stmt->execute();

                $con->commit();
                $flash_msg = ($act === 'block')
                    ? "Đã KHÓA thành công tài khoản người dùng ID #$target_uid và ghi nhật ký!"
                    : "Đã MỞ KHÓA thành công tài khoản người dùng ID #$target_uid và ghi nhật ký!";
                $flash_type = ($act === 'block') ? 'warning' : 'success';
            } catch (Throwable $e) {
                $con->rollback();
                $flash_msg = 'Lỗi thao tác: ' . $e->getMessage();
                $flash_type = 'danger';
            }
        }
    }
}

// Tìm kiếm người dùng (100% Prepared Statements)
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $like = '%' . $search . '%';
    $u_stmt = $con->prepare("
        SELECT u.*, COUNT(w.wallet_id) AS wallet_count, COALESCE(SUM(w.balance), 0) AS total_balance
        FROM user_table u
        LEFT JOIN wallets w ON u.user_id = w.user_id
        WHERE u.username LIKE ? OR u.user_email LIKE ? OR u.user_mobile LIKE ?
        GROUP BY u.user_id
        ORDER BY u.user_id ASC
    ");
    $u_stmt->bind_param("sss", $like, $like, $like);
} else {
    $u_stmt = $con->prepare("
        SELECT u.*, COUNT(w.wallet_id) AS wallet_count, COALESCE(SUM(w.balance), 0) AS total_balance
        FROM user_table u
        LEFT JOIN wallets w ON u.user_id = w.user_id
        GROUP BY u.user_id
        ORDER BY u.user_id ASC
    ");
}
$u_stmt->execute();
$users_rows = $u_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Lấy 10 nhật ký thao tác khóa/mở khóa gần đây
$logs_rows = $con->query("
    SELECT l.*, a.admin_name, u.username AS target_name, u.user_email AS target_email
    FROM admin_logs l
    JOIN admin_table a ON l.admin_id = a.admin_id
    JOIN user_table u ON l.target_user_id = u.user_id
    ORDER BY l.created_at DESC, l.log_id DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Người Dùng - Admin Portal</title>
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
                <li class="nav-item"><a class="nav-link active fw-semibold" href="list_users.php"><i class="bi bi-people me-1"></i> Quản lý Người dùng</a></li>
                <li class="nav-item"><a class="nav-link text-light" href="view_categories.php"><i class="bi bi-tags me-1"></i> Quản lý Danh mục</a></li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center gap-3">
                <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="../index.php" target="_blank"><i class="bi bi-box-arrow-up-right me-1"></i> Xem Giao Diện User</a></li>
                <li class="nav-item"><a class="btn btn-danger btn-sm" href="admin_logout.php"><i class="bi bi-box-arrow-right me-1"></i> Đăng xuất Admin</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid px-lg-4 py-4">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">Quản Lý Danh Sách Tài Khoản Người Dùng</h3>
            <p class="text-muted small mb-0">Theo dõi, kiểm tra số dư và phân quyền Khóa / Mở khóa tài khoản người dùng (kèm nhật ký hệ thống)</p>
        </div>
        <div>
            <form action="list_users.php" method="GET" class="d-flex gap-2">
                <div class="input-group">
                    <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Tìm tên, email, SĐT...">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Tìm</button>
                    <?php if ($search !== ''): ?>
                        <a href="list_users.php" class="btn btn-outline-secondary">Xóa tìm</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($flash_msg)): ?>
        <div class="alert alert-<?= $flash_type ?> alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="bi bi-info-circle-fill fs-5"></i>
            <div><?= htmlspecialchars($flash_msg) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">ID</th>
                        <th>Họ và Tên</th>
                        <th>Email</th>
                        <th>Số điện thoại</th>
                        <th>Số ví</th>
                        <th>Tổng số dư ví</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-3">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users_rows)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">Không tìm thấy người dùng nào phù hợp.</td></tr>
                    <?php else: ?>
                        <?php foreach ($users_rows as $u): ?>
                            <tr>
                                <td class="ps-3 fw-bold">#<?= $u['user_id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary fw-bold d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                            <?= strtoupper(substr($u['username'], 0, 1)) ?>
                                        </div>
                                        <span class="fw-semibold text-dark"><?= htmlspecialchars($u['username']) ?></span>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($u['user_email']) ?></td>
                                <td><?= htmlspecialchars($u['user_mobile'] ?: '-') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= $u['wallet_count'] ?> ví</span></td>
                                <td class="fw-bold text-primary"><?= format_vnd($u['total_balance']) ?></td>
                                <td>
                                    <?php if ($u['user_status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-check-circle me-1"></i>Hoạt động</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="bi bi-lock-fill me-1"></i>Đã Khóa</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-3">
                                    <?php if ($u['user_status'] === 'active'): ?>
                                        <form action="list_users.php" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn KHÓA tài khoản này không?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="block">
                                            <input type="hidden" name="target_user_id" value="<?= $u['user_id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-lock me-1"></i> Khóa tài khoản</button>
                                        </form>
                                    <?php else: ?>
                                        <form action="list_users.php" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn MỞ KHÓA tài khoản này?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="unblock">
                                            <input type="hidden" name="target_user_id" value="<?= $u['user_id'] ?>">
                                            <button type="submit" class="btn btn-outline-success btn-sm"><i class="bi bi-unlock me-1"></i> Mở khóa</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Nhật ký thao tác Khóa / Mở khóa của Admin -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-journal-text text-primary me-2"></i>Nhật Ký Thao Tác Quản Trị (Audit Log)</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Thời gian</th>
                        <th>Quản trị viên</th>
                        <th>Hành động</th>
                        <th>Người dùng mục tiêu</th>
                        <th>Lý do / Ghi chú</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs_rows)): ?>
                        <tr><td colspan="5" class="text-center py-3 text-muted">Chưa có thao tác khóa/mở khóa nào được ghi nhận.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs_rows as $l): ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= date('d/m/Y H:i:s', strtotime($l['created_at'])) ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($l['admin_name']) ?></td>
                                <td>
                                    <span class="badge <?= $l['action'] === 'BLOCK_USER' ? 'bg-danger' : 'bg-success' ?>">
                                        <?= $l['action'] === 'BLOCK_USER' ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($l['target_name']) ?> (<?= htmlspecialchars($l['target_email']) ?>)</td>
                                <td class="text-muted"><?= htmlspecialchars($l['reason'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
