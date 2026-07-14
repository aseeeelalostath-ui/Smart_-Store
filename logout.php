<?php
// logout.php
require_once __DIR__ . '/config/database.php';

// تفريغ كافة المتغيرات المخزنة في الجلسة (Session)
$_SESSION = array();

// تدمير الجلسة نهائياً من السيرفر
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// التوجيه المباشر إلى صفحة تسجيل الدخول
header("Location: login.php");
exit;