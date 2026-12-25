<?php
// admin/index.php
require_once __DIR__ . '/check_admin.php';

// Truy vấn các chỉ số thống kê vĩ mô (dùng chung hàm với tầng models)
$sys_stats = get_admin_system_stats();
$total_users = $sys_stats['total_users'];
$active_users = $sys_stats['active_users'];
$blocked_users = $sys_stats['blocked_users'];
$total_wallets = $sys_stats['total_wallets'];
$total_transactions = $sys_stats['total_transactions'];
$total_groups = $sys_stats['total_groups'];

// Danh sách 5 người dùng gần đây
$recent_users = $con->query("
    SELECT u.*, COUNT(w.wallet_id) AS wallet_count 
    FROM user_table u 
    LEFT JOIN wallets w ON u.user_id = w.user_id 
    GROUP BY u.user_id 
    ORDER BY u.user_id DESC 
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bảng Điều Khiển Quản Trị - Personal Finance Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f1f5f9;
        }
        .admin-nav {
            background-color: #0f172a;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .card-stat {
            border: none;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            transition: transform 0.2s;
        }
        .card-stat:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

<!-- Navbar Admin -->
<nav class="navbar navbar-expand-lg navbar-dark admin-nav sticky-top py-3">
    <div class="container-fluid px-lg-4">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-shield-lock text-danger fs-4"></i>
            <span>ADMIN <span class="text-danger">PORTAL</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="adminNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link active fw-semibold" href="index.php">
                        <i class="bi bi-speedometer2 me-1"></i> Tổng quan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="list_users.php">
                        <i class="bi bi-people me-1"></i> Quản lý Người dùng
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="view_categories.php">
                        <i class="bi bi-tags me-1"></i> Quản lý Danh mục
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto align-items-center gap-3">
                <li class="nav-item">
                    <a class="btn btn-outline-light btn-sm" href="../index.php" target="_blank">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Xem Giao Diện User
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                        <span class="badge bg-danger">ADMIN</span>
                        <span><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                        <li>
                            <a class="dropdown-item py-2 text-danger" href="admin_logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Đăng xuất Admin
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container-fluid px-lg-4 py-4">

    <!-- Header chào mừng -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">Bảng Điều Khiển Quản Trị Hệ Thống</h3>
            <p class="text-muted small mb-0">Giám sát và kiểm soát hoạt động toàn diện nền tảng Personal Finance Tracker</p>
        </div>
        <div>
            <a href="list_users.php" class="btn btn-primary btn-sm">
                <i class="bi bi-people-fill me-1"></i> Quản Lý Danh Sách User
            </a>
        </div>
    </div>

    <!-- 6 Thẻ Thống kê Chỉ số Vĩ mô -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-stat p-3 bg-white border-start border-4 border-primary">
                <div class="text-muted small fw-semibold">Tổng Người Dùng</div>
                <div class="fs-3 fw-bold text-dark mt-1"><?= $total_users ?></div>
                <div class="small text-primary"><i class="bi bi-person-check me-1"></i>Hệ thống</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-stat p-3 bg-white border-start border-4 border-success">
                <div class="text-muted small fw-semibold">User Hoạt Động</div>
                <div class="fs-3 fw-bold text-success mt-1"><?= $active_users ?></div>
                <div class="small text-success"><i class="bi bi-check-circle me-1"></i>Bình thường</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-stat p-3 bg-white border-start border-4 border-danger">
                <div class="text-muted small fw-semibold">User Bị Khóa</div>
                <div class="fs-3 fw-bold text-danger mt-1"><?= $blocked_users ?></div>
                <div class="small text-danger"><i class="bi bi-lock me-1"></i>Tạm đình chỉ</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-stat p-3 bg-white border-start border-4 border-info">
                <div class="text-muted small fw-semibold">Tổng Số Ví</div>
                <div class="fs-3 fw-bold text-info mt-1"><?= $total_wallets ?></div>
                <div class="small text-info"><i class="bi bi-wallet2 me-1"></i>Ví tài chính</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-stat p-3 bg-white border-start border-4 border-warning">
                <div class="text-muted small fw-semibold">Tổng Giao Dịch</div>
                <div class="fs-3 fw-bold text-warning mt-1"><?= $total_transactions ?></div>
                <div class="small text-muted"><i class="bi bi-arrow-left-right me-1"></i>Thu / Chi</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-stat p-3 bg-white border-start border-4 border-secondary">
                <div class="text-muted small fw-semibold">Nhóm Chi Tiêu</div>
                <div class="fs-3 fw-bold text-dark mt-1"><?= $total_groups ?></div>
                <div class="small text-muted"><i class="bi bi-people me-1"></i>Nhóm hoạt động</div>
            </div>
        </div>
    </div>

    <!-- Bảng người dùng gần đây & Thông tin máy chủ -->
    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-person-lines-fill text-primary me-2"></i>Người Dùng Mới Nhất</h5>
                    <a href="list_users.php" class="btn btn-outline-primary btn-sm">Xem tất cả</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Họ và Tên</th>
                                <th>Email</th>
                                <th>Số điện thoại</th>
                                <th>Số ví</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($u = $recent_users->fetch_assoc()): ?>
                                <tr>
                                    <td class="fw-bold">#<?= $u['user_id'] ?></td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($u['username']) ?></div>
                                    </td>
                                    <td><?= htmlspecialchars($u['user_email']) ?></td>
                                    <td><?= htmlspecialchars($u['user_mobile'] ?: '-') ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= $u['wallet_count'] ?> ví</span></td>
                                    <td>
                                        <?php if ($u['user_status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Hoạt động</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">Đã khóa</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Cột phải: Thông tin hạ tầng Server XAMPP -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-hdd-network-fill text-info me-2"></i>Thông Tin Hệ Thống</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush small">
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Web Server:</span>
                            <span class="fw-semibold">Apache / XAMPP Windows</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">PHP Version:</span>
                            <span class="badge bg-primary"><?= phpversion() ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Database Engine:</span>
                            <span class="badge bg-info">MariaDB (MySQLi)</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">CSDL:</span>
                            <span class="fw-semibold">personal_finance</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Charset:</span>
                            <span class="fw-semibold">utf8mb4</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between px-0">
                            <span class="text-muted">Múi giờ:</span>
                            <span class="fw-semibold">Asia/Ho_Chi_Minh</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
