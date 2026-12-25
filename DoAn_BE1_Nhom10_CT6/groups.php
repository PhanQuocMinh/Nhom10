<?php
// groups.php - Quản lý Nhóm Chi Tiêu (Split Bill) + CSRF + Prepared Statements + Thông báo nhóm
require_once __DIR__ . '/users/check_user_status.php';

$user_id = (int)$_SESSION['user_id'];
$user_data = get_current_user_data();

// XỬ LÝ POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf_token()) {
        $_SESSION['flash_error'] = 'Phiên biểu mẫu hết hạn hoặc CSRF token không hợp lệ!';
        header("Location: groups.php");
        exit();
    }

    $action = $_POST['action'];

    // 1. Tạo nhóm mới
    if ($action === 'create_group') {
        $g_name = trim($_POST['group_name'] ?? '');
        $g_desc = trim($_POST['group_desc'] ?? '');

        if ($g_name === '') {
            $_SESSION['flash_error'] = 'Vui lòng nhập tên nhóm chi tiêu!';
        } else {
            $con->begin_transaction();
            try {
                // Sinh mã mời duy nhất
                $invite_code = 'GRP-' . strtoupper(bin2hex(random_bytes(3)));
                $stmt = $con->prepare("INSERT INTO groups_table (group_name, group_desc, invite_code, created_by) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("sssi", $g_name, $g_desc, $invite_code, $user_id);
                $stmt->execute();
                $new_gid = (int)$con->insert_id;

                $m_stmt = $con->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'LEADER')");
                $m_stmt->bind_param("ii", $new_gid, $user_id);
                $m_stmt->execute();

                $con->commit();
                $_SESSION['flash_success'] = "Tạo nhóm \"$g_name\" thành công! Mã mời nhóm: $invite_code";
            } catch (Throwable $e) {
                $con->rollback();
                $_SESSION['flash_error'] = 'Lỗi tạo nhóm: ' . $e->getMessage();
            }
        }
        header("Location: groups.php");
        exit();
    }

    // 2. Tham gia nhóm bằng mã mời
    if ($action === 'join_group') {
        $code = trim(strtoupper($_POST['invite_code'] ?? ''));

        if ($code === '') {
            $_SESSION['flash_error'] = 'Vui lòng nhập mã mời!';
        } else {
            $stmt = $con->prepare("SELECT * FROM groups_table WHERE invite_code = ?");
            $stmt->bind_param("s", $code);
            $stmt->execute();
            $group = $stmt->get_result()->fetch_assoc();

            if (!$group) {
                $_SESSION['flash_error'] = 'Mã mời không tồn tại trong hệ thống!';
            } else {
                $gid = (int)$group['group_id'];
                $mem_chk = get_group_membership($gid, $user_id);
                if ($mem_chk) {
                    $_SESSION['flash_warning'] = 'Bạn đã là thành viên của nhóm này rồi!';
                } else {
                    $con->begin_transaction();
                    try {
                        $ins = $con->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (?, ?, 'MEMBER')");
                        $ins->bind_param("ii", $gid, $user_id);
                        $ins->execute();

                        // Gửi thông báo cho Trưởng nhóm
                        $leader_stmt = $con->prepare("SELECT user_id FROM group_members WHERE group_id = ? AND role = 'LEADER' LIMIT 1");
                        $leader_stmt->bind_param("i", $gid);
                        $leader_stmt->execute();
                        $leader = $leader_stmt->get_result()->fetch_assoc();
                        if ($leader && (int)$leader['user_id'] !== $user_id) {
                            $lid = (int)$leader['user_id'];
                            $msg = "{$user_data['username']} vừa gia nhập nhóm \"{$group['group_name']}\" bằng mã mời.";
                            $turl = "group_details.php?id=$gid";
                            $n_stmt = $con->prepare("INSERT INTO notifications (user_id, title, message, type, target_url, is_read) VALUES (?, 'Thành viên mới gia nhập nhóm', ?, 'GROUP_INVITE', ?, 0)");
                            $n_stmt->bind_param("iss", $lid, $msg, $turl);
                            $n_stmt->execute();
                        }

                        $con->commit();
                        $_SESSION['flash_success'] = "Gia nhập nhóm \"{$group['group_name']}\" thành công!";
                    } catch (Throwable $e) {
                        $con->rollback();
                        $_SESSION['flash_error'] = 'Lỗi gia nhập nhóm: ' . $e->getMessage();
                    }
                }
            }
        }
        header("Location: groups.php");
        exit();
    }
}

