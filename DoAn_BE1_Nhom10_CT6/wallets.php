<?php
// wallets.php - Quản lý Ví tiền & Chuyển tiền liên ví (Atomic + Prepared Statements + CSRF + int VND)
require_once __DIR__ . '/users/check_user_status.php';

$user_id = (int)$_SESSION['user_id'];
$user_data = get_current_user_data();

// XỬ LÝ CÁC HÀNH ĐỘNG POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token()) {
        $_SESSION['flash_error'] = 'Phiên biểu mẫu hết hạn hoặc CSRF token không hợp lệ!';
        header("Location: wallets.php");
        exit();
    }

    $action = $_POST['action'];

    // 1. Thêm ví mới
    if ($action === 'add_wallet') {
        $w_name = trim($_POST['wallet_name'] ?? '');
        $w_type = in_array($_POST['wallet_type'] ?? '', ['CASH', 'BANK', 'E_WALLET'], true) ? $_POST['wallet_type'] : 'CASH';
        $w_balance = parse_vnd_int($_POST['initial_balance'] ?? 0);
        $is_default = isset($_POST['is_default']) ? 1 : 0;

        if ($w_name === '') {
            $_SESSION['flash_error'] = 'Vui lòng nhập tên ví!';
        } elseif ($w_balance < 0) {
            $_SESSION['flash_error'] = 'Số dư ban đầu không được âm!';
        } else {
            $con->begin_transaction();
            try {
                if ($is_default) {
                    $rst = $con->prepare("UPDATE wallets SET is_default = 0 WHERE user_id = ?");
                    $rst->bind_param("i", $user_id);
                    $rst->execute();
                }
                $stmt = $con->prepare("INSERT INTO wallets (user_id, wallet_name, wallet_type, balance, initial_balance, is_default) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issiii", $user_id, $w_name, $w_type, $w_balance, $w_balance, $is_default);
                $stmt->execute();
                $con->commit();
                $_SESSION['flash_success'] = "Thêm ví \"$w_name\" thành công!";
            } catch (Throwable $e) {
                $con->rollback();
                $_SESSION['flash_error'] = 'Lỗi tạo ví: ' . $e->getMessage();
            }
        }
        header("Location: wallets.php");
        exit();
    }

    // 2. Chuyển tiền giữa các ví (Inter-wallet Transfer -> transaction_type = 'TRANSFER', KHÔNG tính vào Thu/Chi)
    if ($action === 'transfer_money') {
        $from_id = (int)($_POST['from_wallet_id'] ?? 0);
        $to_id = (int)($_POST['to_wallet_id'] ?? 0);
        $amount = parse_vnd_int($_POST['amount'] ?? 0);
        $note = trim($_POST['transfer_note'] ?? 'Chuyển tiền liên ví');
        if ($note === '') $note = 'Chuyển tiền liên ví';

        if ($from_id <= 0 || $to_id <= 0) {
            $_SESSION['flash_error'] = 'Vui lòng chọn ví hợp lệ!';
        } elseif ($from_id === $to_id) {
            $_SESSION['flash_error'] = 'Ví chuyển và Ví nhận phải khác nhau!';
        } elseif ($amount <= 0) {
            $_SESSION['flash_error'] = 'Số tiền chuyển phải lớn hơn 0 ₫!';
        } else {
            $con->begin_transaction();
            try {
                // Khóa 2 ví theo thứ tự wallet_id tăng dần để tránh deadlock
                $ids = [$from_id, $to_id];
                sort($ids, SORT_NUMERIC);
                $lock_stmt = $con->prepare("SELECT * FROM wallets WHERE wallet_id IN (?, ?) AND user_id = ? FOR UPDATE");
                $lock_stmt->bind_param("iii", $ids[0], $ids[1], $user_id);
                $lock_stmt->execute();
                $locked_res = $lock_stmt->get_result();

                $w_map = [];
                while ($row = $locked_res->fetch_assoc()) {
                    $w_map[(int)$row['wallet_id']] = $row;
                }

                if (!isset($w_map[$from_id]) || !isset($w_map[$to_id])) {
                    throw new RuntimeException('Ví tiền không tồn tại hoặc không thuộc quyền sở hữu của bạn!');
                }

                $chk_from = $w_map[$from_id];
                $chk_to = $w_map[$to_id];

                if ((int)$chk_from['balance'] < $amount) {
                    throw new InvalidArgumentException('Số dư ví chuyển không đủ! Hiện tại chỉ còn: ' . format_vnd($chk_from['balance']));
                }

                $upd_from = $con->prepare("UPDATE wallets SET balance = balance - ? WHERE wallet_id = ? AND user_id = ?");
                $upd_from->bind_param("iii", $amount, $from_id, $user_id);
                $upd_from->execute();

                $upd_to = $con->prepare("UPDATE wallets SET balance = balance + ? WHERE wallet_id = ? AND user_id = ?");
                $upd_to->bind_param("iii", $amount, $to_id, $user_id);
                $upd_to->execute();

                // Lấy ID danh mục 'Khác' để thỏa ràng buộc khóa ngoại category_id
                $cat_row = $con->query("SELECT category_id FROM categories WHERE category_name = 'Khác' LIMIT 1")->fetch_assoc();
                if (!$cat_row) {
                    $cat_row = $con->query("SELECT category_id FROM categories ORDER BY category_id ASC LIMIT 1")->fetch_assoc();
                }
                $cat_id = (int)$cat_row['category_id'];

                $transfer_group_id = 'TRF-' . strtoupper(bin2hex(random_bytes(6)));

                // Dòng OUT ở ví nguồn
                $note_from = "Chuyển tiền sang ví [" . $chk_to['wallet_name'] . "]: " . $note;
                $stmt1 = $con->prepare("INSERT INTO transactions (user_id, wallet_id, category_id, amount, transaction_type, transfer_group_id, transfer_direction, related_wallet_id, transaction_date, note) VALUES (?, ?, ?, ?, 'TRANSFER', ?, 'OUT', ?, NOW(), ?)");
                $stmt1->bind_param("iiiisis", $user_id, $from_id, $cat_id, $amount, $transfer_group_id, $to_id, $note_from);
                $stmt1->execute();

                // Dòng IN ở ví đích
                $note_to = "Nhận tiền từ ví [" . $chk_from['wallet_name'] . "]: " . $note;
                $stmt2 = $con->prepare("INSERT INTO transactions (user_id, wallet_id, category_id, amount, transaction_type, transfer_group_id, transfer_direction, related_wallet_id, transaction_date, note) VALUES (?, ?, ?, ?, 'TRANSFER', ?, 'IN', ?, NOW(), ?)");
                $stmt2->bind_param("iiiisis", $user_id, $to_id, $cat_id, $amount, $transfer_group_id, $from_id, $note_to);
                $stmt2->execute();

                $con->commit();
                $_SESSION['flash_success'] = "Chuyển thành công " . format_vnd($amount) . " từ [{$chk_from['wallet_name']}] sang [{$chk_to['wallet_name']}]!";
            } catch (Throwable $e) {
                $con->rollback();
                $_SESSION['flash_error'] = 'Giao dịch chuyển tiền thất bại: ' . $e->getMessage();
            }
        }
        header("Location: wallets.php");
        exit();
    }

    // 3. Đặt ví mặc định
    if ($action === 'set_default') {
        $wid = (int)($_POST['wallet_id'] ?? 0);
        $con->begin_transaction();
        try {
            $chk = $con->prepare("SELECT wallet_id FROM wallets WHERE wallet_id = ? AND user_id = ? FOR UPDATE");
            $chk->bind_param("ii", $wid, $user_id);
            $chk->execute();
            if (!$chk->get_result()->fetch_assoc()) {
                throw new RuntimeException('Ví không hợp lệ!');
            }
            $rst = $con->prepare("UPDATE wallets SET is_default = 0 WHERE user_id = ?");
            $rst->bind_param("i", $user_id);
            $rst->execute();

            $set = $con->prepare("UPDATE wallets SET is_default = 1 WHERE wallet_id = ? AND user_id = ?");
            $set->bind_param("ii", $wid, $user_id);
            $set->execute();
            $con->commit();
            $_SESSION['flash_success'] = 'Đã đặt ví làm mặc định!';
        } catch (Throwable $e) {
            $con->rollback();
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header("Location: wallets.php");
        exit();
    }

    // 4. Sửa ví
    if ($action === 'edit_wallet') {
        $wid = (int)($_POST['wallet_id'] ?? 0);
        $w_name = trim($_POST['wallet_name'] ?? '');
        $w_type = in_array($_POST['wallet_type'] ?? '', ['CASH', 'BANK', 'E_WALLET'], true) ? $_POST['wallet_type'] : 'CASH';

        if ($w_name !== '') {
            $stmt = $con->prepare("UPDATE wallets SET wallet_name = ?, wallet_type = ? WHERE wallet_id = ? AND user_id = ?");
            $stmt->bind_param("ssii", $w_name, $w_type, $wid, $user_id);
            $stmt->execute();
            if ($stmt->affected_rows >= 0) {
                $_SESSION['flash_success'] = 'Cập nhật ví thành công!';
            }
        } else {
            $_SESSION['flash_error'] = 'Tên ví không được để trống!';
        }
        header("Location: wallets.php");
        exit();
    }

    // 5. Xóa ví (chặn xóa ví mặc định, chặn xóa nếu là ví duy nhất, chặn xóa nếu còn giao dịch!)
    if ($action === 'delete_wallet') {
        $wid = (int)($_POST['wallet_id'] ?? 0);
        $con->begin_transaction();
        try {
            $cnt_stmt = $con->prepare("SELECT COUNT(*) AS total FROM wallets WHERE user_id = ?");
            $cnt_stmt->bind_param("i", $user_id);
            $cnt_stmt->execute();
            $total_w = (int)$cnt_stmt->get_result()->fetch_assoc()['total'];
            if ($total_w <= 1) {
                throw new InvalidArgumentException('Bạn phải giữ lại ít nhất 1 ví tiền trong tài khoản!');
            }

            $w_stmt = $con->prepare("SELECT * FROM wallets WHERE wallet_id = ? AND user_id = ? FOR UPDATE");
            $w_stmt->bind_param("ii", $wid, $user_id);
            $w_stmt->execute();
            $w_del = $w_stmt->get_result()->fetch_assoc();
            if (!$w_del) {
                throw new RuntimeException('Ví không tồn tại hoặc không thuộc quyền sở hữu của bạn!');
            }
            if ((int)$w_del['is_default'] === 1) {
                throw new InvalidArgumentException('Không thể xóa ví mặc định! Hãy chọn một ví khác làm mặc định trước khi xóa.');
            }

            $tx_chk = $con->prepare("SELECT COUNT(*) AS cnt FROM transactions WHERE wallet_id = ? OR related_wallet_id = ?");
            $tx_chk->bind_param("ii", $wid, $wid);
            $tx_chk->execute();
            $tx_cnt = (int)$tx_chk->get_result()->fetch_assoc()['cnt'];
            if ($tx_cnt > 0) {
                throw new InvalidArgumentException("Không thể xóa ví [{$w_del['wallet_name']}] vì đang có $tx_cnt giao dịch/chuyển ví liên quan! Hãy xóa hoặc chuyển các giao dịch trước.");
            }

            $del_stmt = $con->prepare("DELETE FROM wallets WHERE wallet_id = ? AND user_id = ?");
            $del_stmt->bind_param("ii", $wid, $user_id);
            $del_stmt->execute();
            $con->commit();
            $_SESSION['flash_success'] = "Đã xóa ví [{$w_del['wallet_name']}] thành công!";
        } catch (Throwable $e) {
            $con->rollback();
            $_SESSION['flash_error'] = $e->getMessage();
        }
        header("Location: wallets.php");
        exit();
    }
}

