<?php
// index.php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// توليد توكن CSRF إذا لم يكن موجوداً في الجلسة لمنع الأخطاء الأمنية عند الإضافة للسلة
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 1. جلب كافة الأقسام لعرضها في شريط التصنيفات الدائري العصري
try {
    $categories_stmt = $pdo->query("SELECT * FROM categories ORDER BY id ASC");
    $all_categories = $categories_stmt->fetchAll();
} catch (PDOException $e) {
    $all_categories = [];
}

// 2. تصفية وجلب المنتجات بناءً على القسم أو البحث
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$search_query = isset($_GET['search']) ? sanitize($_GET['search']) : '';

$query_str = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];

if ($category_filter > 0) {
    $query_str .= " AND p.category_id = ?";
    $params[] = $category_filter;
}

if (!empty($search_query)) {
    $query_str .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$query_str .= " ORDER BY p.id DESC";

try {
    $products_stmt = $pdo->prepare($query_str);
    $products_stmt->execute($params);
    $products = $products_stmt->fetchAll();
} catch (PDOException $e) {
    $products = [];
}
?>

<style>
    /* هيدر تصفح الأقسام الدائري السريع بستايل عصري */
    .shein-cat-circle {
        text-decoration: none;
        color: #222;
        transition: transform 0.25s ease, color 0.25s ease;
        display: inline-block;
    }
    .shein-cat-circle:hover {
        transform: translateY(-4px);
        color: #000000;
    }
    .circle-icon-box {
        width: 75px;
        height: 75px;
        background-color: #fafafa;
        border: 1px solid #eaeaea;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 8px;
        font-size: 1.6rem;
        color: #222;
        transition: all 0.25s ease;
    }
    .shein-cat-circle:hover .circle-icon-box,
    .circle-icon-box.active-cat {
        background-color: #222222;
        color: #ffffff;
        border-color: #222222;
    }

    /* بنر الواجهة الرئيسي الترويجي - تم اختيار صورة تسوق عامة ومحايدة تناسب الجنسين */
    .shein-hero-banner {
        background: linear-gradient(to left, rgba(255,255,255,0.95) 45%, rgba(255,255,255,0.3) 100%), 
                    url('https://images.unsplash.com/photo-1441986300917-64674bd600d8?q=80&w=1200&auto=format&fit=crop');
        background-size: cover;
        background-position: center;
        border: 1px solid #eee;
        min-height: 380px;
        display: flex;
        align-items: center;
    }
    
    /* ستايل بطاقة المنتج */
    .shein-product-card {
        border: none;
        background-color: #ffffff;
        position: relative;
        transition: transform 0.3s ease;
    }
    .shein-img-wrapper {
        background-color: #f6f6f6;
        position: relative;
        overflow: hidden;
        padding-top: 125%; 
    }
    .shein-img-wrapper img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.4s ease;
    }
    .shein-product-card:hover .shein-img-wrapper img {
        transform: scale(1.04);
    }
    
    /* لافتة الخصم */
    .shein-badge-sale {
        position: absolute;
        top: 10px;
        right: 10px;
        background-color: #ff4c3b;
        color: #fff;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 3px 6px;
        z-index: 2;
    }
    
    /* تفاصيل النصوص والسعر */
    .shein-title {
        font-size: 0.88rem;
        font-weight: 500;
        color: #222;
        line-height: 1.4;
    }
    .price-now {
        color: #ff4c3b;
        font-weight: 700;
        font-size: 1.1rem;
    }
    .price-old {
        color: #999;
        text-decoration: line-through;
        font-size: 0.8rem;
    }

    /* أزرار السلة والتحكم المسطحة Flat */
    .btn-shein-bag {
        background-color: #222222;
        color: #ffffff;
        border-radius: 0;
        font-weight: 600;
        font-size: 0.82rem;
        border: 1px solid #222222;
        transition: background-color 0.2s;
    }
    .btn-shein-bag:hover {
        background-color: #000000;
        color: #ffffff;
    }
    .btn-shein-view {
        border-radius: 0;
        border: 1px solid #ccc;
        color: #444;
        transition: all 0.2s;
    }
    .btn-shein-view:hover {
        border-color: #222;
        background-color: #222;
        color: #fff;
    }
