<?php
// includes/navbar.php
$current_page = basename($_SERVER['PHP_SELF']);
$logged_in = is_logged_in();
$user_info = $logged_in ? get_current_user_data() : null;
$root_prefix = (isset($is_in_subfolder) && $is_in_subfolder) ? '../' : '';

// Lấy thông báo nếu đã đăng nhập
$notifications_list = [];
$unread_count = 0;
if ($logged_in && isset($user_info['user_id'])) {
    $uid = (int)$user_info['user_id'];
    $cnt_stmt = $con->prepare("SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0");
    if ($cnt_stmt) {
        $cnt_stmt->bind_param("i", $uid);
        $cnt_stmt->execute();
        $cnt_row = $cnt_stmt->get_result()->fetch_assoc();
        $unread_count = (int)($cnt_row['cnt'] ?? 0);
    }
    // Lấy tối đa 10 thông báo, ưu tiên chưa đọc lên trên và theo thời gian giảm dần
    $noti_stmt = $con->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY is_read ASC, created_at DESC LIMIT 10");
    if ($noti_stmt) {
        $noti_stmt->bind_param("i", $uid);
        $noti_stmt->execute();
        $noti_res = $noti_stmt->get_result();
        while ($n = $noti_res->fetch_assoc()) {
            $notifications_list[] = $n;
        }
    }
}

