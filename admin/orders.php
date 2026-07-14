<?php
// admin/orders.php
require_once __DIR__ . '/../includes/auth_middleware.php';

// تطبيق حماية الـ Admin الصارمة
check_admin();

$errors = [];
$success = '';
$csrf_token = generate_csrf_token();

// 1. معالجة تحديث حالة الطلب
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'خطأ في التحقق من أمن النموذج (CSRF Token Invalid).';
    } else {
        $order_id = intval($_POST['order_id']);
        $new_status = sanitize($_POST['status']);
        
        $allowed_statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        
        if (!in_array($new_status, $allowed_statuses)) {
            $errors[] = 'حالة الطلب المحددة غير صحيحة.';
        } else {
            try {
                // جلب الحالة الحالية للطلب قبل التحديث
                $stmt_curr = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
                $stmt_curr->execute([$order_id]);
                $current_order = $stmt_curr->fetch();
                
                if ($current_order) {
                    $old_status = $current_order['status'];
                    
                    // بدء المعاملة المالية (Transaction) لضمان سلامة العمليتين معاً
                    $pdo->beginTransaction();
                    
                    // تحديث حالة الطلب
                    $stmt_update = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                    $stmt_update->execute([$new_status, $order_id]);
                    
                    // ميزة ذكية: إذا تحول الطلب إلى "ملغي" (cancelled) وكان في حالة غير ملغية سابقاً، نعيد المنتجات للمخزن
                    if ($new_status === 'cancelled' && $old_status !== 'cancelled') {
                        $stmt_items = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                        $stmt_items->execute([$order_id]);
                        $items = $stmt_items->fetchAll();
                        
                        foreach ($items as $item) {
                            if ($item['product_id']) {
                                $stmt_restock = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                                $stmt_restock->execute([$item['quantity'], $item['product_id']]);
                            }
                        }
                    }
                    
                    // إذا ألغي الإلغاء وتمت إعادته لحالة نشطة (نادر الحدوث لكن يجب معالجته هيكلياً)
                    if ($old_status === 'cancelled' && $new_status !== 'cancelled') {
                        $stmt_items = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
                        $stmt_items->execute([$order_id]);
                        $items = $stmt_items->fetchAll();
                        
                        foreach ($items as $item) {
                            if ($item['product_id']) {
                                $stmt_destock = $pdo->prepare("UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?");
                                $stmt_destock->execute([$item['quantity'], $item['product_id']]);
                            }
                        }
                    }
                    
                    $pdo->commit();
                    $success = "تم تحديث حالة الطلب #{$order_id} بنجاح!";
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = 'حدث خطأ أثناء تحديث حالة الطلب في قاعدة البيانات.';
            }
        }
    }
}

