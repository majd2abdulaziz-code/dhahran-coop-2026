<?php
/**
 * لوحة التحكم الرئيسية: ملخص سريع لكل أقسام البوابة
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$db   = db();

// ---- الإحصائيات ----
$stats = [
    'employees' => $db->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'online'    => $db->query('SELECT COUNT(*) FROM users WHERE last_seen >= NOW() - INTERVAL 5 MINUTE')->fetchColumn(),
    'topics'    => $db->query('SELECT COUNT(*) FROM forum_topics')->fetchColumn(),
    'projects'  => $db->query("SELECT COUNT(*) FROM projects WHERE status = 'active'")->fetchColumn(),
];

// ---- مهامي غير المنجزة ----
$myTasks = $db->prepare(
    "SELECT t.*, p.name AS project FROM tasks t JOIN projects p ON p.id = t.project_id
     WHERE t.assigned_to = ? AND t.status <> 'done' ORDER BY t.due_date IS NULL, t.due_date LIMIT 6"
);
$myTasks->execute([$user['id']]);
$myTasks = $myTasks->fetchAll();

// ---- الأنشطة القادمة ----
$events = $db->query(
    'SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date, start_time LIMIT 5'
)->fetchAll();

// ---- أحدث مواضيع المنتدى ----
$topics = $db->query(
    'SELECT t.id, t.title, t.created_at, u.full_name,
            (SELECT COUNT(*) FROM forum_replies r WHERE r.topic_id = t.id) AS replies
     FROM forum_topics t JOIN users u ON u.id = t.user_id
     ORDER BY t.created_at DESC LIMIT 5'
)->fetchAll();

$pageTitle = 'الرئيسية';
$pageDesc  = 'لوحة الخدمات والمؤشرات الخاصة بك';
$active    = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<!-- الترحيب -->
<div class="welcome">
  <div>
    <h2>مرحباً، <?= e($user['full_name']) ?></h2>
    <p><?= e($user['job_title'] ?? '') ?><?= $user['department'] ? ' — ' . e($user['department']) : '' ?></p>
  </div>
  <a class="btn btn-light" href="chat.php"><?= icon('chat') ?> فتح الدردشة
    <b class="count-badge" data-unread-badge hidden></b></a>
</div>

<!-- الخدمات (على غرار بوابات الخدمات الحكومية) -->
<h3 class="section-title">الخدمات</h3>
<div class="services">
  <?php foreach ([
      ['chat.php',      'chat',     'الدردشة الفورية', 'قنوات عامة ومحادثات خاصة مع الزملاء'],
      ['forum.php',     'forum',    'المنتديات',       'نقاشات وتعاميم ومبادرات الإدارات'],
      ['calendar.php',  'calendar', 'تقويم الأنشطة',   'الاجتماعات والدورات والفعاليات'],
      ['projects.php',  'projects', 'إدارة المشاريع',  'المشاريع والمهام ونسب الإنجاز'],
      ['directory.php', 'users',    'دليل الموظفين',   'البحث عن الموظفين وبيانات التواصل'],
  ] as [$href, $ico, $title, $desc]): ?>
    <a class="service" href="<?= $href ?>">
      <span class="service-ico"><?= icon($ico) ?></span>
      <strong><?= $title ?></strong>
      <small><?= $desc ?></small>
    </a>
  <?php endforeach; ?>
</div>

<!-- المؤشرات -->
<div class="stats">
  <div class="stat"><span class="stat-ico"><?= icon('users') ?></span><div><b><?= $stats['employees'] ?></b><small>إجمالي الموظفين</small></div></div>
  <div class="stat"><span class="stat-ico ok"><?= icon('online') ?></span><div><b><?= $stats['online'] ?></b><small>متصل الآن</small></div></div>
  <div class="stat"><span class="stat-ico"><?= icon('forum') ?></span><div><b><?= $stats['topics'] ?></b><small>مواضيع المنتدى</small></div></div>
  <div class="stat"><span class="stat-ico"><?= icon('chart') ?></span><div><b><?= $stats['projects'] ?></b><small>مشاريع قيد التنفيذ</small></div></div>
</div>

<div class="grid-3">
  <div class="card">
    <div class="card-head"><h3>مهامي</h3><a href="projects.php">عرض الكل</a></div>
    <?php if (!$myTasks): ?><p class="muted">لا توجد مهام مسندة إليك حالياً</p><?php endif; ?>
    <ul class="list">
      <?php foreach ($myTasks as $t): ?>
        <li>
          <a href="project.php?id=<?= $t['project_id'] ?>"><?= e($t['title']) ?></a>
          <small class="muted"><?= e($t['project']) ?></small>
          <span class="badge b-<?= $t['priority'] ?>"><?= label($t['priority']) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="card">
    <div class="card-head"><h3>الأنشطة القادمة</h3><a href="calendar.php">التقويم</a></div>
    <?php if (!$events): ?><p class="muted">لا توجد أنشطة قادمة</p><?php endif; ?>
    <ul class="list">
      <?php foreach ($events as $ev): ?>
        <li>
          <strong><?= e($ev['title']) ?></strong>
          <small class="muted meta-line"><?= icon('calendar') ?> <?= e($ev['event_date']) ?> <?= $ev['start_time'] ? '— ' . substr($ev['start_time'], 0, 5) : '' ?></small>
          <span class="badge b-<?= $ev['category'] ?>"><?= label($ev['category']) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="card">
    <div class="card-head"><h3>أحدث النقاشات</h3><a href="forum.php">المنتدى</a></div>
    <ul class="list">
      <?php foreach ($topics as $tp): ?>
        <li>
          <a href="topic.php?id=<?= $tp['id'] ?>"><?= e($tp['title']) ?></a>
          <small class="muted"><?= e($tp['full_name']) ?> · <?= $tp['replies'] ?> رد</small>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
