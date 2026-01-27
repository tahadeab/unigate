<?php
// Check for flash messages
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - Login | <?= h(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/public/css/auth.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <div class="auth-header">
                <h2>تسجيل الدخول</h2>
                <p>Login to UniGate</p>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show" role="alert">
                    <?= $flash['message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= APP_URL ?>/auth/login">
                <div class="mb-3">
                    <label for="email" class="form-label">البريد الإلكتروني / Email</label>
                    <input type="email" class="form-control" id="email" name="email" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">كلمة المرور / Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                    <label class="form-check-label" for="remember">
                        تذكرني / Remember me
                    </label>
                </div>

                <button type="submit" class="btn btn-primary w-100">دخول / Login</button>
            </form>

            <div class="auth-links mt-3">
                <a href="<?= APP_URL ?>/auth/register">مستخدم جديد؟ / New user?</a>
                <span>|</span>
                <a href="<?= APP_URL ?>/">العودة للرئيسية / Back to home</a>
            </div>
            
            <div class="mt-4 text-center text-muted small">
                <p>حسابات تجريبية / Test Accounts:</p>
                <p>Admin: admin@unigate.com / password123</p>
                <p>Student: student@unigate.com / student123</p>
                <p>Professor: professor@unigate.com / professor123</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
