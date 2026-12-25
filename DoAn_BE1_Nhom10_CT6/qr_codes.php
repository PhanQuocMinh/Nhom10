<?php
// qr_codes.php - Chức năng riêng: Quản Lý Mã QR Thanh Toán & Chuyển Khoản Nhanh
require_once __DIR__ . '/users/check_user_status.php';

$user_id = (int)$_SESSION['user_id'];
$user_data = get_current_user_data();

// XỬ LÝ CÁC HÀNH ĐỘNG POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token()) {
        $_SESSION['flash_error'] = 'Phiên biểu mẫu hết hạn hoặc CSRF token không hợp lệ!';
        header("Location: qr_codes.php");
        exit();
    }
    $action = $_POST['action'];

    // 1. Thêm Mã QR Mới (VietQR hoặc Tải ảnh QR)
    if ($action === 'add_qr') {
        $qr_label = trim($_POST['qr_label'] ?? '');
        $qr_source = ($_POST['qr_source'] ?? 'VIETQR') === 'UPLOAD' ? 'UPLOAD' : 'VIETQR';
        $is_default = isset($_POST['is_default']) ? 1 : 0;
        $default_note = trim($_POST['default_note'] ?? 'THANH TOAN');

        if (empty($qr_label)) {
            $_SESSION['flash_error'] = 'Vui lòng nhập tên gợi nhớ cho Mã QR!';
            header("Location: qr_codes.php");
            exit();
        }

        if ($qr_source === 'VIETQR') {
            $bank_bin = trim($_POST['bank_bin'] ?? '970407');
            $bank_info = get_bank_by_bin($bank_bin);
            $bank_name = $bank_info['name'];
            $account_no = trim($_POST['account_no'] ?? '');
            $account_name = mb_strtoupper(trim($_POST['account_name'] ?? ''), 'UTF-8');
            $default_amount = (float)str_replace(['.', ',', ' '], '', $_POST['default_amount'] ?? '0');

            if (empty($account_no) || empty($account_name)) {
                $_SESSION['flash_error'] = 'Vui lòng nhập đầy đủ Số tài khoản và Tên chủ tài khoản!';
                header("Location: qr_codes.php");
                exit();
            }

            if ($is_default) {
                $con->query("UPDATE user_qr_codes SET is_default = 0 WHERE user_id = $user_id");
            }

            $stmt = $con->prepare("INSERT INTO user_qr_codes (user_id, qr_label, qr_source, bank_bin, bank_name, account_no, account_name, default_amount, default_note, is_default) VALUES (?, ?, 'VIETQR', ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssssdsi", $user_id, $qr_label, $bank_bin, $bank_name, $account_no, $account_name, $default_amount, $default_note, $is_default);

            if ($stmt->execute()) {
                if ($is_default) {
                    sync_default_qr_to_user($user_id, $bank_bin, $bank_name, $account_no, $account_name);
                }
                $_SESSION['flash_success'] = "Đã thêm Mã VietQR \"$qr_label\" thành công!";
            } else {
                $_SESSION['flash_error'] = 'Lỗi lưu Mã QR: ' . $con->error;
            }
        } else {
            // Chế độ Upload ảnh QR tùy thích
            if (!isset($_FILES['qr_image_file']) || $_FILES['qr_image_file']['error'] === UPLOAD_ERR_NO_FILE) {
                $_SESSION['flash_error'] = 'Vui lòng chọn file ảnh Mã QR để tải lên!';
                header("Location: qr_codes.php");
                exit();
            }

            $file = $_FILES['qr_image_file'];
            $allowed_exts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['flash_error'] = 'Lỗi tải ảnh lên (Mã lỗi: ' . $file['error'] . ')!';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $_SESSION['flash_error'] = 'Dung lượng ảnh QR vượt quá 5MB!';
            } elseif (!in_array($ext, $allowed_exts)) {
                $_SESSION['flash_error'] = 'Chỉ hỗ trợ ảnh QR định dạng JPG, PNG, WEBP, GIF!';
            } else {
                $img_info = @getimagesize($file['tmp_name']);
                if ($img_info === false || !in_array($img_info['mime'], $allowed_mimes)) {
                    $_SESSION['flash_error'] = 'Tệp tải lên không phải là hình ảnh hợp lệ!';
                } else {
                    $target_dir = __DIR__ . '/users/qr_images/';
                    if (!is_dir($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }
                    $new_filename = 'qr_' . $user_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $target_dir . $new_filename)) {
                        if ($is_default) {
                            $con->query("UPDATE user_qr_codes SET is_default = 0 WHERE user_id = $user_id");
                        }
                        $bank_name = trim($_POST['upload_provider'] ?? 'Ảnh QR Tải lên');
                        $account_no = trim($_POST['upload_account_no'] ?? '');
                        $account_name = mb_strtoupper(trim($_POST['upload_account_name'] ?? $user_data['username']), 'UTF-8');

                        $stmt = $con->prepare("INSERT INTO user_qr_codes (user_id, qr_label, qr_source, bank_name, account_no, account_name, default_note, qr_image_path, is_default) VALUES (?, ?, 'UPLOAD', ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("issssssi", $user_id, $qr_label, $bank_name, $account_no, $account_name, $default_note, $new_filename, $is_default);

                        if ($stmt->execute()) {
                            $_SESSION['flash_success'] = "Đã tải lên và lưu Mã QR \"$qr_label\" thành công!";
                        } else {
                            $_SESSION['flash_error'] = 'Lỗi lưu CSDL: ' . $con->error;
                        }
                    } else {
                        $_SESSION['flash_error'] = 'Không thể lưu file ảnh QR vào máy chủ!';
                    }
                }
            }
        }
        header("Location: qr_codes.php");
        exit();
    }

    // 2. Đặt làm Mã QR Mặc Định
    if ($action === 'set_default_qr') {
        $qr_id = (int)$_POST['qr_id'];
        $chk = $con->prepare("SELECT * FROM user_qr_codes WHERE qr_id = ? AND user_id = ?");
        $chk->bind_param("ii", $qr_id, $user_id);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();

        if ($row) {
            $con->query("UPDATE user_qr_codes SET is_default = 0 WHERE user_id = $user_id");
            $con->query("UPDATE user_qr_codes SET is_default = 1 WHERE qr_id = $qr_id AND user_id = $user_id");

            if ($row['qr_source'] === 'VIETQR' && !empty($row['account_no'])) {
                sync_default_qr_to_user($user_id, $row['bank_bin'], $row['bank_name'], $row['account_no'], $row['account_name']);
            }
            $_SESSION['flash_success'] = "Đã đặt \"{$row['qr_label']}\" làm Mã QR mặc định nhận tiền!";
        }
        header("Location: qr_codes.php");
        exit();
    }

    // 3. Xóa Mã QR
    if ($action === 'delete_qr') {
        $qr_id = (int)$_POST['qr_id'];
        $chk = $con->prepare("SELECT * FROM user_qr_codes WHERE qr_id = ? AND user_id = ?");
        $chk->bind_param("ii", $qr_id, $user_id);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();

        if ($row) {
            if ($row['qr_source'] === 'UPLOAD' && !empty($row['qr_image_path'])) {
                $file_path = __DIR__ . '/users/qr_images/' . $row['qr_image_path'];
                if (file_exists($file_path)) {
                    @unlink($file_path);
                }
            }
            $del = $con->prepare("DELETE FROM user_qr_codes WHERE qr_id = ? AND user_id = ?");
            $del->bind_param("ii", $qr_id, $user_id);
            $del->execute();

            // Nếu vừa xóa mã mặc định, tự động chọn mã khác hoặc xóa thông tin user_table nếu hết
            if ((int)$row['is_default'] === 1) {
                $next = $con->query("SELECT * FROM user_qr_codes WHERE user_id = $user_id ORDER BY qr_id DESC LIMIT 1")->fetch_assoc();
                if ($next) {
                    $con->query("UPDATE user_qr_codes SET is_default = 1 WHERE qr_id = {$next['qr_id']}");
                    if ($next['qr_source'] === 'VIETQR') {
                        sync_default_qr_to_user($user_id, $next['bank_bin'], $next['bank_name'], $next['account_no'], $next['account_name']);
                    }
                } else {
                    $con->query("UPDATE user_table SET bank_bin = NULL, bank_name = NULL, bank_account_no = NULL, bank_account_name = NULL WHERE user_id = $user_id");
                }
            }
            $_SESSION['flash_success'] = "Đã xóa Mã QR \"{$row['qr_label']}\"!";
        }
        header("Location: qr_codes.php");
        exit();
    }
}