// Kiểm tra avatar tùy biến của người dùng
$avatar_file = $user_info['user_image'] ?? '';
$has_custom_avatar = !empty($avatar_file) && $avatar_file !== 'default_avatar.png' && file_exists(__DIR__ . '/../users/user_images/' . $avatar_file);
$avatar_url = $root_prefix . 'users/user_images/' . htmlspecialchars($avatar_file);
?>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
    <div class="container-fluid px-lg-4">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= $root_prefix ?>index.php">
            <i class="bi bi-wallet2 fs-4 text-warning"></i>
            <span>Personal<span class="text-warning">Finance</span></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <?php if ($logged_in): ?>
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>" href="<?= $root_prefix ?>index.php">
                            <i class="bi bi-speedometer2 me-1"></i> Tổng quan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'wallets.php' ? 'active' : '' ?>" href="<?= $root_prefix ?>wallets.php">
                            <i class="bi bi-wallet me-1"></i> Ví tiền
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'transactions.php' ? 'active' : '' ?>" href="<?= $root_prefix ?>transactions.php">
                            <i class="bi bi-arrow-left-right me-1"></i> Giao dịch
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'budgets.php' ? 'active' : '' ?>" href="<?= $root_prefix ?>budgets.php">
                            <i class="bi bi-pie-chart me-1"></i> Ngân sách
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= in_array($current_page, ['groups.php', 'group_details.php']) ? 'active' : '' ?>" href="<?= $root_prefix ?>groups.php">
                            <i class="bi bi-people me-1"></i> Nhóm chi tiêu
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'reports.php' ? 'active' : '' ?>" href="<?= $root_prefix ?>reports.php">
                            <i class="bi bi-bar-chart-line me-1"></i> Báo cáo
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $current_page === 'qr_codes.php' ? 'active' : '' ?>" href="<?= $root_prefix ?>qr_codes.php">
                            <i class="bi bi-qr-code-scan me-1"></i> Mã QR
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav ms-auto align-items-center gap-2">
                    <!-- Notification Bell Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative text-white px-2" href="#" id="notiDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Thông báo hệ thống">
                            <i class="bi bi-bell fs-5"></i>
                            <?php if ($unread_count > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light" style="font-size: 0.65rem;">
                                    <?= $unread_count ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-0" aria-labelledby="notiDropdown" style="width: 360px; max-width: 92vw; max-height: 480px; overflow-y: auto;">
                            <!-- Dropdown Header -->
                            <li class="dropdown-header d-flex justify-content-between align-items-center py-2 px-3 bg-light border-bottom">
                                <div class="d-flex align-items-center gap-1">
                                    <i class="bi bi-bell-fill text-primary"></i>
                                    <span class="fw-bold text-dark">Thông báo</span>
                                    <?php if ($unread_count > 0): ?>
                                        <span class="badge bg-danger rounded-pill ms-1"><?= $unread_count ?> mới</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($notifications_list)): ?>
                                    <div class="d-flex align-items-center gap-1">
                                        <?php if ($unread_count > 0): ?>
                                            <form action="<?= $root_prefix ?>notification_actions.php" method="POST" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="mark_all_read">
                                                <button type="submit" class="btn btn-outline-primary btn-sm py-0 px-2 text-nowrap" style="font-size: 0.72rem;" title="Đánh dấu tất cả là đã đọc">
                                                    <i class="bi bi-check2-all"></i> Đã đọc
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form action="<?= $root_prefix ?>notification_actions.php" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn xóa tất cả thông báo?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_all">
                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2 text-nowrap" style="font-size: 0.72rem;" title="Xóa tất cả thông báo">
                                                <i class="bi bi-trash"></i> Xóa hết
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </li>

                            <!-- Danh sách thông báo -->
                            <?php if (empty($notifications_list)): ?>
                                <li class="text-center py-4 text-muted small">
                                    <i class="bi bi-bell-slash fs-3 d-block mb-2 text-secondary"></i>
                                    Không có thông báo nào
                                </li>
                            <?php else: ?>
                                <?php foreach ($notifications_list as $notif): ?>
                                    <?php 
                                        $is_unread = (int)$notif['is_read'] === 0;
                                        $type_icon = 'bi-info-circle-fill text-primary';
                                        if ($notif['type'] === 'BUDGET_ALERT') {
                                            $type_icon = 'bi-exclamation-triangle-fill text-warning';
                                        } elseif ($notif['type'] === 'DEBT_REMINDER') {
                                            $type_icon = 'bi-cash-coin text-danger';
                                        } elseif ($notif['type'] === 'GROUP_INVITE') {
                                            $type_icon = 'bi-people-fill text-success';
                                        }
                                    ?>
                                    <li class="border-bottom">
                                        <div class="d-flex align-items-center px-3 py-2 <?= $is_unread ? 'bg-light border-start border-3 border-primary' : 'bg-white' ?>" style="transition: background-color 0.2s;">
                                            <!-- Nhấp vào nội dung để đọc và chuyển hướng đến trang đích -->
                                            <a href="<?= $root_prefix ?>notification_actions.php?action=read&id=<?= $notif['notification_id'] ?>" class="text-decoration-none text-dark flex-grow-1 me-2" title="Nhấp để xem chi tiết thông báo">
                                                <div class="d-flex align-items-start gap-2">
                                                    <div class="mt-1 flex-shrink-0">
                                                        <i class="bi <?= $type_icon ?> fs-5"></i>
                                                    </div>
                                                    <div class="flex-grow-1" style="min-width: 0;">
                                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                                            <span class="<?= $is_unread ? 'fw-bold text-dark' : 'fw-semibold text-secondary' ?> text-truncate" style="max-width: 210px; font-size: 0.88rem;">
                                                                <?= htmlspecialchars($notif['title']) ?>
                                                            </span>
                                                            <?php if ($is_unread): ?>
                                                                <!-- Dấu chưa đọc: chấm tròn màu xanh -->
                                                                <span class="badge bg-primary rounded-circle p-1 ms-1" style="width: 8px; height: 8px;" title="Chưa đọc"></span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="small <?= $is_unread ? 'text-dark' : 'text-muted' ?>" style="font-size: 0.78rem; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                                            <?= htmlspecialchars($notif['message']) ?>
                                                        </div>
                                                        <div class="text-muted mt-1 d-flex align-items-center gap-2" style="font-size: 0.7rem;">
                                                            <span><i class="bi bi-clock"></i> <?= date('H:i d/m/Y', strtotime($notif['created_at'])) ?></span>
                                                            <?php if (!empty($notif['target_url'])): ?>
                                                                <span class="text-primary"><i class="bi bi-box-arrow-up-right"></i> Xem</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </a>
                                            <!-- Nút Xóa thông báo (POST + CSRF) -->
                                            <div class="flex-shrink-0 ms-1">
                                                <form action="<?= $root_prefix ?>notification_actions.php" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn xóa thông báo này?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= $notif['notification_id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-link text-muted p-1" title="Xóa thông báo này">
                                                        <i class="bi bi-trash3 text-secondary"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </li>

                    <!-- User Profile Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 text-white" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php if ($has_custom_avatar): ?>
                                <img src="<?= $avatar_url ?>" alt="Avatar" class="rounded-circle border border-2 border-white object-fit-cover shadow-sm" style="width: 34px; height: 34px;">
                            <?php else: ?>
                                <span class="avatar-circle">
                                    <?= strtoupper(substr($user_info['username'] ?? 'U', 0, 1)) ?>
                                </span>
                            <?php endif; ?>
                            <span class="d-none d-md-inline fw-semibold"><?= htmlspecialchars($user_info['username'] ?? 'Người dùng') ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="userDropdown">
                            <li class="px-3 py-2 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($has_custom_avatar): ?>
                                        <img src="<?= $avatar_url ?>" alt="Avatar" class="rounded-circle border border-2 border-primary object-fit-cover shadow-sm" style="width: 42px; height: 42px;">
                                    <?php else: ?>
                                        <div class="d-inline-flex align-items-center justify-content-center bg-primary text-white rounded-circle fw-bold shadow-sm" style="width: 42px; height: 42px; font-size: 1.1rem;">
                                            <?= strtoupper(substr($user_info['username'] ?? 'U', 0, 1)) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div style="min-width: 0;">
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 170px;"><?= htmlspecialchars($user_info['username'] ?? '') ?></div>
                                        <div class="small text-muted text-truncate" style="max-width: 170px;"><?= htmlspecialchars($user_info['user_email'] ?? '') ?></div>
                                        <span class="badge bg-success mt-1" style="font-size: 0.7rem;">Đang hoạt động</span>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?= $root_prefix ?>users/profile.php">
                                    <i class="bi bi-person-circle me-2 text-primary"></i> Hồ sơ cá nhân
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?= $root_prefix ?>qr_codes.php">
                                    <i class="bi bi-qr-code-scan me-2 text-success"></i> Quản lý Mã QR
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?= $root_prefix ?>admin/admin_login.php" target="_blank">
                                    <i class="bi bi-shield-lock me-2 text-danger"></i> Cổng Admin Quản trị
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <a class="dropdown-item py-2 text-danger fw-semibold" href="<?= $root_prefix ?>users/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i> Đăng xuất
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            <?php else: ?>
                <ul class="navbar-nav ms-auto align-items-center gap-2">
                    <li class="nav-item">
                        <a class="nav-link text-white" href="<?= $root_prefix ?>admin/admin_login.php">
                            <i class="bi bi-shield-lock me-1"></i> Quản trị (Admin)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm px-3" href="<?= $root_prefix ?>users/login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-warning btn-sm px-3 text-dark fw-semibold" href="<?= $root_prefix ?>users/registration.php">
                            <i class="bi bi-person-plus me-1"></i> Đăng ký
                        </a>
                    </li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</nav>
