<?php
/**
 * صفحة تسجيل موظف جديد
 */
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('dashboard.php');
}
if (!ALLOW_REGISTRATION) {
    // التسجيل مغلق (مثل نسخة العرض العامة): الدخول بالحساب التجريبي فقط
    flash('إنشاء الحسابات مغلق في هذه النسخة، استخدم الحساب التجريبي.', 'error');
    redirect('index.php');
}

$departments = db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name   = trim($_POST['full_name'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $title  = trim($_POST['job_title'] ?? '');
    $dept   = (int)($_POST['department_id'] ?? 0) ?: null;
    $pass   = $_POST['password'] ?? '';
    $pass2  = $_POST['password_confirm'] ?? '';

    // ---- التحقق من صحة المدخلات في جهة الخادم ----
    if (mb_strlen($name) < 3)                              $errors[] = 'الاسم يجب أن يكون 3 أحرف على الأقل';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))        $errors[] = 'البريد الإلكتروني غير صالح';
    if (strlen($pass) < 8)                                 $errors[] = 'كلمة المرور يجب ألا تقل عن 8 خانات';
    if (!preg_match('/[A-Z]/', $pass) || !preg_match('/\d/', $pass))
                                                           $errors[] = 'كلمة المرور يجب أن تحتوي حرفاً كبيراً ورقماً';
    if ($pass !== $pass2)                                  $errors[] = 'كلمتا المرور غير متطابقتين';

    if (!$errors) {
        $exists = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $exists->execute([$email]);
        if (!$exists->fetch()) {
            $stmt = db()->prepare(
                'INSERT INTO users (full_name, email, password_hash, job_title, department_id) VALUES (?,?,?,?,?)'
            );
            $stmt->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $title ?: null, $dept]);
            // اعتبار الرسائل السابقة في القنوات العامة مقروءة حتى لا تصل للموظف الجديد إشعارات قديمة
            db()->prepare(
                "INSERT INTO channel_reads (user_id, channel_id, last_read_id)
                 SELECT ?, c.id, COALESCE((SELECT MAX(m.id) FROM messages m WHERE m.channel_id = c.id), 0)
                 FROM channels c WHERE c.type = 'public'"
            )->execute([db()->lastInsertId()]);
        }
        // الرسالة نفسها في الحالتين حتى لا تكشف الصفحة هل البريد مسجل مسبقًا
        flash('تم استلام طلب التسجيل. إذا لم يكن البريد مسجلًا من قبل فيمكنك تسجيل الدخول الآن.');
        redirect('index.php');
    }
}
$pageTitle = 'إنشاء حساب';
?>
<?php require __DIR__ . '/includes/head.php'; ?>
<body class="auth-page">
  <?php require __DIR__ . '/includes/auth-side.php'; ?>

  <main class="auth-main">
    <div class="auth-card wide">
      <h2>إنشاء حساب موظف</h2>
      <p class="muted">سجّل بياناتك الوظيفية للانضمام إلى بوابة التواصل</p>
    <?php foreach ($errors as $err): ?>
      <div class="alert alert-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" class="form grid-2" novalidate data-validate>
      <?= csrf_field() ?>
      <label>الاسم الكامل
        <input name="full_name" required minlength="3" value="<?= e($_POST['full_name'] ?? '') ?>">
      </label>
      <label>البريد الإلكتروني
        <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
      </label>
      <label>المسمى الوظيفي
        <input name="job_title" value="<?= e($_POST['job_title'] ?? '') ?>">
      </label>
      <label>الإدارة
        <select name="department_id">
          <option value="">— اختر الإدارة —</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= $d['id'] ?>" <?= (int)($_POST['department_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>>
              <?= e($d['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>كلمة المرور
        <input type="password" name="password" required minlength="8" id="pw">
        <span class="pw-meter"><i id="pwBar"></i></span>
      </label>
      <label>تأكيد كلمة المرور
        <input type="password" name="password_confirm" required minlength="8" data-match="pw">
      </label>
      <button class="btn btn-primary block span-2" type="submit">إنشاء الحساب</button>
    </form>
      <p class="auth-switch">لديك حساب؟ <a href="index.php">تسجيل الدخول</a></p>
    </div>
    <?php require __DIR__ . '/includes/auth-foot.php'; ?>
  </main>
  <script src="assets/js/app.js"></script>
</body>
</html>
