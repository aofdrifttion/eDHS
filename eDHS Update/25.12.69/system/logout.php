<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
include './database_config/config.php';

if (isset($_SESSION['user_id']) && function_exists('system_log')) {
    system_log($conn, 'ระบบสมาชิก', 'LOGOUT', 'ผู้ใช้ออกจากระบบ');
}

// ล้างข้อมูล Session และลบ Cookie PHPSESSID เพื่อป้องกัน Windows Session File Lock ตอน Redirect
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"] ?? '/',
        $params["domain"] ?? '',
        (bool)($params["secure"] ?? false),
        (bool)($params["httponly"] ?? true)
    );
}
@session_destroy();
@session_write_close();

// Redirect พร้อมส่งพารามิเตอร์ logout=success
header("Location: login.php?logout=success");
exit();
