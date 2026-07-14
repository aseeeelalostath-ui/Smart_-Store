<?php
// cart.php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// تأكيد وجود توكن CSRF لحماية الجلسة والعمليات
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// تهيئة السلة إذا لم تكن موجودة مسبقاً
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$error_message = '';
$success_message = '';

// معالجة العمليات (تحديث الكمية، حذف منتج)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = 'خطأ أمني: توكن التحقق غير صالح.';
    } else {
        $action = isset($_POST['action']) ? sanitize($_POST['action']) : '';
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;

        if ($action === 'update' && $product_id > 0) {
            $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
            if ($quantity < 1) {
                unset($_SESSION['cart'][$product_id]);
            } else {
                $_SESSION['cart'][$product_id] = $quantity;
            }
            $success_message = 'تم تحديث الكمية بنجاح.';
        } 
        
        elseif ($action === 'remove' && $product_id > 0) {
            unset($_SESSION['cart'][$product_id]);
            $success_message = 'تم إزالة المنتج من السلة.';
        }
    }
}

// جلب تفاصيل المنتجات الموجودة في السلة من قاعدة البيانات
$cart_products = [];
$total_price = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $in_clause = implode(',', array_fill(0, count($ids), '?'));
    
    try {
        $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id IN ($in_clause)");
        $stmt->execute($ids);
        $products_fetched = $stmt->fetchAll();

        foreach ($products_fetched as $prod) {
            $qty = $_SESSION['cart'][$prod['id']];
            $subtotal = $prod['price'] * $qty;
            $total_price += $subtotal;
            
            $prod['quantity'] = $qty;
            $prod['subtotal'] = $subtotal;
            $cart_products[] = $prod;
        }
    } catch (PDOException $e) {
        $error_message = 'حدث خطأ أثناء جلب بيانات السلة.';
    }
}
?>

<style>
    /* تنسيقات مخصصة لصفحة السلة وإتمام الطلب المدمجة */
    .cart-wrapper {
        direction: rtl;
    }
    .main-title {
        font-size: 1.6rem;
        font-weight: 700;
        color: #222;
    }
    .table-responsive {
        border-radius: 8px;
        overflow: hidden;
    }
    .table thead {
        background-color: #f8f9fa;
        color: #555;
        font-weight: 600;
    }
    .cart-img-box {
        width: 65px;
        height: 80px;
        overflow: hidden;
        border: 1px solid #eaeaea;
        background: #f9f9f9;
        flex-shrink: 0;
    }
    .cart-img-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .qty-input {
        width: 75px;
        text-align: center;
        border-radius: 4px;
    }
    .card-summary {
        border: 1px solid #eee;
        border-radius: 8px;
        background-color: #fff;
    }
    .checkout-header {
        background-color: #212529;
        color: #fff;
        font-weight: 600;
        padding: 12px 15px;
        border-radius: 6px 6px 0 0;
    }
    .btn-submit-order {
        background-color: #198754;
        color: white;
        font-weight: 600;
        border: none;
        transition: background-color 0.2s;
    }
    .btn-submit-order:hover {
        background-color: #146c43;
        color: white;
    }
</style>

