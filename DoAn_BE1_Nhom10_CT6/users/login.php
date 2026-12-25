<?php
// users/login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../models/connect.php';
require_once __DIR__ . '/../models/functions.php';

// Nếu đã đăng nhập, chuyển về trang chủ
if (is_logged_in()) {
    header("Location: ../index.php");
    exit();
}

$error_message = '';
$email_val = '';

// Xử lý gửi form đăng nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_val = trim($_POST['user_email'] ?? '');
    $password = $_POST['user_password'] ?? '';

    if (empty($email_val) || empty($password)) {
        $error_message = 'Vui lòng nhập đầy đủ Email và Mật khẩu!';
    } else {
        $stmt = $con->prepare("SELECT * FROM user_table WHERE user_email = ?");
        $stmt->bind_param("s", $email_val);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            $error_message = 'Tài khoản Email không tồn tại trong hệ thống!';
        } elseif ($user['user_status'] === 'blocked') {
            $error_message = 'Tài khoản này đang bị KHÓA bởi Quản trị viên!';
        } elseif (!password_verify($password, $user['user_password'])) {
            $error_message = 'Mật khẩu đăng nhập không chính xác!';
        } else {
            // Đăng nhập thành công
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_email'] = $user['user_email'];
            $_SESSION['user_image'] = $user['user_image'] ?? 'default_avatar.png';
            $_SESSION['user_role'] = 'USER';

            $_SESSION['flash_success'] = "Chào mừng {$user['username']} quay trở lại!";
            header("Location: ../index.php");
            exit();
        }
    }
}

$page_title = 'Đăng nhập người dùng';
$is_in_subfolder = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="main-content py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                
                <?php require_once __DIR__ . '/../includes/alerts.php'; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <div><?= htmlspecialchars($error_message) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card card-custom p-4 shadow-sm border-0 mb-4">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex p-3 rounded-circle bg-primary bg-opacity-10 text-primary mb-3">
                            <i class="bi bi-wallet2 fs-2"></i>
                        </div>
                        <h3 class="fw-bold text-dark">Đăng Nhập</h3>
                        <p class="text-muted small">Quản lý tài chính cá nhân & chi tiêu nhóm thông minh</p>
                    </div>

                    <form action="login.php" method="POST" id="loginForm">
                        <div class="mb-3">
                            <label for="user_email" class="form-label fw-semibold">Địa chỉ Email <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                                <input type="email" class="form-control border-start-0" id="user_email" name="user_email" required 
                                       value="<?= htmlspecialchars($email_val) ?>" placeholder="vd: user1@gmail.com">
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <label for="user_password" class="form-label fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
                                <a href="forgot_password.php" class="small text-decoration-none text-primary">Quên mật khẩu?</a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                                <input type="password" class="form-control border-start-0" id="user_password" name="user_password" required 
                                       placeholder="••••••••">
                            </div>
                        </div>

                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-custom-primary py-2 fw-semibold">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Đăng Nhập
                            </button>
                        </div>
                    </form>

                    <div class="text-center small text-muted">
                        Chưa có tài khoản? <a href="registration.php" class="text-primary fw-semibold text-decoration-none">Đăng ký tài khoản mới</a>
                    </div>
                </div>

                <?php if (defined('APP_DEMO') && APP_DEMO === true): ?>
                <!-- KHỐI 1-CLICK DEMO CHO GIẢNG VIÊN & HỘI ĐỒNG (Chỉ bật khi APP_DEMO=true) -->
                <div class="card border-0 bg-light p-3 rounded-3 shadow-sm">
                    <div class="d-flex align-items-center gap-2 mb-2 text-primary fw-bold small">
                        <i class="bi bi-lightning-charge-fill text-warning"></i>
                        <span>ĐĂNG NHẬP NHANH DEMO (1-CLICK)</span>
                    </div>
                    <p class="text-muted small mb-2" style="font-size: 0.8rem;">
                        Nhấn vào các tài khoản bên dưới để tự động điền thông tin và kiểm thử chức năng:
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm flex-fill" onclick="quickFill('user1@gmail.com', 'User@123456')">
                            <i class="bi bi-person-fill"></i> Phan Quốc Minh (Trưởng nhóm)
                        </button>
                        <button type="button" class="btn btn-outline-info btn-sm flex-fill" onclick="quickFill('user2@gmail.com', 'User@123456')">
                            <i class="bi bi-person"></i> Chu Văn Chiến (Thành viên)
                        </button>
                        <button type="button" class="btn btn-outline-success btn-sm flex-fill" onclick="quickFill('user3@gmail.com', 'User@123456')">
                            <i class="bi bi-person"></i> Thành viên Demo 3
                        </button>
                    </div>
                    <div class="mt-2 pt-2 border-top text-center">
                        <a href="../admin/admin_login.php" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-shield-lock-fill"></i> Chuyển sang Cổng Quản Trị Admin
                        </a>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<script>
function quickFill(email, pass) {
    document.getElementById('user_email').value = email;
    document.getElementById('user_password').value = pass;
    document.getElementById('loginForm').submit();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
