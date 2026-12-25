<?php
// admin/admin_logout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_email']);
unset($_SESSION['admin_role']);

$_SESSION['admin_flash_error'] = 'Bạn đã đăng xuất khỏi cổng Quản trị an toàn!';
header("Location: admin_login.php");
exit();
?>