// Lấy danh sách ví của user
$w_stmt = $con->prepare("SELECT * FROM wallets WHERE user_id = ? ORDER BY is_default DESC, balance DESC");
$w_stmt->bind_param("i", $user_id);
$w_stmt->execute();
$wallets_list = $w_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stats = get_user_stats($user_id);
$total_balance = $stats['total_balance'];

$page_title = 'Quản lý ví tiền';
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
                        <li class="breadcrumb-item active" aria-current="page">Ví tiền</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Quản Lý Ví Tiền & Tài Khoản</h3>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#transferModal">
                    <i class="bi bi-arrow-left-right me-1"></i> Chuyển Tiền Liên Ví
                </button>
                <button type="button" class="btn btn-custom-primary" data-bs-toggle="modal" data-bs-target="#addWalletModal">
                    <i class="bi bi-plus-lg me-1"></i> Thêm Ví Mới
                </button>
            </div>
        </div>

        <?php require_once __DIR__ . '/includes/alerts.php'; ?>

        <!-- Tổng tài sản Banner -->
        <div class="card card-custom p-4 mb-4 border-0" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <span class="text-secondary small fw-semibold text-uppercase">TỔNG TÀI SẢN KHẢ DỤNG</span>
                    <div class="display-6 fw-bold text-warning mt-1"><?= format_vnd($total_balance) ?></div>
                    <div class="small text-light text-opacity-75 mt-1">Đang quản lý trên <strong><?= count($wallets_list) ?></strong> ví tiền</div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-warning fw-semibold text-dark" data-bs-toggle="modal" data-bs-target="#transferModal">
                        <i class="bi bi-send me-1"></i> Chuyển Tiền Ngay
                    </button>
                </div>
            </div>
        </div>

        <!-- Grid Danh Sách Ví -->
        <div class="row g-4">
            <?php foreach ($wallets_list as $w): ?>
                <?php $audit = audit_wallet_consistency((int)$w['wallet_id']); ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card card-custom h-100 p-4 position-relative <?= $w['is_default'] ? 'border-primary border-2' : '' ?>">
                        <?php if ($w['is_default']): ?>
                            <span class="position-absolute top-0 end-0 badge bg-primary m-3">
                                <i class="bi bi-star-fill me-1"></i> Mặc định
                            </span>
                        <?php endif; ?>

                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-circle p-3 d-inline-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background-color: rgba(37, 99, 235, 0.1);">
                                <?php if ($w['wallet_type'] === 'BANK'): ?>
                                    <i class="bi bi-bank fs-3 text-primary"></i>
                                <?php elseif ($w['wallet_type'] === 'E_WALLET'): ?>
                                    <i class="bi bi-phone-fill fs-3 text-warning"></i>
                                <?php else: ?>
                                    <i class="bi bi-cash-stack fs-3 text-success"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($w['wallet_name']) ?></h5>
                                <span class="badge bg-light text-secondary border mt-1">
                                    <?= $w['wallet_type'] === 'BANK' ? 'Tài khoản Ngân hàng' : ($w['wallet_type'] === 'E_WALLET' ? 'Ví điện tử' : 'Tiền mặt') ?>
                                </span>
                            </div>
                        </div>

                        <div class="my-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Số dư hiện tại:</span>
                                <?php if ($audit['is_consistent']): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;" title="Số dư khớp 100% với lịch sử giao dịch">
                                        <i class="bi bi-shield-check me-1"></i>Khớp sổ
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="fs-4 fw-bold text-dark mt-1"><?= format_vnd($w['balance']) ?></div>
                            <div class="small text-muted mt-1" style="font-size: 0.76rem;">
                                Số dư ban đầu: <?= format_vnd($w['initial_balance']) ?>
                            </div>
                        </div>

                        <hr class="my-2 text-muted">

                        <div class="d-flex justify-content-between align-items-center pt-2">
                            <div>
                                <?php if (!$w['is_default']): ?>
                                    <form action="wallets.php" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="set_default">
                                        <input type="hidden" name="wallet_id" value="<?= $w['wallet_id'] ?>">
                                        <button type="submit" class="btn btn-link text-decoration-none p-0 small text-primary fw-semibold" title="Đặt làm ví mặc định">
                                            <i class="bi bi-star"></i> Đặt mặc định
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <?php if ($w['wallet_type'] === 'BANK'): ?>
                                    <?php 
                                        $w_qr_info = get_user_default_qr($user_id, 0, 'NAP TIEN ' . strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $w['wallet_name'])));
                                    ?>
                                    <?php if ($w_qr_info['has_qr']): ?>
                                        <button class="btn btn-outline-primary btn-sm" onclick="openWalletQrModal('<?= htmlspecialchars(addslashes($w['wallet_name'])) ?>', '<?= htmlspecialchars(addslashes($w_qr_info['bank_name'])) ?>', '<?= htmlspecialchars(addslashes($w_qr_info['account_no'])) ?>', '<?= htmlspecialchars(addslashes($w_qr_info['account_name'])) ?>', '<?= htmlspecialchars(addslashes($w_qr_info['qr_url'])) ?>')" title="Mã VietQR Nạp tiền">
                                            <i class="bi bi-qr-code me-1"></i> QR Ví
                                        </button>
                                    <?php else: ?>
                                        <a href="qr_codes.php" class="btn btn-outline-warning btn-sm text-dark" title="Thêm mã QR ngân hàng để nạp ví">
                                            <i class="bi bi-qr-code-scan me-1"></i> Thêm QR
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <button class="btn btn-outline-secondary btn-sm" onclick="openEditModal(<?= $w['wallet_id'] ?>, '<?= htmlspecialchars(addslashes($w['wallet_name'])) ?>', '<?= $w['wallet_type'] ?>')" title="Sửa tên ví">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if (!$w['is_default']): ?>
                                    <form action="wallets.php" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa ví này không? (Chỉ xóa được ví chưa phát sinh giao dịch)');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_wallet">
                                        <input type="hidden" name="wallet_id" value="<?= $w['wallet_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Xóa ví">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<!-- MODAL THÊM VÍ MỚI -->
