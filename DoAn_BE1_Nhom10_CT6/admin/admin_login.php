<?php
// admin/admin_login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../models/connect.php';
require_once __DIR__ . '/../models/functions.php';

// Nếu đã đăng nhập admin, vào thẳng admin/index.php
if (is_admin_logged_in()) {
    header("Location: index.php");
    exit();
}

$error_message = '';
if (isset($_SESSION['admin_flash_error'])) {
    $error_message = $_SESSION['admin_flash_error'];
    unset($_SESSION['admin_flash_error']);
}

$email_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_val = trim($_POST['admin_email'] ?? '');
    $password = $_POST['admin_password'] ?? '';

    if (empty($email_val) || empty($password)) {
        $error_message = 'Vui lòng nhập đầy đủ Email và Mật khẩu Quản trị!';
    } else {
        $stmt = $con->prepare("SELECT * FROM admin_table WHERE admin_email = ?");
        $stmt->bind_param("s", $email_val);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();

        if (!$admin || !password_verify($password, $admin['admin_password'])) {
            $error_message = 'Tài khoản hoặc mật khẩu Quản trị viên không chính xác!';
        } else {
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['admin_name'] = $admin['admin_name'];
            $_SESSION['admin_email'] = $admin['admin_email'];
            $_SESSION['admin_role'] = 'ADMIN';

            header("Location: index.php");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cổng Quản Trị Hệ Thống - Admin Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .admin-card {
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        .admin-header {
            background: linear-gradient(135deg, #1e3a8a 0%, #0f172a 100%);
            color: #ffffff;
            padding: 2rem 1.5rem;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">

            <div class="card admin-card border-0 mb-4">
                <div class="admin-header">
                    <div class="d-inline-flex p-3 rounded-circle bg-danger bg-opacity-25 text-danger mb-3">
                        <i class="bi bi-shield-lock-fill fs-1 text-white"></i>
                    </div>
                    <h3 class="fw-bold mb-1">CỔNG QUẢN TRỊ ADMIN</h3>
                    <p class="small text-light text-opacity-75 mb-0">Hệ Thống Quản Lý Tài Chính (DoAn_BE1)</p>
                </div>

                <div class="card-body p-4 p-md-5">
                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                            <div><?= htmlspecialchars($error_message) ?></div>
                        </div>
                    <?php endif; ?>

                    <form action="admin_login.php" method="POST" id="adminLoginForm">
                        <div class="mb-3">
                            <label for="admin_email" class="form-label fw-semibold">Email Quản trị <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="admin_email" name="admin_email" required 
                                       value="<?= htmlspecialchars($email_val) ?>" placeholder="admin@gmail.com">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="admin_password" class="form-label fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-key"></i></span>
                                <input type="password" class="form-control" id="admin_password" name="admin_password" required 
                                       placeholder="••••••••">
                            </div>
                        </div>

                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-danger py-2 fw-semibold">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Đăng Nhập Quản Trị
                            </button>
                        </div>
                    </form>

                    <div class="text-center pt-2">
                        <a href="../users/login.php" class="text-muted small text-decoration-none">
                            <i class="bi bi-arrow-left"></i> Quay lại Đăng nhập Người dùng
                        </a>
                    </div>
                </div>
            </div>

            <?php if (defined('APP_DEMO') && APP_DEMO === true): ?>
            <!-- Nút 1-Click Demo Login cho Giảng viên (Chỉ bật khi APP_DEMO=true) -->
            <div class="card border-0 bg-dark text-white p-3 rounded-3 shadow">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small fw-bold text-warning"><i class="bi bi-lightning-charge-fill me-1"></i> 1-CLICK DEMO CHO GIẢNG VIÊN</span>
                    <span class="badge bg-danger">ADMIN</span>
                </div>
                <p class="small text-secondary mb-2" style="font-size: 0.8rem;">
                    Bấm nút dưới đây để tự động điền thông tin và đăng nhập ngay vào giao diện Admin:
                </p>
                <button type="button" class="btn btn-warning btn-sm fw-semibold" onclick="quickFillAdmin()">
                    <i class="bi bi-shield-check"></i> Đăng nhập ngay: admin@gmail.com
                </button>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
function quickFillAdmin() {
    document.getElementById('admin_email').value = 'admin@gmail.com';
    document.getElementById('admin_password').value = 'Admin@123456';
    document.getElementById('adminLoginForm').submit();
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
