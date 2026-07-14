<?php
// register.php
require_once __DIR__ . '/config/database.php';

// إذا كان المستخدم مسجل دخوله بالفعل، يتم توجيهه للرئيسية
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$success = '';

// توليد توكن الحماية CSRF
$csrf_token = generate_csrf_token();

// معالجة البيانات عند إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // التحقق من توكن CSRF
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'خطأ في التحقق من أمن النموذج (CSRF Token Invalid).';
    } else {
        // استقبال وتنظيف البيانات
        $name    = sanitize($_POST['name']);
        $email   = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL) ? sanitize($_POST['email']) : '';
        $password = $_POST['password'];
        $phone   = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);

        // التحقق من الحقول المطلوبة
        if (empty($name)) {
            $errors[] = 'الاسم الكامل مطلوب.';
        }
        if (empty($email)) {
            $errors[] = 'البريد الإلكتروني غير صحيح أو فارغ.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'كلمة المرور يجب ألا تقل عن 6 خانات.';
        }

        // إذا لم تكن هناك أخطاء مدخلات، نتحقق من عدم تكرار البريد الإلكتروني
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                
                if ($stmt->fetch()) {
                    $errors[] = 'هذا البريد الإلكتروني مسجل بالفعل لدينا.';
                } else {
                    // تشفير كلمة المرور بأسلوب Hashing آمن
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    
                    // إدخال المستخدم الجديد (الحساب الافتراضي هو customer)
                    $insert_stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, 'customer', ?, ?)");
                    $insert_stmt->execute([$name, $email, $hashed_password, $phone, $address]);
                    
                    $success = 'تم إنشاء الحساب بنجاح! يمكنك الآن الانتقال لصفحة تسجيل الدخول.';
                }
            } catch (PDOException $e) {
                $errors[] = 'حدث خطأ أثناء الاتصال بالخادم، يرجى المحاولة لاحقاً.';
            }
        }
    }
}

// تضمين رأس الصفحة المشترك
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow border-0 rounded-3 mt-4">
                <div class="card-body p-4 p-sm-5">
                    <h3 class="card-title text-center mb-4 fw-bold text-dark">إنشاء حساب جديد</h3>
                    <p class="text-center text-muted mb-4">انضم إلى متجرنا الذكي وابدأ التسوق الآن</p>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0 pr-3">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success text-center" role="alert">
                            <?php echo $success; ?>
                            <div class="mt-3">
                                <a href="login.php" class="btn btn-sm btn-outline-success">الانتقال لتسجيل الدخول</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($success)): ?>
                        <form action="register.php" method="POST" novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                            <div class="mb-3">
                                <label for="name" class="form-label">الاسم الكامل <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fa-solid fa-user text-muted"></i></span>
                                    <input type="text" class="form-严肃 form-control" id="name" name="name" value="<?php echo isset($_POST['name']) ? sanitize($_POST['name']) : ''; ?>" placeholder="أدخل اسمك الثلاثي" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">البريد الإلكتروني <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fa-solid fa-envelope text-muted"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($_POST['email']) ? sanitize($_POST['email']) : ''; ?>" placeholder="name@example.com" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">كلمة المرور <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-muted"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="اختر كلمة مرور قوية" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="phone" class="form-label">رقم الهاتف (اختياري)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fa-solid fa-phone text-muted"></i></span>
                                    <input type="text" class="form-control" id="phone" name="phone" value="<?php echo isset($_POST['phone']) ? sanitize($_POST['phone']) : ''; ?>" placeholder="059xxxxxxx">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="address" class="form-label">العنوان الكامل (اختياري)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fa-solid fa-location-dot text-muted"></i></span>
                                    <textarea class="form-control" id="address" name="address" rows="2" placeholder="المدينة، الشارع، علامة مميزة"><?php echo isset($_POST['address']) ? sanitize($_POST['address']) : ''; ?></textarea>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">تسجيل الحساب</button>
                        </form>
                    <?php endif; ?>

                    <div class="text-center mt-4">
                        <p class="mb-0 text-muted">لديك حساب بالفعل؟ <a href="login.php" class="text-primary text-decoration-none fw-bold">تسجيل الدخول</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// تضمين تذييل الصفحة المشترك
require_once __DIR__ . '/includes/footer.php';
?>