// 2. حالة عرض تفاصيل طلب معين (View Mode)
$view_mode = false;
$order_details = null;
$order_items = [];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'view' && isset($_GET['id'])) {
    $order_id = intval($_GET['id']);
    
    try {
        // جلب بيانات الفاتورة الأساسية للطلب
        $stmt_order = $pdo->prepare("
            SELECT o.*, u.name as customer_name, u.email as customer_email 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            WHERE o.id = ? LIMIT 1
        ");
        $stmt_order->execute([$order_id]);
        $order_details = $stmt_order->fetch();
        
        if ($order_details) {
            $view_mode = true;
            // جلب العناصر والمنتجات المدرجة داخل هذا الطلب
            $stmt_items = $pdo->prepare("
                SELECT oi.*, p.name as product_name, p.image as product_image 
                FROM order_items oi 
                LEFT JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?
            ");
            $stmt_items->execute([$order_id]);
            $order_items = $stmt_items->fetchAll();
        } else {
            $errors[] = 'الطلب المطلوب غير موجود.';
        }
    } catch (PDOException $e) {
        $errors[] = 'حدث خطأ أثناء جلب تفاصيل الطلب.';
    }
}

// 3. جلب جميع طلبات المتجر لعرضها في الجدول العام (إذا لم نكن في وضع العرض المفصل)
$orders = [];
if (!$view_mode) {
    try {
        $stmt_all = $pdo->query("
            SELECT o.*, u.name as customer_name 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            ORDER BY o.id DESC
        ");
        $orders = $stmt_all->fetchAll();
    } catch (PDOException $e) {
        die("خطأ في جلب الطلبات: " . $e->getMessage());
    }
}

// مصفوفات الترجمة والتصميم للألوان والحالات
$status_badges = [
    'pending'    => 'bg-warning text-dark',
    'processing' => 'bg-info text-white',
    'shipped'    => 'bg-primary text-white',
    'delivered'  => 'bg-success text-white',
    'cancelled'  => 'bg-danger text-white'
];
$status_labels = [
    'pending'    => 'قيد الانتظار',
    'processing' => 'قيد المعالجة',
    'shipped'    => 'تم الشحن',
    'delivered'  => 'تم التسليم',
    'cancelled'  => 'ملغي'
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الطلبات - SmartStore</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background-color: #212529; color: #fff; }
        .sidebar .nav-link { color: #c1c7d0; p-3; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: #495057; color: #fff; border-radius: 5px; }
        .invoice-box { background: #fff; border: 1px solid #ddd; padding: 25px; border-radius: 8px; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse p-3">
            <div class="text-center mb-4">
                <h4 class="text-info fw-bold"><i class="fa-solid fa-gauge-high me-2"></i>إدارة المتجر</h4>
                <small class="text-muted">مرحبًا، <?php echo sanitize($_SESSION['user_name']); ?></small>
            </div>
            <hr>
             <ul class="nav flex-column gap-2">
                <li class="nav-item"><a class="nav-link active p-3" href="dashboard.php"><i class="fa-solid fa-chart-line me-2"></i> الإحصائيات</a></li>
                <li class="nav-item"><a class="nav-link p-3" href="products.php"><i class="fa-solid fa-box me-2"></i> إدارة المنتجات</a></li>
                <li class="nav-item"><a class="nav-link p-3" href="categories.php"><i class="fa-solid fa-layer-group me-2"></i> إدارة الأقسام</a></li>
                <li class="nav-item"><a class="nav-link p-3" href="orders.php"><i class="fa-solid fa-truck me-2"></i> إدارة الطلبات</a></li>
                <li class="nav-item"><a class="nav-link p-3" href="users.php"><i class="fa-solid fa-users me-2"></i> إدارة المستخدمين</a></li>
            </ul>
            <hr class="mt-5">
             <a href="../index.php" class="btn btn-sm btn-outline-light w-100 mb-2"><i class="fa-solid fa-eye me-2"></i> عرض المتجر</a>
            <a href="../logout.php" class="btn btn-sm btn-danger w-100"><i class="fa-solid fa-right-from-bracket me-2"></i> خروج آمن</a>
        </nav>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger shadow-sm"><ul class="mb-0"><?php foreach ($errors as $error) echo "<li>$error</li>"; ?></ul></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success shadow-sm text-center fw-bold"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if ($view_mode): ?>
                <div class="mb-4">
                    <a href="orders.php" class="btn btn-sm btn-secondary"><i class="fa-solid fa-arrow-right me-1"></i> العودة لقائمة الطلبات</a>
                </div>

                <div class="invoice-box shadow-sm rounded-3">
                    <div class="row border-bottom pb-3 mb-4 align-items-center">
                        <div class="col-md-6">
                            <h3 class="fw-bold text-dark"><i class="fa-solid fa-file-invoice text-primary me-2"></i> تفاصيل الفاتورة #<?php echo $order_details['id']; ?></h3>
                            <span class="text-muted">تاريخ الإنشاء والتسجيل: <?php echo $order_details['created_at']; ?></span>
                        </div>
                        <div class="col-md-6 text-md-end mt-3 mt-md-0">
                            <form action="orders.php?action=view&id=<?php echo $order_details['id']; ?>" method="POST" class="d-inline-block border p-2 rounded bg-light">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?php echo $order_details['id']; ?>">
                                
                                <div class="input-group input-group-sm">
                                    <label class="input-group-text fw-bold bg-dark text-white" for="status_select">تغيير حالة الشحنة</label>
                                    <select class="form-select" id="status_select" name="status">
                                        <?php foreach ($status_labels as $key => $label): ?>
                                            <option value="<?php echo $key; ?>" <?php echo ($order_details['status'] === $key) ? 'selected' : ''; ?>>
                                                <?php echo $label; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-primary fw-bold" type="submit">تحديث</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6 border-end">
                            <h5 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-user me-1"></i> بيانات المشتري والعنوان</h5>
                            <p class="mb-1"><strong>الاسم:</strong> <?php echo sanitize($order_details['customer_name'] ?? 'عميل غير مسجل/محذوف'); ?></p>
                            <p class="mb-1"><strong>البريد الإلكتروني:</strong> <?php echo sanitize($order_details['customer_email'] ?? 'N/A'); ?></p>
                            <p class="mb-1"><strong>رقم هاتف الشحن:</strong> <span class="text-primary"><?php echo sanitize($order_details['phone']); ?></span></p>
                            <p class="mb-0"><strong>عنوان التوصيل المعتمد:</strong> <?php echo sanitize($order_details['shipping_address']); ?></p>
                        </div>
                        <div class="col-md-6 ps-md-4">
                            <h5 class="fw-bold text-secondary mb-3"><i class="fa-solid fa-info-circle me-1"></i> ملخص مالي للحالة</h5>
                            <p class="mb-2"><strong>الحالة الحالية للشحنة:</strong> 
                                <span class="badge <?php echo $status_badges[$order_details['status']]; ?> px-3 py-2 fs-6">
                                    <?php echo $status_labels[$order_details['status']]; ?>
                                </span>
                            </p>
                            <p class="fs-4 mb-0"><strong>المبلغ الإجمالي المستحق:</strong> <span class="text-success fw-bold"><?php echo number_format($order_details['total_price'], 2); ?> $</span></p>
                        </div>
                    </div>

                    <div class="table-responsive mt-4">
                        <table class="table table-bordered table-striped align-middle text-center mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>الصورة</th>
                                    <th>اسم المنتج</th>
                                    <th>سعر القطعة المعتمد عند الشراء</th>
                                    <th>الكمية المطلوبة</th>
                                    <th>الإجمالي الفرعي</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order_items as $item): ?>
                                    <tr>
                                        <td>
                                            <img src="/assets/uploads/<?php echo $item['product_image']; ?>" class="rounded border" style="width:50px; height:50px; object-fit:cover;" onerror="this.src='/assets/uploads/default.png'">
                                        </td>
                                        <td class="fw-bold text-dark text-end"><?php echo sanitize($item['product_name'] ?? 'منتج غير متوفر أو تم حذفه'); ?></td>
                                        <td><?php echo number_format($item['price'], 2); ?> $</td>
                                        <td class="fw-bold"><?php echo $item['quantity']; ?></td>
                                        <td class="text-success fw-bold"><?php echo number_format($item['price'] * $item['quantity'], 2); ?> $</td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="table-light fs-5 fw-bold text-dark">
                                    <td colspan="4" class="text-end">المجموع الكلي النهائي للفاتورة:</td>
                                    <td class="text-success"><?php echo number_format($order_details['total_price'], 2); ?> $</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php else: ?>
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
                    <h1 class="h2 fw-bold text-dark">إدارة ومراقبة طلبات العملاء</h1>
                </div>

                <div class="card shadow border-0 rounded-3">
                    <div class="card-header bg-white py-3 border-0">
                        <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-list-check text-primary me-2"></i> سجل المبيعات والطلبات الواردة (<?php echo count($orders); ?>)</h5>
                    </div>
                    <div class="table-responsive p-3">
                        <table class="table table-hover align-middle mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th>رقم الطلب</th>
                                    <th>اسم العميل</th>
                                    <th>المبلغ الإجمالي</th>
                                    <th>حالة الطلب</th>
                                    <th>تاريخ ووقت الاستلام</th>
                                    <th>إجراءات الإدارة</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($orders)): ?>
                                    <tr>
                                        <td colspan="6" class="text-muted py-4">لم يتم تسجيل أو استقبال أي طلب شراء من العملاء حتى الآن.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td class="fw-bold">#<?php echo $order['id']; ?></td>
                                            <td><?php echo sanitize($order['customer_name'] ?? 'عميل غير مسجل/محذوف'); ?></td>
                                            <td class="text-success fw-bold"><?php echo number_format($order['total_price'], 2); ?> $</td>
                                            <td>
                                                <span class="badge <?php echo $status_badges[$order['status']]; ?> px-2 py-2">
                                                    <?php echo $status_labels[$order['status']]; ?>
                                                </span>
                                            </td>
                                            <td class="small"><?php echo $order['created_at']; ?></td>
                                            <td>
                                                <div class="d-flex justify-content-center gap-2">
                                                    <a href="orders.php?action=view&id=<?php echo $order['id']; ?>" class="btn btn-sm btn-primary">
                                                        <i class="fa-solid fa-eye me-1"></i> عرض الفاتورة والتحكم
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>