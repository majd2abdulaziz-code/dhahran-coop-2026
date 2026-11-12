<?php
/**
 * دليل الموظفين: البحث عن الموظفين حسب الاسم أو الإدارة
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$db   = db();

$q    = trim($_GET['q'] ?? '');
$dept = (int)($_GET['dept'] ?? 0);

$sql = 'SELECT u.id, u.full_name, u.email, u.job_title, u.role, d.name AS department,
               (u.last_seen >= NOW() - INTERVAL 5 MINUTE) AS online
        FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE 1=1';
$params = [];
if ($q !== '')  { $sql .= ' AND (u.full_name LIKE ? OR u.job_title LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($dept)      { $sql .= ' AND u.department_id = ?'; $params[] = $dept; }
$sql .= ' ORDER BY online DESC, u.full_name';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$people = $stmt->fetchAll();

$departments = $db->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();

$pageTitle = 'دليل الموظفين';
$active    = 'directory';
require __DIR__ . '/includes/header.php';
?>

<form class="toolbar" method="get">
  <div class="search-box"><?= icon('search') ?><input name="q" placeholder="ابحث بالاسم أو المسمى الوظيفي..." value="<?= e($q) ?>"></div>
  <select name="dept" onchange="this.form.submit()">
    <option value="">جميع الإدارات</option>
    <?php foreach ($departments as $d): ?>
      <option value="<?= $d['id'] ?>" <?= $dept === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
    <?php endforeach; ?>
  </select>
</form>

<div class="people">
  <?php if (!$people): ?><p class="muted">لا توجد نتائج</p><?php endif; ?>
  <?php foreach ($people as $p): ?>
    <div class="card person">
      <span class="avatar lg <?= $p['online'] ? 'is-online' : '' ?>"><?= e(initials($p['full_name'])) ?></span>
      <strong><?= e($p['full_name']) ?></strong>
      <small><?= e($p['job_title'] ?? '—') ?></small>
      <small class="muted"><?= e($p['department'] ?? '—') ?></small>
      <a href="mailto:<?= e($p['email']) ?>" class="small meta-line"><?= icon('mail') ?> <?= e($p['email']) ?></a>
      <?php if ((int)$p['id'] !== (int)$user['id']): ?><a class="btn sm" href="chat.php?dm=<?= $p['id'] ?>"><?= icon('chat') ?> مراسلة</a><?php endif; ?>
      <?php if ($p['role'] === 'admin'): ?><span class="badge">مدير نظام</span><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
