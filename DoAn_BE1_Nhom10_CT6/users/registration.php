<?php
// users/registration.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../models/connect.php';
require_once __DIR__ . '/../models/functions.php';

if (is_logged_in()) {
    header("Location: ../index.php");
    exit();
}

$error_message = '';
$username_val = '';
$email_val = '';
$phone_val = '';
$bank_bin_val = '';
$bank_acc_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_val = trim($_POST['username'] ?? '');
    $email_val = trim($_POST['user_email'] ?? '');
    $phone_val = trim($_POST['user_phone'] ?? '');
    $bank_bin_val = trim($_POST['bank_bin'] ?? '');
    $bank_acc_val = trim($_POST['bank_account_no'] ?? '');
    $password = $_POST['user_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($username_val) || empty($email_val) || empty($password)) {
        $error_message = 'Vui lòng điền đầy đủ các trường bắt buộc!';
    } elseif (!filter_var($email_val, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Địa chỉ Email không hợp lệ!';
    } elseif (strlen($password) < 6) {
        $error_message = 'Mật khẩu phải có độ dài tối thiểu 6 ký tự!';
    } elseif ($password !== $confirm_password) {
        $error_message = 'Mật khẩu xác nhận không trùng khớp!';
    } else {
        // Kiểm tra email đã tồn tại hay chưa
        $check_stmt = $con->prepare("SELECT user_id FROM user_table WHERE user_email = ?");
        $check_stmt->bind_param("s", $email_val);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $error_message = 'Địa chỉ Email này đã được đăng ký trong hệ thống!';
        } else {
            // Bọc trong DB Transaction: tạo user + QR mặc định (nếu có) + Ví tiền mặt + Thông báo chào mừng
            $hashed_pass = password_hash($password, PASSWORD_BCRYPT);
            $has_bank_input = !empty($bank_bin_val) && !empty($bank_acc_val);
            $bank_name_val = $has_bank_input ? get_bank_by_bin($bank_bin_val)['name'] : null;
            $bank_acc_name_val = $has_bank_input ? mb_strtoupper($username_val, 'UTF-8') : null;
            $ins_bin = $has_bank_input ? $bank_bin_val : null;
            $ins_acc = $has_bank_input ? $bank_acc_val : null;

            $con->begin_transaction();
            try {
                $ins_user = $con->prepare("INSERT INTO user_table (username, user_email, user_password, user_mobile, user_status, bank_bin, bank_name, bank_account_no, bank_account_name) VALUES (?, ?, ?, ?, 'active', ?, ?, ?, ?)");
                $ins_user->bind_param("ssssssss", $username_val, $email_val, $hashed_pass, $phone_val, $ins_bin, $bank_name_val, $ins_acc, $bank_acc_name_val);
                $ins_user->execute();
                $new_uid = (int)$con->insert_id;

                if ($has_bank_input) {
                    $qr_label = $bank_name_val . ' - Cá nhân';
                    $def_note = 'THANH TOAN';
                    $ins_qr = $con->prepare("INSERT INTO user_qr_codes (user_id, qr_label, qr_source, bank_bin, bank_name, account_no, account_name, default_amount, default_note, is_default) VALUES (?, ?, 'VIETQR', ?, ?, ?, ?, 0, ?, 1)");
                    $ins_qr->bind_param("issssss", $new_uid, $qr_label, $ins_bin, $bank_name_val, $ins_acc, $bank_acc_name_val, $def_note);
                    $ins_qr->execute();
                }

                // Tự động tạo ví tiền mặt mặc định (initial_balance = 0, balance = 0)
                $ins_wallet = $con->prepare("INSERT INTO wallets (user_id, wallet_name, wallet_type, balance, initial_balance, is_default) VALUES (?, 'Ví Tiền Mặt', 'CASH', 0, 0, 1)");
                $ins_wallet->bind_param("i", $new_uid);
                $ins_wallet->execute();

                // Tạo thông báo chào mừng
                $ins_noti = $con->prepare("INSERT INTO notifications (user_id, title, message, type, target_url) VALUES (?, 'Chào mừng thành viên mới!', 'Chúc mừng bạn đã gia nhập Personal Finance Tracker. Hãy bắt đầu ghi nhận các khoản thu chi đầu tiên nhé!', 'SYSTEM', 'index.php')");
                $ins_noti->bind_param("i", $new_uid);
                $ins_noti->execute();

                $con->commit();
                $_SESSION['flash_success'] = 'Đăng ký tài khoản thành công! Vui lòng đăng nhập để bắt đầu.';
                header("Location: login.php");
                exit();
            } catch (Throwable $e) {
                $con->rollback();
                $error_message = 'Có lỗi xảy ra trong quá trình đăng ký: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Đăng ký tài khoản';
$is_in_subfolder = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="main-content py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">

                <?php require_once __DIR__ . '/../includes/alerts.php'; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <div><?= htmlspecialchars($error_message) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card card-custom p-4 shadow-sm border-0">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex p-3 rounded-circle bg-warning bg-opacity-10 text-warning mb-3">
                            <i class="bi bi-person-plus-fill fs-2"></i>
                        </div>
                        <h3 class="fw-bold text-dark">Đăng Ký Tài Khoản</h3>
                        <p class="text-muted small">Tạo tài khoản miễn phí để quản lý tài chính thông minh</p>
                    </div>

                    <form action="registration.php" method="POST">
                        <div class="mb-3">
                            <label for="username" class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                                <input type="text" class="form-control border-start-0" id="username" name="username" required 
                                       value="<?= htmlspecialchars($username_val) ?>" placeholder="vd: Nguyễn Văn A">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="user_email" class="form-label fw-semibold">Địa chỉ Email <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                                <input type="email" class="form-control border-start-0" id="user_email" name="user_email" required 
                                       value="<?= htmlspecialchars($email_val) ?>" placeholder="vd: nguyenvana@gmail.com">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="user_phone" class="form-label fw-semibold">Số điện thoại</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-telephone text-muted"></i></span>
                                <input type="text" class="form-control border-start-0" id="user_phone" name="user_phone" 
                                       value="<?= htmlspecialchars($phone_val) ?>" placeholder="vd: 0912345678">
                            </div>
                        </div>

                        <!-- Thông tin Ngân hàng tạo Mã VietQR cho người mới (Tùy chọn) -->
                        <div class="p-3 bg-light rounded-3 border mb-3">
                            <div class="small fw-bold text-primary mb-2">
                                <i class="bi bi-qr-code-scan me-1"></i> Mã VietQR nhận tiền (Tùy chọn - có thể thêm sau)
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <select class="form-select form-select-sm" name="bank_bin">
                                        <option value="">-- Chọn Ngân hàng --</option>
                                        <?php foreach (get_vietnam_banks_list() as $b): ?>
                                            <option value="<?= $b['bin'] ?>" <?= $bank_bin_val === $b['bin'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($b['name']) ?> (<?= htmlspecialchars($b['code']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <input type="text" class="form-control form-control-sm font-monospace" name="bank_account_no" 
                                           value="<?= htmlspecialchars($bank_acc_val) ?>" placeholder="Số tài khoản ngân hàng">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="user_password" class="form-label fw-semibold">Mật khẩu <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                                    <input type="password" class="form-control border-start-0" id="user_password" name="user_password" required 
                                           placeholder="Tối thiểu 6 ký tự">
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label fw-semibold">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-check2-circle text-muted"></i></span>
                                    <input type="password" class="form-control border-start-0" id="confirm_password" name="confirm_password" required 
                                           placeholder="Nhập lại mật khẩu">
                                </div>
                            </div>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="termsCheck" required checked>
                            <label class="form-check-label small text-muted" for="termsCheck">
                                Tôi đồng ý với Điều khoản sử dụng và Chính sách bảo mật hệ thống.
                            </label>
                        </div>

                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-warning py-2 fw-semibold text-dark">
                                <i class="bi bi-check-lg me-1"></i> Hoàn Tất Đăng Ký
                            </button>
                        </div>
                    </form>

                    <div class="text-center small text-muted">
                        Đã có tài khoản? <a href="login.php" class="text-primary fw-semibold text-decoration-none">Đăng nhập tại đây</a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
