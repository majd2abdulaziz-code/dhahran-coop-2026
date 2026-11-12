<?php
/**
 * صفحة تسجيل الدخول
 */
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ip       = $_SERVER['REMOTE_ADDR'] ?? '';

    if (login_locked($email, $ip)) {
        // إيقاف مؤقت بعد تكرار المحاولات الخاطئة (حماية من تخمين كلمات المرور)
        $error = 'تم إيقاف تسجيل الدخول مؤقتًا بسبب تكرار المحاولات الخاطئة. حاول بعد ' . LOGIN_WINDOW_MINUTES . ' دقيقة.';
    } else {
        // جلب المستخدم باستعلام مُجهّز (Prepared Statement)
        $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        // التحقق يستغرق الوقت نفسه سواء وُجد البريد أم لا
        $hash = $row['password_hash'] ?? '$2y$12$DS/qtSwPfvAok5EP/Q8hy.Z6uQ0.NQ4alwhFPJJHvjSESlw4YZqiS';
        if (password_verify($password, $hash) && $row) {
            clear_failed_logins($email);
            session_regenerate_id(true);           // منع تثبيت الجلسة (Session Fixation)
            $_SESSION['user_id'] = $row['id'];
            redirect('dashboard.php');
        }
        record_failed_login($email, $ip);
        // رسالة عامة حتى لا نكشف هل البريد مسجل أم لا
        $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة';
    }
}
$flash = get_flash();
$pageTitle = 'تسجيل الدخول';
?>
<?php require __DIR__ . '/includes/head.php'; ?>
<body class="auth-page">
  <?php require __DIR__ . '/includes/auth-side.php'; ?>

  <main class="auth-main">
    <div class="auth-card">
      <h2>تسجيل الدخول</h2>
      <p class="muted">أدخل بيانات حسابك الوظيفي للوصول إلى البوابة</p>

      <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

      <form method="post" class="form" novalidate data-validate>
        <?= csrf_field() ?>
        <label>البريد الإلكتروني الوظيفي
          <input type="email" name="email" required autocomplete="username" placeholder="name@portal.test"
                 value="<?= e($_POST['email'] ?? '') ?>">
        </label>
        <label>كلمة المرور
          <input type="password" name="password" required minlength="6" autocomplete="current-password">
        </label>
        <button class="btn btn-primary block lg" type="submit">تسجيل الدخول</button>
      </form>
      <?php if (ALLOW_REGISTRATION): ?>
      <p class="auth-switch">ليس لديك حساب؟ <a href="register.php">إنشاء حساب موظف</a></p>
      <?php endif; ?>
    </div>
    <?php require __DIR__ . '/includes/auth-foot.php'; ?>
  </main>
  <script src="assets/js/app.js"></script>
</body>
</html>
