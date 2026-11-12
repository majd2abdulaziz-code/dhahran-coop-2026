<?php
/**
 * رأس الصفحة المشترك: الشريط العلوي، التنقل، الإشعارات، الوضع الليلي
 * المتغيرات المتوقعة: $pageTitle, $active, $user  (اختياري: $pageDesc)
 */
$nav = [
    'dashboard' => ['dashboard.php', 'الرئيسية',        'home'],
    'chat'      => ['chat.php',      'الدردشة الفورية', 'chat'],
    'forum'     => ['forum.php',     'المنتديات',       'forum'],
    'calendar'  => ['calendar.php',  'تقويم الأنشطة',   'calendar'],
    'projects'  => ['projects.php',  'إدارة المشاريع',  'projects'],
    'directory' => ['directory.php', 'دليل الموظفين',   'users'],
];
$flash = get_flash();
require __DIR__ . '/head.php';
?>
<body>
<?php if (DEMO_MODE): ?>
<div class="demo-strip" role="note">نسخة عرض تجريبية: جميع البيانات تجريبية، والبوابة نموذج تدريبي وليست نظامًا رسميًا لبلدية الظهران.</div>
<?php endif; ?>

<!-- شريط التعريف العلوي -->
<div class="gov-strip">
  <div class="container">
    <span><?= icon('shield') ?> منصة داخلية لموظفي بلدية الظهران</span>
    <span class="hide-sm"><?= date('Y/m/d') ?></span>
  </div>
</div>

<!-- الترويسة والتنقل -->
<header class="header">
  <div class="container header-row">
    <a href="dashboard.php" class="brand">
      <span class="brand-logo">ظ</span>
      <span class="brand-text">
        <strong>بوابة الموظفين</strong>
        <small>بلدية الظهران</small>
      </span>
    </a>

    <nav class="nav" id="mainNav" aria-label="القائمة الرئيسية">
      <?php foreach ($nav as $key => [$href, $text, $ico]): ?>
        <a href="<?= $href ?>" class="<?= ($active ?? '') === $key ? 'active' : '' ?>">
          <?= icon($ico) ?><span><?= $text ?></span>
          <?php if ($key === 'chat'): ?><b class="count-badge" data-unread-badge hidden></b><?php endif; ?>
        </a>
      <?php endforeach; ?>
      <form method="post" action="logout.php" class="logout-form"><?= csrf_field() ?><button type="submit" class="nav-logout"><?= icon('logout') ?><span>تسجيل الخروج</span></button></form>
    </nav>

    <div class="header-actions">
      <!-- تبديل الوضع الليلي / النهاري -->
      <button class="icon-btn" id="themeToggle" type="button" aria-label="تبديل الوضع الليلي والنهاري" title="الوضع الليلي / النهاري">
        <span class="when-light"><?= icon('moon') ?></span>
        <span class="when-dark"><?= icon('sun') ?></span>
      </button>

      <!-- الإشعارات -->
      <div class="dropdown">
        <button class="icon-btn" id="bellBtn" type="button" aria-label="الإشعارات" aria-expanded="false">
          <?= icon('bell') ?><b class="count-badge dot" data-unread-badge hidden></b>
        </button>
        <div class="dropdown-panel notif-panel" id="notifPanel" hidden>
          <div class="dropdown-head">
            <strong>الإشعارات</strong>
            <button type="button" class="link-btn" id="enableDesktop">تفعيل إشعارات سطح المكتب</button>
          </div>
          <div id="notifList"><p class="empty">لا توجد رسائل جديدة</p></div>
          <a href="chat.php" class="dropdown-foot">فتح الدردشة</a>
        </div>
      </div>

      <!-- قائمة المستخدم -->
      <div class="dropdown">
        <button class="user-chip" id="userBtn" type="button" aria-expanded="false">
          <span class="avatar"><?= e(initials($user['full_name'])) ?></span>
          <span class="user-text">
            <strong><?= e($user['full_name']) ?></strong>
            <small><?= e($user['department'] ?? label($user['role'])) ?></small>
          </span>
        </button>
        <div class="dropdown-panel user-panel" id="userPanel" hidden>
          <div class="user-card">
            <span class="avatar lg"><?= e(initials($user['full_name'])) ?></span>
            <strong><?= e($user['full_name']) ?></strong>
            <small><?= e($user['job_title'] ?? '') ?></small>
            <small class="muted"><?= e($user['email']) ?></small>
          </div>
          <a href="directory.php"><?= icon('users') ?> دليل الموظفين</a>
          <form method="post" action="logout.php" class="logout-form"><?= csrf_field() ?><button type="submit" class="danger"><?= icon('logout') ?> تسجيل الخروج</button></form>
        </div>
      </div>

      <button class="icon-btn menu-btn" id="menuBtn" type="button" aria-label="فتح القائمة"><?= icon('menu') ?></button>
    </div>
  </div>
</header>

<!-- عنوان الصفحة ومسار التنقل -->
<section class="page-head">
  <div class="container">
    <nav class="crumbs" aria-label="مسار التنقل">
      <a href="dashboard.php">الرئيسية</a>
      <?php if (($active ?? '') !== 'dashboard'): ?><span>/</span><span><?= e($pageTitle ?? '') ?></span><?php endif; ?>
    </nav>
    <h1><?= e($pageTitle ?? '') ?></h1>
    <?php if (!empty($pageDesc)): ?><p><?= e($pageDesc) ?></p><?php endif; ?>
  </div>
</section>

<main class="container content">
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
  <?php endif; ?>
