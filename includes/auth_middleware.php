<?php
// includes/auth_middleware.php
require_once __DIR__ . '/../config/database.php';

/**
 * جدار حماية لمنع الزوار غير المسجلين
 */
function check_logged_in() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
}

/**
 * جدار حماية صارم مخصص لصفحات الـ Admin فقط
 */
function check_admin() {
    check_logged_in();
    if ($_SESSION['user_role'] !== 'admin') {
        // إذا كان مستخدم عادي يحاول دخول لوحة التحكم، يتم توجيهه للرئيسية فوراً
        header('Location: /index.php');
        exit;
    }
}
?>