// Lấy danh sách các nhóm user đang tham gia (Prepared Statement)
$g_stmt = $con->prepare("
    SELECT g.*, m.role AS member_role, m.joined_at,
           (SELECT COUNT(*) FROM group_members WHERE group_id = g.group_id) AS member_count,
           (SELECT COALESCE(SUM(amount), 0) FROM group_expenses WHERE group_id = g.group_id) AS total_expenses
    FROM groups_table g
    JOIN group_members m ON g.group_id = m.group_id
    WHERE m.user_id = ?
    ORDER BY g.created_at DESC
");
$g_stmt->bind_param("i", $user_id);
$g_stmt->execute();
$groups_rows = $g_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = 'Nhóm chi tiêu chung';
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
                        <li class="breadcrumb-item active" aria-current="page">Nhóm chi tiêu</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Quản Lý Chi Tiêu Nhóm (Split Bill)</h3>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#joinGroupModal">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Tham Gia Bằng Mã
                </button>
                <button type="button" class="btn btn-warning fw-semibold text-dark shadow-sm" data-bs-toggle="modal" data-bs-target="#createGroupModal">
                    <i class="bi bi-plus-circle-fill me-1"></i> Tạo Nhóm Mới
                </button>
            </div>
        </div>

        <?php require_once __DIR__ . '/includes/alerts.php'; ?>

        <!-- Giới thiệu tính năng chia tiền & Greedy -->
        <div class="card card-custom p-4 mb-4 border-0" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: #ffffff;">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-warning text-dark fw-bold">Thuật toán Greedy</span>
                        <span class="badge bg-light text-primary fw-semibold">VietQR NAPAS247</span>
                    </div>
                    <h4 class="fw-bold mb-2">Chia Tiền Sòng Phẳng & Tối Ưu Hóa Giao Dịch Chuyển Khoản</h4>
                    <p class="text-white text-opacity-80 small mb-0">
                        Hỗ trợ chia đều (xử lý phần dư chuẩn Splitwise), chia theo <strong>%</strong>, chia số tiền <strong>Exact</strong>, quyết toán một phần có xác nhận 2 bước và thuật toán <strong>Greedy Debt Simplification</strong> tối đa N &minus; 1 giao dịch.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                    <button class="btn btn-light fw-semibold text-primary" data-bs-toggle="modal" data-bs-target="#createGroupModal">
                        <i class="bi bi-people-fill me-1"></i> Bắt Đầu Tạo Nhóm
                    </button>
                </div>
            </div>
        </div>

        <!-- Grid Danh Sách Nhóm -->
        <div class="row g-4">
            <?php if (empty($groups_rows)): ?>
                <div class="col-12">
                    <div class="card card-custom p-5 text-center text-muted">
                        <i class="bi bi-people fs-1 text-secondary mb-3"></i>
                        <h5>Bạn chưa tham gia nhóm chi tiêu nào</h5>
                        <p class="small text-muted">Hãy tạo nhóm mới cho chuyến du lịch, tiền phòng trọ hoặc tham gia nhóm bạn bè bằng mã mời.</p>
                        <div class="d-flex justify-content-center gap-2 mt-2">
                            <button class="btn btn-warning fw-semibold text-dark" data-bs-toggle="modal" data-bs-target="#createGroupModal">Tạo Nhóm Mới</button>
                            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#joinGroupModal">Tham Gia Bằng Mã</button>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($groups_rows as $g): ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="card card-custom h-100 p-4 shadow-sm border-0 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="rounded-3 p-3 bg-primary bg-opacity-10 text-primary">
                                        <i class="bi bi-people-fill fs-3"></i>
                                    </div>
                                    <span class="badge <?= $g['member_role'] === 'LEADER' ? 'bg-danger' : 'bg-primary' ?>">
                                        <?= $g['member_role'] === 'LEADER' ? 'Trưởng nhóm' : 'Thành viên' ?>
                                    </span>
                                </div>

                                <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($g['group_name']) ?></h5>
                                <p class="text-muted small mb-3"><?= htmlspecialchars($g['group_desc'] ?: 'Không có mô tả') ?></p>

                                <div class="bg-light p-3 rounded-3 mb-3">
                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                        <span>Thành viên:</span>
                                        <strong class="text-dark"><i class="bi bi-person me-1"></i><?= $g['member_count'] ?> người</strong>
                                    </div>
                                    <div class="d-flex justify-content-between small text-muted">
                                        <span>Tổng chi tiêu:</span>
                                        <strong class="text-danger"><?= format_vnd($g['total_expenses']) ?></strong>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between small text-muted mb-3">
                                    <span>Mã mời:</span>
                                    <span class="badge bg-secondary font-monospace px-2 py-1" id="code-<?= $g['group_id'] ?>">
                                        <?= htmlspecialchars($g['invite_code']) ?>
                                    </span>
                                </div>
                            </div>

                            <div class="pt-3 border-top d-flex gap-2">
                                <a href="group_details.php?id=<?= $g['group_id'] ?>" class="btn btn-primary btn-sm flex-fill fw-semibold">
                                    <i class="bi bi-calculator me-1"></i> Xem Chi Tiết &amp; Chia Tiền
                                </a>
                                <button class="btn btn-outline-secondary btn-sm" onclick="copyInviteCode('<?= htmlspecialchars($g['invite_code']) ?>')" title="Sao chép mã mời">
                                    <i class="bi bi-clipboard"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- MODAL TẠO NHÓM MỚI -->
<div class="modal fade" id="createGroupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold"><i class="bi bi-people-fill me-2"></i>Tạo Nhóm Chi Tiêu Mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="groups.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_group">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên Nhóm <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="group_name" required placeholder="vd: Chuyến đi Vũng Tàu, Tiền phòng trọ 402...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mô Tả Nhóm</label>
                        <textarea class="form-control" name="group_desc" rows="3" placeholder="Ghi chú về nhóm chi tiêu chung..."></textarea>
                    </div>
                    <div class="alert alert-light border small text-muted">
                        <i class="bi bi-info-circle text-primary me-1"></i> Sau khi tạo nhóm, hệ thống sẽ tự sinh <strong>Mã Mời</strong> duy nhất để bạn gửi cho bạn bè cùng tham gia.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-warning fw-semibold text-dark">Hoàn Tất Tạo Nhóm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL THAM GIA BẰNG MÃ MỜI -->
<div class="modal fade" id="joinGroupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-box-arrow-in-right me-2"></i>Tham Gia Nhóm Chi Tiêu</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="groups.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="join_group">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nhập Mã Mời Nhóm (Invite Code) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg font-monospace text-uppercase" name="invite_code" required placeholder="vd: DALAT2026">
                        <div class="form-text">Mã mời do Trưởng nhóm cung cấp cho bạn.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary">Tham Gia Ngay</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function copyInviteCode(code) {
    navigator.clipboard.writeText(code).then(() => {
        alert('Đã sao chép mã mời nhóm: ' + code);
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
