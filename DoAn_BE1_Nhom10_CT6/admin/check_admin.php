<?php
// admin/check_admin.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../models/connect.php';
require_once __DIR__ . '/../models/functions.php';

if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
    $_SESSION['admin_flash_error'] = 'Bạn cần đăng nhập bằng tài khoản Quản trị viên để truy cập trang này!';
    header("Location: admin_login.php");
    exit();
}
?>
