<?php
// users/profile.php
require_once __DIR__ . '/check_user_status.php';

$user_id = (int)$_SESSION['user_id'];
$user = get_current_user_data();

$info_success = '';
$info_error = '';
$pwd_success = '';
$pwd_error = '';
$avatar_success = '';
$avatar_error = '';
$bank_success = '';
$bank_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token()) {
    $_SESSION['flash_error'] = 'Phiên biểu mẫu hết hạn hoặc CSRF token không hợp lệ!';
    header("Location: profile.php");
    exit();
}

// 1. Xử lý tải lên ảnh đại diện tùy thích
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_avatar') {
    if (!isset($_FILES['user_image']) || $_FILES['user_image']['error'] === UPLOAD_ERR_NO_FILE) {
        $avatar_error = 'Vui lòng chọn một tệp hình ảnh để tải lên!';
    } elseif ($_FILES['user_image']['error'] !== UPLOAD_ERR_OK) {
        $avatar_error = 'Lỗi trong quá trình tải ảnh lên (Mã lỗi: ' . $_FILES['user_image']['error'] . ')!';
    } else {
        $file = $_FILES['user_image'];
        $max_size = 5 * 1024 * 1024; // 5MB
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $file_size = $file['size'];
        $file_tmp = $file['tmp_name'];

        if ($file_size > $max_size) {
            $avatar_error = 'Dung lượng ảnh vượt quá 5MB! Vui lòng chọn ảnh dung lượng nhỏ hơn.';
        } elseif (!in_array($ext, $allowed_exts)) {
            $avatar_error = 'Định dạng file không hợp lệ! Hệ thống chỉ hỗ trợ ảnh JPG, JPEG, PNG, WEBP, GIF.';
        } else {
            // Kiểm tra MIME thực sự
            $img_info = @getimagesize($file_tmp);
            if ($img_info === false || !in_array($img_info['mime'], $allowed_mimes)) {
                $avatar_error = 'Tệp tải lên không phải là hình ảnh hợp lệ!';
            } else {
                $target_dir = __DIR__ . '/user_images/';
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }

                $new_filename = 'avatar_' . $user_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $target_path = $target_dir . $new_filename;

                if (move_uploaded_file($file_tmp, $target_path)) {
                    // Xóa file ảnh cũ nếu có và khác default
                    if (!empty($user['user_image']) && $user['user_image'] !== 'default_avatar.png') {
                        $old_path = $target_dir . $user['user_image'];
                        if (file_exists($old_path)) {
                            @unlink($old_path);
                        }
                    }

                    // Cập nhật CSDL
                    $av_stmt = $con->prepare("UPDATE user_table SET user_image = ? WHERE user_id = ?");
                    $av_stmt->bind_param("si", $new_filename, $user_id);
                    if ($av_stmt->execute()) {
                        $_SESSION['user_image'] = $new_filename;
                        $user['user_image'] = $new_filename;
                        $avatar_success = 'Cập nhật ảnh đại diện thành công!';
                    } else {
                        $avatar_error = 'Lỗi cập nhật CSDL: ' . $con->error;
                    }
                } else {
                    $avatar_error = 'Không thể lưu file ảnh vào máy chủ!';
                }
            }
        }
    }
}

// 2. Xử lý gỡ ảnh đại diện (trở về mặc định)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove_avatar') {
    $target_dir = __DIR__ . '/user_images/';
    if (!empty($user['user_image']) && $user['user_image'] !== 'default_avatar.png') {
        $old_path = $target_dir . $user['user_image'];
        if (file_exists($old_path)) {
            @unlink($old_path);
        }
    }

    $av_stmt = $con->prepare("UPDATE user_table SET user_image = 'default_avatar.png' WHERE user_id = ?");
    $av_stmt->bind_param("i", $user_id);
    if ($av_stmt->execute()) {
        $_SESSION['user_image'] = 'default_avatar.png';
        $user['user_image'] = 'default_avatar.png';
        $avatar_success = 'Đã gỡ ảnh đại diện tùy thích và chuyển về biểu tượng mặc định!';
    } else {
        $avatar_error = 'Lỗi cập nhật CSDL: ' . $con->error;
    }
}

