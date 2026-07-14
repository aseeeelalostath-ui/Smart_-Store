<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('sanitize')) {
    function sanitize($data) {
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
}

// جلب أقسام المتجر حياً من قاعدة البيانات لعرضها في شريط التصفح (مثل شي إن)
require_once __DIR__ . '/../config/database.php';
$nav_categories = [];
try {
    $nav_categories = $pdo->query("SELECT * FROM categories LIMIT 6")->fetchAll();
} catch (PDOException $e) {
    // تجاوز الخطأ في حال لم تُبنى قاعدة البيانات بالكامل بعد
}

$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartStore | الأناقة والتكنولوجيا</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #ffffff;
            color: #222222;
        }
        /* شريط الإعلان العلوي الصغير المشابه لـ SHEIN */
        .top-promo-bar {
            background-color: #000000;
            color: #ffffff;
            font-size: 0.8rem;
            letter-spacing: 1px;
            font-weight: 500;
        }
        /* التنسيق الرئيسي لشريط التصفح السفلي والأوسط */
        .shein-navbar {
            background-color: #ffffff !important;
            border-bottom: 1px solid #e5e5e5;
        }
        .search-input {
            border-radius: 0px;
            border: 1px solid #222;
            background-color: #f7f7f7;
            font-size: 0.9rem;
        }
        .search-input:focus {
            background-color: #fff;
            box-shadow: none;
            border-color: #000;
        }
        .search-btn {
            border-radius: 0px;
            background-color: #222;
            color: #fff;
            border: 1px solid #222;
        }
        .search-btn:hover {
            background-color: #000;
            color: #fff;
        }
        /* شريط الأقسام الممتد (البيع والتصفح) */
        .categories-sub-nav {
            border-bottom: 1px solid #eee;
            background-color: #ffffff;
        }
        .cat-link {
            color: #222;
            font-weight: 600;
            font-size: 0.95rem;
            text-transform: uppercase;
            padding: 10px 15px !important;
            transition: all 0.2s ease;
        }
        .cat-link:hover {
            color: #ff4c3b !important; /* اللون الأحمر الجاذب المشابه للخصومات */
            border-bottom: 2px solid #ff4c3b;
        }
        .nav-icon-link {
            color: #222222;
            font-size: 1.3rem;
            transition: color 0.2s;
        }
        .nav-icon-link:hover {
            color: #ff4c3b;
        }
        .badge-shein {
            background-color: #000000;
            color: #ffffff;
            font-size: 0.65rem;
            top: 2px !important;
        }
        /* تخصيص القائمة المنسدلة لتكون أنيقة وبسيطة */
        .dropdown-menu {
            border-radius: 0px;
            border: 1px solid #e5e5e5;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .dropdown-item:hover {
            background-color: #f7f7f7;
            color: #ff4c3b;
        }
    </style>
</head>
<body>

<div class="top-promo-bar text-center py-2">
    <span class="me-3"><i class="fa-solid fa-truck-fast me-1"></i> شحن مجاني للطلبات الأكثر من 50$!</span>
    <span class="fw-bold text-warning">كود الخصم: SMART20</span>
</div>

<nav class="navbar navbar-expand-lg shein-navbar py-3">
    <div class="container">
        <a class="navbar-brand fw-black fs-2 text-dark tracking-wide font-monospace m-0" href="index.php" style="letter-spacing: 2px; font-weight: 900;">
            SMART<span class="text-secondary fw-light">STORE</span>
        </a>

        <div class="mx-auto d-none d-lg-block" style="width: 45%;">
            <form action="index.php" method="GET" class="input-group">
                <input type="text" name="search" class="form-control search-input px-3" placeholder="ابحثي عن المنتجات، الأقسام، أو الماركات...">
                <button class="btn search-btn px-4" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
        </div>

        <div class="d-flex align-items-center gap-4">
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="dropdown">
                    <a class="nav-icon-link dropdown-toggle text-decoration-none d-flex align-items-center gap-1" href="#" role="button" id="sheinUserMenu" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa-regular fa-user"></i>
                        <span class="fs-6 fw-semibold d-none d-sm-inline text-dark"><?php echo sanitize($_SESSION['user_name']); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm mt-2" aria-labelledby="sheinUserMenu">
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                            <li><a class="dropdown-item py-2 fw-bold text-danger" href="admin/dashboard.php"><i class="fa-solid fa-gauge-high me-2"></i> لوحة التحكم الإدارية</a></li>
                            <li><hr class="dropdown-divider"></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item py-2" href="profile.php"><i class="fa-regular fa-id-card me-2"></i> حسابي الشخصي</a></li>
                        <?php if ($_SESSION['user_role'] !== 'admin'): ?>
                            <li><a class="dropdown-item py-2" href="my_orders.php"><i class="fa-solid fa-box me-2"></i> تتبع طلباتي</a></li>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2 text-dark" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i> تسجيل الخروج</a></li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="login.php" class="nav-icon-link text-decoration-none" title="تسجيل الدخول">
                    <i class="fa-regular fa-user"></i>
                </a>
            <?php endif; ?>

            <a href="#" class="nav-icon-link position-relative text-decoration-none" title="المفضلة">
                <i class="fa-regular fa-heart"></i>
            </a>

            <a href="cart.php" class="nav-icon-link position-relative text-decoration-none" title="سلة التسوق">
                <i class="fa-solid fa-bag-shopping"></i>
                <?php if ($cart_count > 0): ?>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill badge-shein">
                        <?php echo $cart_count; ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>
    </div>
</nav>

<div class="categories-sub-nav py-1 d-none d-md-block">
    <div class="container d-flex justify-content-center">
        <ul class="nav">
            <li class="nav-item"><a class="nav-link cat-link" href="index.php">الرئيسية</a></li>
            
            <?php foreach ($nav_categories as $nav_cat): ?>
                <li class="nav-item">
                    <a class="nav-link cat-link" href="index.php?category=<?php echo $nav_cat['id']; ?>">
                        <?php echo sanitize($nav_cat['name']); ?>
                    </a>
                </li>
            <?php endforeach; ?>
            
            <li class="nav-item"><a class="nav-link cat-link text-danger fw-bold" href="index.php?filter=sale">تنزيلات %</a></li>
        </ul>
    </div>
</div>

<div class="shein-main-content py-4">