<?php
// profile.php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/config/database.php';

// حماية الصفحة: إذا كان الزائر غير مسجل الدخول، يتم توجيهه لصفحة تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$errors = [];
$success = '';

// 1. جلب بيانات المستخدم الحالية من قاعدة البيانات
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        session_destroy();
        header('Location: login.php');
        exit();
    }
} catch (PDOException $e) {
    $errors[] = 'حدث خطأ أثناء جلب بيانات الحساب.';
}

// 2. معالجة تحديث البيانات عند إرسال النموذج (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // أ. تحديث المعلومات العامة
    if (isset($_POST['action']) && $_POST['action'] === 'update_info') {
        $name = sanitize($_POST['name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone'] ?? '');
        $address = sanitize($_POST['address'] ?? '');

        if (empty($name) || empty($email)) {
            $errors[] = 'الاسم والبريد الإلكتروني حقول مطلوبة.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'صيغة البريد الإلكتروني غير صحيحة.';
        } else {
            try {
                // التحقق من عدم تكرار البريد الإلكتروني لمستخدم آخر
                $check_email = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $check_email->execute([$email, $user_id]);
                if ($check_email->fetch()) {
                    $errors[] = 'البريد الإلكتروني مستخدم بالفعل من قبل حساب آخر.';
                } else {
                    // تحديث البيانات
                    $update_stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
                    $update_stmt->execute([$name, $email, $phone, $address, $user_id]);
                    
                    // تحديث جلسة العمل (Session) بالاسم الجديد
                    $_SESSION['user_name'] = $name;
                    $success = 'تم تحديث معلوماتك الشخصية بنجاح!';
                    
                    // إعادة جلب البيانات المحدثة للعرض
                    $user['name'] = $name;
                    $user['email'] = $email;
                    $user['phone'] = $phone;
                    $user['address'] = $address;
                }
            } catch (PDOException $e) {
                $errors[] = 'حدث خطأ أثناء حفظ البيانات، يرجى المحاولة لاحقاً.';
            }
        }
    }

    // ب. تحديث كلمة المرور
    if (isset($_POST['action']) && $_POST['action'] === 'update_password') {
        $old_password = $_POST['old_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
            $errors[] = 'جميع حقول كلمة المرور مطلوبة.';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'كلمة المرور الجديدة وغير متطابقة مع حقل التأكيد.';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'يجب أن تتكون كلمة المرور الجديدة من 6 خانات على الأقل.';
        } else {
            // التحقق من صحة كلمة المرور القديمة
            if (password_verify($old_password, $user['password'])) {
                try {
                    $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $pwd_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $pwd_stmt->execute([$new_hashed, $user_id]);
                    $success = 'تم تغيير كلمة المرور بنجاح!';
                } catch (PDOException $e) {
                    $errors[] = 'حدث خطأ في النظام أثناء تحديث كلمة المرور.';
                }
            } else {
                $errors[] = 'كلمة المرور القديمة التي أدخلتها غير صحيحة.';
            }
        }
    }
}
?>

<style>
    .profile-card {
        border: 1px solid #e5e5e5;
        border-radius: 0px;
    }
    .profile-nav-link {
        color: #222;
        font-weight: 600;
        border-bottom: 2px solid transparent;
        transition: all 0.2s;
    }
    .profile-nav-link.active {
        color: #ff4c3b !important;
        border-bottom: 2px solid #ff4c3b !important;
        background: none !important;
    }
    .form-control-shein {
        border-radius: 0px;
        border: 1px solid #ccc;
        padding: 10px 15px;
    }
    .form-control-shein:focus {
        border-color: #000;
        box-shadow: none;
    }
    .btn-shein-dark {
        background-color: #222;
        color: #fff;
        border-radius: 0px;
        font-weight: bold;
        transition: all 0.2s;
    }
    .btn-shein-dark:hover {
        background-color: #000;
        color: #fff;
    }
    .user-avatar-placeholder {
        width: 80px;
        height: 80px;
        background-color: #f7f7f7;
        color: #222;
        font-size: 2rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        margin: 0 auto;
        border: 1px solid #e5e5e5;
    }
</style>

