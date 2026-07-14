<?php
// admin/dashboard.php
require_once __DIR__ . '/../includes/auth_middleware.php';

// تطبيق حماية الـ Admin الصارمة والتحقق من صلاحية الجلسة
check_admin();

// تهيئة متغيرات الإحصائيات
$stats = [
    'products'   => 0,
    'categories' => 0,
    'orders'     => 0,
    'users'      => 0
];

try {
    // جلب عدد المنتجات
    $stats['products'] = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    
    // جلب عدد الأقسام
    $stats['categories'] = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    
    // جلب عدد الطلبات
    $stats['orders'] = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    
    // جلب عدد الأعضاء المسجلين
    $stats['users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

    // جلب آخر 5 طلبات تم تسجيلها في المتجر لمتابعتها سريعاً
    $stmt_latest_orders = $pdo->query("
        SELECT o.*, u.name as customer_name 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.id DESC 
        LIMIT 5
    ");
    $latest_orders = $stmt_latest_orders->fetchAll();

} catch (PDOException $e) {
    die("خطأ في جلب بيانات الإحصائيات: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الإدارة - SmartStore</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background-color: #212529; color: #fff; }
        .sidebar .nav-link { color: #c1c7d0; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: #495057; color: #fff; border-radius: 5px; }
        .stat-card { border: none; border-radius: 10px; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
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
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2 fw-bold text-dark">نظرة عامة على النظام والإحصائيات</h1>
                <span class="badge bg-dark px-3 py-2 fs-6">لوحة المسؤول</span>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card stat-card bg-primary text-white shadow-sm h-100">
                        <div class="card-body d-flex align-items-center justify-content-between p-4">
                            <div>
                                <h6 class="text-white-50 fw-bold text-uppercase mb-2">إجمالي المنتجات</h6>
                                <h2 class="fw-bold mb-0"><?php echo $stats['products']; ?></h2>
                            </div>
                            <i class="fa-solid fa-box display-5 text-white-50"></i>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card stat-card bg-success text-white shadow-sm h-100">
                        <div class="card-body d-flex align-items-center justify-content-between p-4">
                            <div>
                                <h6 class="text-white-50 fw-bold text-uppercase mb-2">الأقسام والفئات</h6>
                                <h2 class="fw-bold mb-0"><?php echo $stats['categories']; ?></h2>
                            </div>
                            <i class="fa-solid fa-layer-group display-5 text-white-50"></i>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card stat-card bg-warning text-dark shadow-sm h-100">
                        <div class="card-body d-flex align-items-center justify-content-between p-4">
                            <div>
                                <h6 class="text-dark-50 fw-bold text-uppercase mb-2">الطلبات المسجلة</h6>
                                <h2 class="fw-bold mb-0"><?php echo $stats['orders']; ?></h2>
                            </div>
                            <i class="fa-solid fa-truck display-5 text-dark-50"></i>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card stat-card bg-danger text-white shadow-sm h-100">
                        <div class="card-body d-flex align-items-center justify-content-between p-4">
                            <div>
                                <h6 class="text-white-50 fw-bold text-uppercase mb-2">أعضاء المتجر</h6>
                                <h2 class="fw-bold mb-0"><?php echo $stats['users']; ?></h2>
                            </div>
                            <i class="fa-solid fa-users display-5 text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> أحدث الطلبات الواردة للمتجر مؤخراً</h5>
                </div>
                <div class="table-responsive p-3">
                    <table class="table table-hover align-middle text-center mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>رقم الطلب</th>
                                <th>العميل</th>
                                <th>الإجمالي مالي</th>
                                <th>الحالة</th>
                                <th>تاريخ الطلب</th>
                                <th>إدارة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($latest_orders)): ?>
                                <tr><td colspan="6" class="text-muted py-4">لا توجد طلبات مسجلة في المتجر حتى الآن.</td></tr>
                            <?php else: ?>
                                <?php foreach ($latest_orders as $order): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">#<?php echo $order['id']; ?></td>
                                        <td><?php echo sanitize($order['customer_name'] ?? 'مستحدم محذوف'); ?></td>
                                        <td class="text-success fw-bold"><?php echo number_format($order['total_price'], 2); ?> $</td>
                                        <td>
                                            <span class="badge <?php echo ($order['status'] === 'completed') ? 'bg-success' : 'bg-warning text-dark'; ?> px-3 py-2">
                                                <?php echo ($order['status'] === 'completed') ? 'تم التوصيل' : 'قيد الانتظار'; ?>
                                            </span>
                                        </td>
                                        <td class="small"><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <a href="orders.php" class="btn btn-sm btn-outline-dark fw-semibold">معاينة وتعديل</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>