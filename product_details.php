<?php
// product_details.php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// توليد توكن CSRF لحماية إضافة المنتج من صفحة التفاصيل
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// جلب معرف المنتج
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

try {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
} catch (PDOException $e) {
    $product = null;
}

// إذا لم يتم العثور على المنتج
if (!$product) {
    echo "<div class='container mt-5 text-center py-5'><h3 class='text-danger fw-bold'>عذراً، المنتج غير موجود أو تم حذفه!</h3><a href='index.php' class='btn btn-dark rounded-0 mt-3'>العودة للرئيسية</a></div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}
?>

<style>
    /* ستايل شي إن لصفحة التفاصيل */
    .breadcrumb-shein {
        font-size: 0.85rem;
    }
    .breadcrumb-shein a {
        color: #666;
        text-decoration: none;
    }
    .breadcrumb-shein a:hover {
        color: #000;
    }
    
    /* حاوية الصورة الاحترافية الطولية */
    .details-img-wrapper {
        background-color: #f8f8f8;
        border: 1px solid #f0f0f0;
        position: relative;
        padding-top: 125%; /* أبعاد شي إن الطولية المثالية */
        overflow: hidden;
    }
    .details-img-wrapper img {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* نصوص وتفاصيل المنتج */
    .details-cat-badge {
        font-size: 0.75rem;
        letter-spacing: 1px;
        color: #888;
    }
    .details-title {
        font-size: 1.6rem;
        font-weight: 700;
        color: #222;
    }
    .details-price {
        font-size: 1.8rem;
        font-weight: 800;
        color: #ff4c3b;
    }
    .details-old-price {
        font-size: 1.1rem;
        color: #999;
        text-decoration: line-through;
    }

    /* أزرار الكمية والإضافة الفلات */
    .quantity-input {
        border: 1px solid #ccc;
        height: 46px;
        text-align: center;
        font-weight: bold;
        border-radius: 0;
    }
    .btn-add-to-bag {
        background-color: #222222;
        color: #ffffff;
        border: 1px solid #222222;
        height: 46px;
        font-weight: 700;
        font-size: 1rem;
        border-radius: 0;
        transition: background-color 0.2s;
    }
    .btn-add-to-bag:hover {
        background-color: #000000;
        color: #ffffff;
    }
    
    .info-row {
        font-size: 0.9rem;
        border-bottom: 1px solid #f0f0f0;
        padding: 10px 0;
    }
</style>

<div class="container mt-4">
    
    <!-- مسار التصفح الأنيق Breadcrumb -->
    <nav class="breadcrumb-shein mb-4">
        <a href="index.php">الرئيسية</a> / 
        <a href="index.php?category=<?php echo $product['category_id']; ?>"><?php echo sanitize($product['category_name'] ?? 'عام'); ?></a> / 
        <span class="text-muted"><?php echo sanitize($product['name']); ?></span>
    </nav>

    <div class="row g-5 mb-5">
        
        <!-- الجزء الأيمن: صورة المنتج (تم تعديل المسار لـ assets/uploads/) -->
        <div class="col-md-6">
            <div class="details-img-wrapper shadow-sm">
                <?php 
                $img_path = "assets/uploads/" . $product['image'];
                if (empty($product['image']) || !file_exists(__DIR__ . '/' . $img_path)) {
                    $img_path = "assets/uploads/default.png";
                }
                ?>
                <img src="<?php echo $img_path; ?>" alt="<?php echo sanitize($product['name']); ?>" onerror="this.src='assets/uploads/default.png'">
            </div>
        </div>

        <!-- الجزء الأيسر: معلومات الشراء والمواصفات بستايل شي إن النظيف -->
        <div class="col-md-6 d-flex flex-column justify-content-between">
            <div>
                <span class="details-cat-badge text-uppercase fw-bold d-block mb-2"><?php echo sanitize($product['category_name'] ?? 'عام'); ?></span>
                <h1 class="details-title mb-3"><?php echo sanitize($product['name']); ?></h1>
                
                <!-- التقييم -->
                <div class="mb-4 text-warning small">
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star-half-stroke"></i>
                    <span class="text-dark fw-bold ms-1" style="font-size: 0.85rem;">4.7 (مراجعات العملاء)</span>
                </div>

                <!-- السعر -->
                <div class="mb-4 d-flex align-items-center gap-3">
                    <span class="details-price"><?php echo number_format($product['price'], 2); ?> $</span>
                    <span class="details-old-price"><?php echo number_format($product['price'] * 1.25, 2); ?> $</span>
                    <span class="badge bg-danger rounded-0 small">-20% وفري أكثر</span>
                </div>

                <hr class="opacity-25">

                <!-- وصف المنتج -->
                <div class="my-4">
                    <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-align-right me-1"></i> وصف المنتج:</h6>
                    <p class="text-secondary lh-lg" style="font-size: 0.95rem;">
                        <?php echo nl2br(sanitize($product['description'])); ?>
                    </p>
                </div>
                
                <!-- تفاصيل سريعة -->
                <div class="mb-4">
                    <div class="info-row d-flex justify-content-between">
                        <span class="text-muted">حالة التوفر:</span>
                        <span class="fw-bold text-success"><i class="fa-solid fa-circle-check me-1"></i> متوفر بالمخزن (جاهز للشحن)</span>
                    </div>
                    <div class="info-row d-flex justify-content-between">
                        <span class="text-muted">سياسة الإرجاع:</span>
                        <span class="text-dark">إرجاع مجاني خلال 15 يوماً</span>
                    </div>
                </div>
            </div>

            <!-- نموذج إضافة للسلة مع حقل توكن الأمان وحقل تحديد الكمية -->
            <form action="cart.php" method="POST" class="mt-3">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                <div class="row g-2 align-items-center">
                    <div class="col-3 col-sm-2 col-md-3">
                        <label class="small text-muted d-block mb-1">الكمية:</label>
                        <input type="number" name="quantity" class="form-control quantity-input" value="1" min="1" max="10">
                    </div>
                    <div class="col-9 col-sm-10 col-md-9 pt-4">
                        <button type="submit" class="btn btn-add-to-bag w-100 py-2 text-center shadow-sm">
                            <i class="fa-solid fa-bag-shopping me-2"></i> إضافة إلى سلة المشتريات
                        </button>
                    </div>
                </div>
            </form>
            
        </div>

    </div>
</div>

<?php 
require_once __DIR__ . '/includes/footer.php'; 
?>