// LẤY DANH SÁCH MÃ QR CỦA NGƯỜI DÙNG
$qr_list = [];
$stmt = $con->prepare("SELECT * FROM user_qr_codes WHERE user_id = ? ORDER BY is_default DESC, qr_id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $qr_list[] = $r;
}

$banks_list = get_vietnam_banks_list();

$page_title = 'Quản Lý Mã QR Thanh Toán';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="main-content py-4">
    <div class="container">
        <?php require_once __DIR__ . '/includes/alerts.php'; ?>

        <!-- Header Banner -->
        <div class="card border-0 rounded-4 mb-4 text-white shadow-sm" style="background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 100%);">
            <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-warning text-dark fw-bold">NAPAS247 &bull; TÙY CHỈNH</span>
                    </div>
                    <h3 class="fw-bold mb-1"><i class="bi bi-qr-code-scan me-2"></i>Quản Lý Mã QR Thanh Toán</h3>
                    <p class="text-white text-opacity-75 mb-0 small">
                        Thêm mới mã VietQR ngân hàng, tải lên ảnh QR cá nhân (MoMo/ZaloPay) hoặc tạo nhanh QR cho người mới để nhận tiền và chi tiêu nhóm tiện lợi.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-light text-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#quickQrModal">
                        <i class="bi bi-lightning-charge-fill text-warning me-1"></i> Tạo QR Nhanh
                    </button>
                    <button class="btn btn-warning text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#addQrModal">
                        <i class="bi bi-plus-circle-fill me-1"></i> Thêm Mã QR Mới
                    </button>
                </div>
            </div>
        </div>

        <!-- Danh sách Mã QR đã lưu -->
        <?php if (empty($qr_list)): ?>
            <div class="card card-custom p-5 text-center border-0 shadow-sm">
                <div class="mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary" style="width: 80px; height: 80px;">
                        <i class="bi bi-qr-code fs-1"></i>
                    </span>
                </div>
                <h5 class="fw-bold text-dark">Bạn Chưa Có Mã QR Nào</h5>
                <p class="text-muted small mx-auto" style="max-width: 480px;">
                    Nếu bạn là thành viên mới, hãy thêm mã QR ngân hàng (VietQR) hoặc tải lên ảnh QR của bạn để bạn bè trong nhóm có thể quét chuyển tiền trả nợ chính xác nhất.
                </p>
                <div class="d-flex justify-content-center gap-2 mt-2">
                    <button class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#addQrModal">
                        <i class="bi bi-plus-circle me-1"></i> Thêm Mã QR Đầu Tiên
                    </button>
                    <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#quickQrModal">
                        <i class="bi bi-lightning-charge me-1"></i> Tạo QR Chuyển Khoản Nhanh
                    </button>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($qr_list as $qr): ?>
                    <?php
                        $is_upload = $qr['qr_source'] === 'UPLOAD';
                        $qr_img_src = $is_upload
                            ? ('users/qr_images/' . htmlspecialchars($qr['qr_image_path']))
                            : generate_vietqr_url($qr['bank_bin'], $qr['account_no'], $qr['default_amount'], $qr['default_note'], $qr['account_name']);
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card card-custom h-100 border-0 shadow-sm <?= $qr['is_default'] ? 'ring-2 border border-2 border-success' : '' ?>">
                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                    <div>
                                        <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($qr['qr_label']) ?></h6>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php if ($qr['is_default']): ?>
                                                <span class="badge bg-success"><i class="bi bi-star-fill me-1"></i>Mặc định nhận tiền</span>
                                            <?php endif; ?>
                                            <?php if ($is_upload): ?>
                                                <span class="badge bg-info text-dark"><i class="bi bi-image me-1"></i>Ảnh QR tải lên</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="bi bi-bank me-1"></i>VietQR NAPAS247</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Khung ảnh QR -->
                                <div class="text-center bg-light rounded-3 p-3 mb-3 border cursor-pointer"
                                     style="cursor: pointer;"
                                     onclick="openScanQrModal(<?= htmlspecialchars(json_encode([
                                         'label' => $qr['qr_label'],
                                         'source' => $qr['qr_source'],
                                         'bin' => $qr['bank_bin'] ?? '',
                                         'bank_name' => $qr['bank_name'] ?: 'Ảnh QR Cá Nhân',
                                         'account_no' => $qr['account_no'] ?: '',
                                         'account_name' => $qr['account_name'] ?: '',
                                         'default_amount' => (float)$qr['default_amount'],
                                         'default_note' => $qr['default_note'] ?: 'THANH TOAN',
                                         'qr_url' => $qr_img_src,
                                     ])) ?>)">
                                    <img src="<?= $qr_img_src ?>" alt="Mã QR" class="img-fluid rounded shadow-sm bg-white p-1" style="max-height: 190px; object-fit: contain;">
                                    <div class="small text-primary mt-2 fw-semibold">
                                        <i class="bi bi-zoom-in me-1"></i> Nhấn để phóng to & nhập số tiền
                                    </div>
                                </div>

                                <!-- Thông tin tài khoản -->
                                <div class="small text-muted mb-3 flex-grow-1">
                                    <?php if (!empty($qr['bank_name'])): ?>
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Ngân hàng / Ví:</span>
                                            <strong class="text-dark"><?= htmlspecialchars($qr['bank_name']) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($qr['account_no'])): ?>
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Số tài khoản:</span>
                                            <strong class="font-monospace text-dark"><?= htmlspecialchars($qr['account_no']) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($qr['account_name'])): ?>
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Chủ tài khoản:</span>
                                            <strong class="text-uppercase text-dark"><?= htmlspecialchars($qr['account_name']) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ((float)$qr['default_amount'] > 0): ?>
                                        <div class="d-flex justify-content-between">
                                            <span>Số tiền gợi ý:</span>
                                            <strong class="text-success"><?= format_vnd($qr['default_amount']) ?></strong>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Nút thao tác -->
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top gap-2">
                                    <?php if (!$qr['is_default']): ?>
                                        <form action="qr_codes.php" method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="set_default_qr">
                                            <input type="hidden" name="qr_id" value="<?= $qr['qr_id'] ?>">
                                            <button type="submit" class="btn btn-outline-success btn-sm fw-semibold">
                                                <i class="bi bi-star me-1"></i> Đặt mặc định
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="small text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Đang dùng cho Nhóm</span>
                                    <?php endif; ?>

                                    <form action="qr_codes.php" method="POST" class="d-inline ms-auto" onsubmit="return confirm('Bạn có chắc muốn xóa Mã QR này không?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_qr">
                                        <input type="hidden" name="qr_id" value="<?= $qr['qr_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Xóa Mã QR">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL THÊM MÃ QR MỚI (Hỗ trợ cả VietQR tự động & Upload ảnh QR) -->
