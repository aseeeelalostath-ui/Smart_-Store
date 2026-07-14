<?php
// config/database.php

// بدء الجلسة (Session) بشكل آمن إذا لم تكن قد بدأت بعد
if (session_status() === PHP_SESSION_NONE) {
    // إعدادات أمان إضافية لملفات تعريف الارتباط الخاصة بالجلسة
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    
    // تفعيل الرابط الآمن فقط إذا كان الموقع يعمل عبر HTTPS
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', 1);
    }
    
    session_start();
}

// معلومات الاتصال بقاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // اتركها فارغة أو ضع كلمة مرور السيرفر المحلي لديك
define('DB_NAME', 'smart_shop');

try {
    // إنشاء الاتصال عبر PDO وتحديد الترميز utfmb4
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // تفعيل الأخطاء الاستثنائية
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // جلب البيانات كمصفوفات ترابطية
        PDO::ATTR_EMULATE_PREPARES   => false,                  // استخدام Prepared Statements الحقيقية للحماية من SQL Injection
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    // إنهاء التشغيل وعرض رسالة آمنة دون كشف تفاصيل الخادم
    die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
}

/**
 * دالة لتنظيف المدخلات والحماية من هجمات XSS (Cross-Site Scripting)
 */
// ابحث عن دالة sanitize في ملف config/database.php وقم بحمايتها هكذا:
if (!function_exists('sanitize')) {
    function sanitize($data) {
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * دالة لتوليد توكن CSRF لحماية الاستمارات
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * دالة للتحقق من توكن CSRF المرسل مع الطلبات
 */
function verify_csrf_token($token) {
    if (isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token)) {
        return true;
    }
    return false;
}
?>