<div class="container my-5">
    <div class="row justify-content-center">
        <!-- القائمة الجانبية أو الترويسة العلوية للملف الشخصي -->
        <div class="col-lg-10 text-center mb-4">
            <div class="user-avatar-placeholder mb-2">
                <i class="fa-regular fa-user"></i>
            </div>
            <h4 class="fw-bold m-0"><?php echo sanitize($user['name']); ?></h4>
            <p class="text-muted small">مرحباً بك في صفحتك الشخصية، يمكنك التحكم بحسابك من هنا</p>
        </div>

        <div class="col-lg-10">
            <!-- رسائل التأكيد والأخطاء -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger rounded-0 small mb-4">
                    <?php echo implode('<br>', $errors); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success rounded-0 text-center fw-bold small mb-4">
                    <i class="fa-solid fa-circle-check me-2"></i><?php echo $success; ?>
                </div>
            <?php endif; ?>

            <!-- تابات التنقل بين تعديل البيانات وتعديل كلمة المرور -->
            <ul class="nav nav-tabs justify-content-center mb-4 border-bottom" id="profileTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link profile-nav-link active px-4 py-2" id="info-tab" data-bs-toggle="tab" data-bs-target="#info-panel" type="button" role="tab" aria-controls="info-panel" aria-selected="true">
                        <i class="fa-regular fa-address-card me-2"></i>المعلومات الشخصية
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link profile-nav-link px-4 py-2" id="password-tab" data-bs-toggle="tab" data-bs-target="#password-panel" type="button" role="tab" aria-controls="password-panel" aria-selected="false">
                        <i class="fa-solid fa-key me-2"></i>تغيير كلمة المرور
                    </button>
                </li>
            </ul>

            <!-- محتوى التابات -->
            <div class="tab-content" id="profileTabsContent">
                
                <!-- لوحة 1: تعديل البيانات الشخصية -->
                <div class="tab-pane fade show active" id="info-panel" role="tabpanel" aria-labelledby="info-tab">
                    <div class="card profile-card p-4 shadow-sm bg-white">
                        <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">تحديث بيانات الحساب</h5>
                        
                        <form action="profile.php" method="POST">
                            <input type="hidden" name="action" value="update_info">
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-secondary">الاسم الكامل</label>
                                    <input type="text" name="name" class="form-control form-control-shein" value="<?php echo sanitize($user['name']); ?>" required>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-secondary">البريد الإلكتروني</label>
                                    <input type="email" name="email" class="form-control form-control-shein" value="<?php echo sanitize($user['email']); ?>" required>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-secondary">رقم الهاتف</label>
                                    <input type="text" name="phone" class="form-control form-control-shein" placeholder="مثال: 0599xxxxxx" value="<?php echo sanitize($user['phone'] ?? ''); ?>">
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-secondary">العنوان الحالي للعنوان والشحن</label>
                                    <input type="text" name="address" class="form-control form-control-shein" placeholder="المدينة، الشارع، البناية" value="<?php echo sanitize($user['address'] ?? ''); ?>">
                                </div>
                                
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-shein-dark px-5 py-2">حفظ التغييرات</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- لوحة 2: تغيير كلمة المرور آمنياً -->
                <div class="tab-pane fade" id="password-panel" role="tabpanel" aria-labelledby="password-tab">
                    <div class="card profile-card p-4 shadow-sm bg-white">
                        <h5 class="fw-bold mb-4 text-dark border-bottom pb-2">تعديل كلمة المرور السرية</h5>
                        
                        <form action="profile.php" method="POST">
                            <input type="hidden" name="action" value="update_password">
                            
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label small fw-bold text-secondary">كلمة المرور الحالية</label>
                                    <input type="password" name="old_password" class="form-control form-control-shein" placeholder="••••••••" required>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-secondary">كلمة المرور الجديدة</label>
                                    <input type="password" name="new_password" class="form-control form-control-shein" placeholder="6 خانات على الأقل" required>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-secondary">تأكيد كلمة المرور الجديدة</label>
                                    <input type="password" name="confirm_password" class="form-control form-control-shein" placeholder="أعد كتابتها للتأكيد" required>
                                </div>
                                
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-shein-dark px-5 py-2">تحديث كلمة المرور</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php 
require_once __DIR__ . '/includes/footer.php'; 
?>