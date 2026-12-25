<?php
// notification_actions.php - Đọc & Chuyển hướng (GET) + Đánh dấu đọc / Xóa Thông Báo (POST + CSRF)
require_once __DIR__ . '/users/check_user_status.php';

$user_id = (int)$_SESSION['user_id'];
$referer = $_SERVER['HTTP_REFERER'] ?? 'index.php';

// 1. ĐỌC THÔNG BÁO VÀ CHUYỂN HƯỚNG TỚI TRANG ĐÍCH (GET - nhấp vào thông báo)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'read') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $con->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();

        $n_stmt = $con->prepare("SELECT type, target_url FROM notifications WHERE notification_id = ? AND user_id = ?");
        $n_stmt->bind_param("ii", $id, $user_id);
        $n_stmt->execute();
        $noti = $n_stmt->get_result()->fetch_assoc();

        $destination = 'index.php';
        if ($noti) {
            if (!empty($noti['target_url'])) {
                $destination = $noti['target_url'];
            } else {
                switch ($noti['type']) {
                    case 'BUDGET_ALERT':
                        $destination = 'budgets.php';
                        break;
                    case 'DEBT_REMINDER':
                    case 'GROUP_INVITE':
                        $destination = 'groups.php';
                        break;
                    default:
                        $destination = 'index.php';
                        break;
                }
            }
        }
        header("Location: $destination");
        exit();
    }
}

// 2. CÁC THAO TÁC THAY ĐỔI / XÓA DỮ LIỆU BẮT BUỘC DÙNG POST + CSRF TOKEN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $_SESSION['flash_error'] = 'CSRF token không hợp lệ!';
        header("Location: $referer");
        exit();
    }

    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'mark_all_read') {
        $stmt = $con->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $_SESSION['flash_success'] = 'Đã đánh dấu tất cả thông báo là đã đọc!';
    } elseif ($action === 'delete' && $id > 0) {
        $stmt = $con->prepare("DELETE FROM notifications WHERE notification_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        $_SESSION['flash_success'] = 'Đã xóa thông báo thành công!';
    } elseif ($action === 'delete_all') {
        $stmt = $con->prepare("DELETE FROM notifications WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $_SESSION['flash_success'] = 'Đã xóa toàn bộ thông báo!';
    }

    header("Location: $referer");
    exit();
}

header("Location: index.php");
exit();
?>