<div class="modal fade" id="addWalletModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-wallet-fill me-2"></i>Thêm Ví Tiền Mới</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="wallets.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_wallet">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên Ví <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="wallet_name" required placeholder="vd: Techcombank, MoMo, Ví Tiền Mặt...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Loại Ví <span class="text-danger">*</span></label>
                        <select class="form-select" name="wallet_type" required>
                            <option value="CASH">Tiền mặt (CASH)</option>
                            <option value="BANK" selected>Tài khoản Ngân hàng (BANK)</option>
                            <option value="E_WALLET">Ví điện tử (MoMo, ZaloPay...)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số Dư Ban Đầu (₫)</label>
                        <input type="number" class="form-control" name="initial_balance" min="0" step="1000" value="0" placeholder="0">
                        <div class="form-text">Số tiền hiện có ban đầu trong tài khoản/ví này.</div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_default" id="addIsDefault">
                        <label class="form-check-label" for="addIsDefault">
                            Đặt làm ví mặc định cho các giao dịch mới
                        </label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-custom-primary">Lưu Ví Mới</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL CHUYỂN TIỀN LIÊN VÍ -->
<div class="modal fade" id="transferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-arrow-left-right me-2 text-warning"></i>Chuyển Tiền Giữa Các Ví</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="wallets.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="transfer_money">
                <div class="modal-body p-4">
                    <div class="alert alert-info border small py-2 mb-3">
                        <i class="bi bi-info-circle me-1"></i> Chuyển ví chỉ luân chuyển tiền nội bộ giữa 2 ví, <strong>không tính vào Tổng Thu/Chi hay Ngân sách</strong>.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ví Chuyển (Nguồn trừ tiền) <span class="text-danger">*</span></label>
                        <select class="form-select" name="from_wallet_id" id="fromWalletSelect" required onchange="validateTransfer()">
                            <?php foreach ($wallets_list as $w): ?>
                                <option value="<?= $w['wallet_id'] ?>" data-balance="<?= $w['balance'] ?>">
                                    <?= htmlspecialchars($w['wallet_name']) ?> (Số dư: <?= format_vnd($w['balance']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ví Nhận (Đích cộng tiền) <span class="text-danger">*</span></label>
                        <select class="form-select" name="to_wallet_id" id="toWalletSelect" required onchange="validateTransfer()">
                            <?php foreach ($wallets_list as $idx => $w): ?>
                                <option value="<?= $w['wallet_id'] ?>" <?= $idx === 1 ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($w['wallet_name']) ?> (Số dư: <?= format_vnd($w['balance']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số Tiền Chuyển (₫) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control form-control-lg fw-bold text-primary" name="amount" min="1000" step="1000" required placeholder="500000">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ghi Chú</label>
                        <input type="text" class="form-control" name="transfer_note" placeholder="vd: Rút tiền mặt tiêu vặt, Nạp tiền vào MoMo...">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-warning fw-semibold text-dark">Xác Nhận Chuyển Tiền</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL SỬA VÍ -->
<div class="modal fade" id="editWalletModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Cập Nhật Thông Tin Ví</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="wallets.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_wallet">
                <input type="hidden" name="wallet_id" id="editWalletId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên Ví <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="wallet_name" id="editWalletName" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Loại Ví</label>
                        <select class="form-select" name="wallet_type" id="editWalletType">
                            <option value="CASH">Tiền mặt (CASH)</option>
                            <option value="BANK">Tài khoản Ngân hàng (BANK)</option>
                            <option value="E_WALLET">Ví điện tử (E_WALLET)</option>
                        </select>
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

<!-- MODAL VIETQR NẠP TIỀN VÀO VÍ -->
<div class="modal fade" id="walletQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-qr-code me-2"></i>Mã VietQR Nạp Tiền Vào Ví</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="small text-muted mb-2">Quét mã bằng ứng dụng ngân hàng để nạp tiền vào ví:</p>
                <h6 class="fw-bold text-dark mb-3" id="walletQrTitle">Ví Ngân Hàng</h6>

                <div class="p-2 border rounded-3 bg-white d-inline-block shadow-sm mb-3">
                    <img id="walletQrImg" src="" alt="VietQR Ví" class="img-fluid" style="max-height: 250px;">
                </div>

                <div class="bg-light p-3 rounded-3 text-start border small mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted"><i class="bi bi-bank me-1"></i>Ngân hàng:</span>
                        <strong class="text-dark" id="walletQrBank">Techcombank</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted"><i class="bi bi-person me-1"></i>Chủ tài khoản:</span>
                        <strong class="text-primary text-uppercase" id="walletQrOwner">PHAN QUOC MINH</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted"><i class="bi bi-credit-card me-1"></i>Số tài khoản:</span>
                        <div class="d-flex align-items-center gap-1">
                            <strong class="font-monospace text-dark" id="walletQrAcc">19036582910012</strong>
                            <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" onclick="copyWalletText('walletQrAcc', 'số tài khoản')">
                                <i class="bi bi-clipboard text-secondary"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="small text-muted">
                    <i class="bi bi-info-circle me-1"></i> Bạn có thể quản lý hoặc đổi số tài khoản nhận tiền tại <a href="qr_codes.php" class="text-primary text-decoration-none">Quản lý Mã QR</a>.
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script>
function openEditModal(id, name, type) {
    document.getElementById('editWalletId').value = id;
    document.getElementById('editWalletName').value = name;
    document.getElementById('editWalletType').value = type;
    new bootstrap.Modal(document.getElementById('editWalletModal')).show();
}

function openWalletQrModal(walletName, bankName, accountNo, ownerName, qrUrl) {
    document.getElementById('walletQrTitle').textContent = walletName;
    document.getElementById('walletQrBank').textContent = bankName;
    document.getElementById('walletQrAcc').textContent = accountNo;
    document.getElementById('walletQrOwner').textContent = ownerName;
    document.getElementById('walletQrImg').src = qrUrl;
    new bootstrap.Modal(document.getElementById('walletQrModal')).show();
}

function copyWalletText(elementId, label) {
    const text = document.getElementById(elementId).textContent.trim();
    if (text) {
        navigator.clipboard.writeText(text).then(() => {
            alert('Đã sao chép ' + label + ': ' + text);
        });
    }
}

function validateTransfer() {
    const from = document.getElementById('fromWalletSelect').value;
    const to = document.getElementById('toWalletSelect').value;
    if (from === to) {
        alert('Ví chuyển và Ví nhận không được trùng nhau!');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