<div class="modal fade" id="addQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-qr-code-scan me-2"></i>Thêm Mã QR Thanh Toán Mới</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="qr_codes.php" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_qr">
                <input type="hidden" name="qr_source" id="addQrSourceInput" value="VIETQR">

                <div class="modal-body p-4">
                    <!-- Chọn phương thức thêm mã QR -->
                    <ul class="nav nav-pills nav-fill mb-4 bg-light p-1 rounded-3 border" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-semibold" id="tab-vietqr-btn" data-bs-toggle="pill" data-bs-target="#pane-vietqr" type="button" role="tab" onclick="setQrSource('VIETQR')">
                                <i class="bi bi-bank me-1"></i> Tạo VietQR Ngân Hàng
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-semibold" id="tab-upload-btn" data-bs-toggle="pill" data-bs-target="#pane-upload" type="button" role="tab" onclick="setQrSource('UPLOAD')">
                                <i class="bi bi-cloud-arrow-up me-1"></i> Tải Ảnh Mã QR Có Sẵn
                            </button>
                        </li>
                    </ul>

                    <!-- Tên gợi nhớ chung -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên gợi nhớ Mã QR <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="qr_label" required placeholder="vd: Vietcombank cá nhân, Ví MoMo, Tiền phòng trọ...">
                    </div>

                    <div class="tab-content">
                        <!-- TAB 1: TẠO VIETQR TỰ ĐỘNG -->
                        <div class="tab-pane fade show active" id="pane-vietqr" role="tabpanel">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-7">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Ngân hàng thụ hưởng <span class="text-danger">*</span></label>
                                        <select class="form-select" name="bank_bin" id="addBankBin" onchange="previewNewVietQr()">
                                            <?php foreach ($banks_list as $b): ?>
                                                <option value="<?= $b['bin'] ?>"><?= htmlspecialchars($b['name']) ?> (<?= htmlspecialchars($b['code']) ?>) - <?= htmlspecialchars($b['full_name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Số tài khoản <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control font-monospace" name="account_no" id="addAccNo" placeholder="Nhập số tài khoản..." oninput="previewNewVietQr()">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Tên chủ tài khoản (In hoa không dấu) <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control text-uppercase" name="account_name" id="addAccName" value="<?= htmlspecialchars(mb_strtoupper($user_data['username'], 'UTF-8')) ?>" placeholder="NGUYEN VAN A" oninput="previewNewVietQr()">
                                    </div>
                                    <div class="row">
                                        <div class="col-6 mb-3">
                                            <label class="form-label fw-semibold">Số tiền gợi ý (₫)</label>
                                            <input type="number" class="form-control" name="default_amount" id="addDefAmount" min="0" step="1000" value="0" oninput="previewNewVietQr()">
                                            <div class="form-text small">0 = để trống khi quét</div>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <label class="form-label fw-semibold">Nội dung mặc định</label>
                                            <input type="text" class="form-control" name="default_note" id="addDefNote" value="THANH TOAN" oninput="previewNewVietQr()">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-5 text-center">
                                    <div class="p-3 bg-light rounded-3 border">
                                        <div class="small fw-semibold text-muted mb-2">Xem trước VietQR</div>
                                        <img id="addVietQrPreview" src="https://img.vietqr.io/image/970407-19036582910012-compact2.png?addInfo=THANH+TOAN" alt="Preview VietQR" class="img-fluid rounded bg-white p-1 shadow-sm" style="max-height: 210px;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: TẢI ẢNH MÃ QR -->
                        <div class="tab-pane fade" id="pane-upload" role="tabpanel">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-7">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Chọn ảnh Mã QR từ thiết bị <span class="text-danger">*</span></label>
                                        <input type="file" class="form-control" name="qr_image_file" id="uploadQrFileInput" accept="image/png, image/jpeg, image/jpg, image/webp, image/gif" onchange="previewUploadedQr(this)">
                                        <div class="form-text">Hỗ trợ ảnh chụp mã QR MoMo, ZaloPay, ViettelPay, Ngân hàng (JPG, PNG, WEBP &le; 5MB).</div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nguồn ví / Ngân hàng</label>
                                        <input type="text" class="form-control" name="upload_provider" placeholder="vd: Ví MoMo, ZaloPay, BIDV...">
                                    </div>
                                    <div class="row">
                                        <div class="col-6 mb-3">
                                            <label class="form-label fw-semibold">Số TK / SĐT (tùy chọn)</label>
                                            <input type="text" class="form-control font-monospace" name="upload_account_no" placeholder="0912345678">
                                        </div>
                                        <div class="col-6 mb-3">
                                            <label class="form-label fw-semibold">Tên chủ ví/TK</label>
                                            <input type="text" class="form-control text-uppercase" name="upload_account_name" value="<?= htmlspecialchars(mb_strtoupper($user_data['username'], 'UTF-8')) ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-5 text-center">
                                    <div class="p-3 bg-light rounded-3 border">
                                        <div class="small fw-semibold text-muted mb-2">Xem trước ảnh QR</div>
                                        <img id="uploadQrPreviewImg" src="#" alt="Preview QR Upload" class="img-fluid rounded bg-white p-1 shadow-sm d-none" style="max-height: 200px;">
                                        <div id="uploadQrPlaceholder" class="py-5 text-muted small">
                                            <i class="bi bi-image fs-1 d-block mb-1"></i>
                                            Chưa chọn ảnh
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_default" id="addQrIsDefault" checked>
                        <label class="form-check-label fw-semibold" for="addQrIsDefault">
                            Đặt làm Mã QR mặc định để nhận tiền khi chia chi tiêu nhóm
                        </label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary fw-semibold"><i class="bi bi-floppy me-1"></i> Lưu Mã QR</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL TẠO NHANH QR CHUYỂN KHOẢN CHO NGƯỜI MỚI (Không cần lưu trước) -->
<div class="modal fade" id="quickQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Tạo Nhanh Mã VietQR Cho Người Mới</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-4 align-items-center">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ngân hàng người nhận</label>
                            <select class="form-select" id="quickBankBin" onchange="renderQuickQr()">
                                <?php foreach ($banks_list as $b): ?>
                                    <option value="<?= $b['bin'] ?>"><?= htmlspecialchars($b['name']) ?> (<?= htmlspecialchars($b['code']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Số tài khoản người nhận</label>
                            <input type="text" class="form-control font-monospace" id="quickAccNo" placeholder="Nhập STK người mới..." oninput="renderQuickQr()">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tên người nhận</label>
                            <input type="text" class="form-control text-uppercase" id="quickAccName" placeholder="NGUYEN VAN B" oninput="renderQuickQr()">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Số tiền cần chuyển (₫)</label>
                            <input type="number" class="form-control" id="quickAmount" min="0" step="1000" value="100000" oninput="renderQuickQr()">
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Nội dung chuyển khoản</label>
                            <input type="text" class="form-control" id="quickNote" value="CHUYEN KHOAN" oninput="renderQuickQr()">
                        </div>
                    </div>
                    <div class="col-md-6 text-center">
                        <div class="p-3 bg-light rounded-4 border">
                            <img id="quickQrImg" src="https://img.vietqr.io/image/970407-19036582910012-compact2.png?amount=100000&addInfo=CHUYEN+KHOAN" alt="Quick VietQR" class="img-fluid rounded bg-white p-2 shadow-sm mb-2" style="max-height: 240px;">
                            <div class="small text-muted">Nhập STK bất kỳ để tạo mã QR thanh toán tức thì.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PHÓNG TO & QUÉT MÃ QR ĐÃ LƯU -->
<div class="modal fade" id="scanQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="scanQrTitle"><i class="bi bi-qr-code me-2"></i>Quét Mã QR</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="p-2 border rounded-3 bg-white d-inline-block shadow-sm mb-3">
                    <img id="scanQrImg" src="" alt="QR Code" class="img-fluid" style="max-height: 270px;">
                </div>

                <!-- Cho phép nhập số tiền linh hoạt nếu là VietQR -->
                <div id="scanDynamicAmountBox" class="mb-3 text-start">
                    <label class="form-label small fw-semibold text-muted mb-1">Nhập số tiền muốn tạo trên QR (tùy chọn):</label>
                    <div class="input-group input-group-sm">
                        <input type="number" class="form-control" id="scanCustomAmount" min="0" step="1000" placeholder="Để trống hoặc nhập số tiền...">
                        <button class="btn btn-primary" type="button" onclick="updateScanQrAmount()">Cập nhật QR</button>
                    </div>
                </div>

                <div class="bg-light p-3 rounded-3 text-start border small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Ngân hàng / Ví:</span>
                        <strong id="scanQrBank"></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1" id="scanAccRow">
                        <span class="text-muted">Số tài khoản:</span>
                        <div class="d-flex align-items-center gap-1">
                            <strong class="font-monospace" id="scanQrAcc"></strong>
                            <button type="button" class="btn btn-sm btn-link p-0" onclick="copyScanAcc()"><i class="bi bi-clipboard"></i></button>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Chủ tài khoản:</span>
                        <strong class="text-uppercase text-primary" id="scanQrOwner"></strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script>
let activeScanQr = null;

function setQrSource(source) {
    document.getElementById('addQrSourceInput').value = source;
    const accNo = document.getElementById('addAccNo');
    const accName = document.getElementById('addAccName');
    const fileInput = document.getElementById('uploadQrFileInput');
    if (source === 'VIETQR') {
        if (accNo) accNo.required = true;
        if (accName) accName.required = true;
        if (fileInput) fileInput.required = false;
    } else {
        if (accNo) accNo.required = false;
        if (accName) accName.required = false;
        if (fileInput) fileInput.required = true;
    }
}

function previewNewVietQr() {
    const bin = document.getElementById('addBankBin').value;
    const acc = document.getElementById('addAccNo').value.trim() || '19036582910012';
    const name = document.getElementById('addAccName').value.trim().toUpperCase() || 'NGUYEN VAN A';
    const amount = parseFloat(document.getElementById('addDefAmount').value) || 0;
    const note = document.getElementById('addDefNote').value.trim() || 'THANH TOAN';
    let url = `https://img.vietqr.io/image/${bin}-${acc}-compact2.png?addInfo=${encodeURIComponent(note)}&accountName=${encodeURIComponent(name)}`;
    if (amount > 0) url += `&amount=${Math.round(amount)}`;
    document.getElementById('addVietQrPreview').src = url;
}

function previewUploadedQr(input) {
    const img = document.getElementById('uploadQrPreviewImg');
    const ph = document.getElementById('uploadQrPlaceholder');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            img.classList.remove('d-none');
            ph.classList.add('d-none');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function renderQuickQr() {
    const bin = document.getElementById('quickBankBin').value;
    const acc = document.getElementById('quickAccNo').value.trim() || '19036582910012';
    const name = document.getElementById('quickAccName').value.trim().toUpperCase() || 'NGUOI NHAN';
    const amount = parseFloat(document.getElementById('quickAmount').value) || 0;
    const note = document.getElementById('quickNote').value.trim() || 'CHUYEN KHOAN';
    let url = `https://img.vietqr.io/image/${bin}-${acc}-compact2.png?addInfo=${encodeURIComponent(note)}&accountName=${encodeURIComponent(name)}`;
    if (amount > 0) url += `&amount=${Math.round(amount)}`;
    document.getElementById('quickQrImg').src = url;
}

function openScanQrModal(data) {
    activeScanQr = data;
    const titleEl = document.getElementById('scanQrTitle');
    titleEl.innerHTML = '<i class="bi bi-qr-code me-2"></i><span></span>';
    titleEl.querySelector('span').textContent = data.label;
    document.getElementById('scanQrImg').src = data.qr_url;
    document.getElementById('scanQrBank').textContent = data.bank_name;
    document.getElementById('scanQrAcc').textContent = data.account_no || 'Theo ảnh QR';
    document.getElementById('scanQrOwner').textContent = data.account_name || data.label;
    document.getElementById('scanCustomAmount').value = data.default_amount > 0 ? data.default_amount : '';
    document.getElementById('scanDynamicAmountBox').style.display = (data.source === 'VIETQR') ? 'block' : 'none';
    document.getElementById('scanAccRow').style.display = data.account_no ? 'flex' : 'none';
    new bootstrap.Modal(document.getElementById('scanQrModal')).show();
}

function updateScanQrAmount() {
    if (!activeScanQr || activeScanQr.source !== 'VIETQR') return;
    const amt = parseFloat(document.getElementById('scanCustomAmount').value) || 0;
    let url = `https://img.vietqr.io/image/${activeScanQr.bin}-${activeScanQr.account_no}-compact2.png?addInfo=${encodeURIComponent(activeScanQr.default_note)}&accountName=${encodeURIComponent(activeScanQr.account_name)}`;
    if (amt > 0) url += `&amount=${Math.round(amt)}`;
    document.getElementById('scanQrImg').src = url;
}

function copyScanAcc() {
    const acc = document.getElementById('scanQrAcc').textContent.trim();
    if (acc && acc !== 'Theo ảnh QR') {
        navigator.clipboard.writeText(acc).then(() => alert('Đã sao chép STK: ' + acc));
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
