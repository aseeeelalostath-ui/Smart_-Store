<?php
// login.php
require_once __DIR__ . '/config/database.php';

// منع المستخدم المسجل دخولاً بالفعل من رؤية هذه الصفحة وتحويله حسب رتبته
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

$errors = [];
$csrf_token = generate_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = 'خطأ أمني: توكن التحقق غير صالح (CSRF Token Invalid).';
    } else {
        $email    = sanitize($_POST['email']);
        $password = $_POST['password']; // لا يتم عمل sanitize لكلمة المرور للحفاظ على الرموز الخاصة

        if (empty($email) || empty($password)) {
            $errors[] = 'جميع الحقول مطلوبة.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'صيغة البريد الإلكتروني غير صحيحة.';
        } else {
            try {
                // جلب بيانات الحساب
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                // التحقق من صحة كلمة المرور
                if ($user && password_verify($password, $user['password'])) {
                    // تخزين بيانات الجلسة
                    $_SESSION['user_id']   = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $user['role'];

                    // التوجيه التلقائي والذكي بناءً على الصلاحية
                    if ($user['role'] === 'admin') {
                        header('Location: admin/dashboard.php');
                    } else {
                        // إذا كان هناك رابط مخزن سابقاً (مثل السلة) يتم التوجيه إليه
                        if (isset($_SESSION['redirect_after_login'])) {
                            $redirect = $_SESSION['redirect_after_login'];
                            unset($_SESSION['redirect_after_login']);
                            header("Location: $redirect");
                        } else {
                            header('Location: index.php');
                        }
                    }
                    exit;
                } else {
                    $errors[] = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
                }
            } catch (PDOException $e) {
                $errors[] = 'حدث خطأ غير متوقع أثناء الاتصال بقاعدة البيانات.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - SmartStore</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            background: #ffffff;
            overflow: hidden;
        }
        .login-header {
            background-color: #1a1d20;
            color: #ffffff;
            padding: 2.5rem 2rem;
            text-center;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card login-card">
                <!-- الرأس الترحيبي للوحة تسجيل الدخول -->
                <div class="login-header text-center">
                    <h3 class="fw-bold mb-2"><i class="fa-solid fa-lock text-warning me-2"></i>تسجيل الدخول</h3>
                    <p class="text-white-50 mb-0 small">مرحباً بك مجدداً! قم بالدخول لإدارة حسابك ومشترياتك</p>
                </div>
                
                <div class="card-body p-4 p-sm-5">
                    <!-- عرض الأخطاء إن وجدت -->
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger shadow-sm py-2 mb-4">
                            <ul class="mb-0 small">
                                <?php foreach ($errors as $error) echo "<li>$error</li>"; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="POST" novalidate>
                        <!-- توكن الحماية CSRF -->
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                        <!-- حقل البريد الإلكتروني -->
                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold text-secondary">البريد الإلكتروني</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo isset($_POST['email']) ? sanitize($_POST['email']) : ''; ?>" placeholder="name@example.com" required>
                            </div>
                        </div>

                        <!-- حقل كلمة المرور -->
                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold text-secondary">كلمة المرور</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-key"></i></span>
                                <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
                            </div>
                        </div>

                        <!-- زر الإرسال -->
                        <button type="submit" class="btn btn-dark w-100 py-2.5 fw-bold btn-lg mb-3 shadow-sm" style="background-color: #1a1d20;">
                            دخول آمن <i class="fa-solid fa-right-to-bracket ms-1"></i>
                        </button>
                    </form>

                    <hr class="text-muted">

                    <!-- روابط بديلة -->
                    <div class="text-center mt-3">
                        <p class="mb-1 small text-muted">ليس لديك حساب معنا حتى الآن؟</p>
                        <a href="register.php" class="text-decoration-none fw-bold text-primary">إنشاء حساب جديد الآن</a>
                    </div>
                    <div class="text-center mt-2">
                        <a href="index.php" class="text-decoration-none small text-secondary"><i class="fa-solid fa-arrow-left-long me-1"></i> العودة للمتجر الرئيسي</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>