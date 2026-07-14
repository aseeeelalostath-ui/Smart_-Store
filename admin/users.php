<?php
// admin/users.php
require_once __DIR__ . '/../includes/auth_middleware.php';

// تطبيق حماية الـ Admin الصارمة
check_admin();

$errors = [];
$success = '';
$csrf_token = generate_csrf_token();
$current_admin_id = intval($_SESSION['user_id']);

// 1. معالجة العمليات (تعديل الصلاحيات / الحذف) عند إرسال النموذج (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'خطأ في التحقق من أمن النموذج (CSRF Token Invalid).';
    } else {
        
        // عملية تحديث رتبة/دور المستخدم
        if (isset($_POST['action']) && $_POST['action'] === 'update_role') {
            $user_id = intval($_POST['user_id']);
            $new_role = sanitize($_POST['role']);
            
            if ($user_id === $current_admin_id) {
                $errors[] = 'لا يمكنك تعديل صلاحيات حسابك الحالي بنفسك لحماية النظام.';
            } elseif (!in_array($new_role, ['user', 'admin'])) {
                $errors[] = 'الصلاحية المحددة غير مدعومة بالنظام.';
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                    $stmt->execute([$new_role, $user_id]);
                    $success = 'تم تحديث صلاحيات المستخدم بنجاح!';
                } catch (PDOException $e) {
                    $errors[] = 'حدث خطأ أثناء تحديث الصلاحيات في قاعدة البيانات.';
                }
            }
        }
        
        // عملية حذف الحساب
        if (isset($_POST['action']) && $_POST['action'] === 'delete_user') {
            $user_id = intval($_POST['user_id']);
            
            if ($user_id === $current_admin_id) {
                $errors[] = 'خطأ أمني حرج: لا يمكنك حذف حساب المسؤول الفعّال حالياً!';
            } else {
                try {
                    // بدء معاملة لحذف المستخدم أو تحييد بياناته التابعة بسلاسة
                    $pdo->beginTransaction();
                    
                    $delete_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $delete_stmt->execute([$user_id]);
                    
                    $pdo->commit();
                    $success = 'تم إزالة الحساب والمستخدم من النظام بنجاح.';
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $errors[] = 'لا يمكن حذف المستخدم لوجود سجل مبيعات أو طلبات مرتبطة ببياناته حالياً.';
                }
            }
        }
    }
}

// 2. جلب قائمة المستخدمين لعرضها بالجدول
try {
    $stmt_users = $pdo->query("SELECT id, name, email, role, created_at FROM users ORDER BY id DESC");
    $users = $stmt_users->fetchAll();
} catch (PDOException $e) {
    die("خطأ في جلب بيانات المستخدمين: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - SmartStore</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background-color: #212529; color: #fff; }
        .sidebar .nav-link { color: #c1c7d0; p-3; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: #495057; color: #fff; border-radius: 5px; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- القائمة الجانبية (Sidebar) -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse p-3">
            <div class="text-center mb-4">
                <h4 class="text-info fw-bold"><i class="fa-solid fa-gauge-high me-2"></i>إدارة المتجر</h4>
                <small class="text-muted">مرحبًا، <?php echo sanitize($_SESSION['user_name']); ?></small>
            </div>
            <hr>
            < <ul class="nav flex-column gap-2">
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

        <!-- المحتوى الرئيسي -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2 fw-bold text-dark">التحكم في أعضاء وحسابات المتجر</h1>
            </div>

            <!-- الرسائل والإشعارات -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger shadow-sm"><ul class="mb-0"><?php foreach ($errors as $error) echo "<li>$error</li>"; ?></ul></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success shadow-sm text-center fw-bold"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- جدول العرض للتحكم الشامل -->
            <div class="card shadow border-0 rounded-3">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-users-gear text-primary me-2"></i> قائمة الحسابات المسجلة بالنظام (<?php echo count($users); ?>)</h5>
                </div>
                <div class="table-responsive p-3">
                    <table class="table table-hover align-middle text-center mb-0">
                        <thead class="table-light">
                            <tr>
                                <th># ID</th>
                                <th>اسم المستخدم</th>
                                <th>البريد الإلكتروني</th>
                                <th>الدور الحالي</th>
                                <th>تاريخ التسجيل</th>
                                <th>تعديل الرتبة السريع</th>
                                <th>حذف الحساب</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td class="text-secondary fw-bold">#<?php echo $user['id']; ?></td>
                                    <td class="fw-bold text-dark"><?php echo sanitize($user['name']); ?></td>
                                    <td><?php echo sanitize($user['email']); ?></td>
                                    <td>
                                        <span class="badge <?php echo ($user['role'] === 'admin') ? 'bg-danger' : 'bg-primary'; ?> px-3 py-2">
                                            <?php echo ($user['role'] === 'admin') ? 'مسؤول (Admin)' : 'عميل (User)'; ?>
                                        </span>
                                    </td>
                                    <td class="small"><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <!-- نموذج تغيير الدور السريع -->
                                        <form action="users.php" method="POST" class="d-inline-block">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="action" value="update_role">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            
                                            <div class="input-group input-group-sm" style="max-width: 200px; margin: 0 auto;">
                                                <select class="form-select text-center" name="role" <?php echo ($user['id'] === $current_admin_id) ? 'disabled' : ''; ?>>
                                                    <option value="user" <?php echo ($user['role'] === 'user') ? 'selected' : ''; ?>>عميل</option>
                                                    <option value="admin" <?php echo ($user['role'] === 'admin') ? 'selected' : ''; ?>>مسؤول</option>
                                                </select>
                                                <button class="btn btn-outline-dark fw-bold" type="submit" <?php echo ($user['id'] === $current_admin_id) ? 'disabled' : ''; ?>>حفظ</button>
                                            </div>
                                        </form>
                                    </td>
                                    <td>
                                        <!-- نموذج الحذف الآمن للمسؤولين فقط -->
                                        <form action="users.php" method="POST" onsubmit="return confirm('هل أنت متأكد تماماً من رغبتك في حذف هذا الحساب نهائياً؟ لا يمكن التراجع عن هذا الإجراء.');">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" <?php echo ($user['id'] === $current_admin_id) ? 'disabled title="لا يمكنك حذف نفسك"' : ''; ?>>
                                                <i class="fa-solid fa-user-xmark"></i> حذف نهائي
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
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