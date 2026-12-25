<?php
// users/forgot_password.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../models/connect.php';
require_once __DIR__ . '/../models/functions.php';

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $error_msg = 'Phiên biểu mẫu hết hạn, vui lòng tải lại trang!';
    } else {
    $email = trim($_POST['user_email'] ?? '');
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if (empty($email) || empty($new_pass)) {
        $error_msg = 'Vui lòng điền đầy đủ các thông tin!';
    } elseif (strlen($new_pass) < 6) {
        $error_msg = 'Mật khẩu mới phải có tối thiểu 6 ký tự!';
    } elseif ($new_pass !== $confirm_pass) {
        $error_msg = 'Mật khẩu xác nhận không khớp!';
    } else {
        $stmt = $con->prepare("SELECT user_id, username FROM user_table WHERE user_email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            $error_msg = 'Không tìm thấy tài khoản với địa chỉ Email này!';
        } else {
            $new_hash = password_hash($new_pass, PASSWORD_BCRYPT);
            $up = $con->prepare("UPDATE user_table SET user_password = ? WHERE user_id = ?");
            $up->bind_param("si", $new_hash, $user['user_id']);
            if ($up->execute()) {
                $success_msg = "Mật khẩu của tài khoản {$user['username']} đã được đặt lại thành công! Bạn có thể đăng nhập ngay bây giờ.";
            } else {
                $error_msg = 'Lỗi hệ thống: ' . $con->error;
            }
        }
    }
    }
}

$page_title = 'Quên mật khẩu';
$is_in_subfolder = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="main-content py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card card-custom p-4 shadow-sm border-0">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex p-3 rounded-circle bg-info bg-opacity-10 text-info mb-3">
                            <i class="bi bi-key-fill fs-2"></i>
                        </div>
                        <h4 class="fw-bold text-dark">Khôi Phục Mật Khẩu</h4>
                        <p class="text-muted small">Nhập email đăng ký và thiết lập mật khẩu mới</p>
                    </div>

                    <?php if (!empty($success_msg)): ?>
                        <div class="alert alert-success d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-check-circle-fill fs-5"></i>
                            <div><?= htmlspecialchars($success_msg) ?></div>
                        </div>
                        <div class="d-grid">
                            <a href="login.php" class="btn btn-custom-primary">Quay lại Đăng nhập</a>
                        </div>
                    <?php else: ?>
                        <?php if (!empty($error_msg)): ?>
                            <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
                                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                                <div><?= htmlspecialchars($error_msg) ?></div>
                            </div>
                        <?php endif; ?>

                        <form action="forgot_password.php" method="POST">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="user_email" class="form-label fw-semibold">Email tài khoản</label>
                                <input type="email" class="form-control" id="user_email" name="user_email" required placeholder="user1@gmail.com">
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label fw-semibold">Mật khẩu mới</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required placeholder="Tối thiểu 6 ký tự">
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label fw-semibold">Xác nhận mật khẩu mới</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required placeholder="Nhập lại mật khẩu mới">
                            </div>
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-custom-primary">Đặt Lại Mật Khẩu</button>
                            </div>
                        </form>
                        <div class="text-center small">
                            <a href="login.php" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Quay lại trang Đăng nhập</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