<div class="container mt-4 mb-5 cart-wrapper">
    
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger rounded-0 small border-0 shadow-sm mb-4"><i class="fa-solid fa-circle-xmark me-2"></i> <?php echo $error_message; ?></div>
    <?php endif; ?>
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success rounded-0 small border-0 shadow-sm mb-4"><i class="fa-solid fa-circle-check me-2"></i> <?php echo $success_message; ?></div>
    <?php endif; ?>

    <h2 class="main-title mb-4"><i class="fa-solid fa-cart-shopping me-2 text-primary"></i> سلة المشريات الخاصة بك</h2>

    <?php if (empty($cart_products)): ?>
        <div class="text-center py-5 border bg-white shadow-sm rounded">
            <i class="fa-solid fa-basket-shopping text-muted opacity-25 mb-3" style="font-size: 4.5rem;"></i>
            <h4 class="fw-bold text-dark mb-2">سلة المشتريات الخاصة بك فارغة حالياً!</h4>
            <p class="text-muted small mb-4">تصفح أقسام المتجر وأضف بعض المنتجات الرائعة لتبدأ رحلة التسوق معنا.</p>
            <a href="index.php" class="btn btn-primary px-4 py-2">تصفح المتجر الآن</a>
        </div>
    <?php else: ?>
        
        <div class="row g-4">
            
            <div class="col-lg-8">
                <div class="table-responsive bg-white border shadow-sm">
                    <table class="table align-middle text-center m-0">
                        <thead>
                            <tr>
                                <th style="width: 45%; text-align: right;" class="ps-3">المنتج</th>
                                <th>السعر</th>
                                <th style="width: 18%;">الكمية</th>
                                <th>الإجمالي الفرعي</th>
                                <th>حذف</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_products as $item): ?>
                                <tr>
                                    <td style="text-align: right;" class="ps-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="cart-img-box shadow-sm">
                                                <?php 
                                                $img_path = "assets/uploads/" . $item['image'];
                                                if (empty($item['image']) || !file_exists(__DIR__ . '/' . $img_path)) {
                                                    $img_path = "assets/uploads/default.png";
                                                }
                                                ?>
                                                <img src="<?php echo $img_path; ?>" alt="<?php echo sanitize($item['name']); ?>" onerror="this.src='assets/uploads/default.png'">
                                            </div>
                                            <div>
                                                <span class="fw-bold text-dark d-block mb-1" style="font-size: 0.92rem;"><?php echo sanitize($item['name']); ?></span>
                                                <span class="badge bg-secondary btn-sm" style="font-size: 0.7rem;"><?php echo sanitize($item['category_name'] ?? 'عام'); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <td class="text-secondary fw-semibold">$ <?php echo number_format($item['price'], 2); ?></td>
                                    
                                    <td>
                                        <form action="cart.php" method="POST" class="d-flex justify-content-center align-items-center gap-1 m-0">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="10" class="form-control form-control-sm qty-input" onchange="this.form.submit()">
                                        </form>
                                    </td>
                                    
                                    <td class="text-dark fw-bold">$ <?php echo number_format($item['subtotal'], 2); ?></td>
                                    
                                    <td>
                                        <form action="cart.php" method="POST" class="m-0">
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <button type="submit" class="btn btn-link text-danger p-0 border-0" title="إزالة" style="font-size: 1.1rem;"><i class="fa-regular fa-trash-can"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-3 text-end">
                    <a href="index.php" class="btn btn-outline-dark btn-sm rounded-1 fw-semibold"><i class="fa-solid fa-arrow-right me-1"></i> العودة لمواصلة التسوق</a>
                </div>
            </div>

            <div class="col-lg-4">
                
                <div class="card-summary shadow-sm p-4 mb-4">
                    <h5 class="fw-bold text-dark border-bottom pb-2 mb-3">ملخص الحساب المالي</h5>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">المجموع الإجمالي:</span>
                        <span class="fw-bold text-success fs-4">$ <?php echo number_format($total_price, 2); ?></span>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="checkout-header">
                        <i class="fa-solid fa-truck-fast me-2"></i> بيانات الشحن والدفع عند الاستلام
                    </div>
                    <div class="card-body border border-top-0 p-4 bg-white" style="border-radius: 0 0 6px 6px;">
                        
                        <form action="checkout_process.php" method="POST" class="m-0">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="total_amount" value="<?php echo $total_price; ?>">

                            <div class="mb-3">
                                <label class="form-label small fw-bold text-secondary">رقم الهاتف للتواصل <span class="text-danger">*</span></label>
                                <input type="text" name="phone" class="form-control" placeholder="مثال: 059XXXXXXXX" required style="direction: ltr; text-align: right;">
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-bold text-secondary">عنوان التوصيل بالتفصيل <span class="text-danger">*</span></label>
                                <textarea name="address" class="form-control" rows="3" placeholder="اكتب المدينة، الحي، الشارع، ومعالم مميزة بالقرب من المنزل" required></textarea>
                            </div>

                            <button type="submit" class="btn btn-submit-order w-100 py-2.5 text-center shadow-sm rounded-1">
                                <i class="fa-solid fa-circle-check me-1"></i> تأكيد وإتِمام الطلب فوراً
                            </button>
                        </form>

                        <div class="mt-3 text-center text-muted" style="font-size: 0.75rem;">
                            <i class="fa-solid fa-lock me-1"></i> جميع الطلبات يتم مراجعتها وتأكيدها هاتفياً قبل الشحن.
                        </div>
                    </div>
                </div>

            </div>
            
        </div>

    <?php endif; ?>

</div>

<?php 
require_once __DIR__ . '/includes/footer.php'; 
?>