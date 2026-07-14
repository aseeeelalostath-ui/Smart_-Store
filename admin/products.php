<?php
// admin/products.php
require_once __DIR__ . '/../includes/auth_middleware.php';

// تطبيق حماية الـ Admin الصارمة
check_admin();

$errors = [];
$success = '';
$csrf_token = generate_csrf_token();

// متغيرات التحكم بحالة التعديل (Edit Mode)
$edit_mode = false;
$edit_id = 0;
$edit_category_id = '';
$edit_name = '';
$edit_description = '';
$edit_price = '';
$edit_stock = '';
$edit_image = 'default.png';

// مسار رفع الصور
$upload_dir = __DIR__ . '/../assets/uploads/';

// 1. معالجة العمليات (إضافة / تعديل / حذف) عند إرسال النموذج (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'خطأ في التحقق من أمن النموذج (CSRF Token Invalid).';
    } else {
        
        // عملية الإضافة أو التحديث
        if (isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'update')) {
            $category_id = intval($_POST['category_id']);
            $name        = sanitize($_POST['name']);
            $description = sanitize($_POST['description']);
            $price       = floatval($_POST['price']);
            $stock       = intval($_POST['stock']);
            
            // التحقق من المدخلات
            if ($category_id <= 0) $errors[] = 'الرجاء اختيار قسم صحيح.';
            if (empty($name)) $errors[] = 'اسم المنتج مطلوب.';
            if (empty($description)) $errors[] = 'وصف المنتج مطلوب.';
            if ($price <= 0) $errors[] = 'يجب أن يكون السعر أكبر من صفر.';
            if ($stock < 0) $errors[] = 'لا يمكن أن يكون المخزون بالسالب.';

          // معالجة رفع الصورة إن وجدت
            $image_name = ($_POST['action'] === 'update') ? $_POST['current_image'] : 'default.png';
            
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $file_tmp    = $_FILES['image']['tmp_name'];
                $file_name   = $_FILES['image']['name'];
                $file_ext    = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
                
                if (in_array($file_ext, $allowed_ext)) {
                    // توليد اسم فريد للصورة لمنع التكرار والتعارض
                    $image_name = time() . '_' . uniqid() . '.' . $file_ext;
                    
                    // ================= [ إضافة الكود هنا ] =================
                    // تحديد المسار والتأكد من إنشاء المجلد تلقائياً إذا كان مفقوداً
                    $upload_dir = __DIR__ . '/../assets/uploads/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    // =======================================================

                    if (!move_uploaded_file($file_tmp, $upload_dir . $image_name)) {
                        $errors[] = 'فشل رفع الصورة إلى السيرفر.';
                    }
                } else {
                    $errors[] = 'امتداد الصورة غير مسموح به (المسموح: jpg, jpeg, png, webp).';
                }
            }

            // تنفيذ الاستعلامات في حال خلو الأخطاء
            if (empty($errors)) {
                try {
                    if ($_POST['action'] === 'add') {
                        $insert_stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)");
                        $insert_stmt->execute([$category_id, $name, $description, $price, $stock, $image_name]);
                        $success = 'تم إضافة المنتج بنجاح!';
                    } elseif ($_POST['action'] === 'update') {
                        $id = intval($_POST['id']);
                        $update_stmt = $pdo->prepare("UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, stock = ?, image = ? WHERE id = ?");
                        $update_stmt->execute([$category_id, $name, $description, $price, $stock, $image_name, $id]);
                        $success = 'تم تحديث المنتج بنجاح!';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'حدث خطأ في قاعدة البيانات أثناء حفظ المنتج.';
                }
            }
        }
        
        // عملية الحذف
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $id = intval($_POST['id']);
            try {
                // جلب اسم الصورة لحذفها من السيرفر أيضاً
                $stmt_img = $pdo->prepare("SELECT image FROM products WHERE id = ?");
                $stmt_img->execute([$id]);
                $prod = $stmt_img->fetch();
                
                $delete_stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
                $delete_stmt->execute([$id]);
                
                if ($prod && $prod['image'] !== 'default.png' && file_exists($upload_dir . $prod['image'])) {
                    unlink($upload_dir . $prod['image']);
                }
                
                $success = 'تم حذف المنتج بنجاح!';
            } catch (PDOException $e) {
                $errors[] = 'فشل حذف المنتج، قد يكون مرتبطاً بطلبات عملاء حالية.';
            }
        }
    }
}

// 2. التحقق من وجود طلب تعديل (GET) لجلب البيانات للنموذج
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
    $stmt->execute([$edit_id]);
    $product_to_edit = $stmt->fetch();
    if ($product_to_edit) {
        $edit_mode        = true;
        $edit_category_id = $product_to_edit['category_id'];
        $edit_name        = $product_to_edit['name'];
        $edit_description = $product_to_edit['description'];
        $edit_price       = $product_to_edit['price'];
        $edit_stock       = $product_to_edit['stock'];
        $edit_image       = $product_to_edit['image'];
    }
}