// 3. Xử lý cập nhật thông tin cá nhân
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_info') {
    $new_name = trim($_POST['username'] ?? '');
    $new_phone = trim($_POST['user_mobile'] ?? '');

    if (empty($new_name)) {
        $info_error = 'Họ và tên không được để trống!';
    } else {
        $update_stmt = $con->prepare("UPDATE user_table SET username = ?, user_mobile = ? WHERE user_id = ?");
        $update_stmt->bind_param("ssi", $new_name, $new_phone, $user_id);
        if ($update_stmt->execute()) {
            $_SESSION['username'] = $new_name;
            $user['username'] = $new_name;
            $user['user_mobile'] = $new_phone;
            $info_success = 'Cập nhật thông tin cá nhân thành công!';
        } else {
            $info_error = 'Có lỗi xảy ra: ' . $con->error;
        }
    }
}

// 4. Xử lý đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_pwd = $_POST['current_password'] ?? '';
    $new_pwd = $_POST['new_password'] ?? '';
    $confirm_pwd = $_POST['confirm_new_password'] ?? '';

    if (empty($current_pwd) || empty($new_pwd)) {
        $pwd_error = 'Vui lòng nhập đầy đủ các trường mật khẩu!';
    } elseif (!password_verify($current_pwd, $user['user_password'])) {
        $pwd_error = 'Mật khẩu hiện tại không chính xác!';
    } elseif (strlen($new_pwd) < 6) {
        $pwd_error = 'Mật khẩu mới phải có tối thiểu 6 ký tự!';
    } elseif ($new_pwd !== $confirm_pwd) {
        $pwd_error = 'Mật khẩu xác nhận không trùng khớp!';
    } else {
        $new_hash = password_hash($new_pwd, PASSWORD_BCRYPT);
        $pwd_stmt = $con->prepare("UPDATE user_table SET user_password = ? WHERE user_id = ?");
        $pwd_stmt->bind_param("si", $new_hash, $user_id);
        if ($pwd_stmt->execute()) {
            $user['user_password'] = $new_hash;
            $pwd_success = 'Đổi mật khẩu thành công! Hãy ghi nhớ mật khẩu mới.';
        } else {
            $pwd_error = 'Lỗi cập nhật mật khẩu: ' . $con->error;
        }
    }
}

// 5. Xử lý cập nhật thông tin Ngân hàng & Mã VietQR mặc định
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_bank') {
    $bank_bin = trim($_POST['bank_bin'] ?? '970407');
    $bank_account_no = trim($_POST['bank_account_no'] ?? '');
    $bank_account_name = mb_strtoupper(trim($_POST['bank_account_name'] ?? ''), 'UTF-8');

    $bank_info = get_bank_by_bin($bank_bin);
    $bank_name = $bank_info['name'];

    if (empty($bank_account_no)) {
        $bank_error = 'Vui lòng nhập số tài khoản ngân hàng!';
    } elseif (empty($bank_account_name)) {
        $bank_error = 'Vui lòng nhập họ và tên chủ tài khoản (in hoa không dấu)!';
    } else {
        $b_stmt = $con->prepare("UPDATE user_table SET bank_bin = ?, bank_name = ?, bank_account_no = ?, bank_account_name = ? WHERE user_id = ?");
        $b_stmt->bind_param("ssssi", $bank_bin, $bank_name, $bank_account_no, $bank_account_name, $user_id);
        if ($b_stmt->execute()) {
            $user['bank_bin'] = $bank_bin;
            $user['bank_name'] = $bank_name;
            $user['bank_account_no'] = $bank_account_no;
            $user['bank_account_name'] = $bank_account_name;

            // Đồng bộ sang bảng user_qr_codes (tạo mới hoặc cập nhật mã mặc định)
            $con->query("UPDATE user_qr_codes SET is_default = 0 WHERE user_id = $user_id");
            $chk_qr = $con->prepare("SELECT qr_id FROM user_qr_codes WHERE user_id = ? AND qr_source = 'VIETQR' AND account_no = ? LIMIT 1");
            $chk_qr->bind_param("is", $user_id, $bank_account_no);
            $chk_qr->execute();
            $existing_qr = $chk_qr->get_result()->fetch_assoc();
            if ($existing_qr) {
                $upd_qr = $con->prepare("UPDATE user_qr_codes SET bank_bin = ?, bank_name = ?, account_name = ?, is_default = 1 WHERE qr_id = ?");
                $upd_qr->bind_param("sssi", $bank_bin, $bank_name, $bank_account_name, $existing_qr['qr_id']);
                $upd_qr->execute();
            } else {
                $qr_label = $bank_name . ' - Cá nhân';
                $def_note = 'THANH TOAN';
                $ins_qr = $con->prepare("INSERT INTO user_qr_codes (user_id, qr_label, qr_source, bank_bin, bank_name, account_no, account_name, default_amount, default_note, is_default) VALUES (?, ?, 'VIETQR', ?, ?, ?, ?, 0, ?, 1)");
                $ins_qr->bind_param("issssss", $user_id, $qr_label, $bank_bin, $bank_name, $bank_account_no, $bank_account_name, $def_note);
                $ins_qr->execute();
            }

            $bank_success = 'Cập nhật tài khoản ngân hàng và mã VietQR mặc định thành công!';
        } else {
            $bank_error = 'Lỗi cập nhật CSDL: ' . $con->error;
        }
    }
}

