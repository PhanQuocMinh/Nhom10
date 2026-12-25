<?php
// users/check_user_status.php
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_start();
}
require_once __DIR__ . '/../models/connect.php';
require_once __DIR__ . '/../models/functions.php';

function reject_unauthenticated_or_blocked(int $http_code, string $message, string $flash_key = 'flash_error'): void {
    if (is_ajax_request()) {
        http_response_code($http_code);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'code' => $http_code, 'error' => $message], JSON_UNESCAPED_UNICODE);
        exit();
    }
    $_SESSION[$flash_key] = $message;
    $redirect_path = (strpos($_SERVER['PHP_SELF'] ?? '', '/users/') !== false) ? 'login.php' : 'users/login.php';
    header("Location: $redirect_path");
    exit();
}

// 1. Kiểm tra session đăng nhập
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    reject_unauthenticated_or_blocked(401, 'Vui lòng đăng nhập để tiếp tục truy cập hệ thống.', 'flash_warning');
}

// 2. Kiểm tra trạng thái tài khoản trong CSDL (đề phòng bị admin khóa khi đang online)
$user_id = (int)$_SESSION['user_id'];
$status_stmt = $con->prepare("SELECT user_id, username, user_email, user_status FROM user_table WHERE user_id = ?");
$status_stmt->bind_param("i", $user_id);
$status_stmt->execute();
$current_user = $status_stmt->get_result()->fetch_assoc();

if (!$current_user) {
    session_unset();
    session_destroy();
    if (PHP_SAPI !== 'cli') session_start();
    reject_unauthenticated_or_blocked(401, 'Tài khoản không tồn tại trên hệ thống.');
}

if ($current_user['user_status'] === 'blocked') {
    session_unset();
    session_destroy();
    if (PHP_SAPI !== 'cli') session_start();
    reject_unauthenticated_or_blocked(403, 'Tài khoản của bạn đã bị Quản trị viên TẠM KHÓA do vi phạm quy định!');
}

// Luôn đồng bộ lại username và email trong session theo CSDL
$_SESSION['username'] = $current_user['username'];
$_SESSION['user_email'] = $current_user['user_email'];
?>
