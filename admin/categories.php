<?php
// admin/categories.php
require_once __DIR__ . '/../includes/auth_middleware.php';

// تطبيق حماية الـ Admin الصارمة
check_admin();

$errors = [];
$success = '';
$csrf_token = generate_csrf_token();

// متغيرات للتحكم بحالة التعديل (Edit Mode)
$edit_mode = false;
$edit_id = 0;
$edit_name = '';
$edit_description = '';

// 1. معالجة العمليات (إضافة / تعديل / حذف) عند إرسال النموذج (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // التحقق من توكن CSRF لحماية العمليات
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'خطأ في التحقق من أمن النموذج (CSRF Token Invalid).';
    } else {
        
        // عملية الإضافة أو التحديث
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'update')) {
            $name = sanitize($_POST['name']);
            $description = sanitize($_POST['description']);
            
            if (empty($name)) {
                $errors[] = 'اسم القسم مطلوب ولا يمكن تركه فارغاً.';
            }
            
            if (empty($errors)) {
                try {
                    if ($_POST['action'] === 'add') {
                        // التحقق من عدم تكرار اسم القسم
                        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
                        $stmt->execute([$name]);
                        if ($stmt->fetch()) {
                            $errors[] = 'هذا القسم موجود بالفعل.';
                        } else {
                            $insert_stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                            $insert_stmt->execute([$name, $description]);
                            $success = 'تم إضافة القسم بنجاح!';
                        }
                    } elseif ($_POST['action'] === 'update') {
                        $id = intval($_POST['id']);
                        // التحقق من عدم تكرار الاسم لقسم آخر
                        $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
                        $stmt->execute([$name, $id]);
                        if ($stmt->fetch()) {
                            $errors[] = 'هناك قسم آخر يحمل نفس الاسم.';
                        } else {
                            $update_stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
                            $update_stmt->execute([$name, $description, $id]);
                            $success = 'تم تحديث القسم بنجاح!';
                        }
                    }
                } catch (PDOException $e) {
                    $errors[] = 'حدث خطأ أثناء معالجة البيانات بقاعدة البيانات.';
                }
            }
        }
        
        // عملية الحذف
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $id = intval($_POST['id']);
            try {
                $delete_stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $delete_stmt->execute([$id]);
                $success = 'تم حذف القسم بنجاح!';
            } catch (PDOException $e) {
                $errors[] = 'لا يمكن حذف هذا القسم لارتباطه بمنتجات حالية.';
            }
        }
    }
}

// 2. التحقق من وجود طلب تعديل (GET) لجلب بيانات الصف للنموذج
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? LIMIT 1");
    $stmt->execute([$edit_id]);
    $category_to_edit = $stmt->fetch();
    if ($category_to_edit) {
        $edit_mode = true;
        $edit_name = $category_to_edit['name'];
        $edit_description = $category_to_edit['description'];
    }
}

// 3. جلب جميع الأقسام الحالية لعرضها في الجدول
try {
    $stmt_all = $pdo->query("SELECT * FROM categories ORDER BY id DESC");
    $categories = $stmt_all->fetchAll();
} catch (PDOException $e) {
    die("خطأ في جلب الأقسام: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأقسام - SmartStore</title>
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
                <h1 class="h2 fw-bold text-dark">إدارة أقسام المنتجات</h1>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger shadow-sm">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success shadow-sm text-center fw-bold"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card shadow border-0 rounded-3">
                        <div class="card-header bg-dark text-white fw-bold py-3">
                            <i class="fa-solid <?php echo $edit_mode ? 'fa-pen-to-square text-warning' : 'fa-plus text-success'; ?> me-2"></i>
                            <?php echo $edit_mode ? 'تعديل بيانات القسم الحالية' : 'إضافة قسم منتجات جديد'; ?>
                        </div>
                        <div class="card-body p-4">
                            <form action="categories.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="action" value="<?php echo $edit_mode ? 'update' : 'add'; ?>">
                                <?php if($edit_mode): ?>
                                    <input type="hidden" name="id" value="<?php echo $edit_id; ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label for="name" class="form-label fw-semibold">اسم القسم <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" value="<?php echo sanitize($edit_name); ?>" placeholder="مثال: إلكترونيات، ملابس..." required>
                                </div>

                                <div class="mb-4">
                                    <label for="description" class="form-label fw-semibold">الوصف والشرح</label>
                                    <textarea class="form-control" id="description" name="description" rows="4" placeholder="اكتب وصفاً مختصراً عن محتويات هذا القسم"><?php echo sanitize($edit_description); ?></textarea>
                                </div>

                                <button type="submit" class="btn <?php echo $edit_mode ? 'btn-warning text-dark' : 'btn-success'; ?> w-100 fw-bold py-2">
                                    <?php echo $edit_mode ? '<i class="fa-solid fa-save me-1"></i> حفظ التحديثات' : '<i class="fa-solid fa-plus me-1"></i> إدراج القسم'; ?>
                                </button>
                                
                                <?php if($edit_mode): ?>
                                    <a href="categories.php" class="btn btn-outline-secondary w-100 mt-2 btn-sm">إلغاء التعديل</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card shadow border-0 rounded-3">
                        <div class="card-header bg-white py-3 border-0">
                            <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-list text-primary me-2"></i>الأقسام المتوفرة بالمتجر (<?php echo count($categories); ?>)</h5>
                        </div>
                        <div class="table-responsive p-3">
                            <table class="table table-hover align-middle text-center mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th># ID</th>
                                        <th>اسم القسم</th>
                                        <th>الوصف</th>
                                        <th>تاريخ الإنشاء</th>
                                        <th>الإجراءات العملياتية</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($categories)): ?>
                                        <tr>
                                            <td colspan="5" class="text-muted py-4">لا توجد أقسام مضافة بعد، استخدم النموذج لإنشاء أول قسم.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach($categories as $category): ?>
                                            <tr>
                                                <td class="fw-bold text-secondary">#<?php echo $category['id']; ?></td>
                                                <td class="fw-bold text-dark"><?php echo sanitize($category['name']); ?></td>
                                                <td class="text-muted text-wrap" style="max-width: 200px;">
                                                    <?php echo !empty($category['description']) ? sanitize($category['description']) : '<span class="text-black-50 small">لا يوجد وصف</span>'; ?>
                                                </td>
                                                <td class="small"><?php echo date('Y-m-d', strtotime($category['created_at'])); ?></td>
                                                <td>
                                                    <div class="d-flex justify-content-center gap-2">
                                                        <a href="categories.php?edit=<?php echo $category['id']; ?>" class="btn btn-sm btn-outline-warning text-dark" title="تعديل">
                                                            <i class="fa-solid fa-pen"></i>
                                                        </a>
                                                        <form action="categories.php" method="POST" onsubmit="return confirm('هل أنت متأكد تماماً من حذف هذا القسم؟ قد يؤثر هذا على المنتجات التابعة له.');">
                                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?php echo $category['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="حذف">
                                                                <i class="fa-solid fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>