</style>

<div class="container mt-3">

    <!-- 1. البنر الرئيسي المحدث - لغة عامة وصورة تسوق تناسب الشباب والصبايا معاً -->
    <div class="shein-hero-banner p-4 p-md-5 mb-5 shadow-sm">
        <div class="row w-100 m-0">
            <div class="col-md-8 col-lg-6 text-right">
                <span class="badge bg-dark rounded-0 px-3 py-2 text-uppercase fw-bold tracking-wider mb-2" style="font-size: 0.75rem;">التشكيلة الجديدة لعام 2026</span>
                <h2 class="display-5 fw-bold text-dark mb-2" style="font-weight: 900; letter-spacing: -1px; line-height: 1.2;">صيحات عصرية تناسب الجميع</h2>
                <p class="text-dark fw-semibold mb-4 bg-white bg-opacity-75 p-2 d-inline-block rounded-1" style="font-size: 0.95rem;">اكتشفوا أحدث ستايلات الملابس الشبابية، الساعات الذكية والفاخرة، والإكسسوارات الرقمية التي تليق بكم.</p>
                <div>
                    <a href="#products-showcase" class="btn btn-dark px-4 py-2 rounded-0 fw-bold fs-6 shadow">اكتشف المنتجات الآن <i class="fa-solid fa-arrow-left ms-2"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. شريط الأقسام الدائرية -->
    <div class="mb-5 text-center">
        <h4 class="fw-bold text-dark mb-1">تسوق حسب الفئة</h4>
        <div class="row row-cols-2 row-cols-sm-3 row-cols-md-6 justify-content-center g-4 mt-2">
            
            <div class="col">
                <a href="index.php#products-showcase" class="shein-cat-circle">
                    <div class="circle-icon-box shadow-sm <?php echo ($category_filter === 0) ? 'active-cat' : ''; ?>">
                        <i class="fa-solid fa-border-all"></i>
                    </div>
                    <span class="fw-bold small d-block">كل المنتجات</span>
                </a>
            </div>

            <?php foreach ($all_categories as $cat): 
                $name_lower = mb_strtolower($cat['name']);
                $icon = "fa-solid fa-tags";
                
                if (str_contains($name_lower, 'ملابس') || str_contains($name_lower, 'cloth')) $icon = "fa-solid fa-shirt";
                elseif (str_contains($name_lower, 'ساع') || str_contains($name_lower, 'watch')) $icon = "fa-solid fa-clock";
                elseif (str_contains($name_lower, 'جوال') || str_contains($name_lower, 'هواتف') || str_contains($name_lower, 'phone')) $icon = "fa-solid fa-mobile-screen-button";
                elseif (str_contains($name_lower, 'سماع') || str_contains($name_lower, 'headphone')) $icon = "fa-solid fa-headphones";
            ?>
                <div class="col">
                    <a href="index.php?category=<?php echo $cat['id']; ?>#products-showcase" class="shein-cat-circle">
                        <div class="circle-icon-box shadow-sm <?php echo ($category_filter === $cat['id']) ? 'active-cat' : ''; ?>">
                            <i class="<?php echo $icon; ?>"></i>
                        </div>
                        <span class="fw-bold small d-block text-truncate"><?php echo sanitize($cat['name']); ?></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <hr class="text-muted opacity-25 my-5">

    <!-- 3. معرض المنتجات المعروضة -->
    <div id="products-showcase" class="row mb-5">
        
        <div class="col-12 d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold text-dark m-0">
                    <?php 
                        if ($category_filter > 0 && !empty($products)) {
                            echo "المعروض: " . sanitize($products[0]['category_name']);
                        } elseif (!empty($search_query)) {
                            echo "نتائج البحث عن: " . sanitize($search_query);
                        } else {
                            echo "المقترحات لك";
                        }
                    ?>
                </h4>
                <small class="text-muted">تم العثور على (<?php echo count($products); ?>) منتج مميز</small>
            </div>
            <?php if ($category_filter > 0 || !empty($search_query)): ?>
                <a href="index.php" class="btn btn-sm btn-outline-dark rounded-0"><i class="fa-solid fa-xmark me-1"></i> إلغاء الفلتر</a>
            <?php endif; ?>
        </div>

        <?php if (empty($products)): ?>
            <div class="col-12 text-center py-5">
                <i class="fa-solid fa-basket-shopping text-muted mb-3" style="font-size: 3.5rem;"></i>
                <h5 class="text-secondary fw-bold">لم نجد أي منتجات معروضة في هذا القسم حالياً.</h5>
                <a href="index.php" class="btn btn-dark btn-sm rounded-0 mt-2">عرض كل الفئات</a>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4 m-0 w-100">
                <?php foreach ($products as $prod): ?>
                    <div class="col">
                        <div class="card h-100 shein-product-card shadow-sm p-0">
                            <div class="shein-badge-sale">-20%</div>
                            
                            <!-- حاوية الصورة -->
                            <div class="shein-img-wrapper">
                                <?php 
                                $img_path = "assets/uploads/" . $prod['image'];
                                if (empty($prod['image']) || !file_exists(__DIR__ . '/' . $img_path)) {
                                    $img_path = "assets/uploads/default.png";
                                }
                                ?>
                                <img src="<?php echo $img_path; ?>" alt="<?php echo sanitize($prod['name']); ?>" loading="lazy" onerror="this.src='assets/uploads/default.png'">
                            </div>
                            
                            <div class="card-body p-3 d-flex flex-column justify-content-between">
                                <div>
                                    <span class="text-muted small text-uppercase fw-bold mb-1 d-block" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                                        <?php echo sanitize($prod['category_name'] ?? 'عام'); ?>
                                    </span>
                                    <h6 class="shein-title text-truncate mb-2" title="<?php echo sanitize($prod['name']); ?>">
                                        <?php echo sanitize($prod['name']); ?>
                                    </h6>
                                    <p class="text-muted small text-truncate mb-3" style="font-size: 0.78rem; height: 18px;">
                                        <?php echo sanitize($prod['description']); ?>
                                    </p>
                                </div>
                                
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <span class="price-now me-2"><?php echo number_format($prod['price'], 2); ?> $</span>
                                            <span class="price-old"><?php echo number_format($prod['price'] * 1.25, 2); ?> $</span>
                                        </div>
                                        <div class="rating text-warning small" style="font-size: 0.8rem;">
                                            <i class="fa-solid fa-star"></i> <span class="text-dark fw-bold">4.7</span>
                                        </div>
                                    </div>
                                    
                                    <!-- أزرار الإجراءات - تم تحديث الأيقونة لتفاصيل منتج بـ "أيقونة السهم والنافذة المنبثقة للأعلى" لمزيد من الدلالة على التفاصيل والمعاينة -->
                                    <div class="row g-1">
                                        <div class="col-9">
                                            <form action="cart.php" method="POST" class="m-0">
                                                <input type="hidden" name="action" value="add">
                                                <input type="hidden" name="product_id" value="<?php echo $prod['id']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                
                                                <button type="submit" class="btn btn-shein-bag w-100 py-2"><i class="fa-solid fa-bag-shopping me-1"></i> إضافة للسلة</button>
                                            </form>
                                        </div>
                                        <div class="col-3">
                                            <a href="product_details.php?id=<?php echo $prod['id']; ?>" class="btn btn-shein-view w-100 py-2" title="تفاصيل المنتج ومعاينته">
                                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php 
require_once __DIR__ . '/includes/footer.php'; 
?>