$page_title = 'Hồ sơ cá nhân';
$is_in_subfolder = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="main-content py-4">
    <div class="container">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="../index.php">Tổng quan</a></li>
                <li class="breadcrumb-item active" aria-current="page">Hồ sơ cá nhân</li>
            </ol>
        </nav>

        <?php require_once __DIR__ . '/../includes/alerts.php'; ?>

        <?php if (!empty($avatar_success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($avatar_success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($avatar_error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($avatar_error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Cột trái: Card thông tin tổng quát & Ảnh đại diện tùy thích -->
            <div class="col-md-4 mb-4">
                <div class="card card-custom text-center p-4">
                    <!-- Ảnh đại diện -->
                    <div class="position-relative d-inline-block mx-auto mb-3">
                        <?php 
                        $has_avatar = !empty($user['user_image']) && $user['user_image'] !== 'default_avatar.png' && file_exists(__DIR__ . '/user_images/' . $user['user_image']);
                        ?>
                        <div id="avatarContainer">
                            <?php if ($has_avatar): ?>
                                <img id="avatarDisplay" src="user_images/<?= htmlspecialchars($user['user_image']) ?>" alt="Avatar" class="rounded-circle shadow border border-3 border-primary object-fit-cover" style="width: 120px; height: 120px;">
                            <?php else: ?>
                                <div id="avatarFallback" class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle shadow mx-auto" style="width: 120px; height: 120px; font-size: 3rem; font-weight: 700;">
                                    <?= strtoupper(substr($user['username'] ?? 'U', 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Khung xem trước ảnh mới khi người dùng chọn file -->
                        <img id="avatarPreview" src="#" alt="Xem trước ảnh" class="rounded-circle shadow border border-3 border-success object-fit-cover d-none" style="width: 120px; height: 120px;">
                    </div>

                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($user['username']) ?></h5>
                    <p class="text-muted small mb-2"><?= htmlspecialchars($user['user_email']) ?></p>
                    <div>
                        <span class="badge bg-success rounded-pill px-3 py-1">Tài khoản Hoạt động</span>
                    </div>

                    <!-- Khu vực Upload Ảnh Đại Diện Tùy Thích -->
                    <div class="mt-3">
                        <form action="profile.php" method="POST" enctype="multipart/form-data" id="avatarForm">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="upload_avatar">
                            
                            <label for="user_image_input" class="btn btn-outline-primary btn-sm w-100 mb-2">
                                <i class="bi bi-camera me-1"></i> Chọn ảnh tùy thích...
                            </label>
                            <input type="file" name="user_image" id="user_image_input" accept="image/png, image/jpeg, image/jpg, image/webp, image/gif" class="d-none" onchange="handleAvatarPreview(this);">

                            <!-- Nút thao tác sau khi chọn ảnh -->
                            <div id="uploadActions" class="d-none">
                                <div class="d-flex gap-2 mb-2">
                                    <button type="submit" class="btn btn-success btn-sm flex-grow-1">
                                        <i class="bi bi-cloud-arrow-up me-1"></i> Lưu ảnh mới
                                    </button>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="cancelAvatarPreview();">
                                        Hủy
                                    </button>
                                </div>
                            </div>
                        </form>

                        <?php if ($has_avatar): ?>
                            <form action="profile.php" method="POST" onsubmit="return confirm('Bạn có chắc muốn gỡ ảnh đại diện và dùng lại biểu tượng mặc định?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove_avatar">
                                <button type="submit" class="btn btn-link text-danger text-decoration-none btn-sm p-0">
                                    <i class="bi bi-trash3 me-1"></i> Gỡ ảnh tùy thích
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div class="small text-muted mt-2" style="font-size: 0.75rem;">
                        <i class="bi bi-info-circle me-1"></i> Hỗ trợ JPG, PNG, WEBP, GIF (Tối đa 5MB)
                    </div>

                    <hr class="my-3">

                    <div class="text-start small">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted"><i class="bi bi-phone me-1"></i> Số điện thoại:</span>
                            <span class="fw-semibold"><?= htmlspecialchars($user['user_mobile'] ?: 'Chưa cập nhật') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted"><i class="bi bi-bank me-1"></i> Ngân hàng:</span>
                            <span class="fw-semibold text-primary"><?= htmlspecialchars($user['bank_name'] ?? 'Techcombank') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted"><i class="bi bi-credit-card me-1"></i> Số TK:</span>
                            <span class="fw-semibold font-monospace"><?= htmlspecialchars($user['bank_account_no'] ?? 'Chưa cài đặt') ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted"><i class="bi bi-shield-check me-1"></i> Vai trò:</span>
                            <span class="badge bg-primary">Thành viên (User)</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted"><i class="bi bi-calendar-event me-1"></i> Ngày tham gia:</span>
                            <span class="fw-semibold">Tháng 11/2026</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cột phải: Form cập nhật thông tin & Đổi mật khẩu -->
            <div class="col-md-8">
                <!-- Form thông tin -->
                <div class="card card-custom p-4 mb-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-person-gear text-primary me-2"></i>Cập Nhật Thông Tin Cá Nhân</h5>

                    <?php if (!empty($info_success)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($info_success) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($info_error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($info_error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form action="profile.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_info">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Địa chỉ Email</label>
                            <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($user['user_email']) ?>" readonly disabled>
                            <div class="form-text">Địa chỉ email là định danh tài khoản duy nhất, không thể thay đổi.</div>
                        </div>
                        <div class="mb-3">
                            <label for="username" class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" required value="<?= htmlspecialchars($user['username']) ?>">
                        </div>
                        <div class="mb-3">
                            <label for="user_mobile" class="form-label fw-semibold">Số điện thoại</label>
                            <input type="text" class="form-control" id="user_mobile" name="user_mobile" value="<?= htmlspecialchars($user['user_mobile'] ?? '') ?>" placeholder="0912345678">
                        </div>
                        <div>
                            <button type="submit" class="btn btn-custom-primary">
                                <i class="bi bi-floppy me-1"></i> Lưu Thay Đổi
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Khối Cấu Hình Tài Khoản Ngân Hàng & Mã VietQR Mặc Định -->
                <div class="card card-custom p-4 mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h5 class="fw-bold text-dark mb-0">
                            <i class="bi bi-qr-code-scan text-success me-2"></i>Tài Khoản Ngân Hàng & Mã VietQR Mặc Định
                        </h5>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fw-semibold">
                            <i class="bi bi-shield-check me-1"></i>Chuẩn NAPAS247
                        </span>
                    </div>
                    <p class="text-muted small mb-3">
                        Cài đặt thông tin tài khoản ngân hàng để hệ thống tự động sinh mã VietQR cá nhân hóa khi nhận tiền nợ nhóm, thanh toán đối soát hoặc nạp ví.
                    </p>

                    <?php if (!empty($bank_success)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($bank_success) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($bank_error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($bank_error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row g-4 align-items-center">
                        <!-- Cột nhập cấu hình -->
                        <div class="col-lg-6">
                            <form action="profile.php" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_bank">
                                
                                <div class="mb-3">
                                    <label for="bank_bin" class="form-label fw-semibold">Ngân Hàng Thụ Hưởng <span class="text-danger">*</span></label>
                                    <select class="form-select" id="bank_bin" name="bank_bin" required onchange="updateQrPreview()">
                                        <?php foreach (get_vietnam_banks_list() as $b): ?>
                                            <option value="<?= $b['bin'] ?>" <?= ($user['bank_bin'] ?? '970407') === $b['bin'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($b['name']) ?> (<?= htmlspecialchars($b['code']) ?>) - <?= htmlspecialchars($b['full_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="bank_account_no" class="form-label fw-semibold">Số Tài Khoản Ngân Hàng <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control font-monospace" id="bank_account_no" name="bank_account_no" required 
                                           value="<?= htmlspecialchars($user['bank_account_no'] ?? '') ?>" 
                                           placeholder="19036582910012" oninput="updateQrPreview()">
                                    <div class="form-text">Nhập chính xác số tài khoản ngân hàng của bạn.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="bank_account_name" class="form-label fw-semibold">Tên Chủ Tài Khoản (In hoa không dấu) <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control text-uppercase" id="bank_account_name" name="bank_account_name" required 
                                           value="<?= htmlspecialchars($user['bank_account_name'] ?? mb_strtoupper($user['username'], 'UTF-8')) ?>" 
                                           placeholder="PHAN QUOC MINH" oninput="updateQrPreview()">
                                    <div class="form-text">Tên chủ tài khoản hiển thị trên ứng dụng ngân hàng khi quét mã.</div>
                                </div>

                                <div>
                                    <button type="submit" class="btn btn-success fw-semibold">
                                        <i class="bi bi-floppy me-1"></i> Lưu Cấu Hình Ngân Hàng
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Cột hiển thị Thẻ ATM ảo & Mã VietQR mặc định -->
                        <div class="col-lg-6">
                            <div class="p-3 bg-light rounded-4 border text-center">
                                <!-- Thẻ ATM ảo Digital Card -->
                                <div class="card border-0 text-white p-3 mb-3 text-start shadow" 
                                     style="background: linear-gradient(135deg, #0d324d 0%, #7f5a83 100%); border-radius: 16px; min-height: 155px; position: relative; overflow: hidden;">
                                    <div style="position: absolute; right: -25px; top: -25px; width: 130px; height: 130px; background: rgba(255,255,255,0.08); border-radius: 50%;"></div>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="badge bg-warning text-dark fw-bold px-2 py-1" style="font-size: 0.7rem;">
                                            <i class="bi bi-cpu-fill me-1"></i> EMV CHIP
                                        </span>
                                        <span class="fw-bold fs-6 text-uppercase" id="cardBankNamePreview">
                                            <?= htmlspecialchars(!empty($user['bank_name']) ? $user['bank_name'] : 'CHƯA CÀI ĐẶT') ?>
                                        </span>
                                    </div>
                                    <div class="fs-5 fw-bold font-monospace mb-2" id="cardAccountNoPreview" style="letter-spacing: 2px;">
                                        <?= htmlspecialchars(!empty($user['bank_account_no']) ? $user['bank_account_no'] : '•••• •••• ••••') ?>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-end mt-2">
                                        <div>
                                            <div class="text-white-50" style="font-size: 0.65rem;">CHỦ TÀI KHOẢN</div>
                                            <div class="fw-bold text-uppercase small text-truncate" id="cardAccountNamePreview" style="max-width: 170px;">
                                                <?= htmlspecialchars(!empty($user['bank_account_name']) ? $user['bank_account_name'] : $user['username']) ?>
                                            </div>
                                        </div>
                                        <span class="badge bg-white text-dark fw-bold px-2 py-1" style="font-size: 0.75rem;">NAPAS 247</span>
                                    </div>
                                </div>

                                <!-- Mã VietQR sinh tự động -->
                                <?php 
                                    $user_qr_default = get_user_default_qr($user_id, 0, 'THANH TOAN', '../');
                                    $default_qr_url = $user_qr_default['has_qr']
                                        ? $user_qr_default['qr_url']
                                        : generate_vietqr_url('970407', '19036582910012', 0, 'THANH TOAN', $user['username']);
                                ?>
                                <div class="d-inline-block p-2 bg-white rounded-3 border shadow-sm mb-2">
                                    <img id="profileQrPreviewImg" src="<?= htmlspecialchars($default_qr_url) ?>" 
                                         alt="VietQR Mặc Định" class="img-fluid rounded" style="max-height: 185px;">
                                </div>
                                <?php if (!$user_qr_default['has_qr']): ?>
                                    <div class="small text-warning fw-semibold mb-2">
                                        <i class="bi bi-exclamation-circle me-1"></i> Bạn chưa lưu cấu hình ngân hàng — hãy điền biểu mẫu bên trái hoặc thêm tại trang Mã QR!
                                    </div>
                                <?php else: ?>
                                    <div class="small text-muted mb-2">
                                        <i class="bi bi-info-circle me-1"></i> Mã VietQR nhận tiền mặc định (Quét bằng mọi App Ngân hàng)
                                    </div>
                                <?php endif; ?>
                                <div class="d-flex flex-wrap justify-content-center gap-2">
                                    <a id="downloadQrBtn" href="<?= $default_qr_url ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-box-arrow-up-right me-1"></i> Mở ảnh QR
                                    </a>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="copyAccountNo()">
                                        <i class="bi bi-clipboard me-1"></i> Sao chép STK
                                    </button>
                                    <a href="../qr_codes.php" class="btn btn-outline-success btn-sm fw-semibold">
                                        <i class="bi bi-qr-code-scan me-1"></i> Quản lý nhiều Mã QR
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form đổi mật khẩu -->
                <div class="card card-custom p-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-key text-warning me-2"></i>Đổi Mật Khẩu</h5>

                    <?php if (!empty($pwd_success)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($pwd_success) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($pwd_error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($pwd_error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form action="profile.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label for="current_password" class="form-label fw-semibold">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required placeholder="••••••••">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="new_password" class="form-label fw-semibold">Mật khẩu mới <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required placeholder="Tối thiểu 6 ký tự">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_new_password" class="form-label fw-semibold">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password" required placeholder="Nhập lại mật khẩu mới">
                            </div>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-warning fw-semibold text-dark">
                                <i class="bi bi-shield-lock me-1"></i> Cập Nhật Mật Khẩu
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function handleAvatarPreview(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        // Kiểm tra dung lượng 5MB
        if (file.size > 5 * 1024 * 1024) {
            alert('Dung lượng ảnh vượt quá 5MB. Vui lòng chọn ảnh nhỏ hơn!');
            input.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            const avatarPreview = document.getElementById('avatarPreview');
            const avatarContainer = document.getElementById('avatarContainer');
            const uploadActions = document.getElementById('uploadActions');

            avatarPreview.src = e.target.result;
            avatarPreview.classList.remove('d-none');
            avatarContainer.classList.add('d-none');
            uploadActions.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    }
}

function cancelAvatarPreview() {
    const input = document.getElementById('user_image_input');
    const avatarPreview = document.getElementById('avatarPreview');
    const avatarContainer = document.getElementById('avatarContainer');
    const uploadActions = document.getElementById('uploadActions');

    input.value = '';
    avatarPreview.src = '#';
    avatarPreview.classList.add('d-none');
    avatarContainer.classList.remove('d-none');
    uploadActions.classList.add('d-none');
}

function updateQrPreview() {
    const binSelect = document.getElementById('bank_bin');
    if (!binSelect) return;
    const bin = binSelect.value;
    const selectedOption = binSelect.options[binSelect.selectedIndex];
    const bankName = selectedOption ? selectedOption.text.split('(')[0].trim() : 'Techcombank';
    const acc = document.getElementById('bank_account_no').value.trim() || '19036582910012';
    const name = document.getElementById('bank_account_name').value.trim().toUpperCase() || 'NGUYEN VAN A';

    const cardBank = document.getElementById('cardBankNamePreview');
    if (cardBank) cardBank.textContent = bankName;

    const cardAcc = document.getElementById('cardAccountNoPreview');
    if (cardAcc) cardAcc.textContent = acc;

    const cardName = document.getElementById('cardAccountNamePreview');
    if (cardName) cardName.textContent = name;

    const qrUrl = `https://img.vietqr.io/image/${bin}-${acc}-compact2.png?addInfo=THANH+TOAN&accountName=${encodeURIComponent(name)}`;
    const qrImg = document.getElementById('profileQrPreviewImg');
    if (qrImg) qrImg.src = qrUrl;

    const dlBtn = document.getElementById('downloadQrBtn');
    if (dlBtn) dlBtn.href = qrUrl;
}

function copyAccountNo() {
    const acc = document.getElementById('bank_account_no').value.trim();
    if (acc) {
        navigator.clipboard.writeText(acc).then(() => {
            alert('Đã sao chép số tài khoản: ' + acc);
        });
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
