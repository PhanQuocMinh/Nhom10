<?php
// models/connect.php - Kết nối CSDL, múi giờ Asia/Ho_Chi_Minh, cấu hình APP_DEMO & CSRF helpers
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (!defined('APP_DEMO')) {
    $env_demo = getenv('APP_DEMO');
    define('APP_DEMO', $env_demo !== false ? filter_var($env_demo, FILTER_VALIDATE_BOOLEAN) : true);
}

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db_name = getenv('DB_NAME') ?: 'personal_finance';

$con = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($con->connect_error) {
    die("Lỗi kết nối CSDL: " . $con->connect_error);
}

$con->set_charset('utf8mb4');
$con->query("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
$con->query("SET CHARACTER SET utf8mb4");
$con->query("SET time_zone = '+07:00'");

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_start();
}

/**
 * Chuẩn hóa chuỗi tiền tệ sang số nguyên int VND (tuyệt đối không dùng float)
 */
function parse_vnd_int($raw): int {
    if (is_int($raw)) return $raw;
    $cleaned = str_replace(['.', ',', ' ', '₫', 'đ', 'VND'], '', trim((string)$raw));
    if ($cleaned === '' || !preg_match('/^-?\d+$/', $cleaned)) {
        return 0;
    }
    return (int)$cleaned;
}

/**
 * Tạo hoặc lấy CSRF token trong phiên làm việc
 */
function csrf_token(): string {
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * Render thẻ input hidden chứa CSRF token cho form POST
 */
function csrf_field(): string {
    return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Kiểm tra CSRF token từ request POST
 */
function verify_csrf_token(?string $token = null): bool {
    if (PHP_SAPI === 'cli') return true;
    $submitted = $token ?? ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['_csrf_token']) || empty($submitted)) {
        return false;
    }
    return hash_equals($_SESSION['_csrf_token'], (string)$submitted);
}

/**
 * Xác định request hiện tại có phải AJAX / API JSON không
 */
function is_ajax_request(): bool {
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return strtolower($requestedWith) === 'xmlhttprequest'
        || stripos($accept, 'application/json') !== false;
}
?>