// 3. جلب الأقسام والمنتجات للعرض
try {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
    $products   = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
} catch (PDOException $e) {
    die("خطأ في جلب البيانات: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المنتجات - SmartStore</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f6f9; }
        .sidebar { min-height: 100vh; background-color: #212529; color: #fff; }
        .sidebar .nav-link { color: #c1c7d0; p-3; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: #495057; color: #fff; border-radius: 5px; }
        .product-img { width: 50px; height: 50px; object-fit: cover; border-radius: 5px; }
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
                <h1 class="h2 fw-bold text-dark">إدارة المنتجات والمخزون</h1>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger shadow-sm"><ul class="mb-0"><?php foreach ($errors as $error) echo "<li>$error</li>"; ?></ul></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success shadow-sm text-center fw-bold"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-xl-4">
                    <div class="card shadow border-0 rounded-3">
                        <div class="card-header bg-dark text-white fw-bold py-3">
                            <i class="fa-solid <?php echo $edit_mode ? 'fa-pen-to-square text-warning' : 'fa-plus text-success'; ?> me-2"></i>
                            <?php echo $edit_mode ? 'تعديل بيانات المنتج' : 'إضافة منتج جديد'; ?>
                        </div>
                        <div class="card-body p-4">
                            <form action="products.php" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                <input type="hidden" name="action" value="<?php echo $edit_mode ? 'update' : 'add'; ?>">
                                <?php if($edit_mode): ?>
                                    <input type="hidden" name="id" value="<?php echo $edit_id; ?>">
                                    <input type="hidden" name="current_image" value="<?php echo $edit_image; ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label for="category_id" class="form-label fw-semibold">القسم التابع له <span class="text-danger">*</span></label>
                                    <select class="form-select" id="category_id" name="category_id" required>
                                        <option value="">-- اختر القسم --</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat['id']; ?>" <?php echo ($edit_category_id == $cat['id']) ? 'selected' : ''; ?>>
                                                <?php echo sanitize($cat['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="name" class="form-label fw-semibold">اسم المنتج <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" value="<?php echo sanitize($edit_name); ?>" required>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-6">
                                        <label for="price" class="form-label fw-semibold">السعر ($) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" class="form-control" id="price" name="price" value="<?php echo $edit_price; ?>" required>
                                    </div>
                                    <div class="col-6">
                                        <label for="stock" class="form-label fw-semibold">الكمية بالمخزن <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="stock" name="stock" value="<?php echo $edit_stock; ?>" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label fw-semibold">وصف المنتج تفصيلياً <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="description" name="description" rows="3" required><?php echo sanitize($edit_description); ?></textarea>
                                </div>

                                <div class="mb-4">
                                    <label for="image" class="form-label fw-semibold">صورة المنتج</label>
                                    <input type="file" class="form-control" id="image" name="image">
                                    <?php if($edit_mode): ?>
                                        <small class="text-muted d-block mt-1">الصورة الحالية: <?php echo $edit_image; ?></small>
                                    <?php endif; ?>
                                </div>

                                <button type="submit" class="btn <?php echo $edit_mode ? 'btn-warning text-dark' : 'btn-success'; ?> w-100 fw-bold py-2">
                                    <?php echo $edit_mode ? '<i class="fa-solid fa-save me-1"></i> تحديث المنتج' : '<i class="fa-solid fa-plus me-1"></i> إدراج المنتج'; ?>
                                </button>
                                <?php if($edit_mode): ?>
                                    <a href="products.php" class="btn btn-outline-secondary w-100 mt-2 btn-sm">إلغاء التعديل</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-xl-8">
                    <div class="card shadow border-0 rounded-3">
                        <div class="card-header bg-white py-3 border-0">
                            <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-box text-primary me-2"></i>قائمة المنتجات الحالية (<?php echo count($products); ?>)</h5>
                        </div>
                        <div class="table-responsive p-3">
                            <table class="table table-hover align-middle text-center mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>الصورة</th>
                                        <th>اسم المنتج</th>
                                        <th>القسم</th>
                                        <th>السعر</th>
                                        <th>المخزون</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                               <tbody>
                                    <?php if(empty($products)): ?>
                                        <tr><td colspan="6" class="text-muted py-4">لا توجد منتجات مضافة حتى الآن.</td></tr>
                                    <?php else: ?>
                                        <?php foreach($products as $prod): ?>
                                            <tr>
                                                <td class="align-middle">
                                                    <?php 
                                                    // تصحيح المسار بالرجوع خطوة للخلف للوصول لمجلد assets
                                                    $img_url = "../assets/uploads/" . $prod['image'];
                                                    
                                                    // في حال كانت الصورة ممسوحة من المجلد أو الاسم فارغ
                                                    if (empty($prod['image']) || !file_exists(__DIR__ . '/../assets/uploads/' . $prod['image'])) {
                                                        $img_url = "../assets/uploads/default.png";
                                                    }
                                                    ?>
                                                    <img src="<?php echo $img_url; ?>" class="border shadow-sm" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;" onerror="this.src='../assets/uploads/default.png'">
                                                </td>
                                                <td class="fw-bold text-dark text-end align-middle"><?php echo sanitize($prod['name']); ?></td>
                                                <td class="align-middle"><span class="badge bg-secondary"><?php echo sanitize($prod['category_name'] ?? 'بدون قسم'); ?></span></td>
                                                <td class="text-success fw-bold align-middle"><?php echo number_format($prod['price'], 2); ?> $</td>
                                                <td class="align-middle">
                                                    <span class="badge <?php echo ($prod['stock'] > 5) ? 'bg-success' : 'bg-danger'; ?>">
                                                        <?php echo $prod['stock']; ?> قطع
                                                    </span>
                                                </td>
                                                <td class="align-middle">
                                                    <div class="d-flex justify-content-center gap-2">
                                                        <a href="products.php?edit=<?php echo $prod['id']; ?>" class="btn btn-sm btn-outline-warning text-dark"><i class="fa-solid fa-pen"></i></a>
                                                        <form action="products.php" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا المنتج نهائياً؟');" class="m-0">
                                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?php echo $prod['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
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