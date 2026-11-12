<?php
/**
 * إدارة المشاريع: قائمة المشاريع ونسبة الإنجاز وإنشاء مشروع جديد
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$db   = db();

// ---- إنشاء مشروع ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    if (mb_strlen($name) < 3) {
        flash('اسم المشروع مطلوب (3 أحرف على الأقل)', 'error');
        redirect('projects.php');
    }
    $due  = $_POST['due_date'] ?? '';
    $dept = (int)($_POST['department_id'] ?? 0) ?: null;

    $db->beginTransaction();                 // عملية ذرية: المشروع + أعضاؤه
    $db->prepare(
        'INSERT INTO projects (name, description, department_id, owner_id, status, due_date) VALUES (?,?,?,?,?,?)'
    )->execute([
        $name,
        trim($_POST['description'] ?? '') ?: null,
        $dept,
        $user['id'],
        'planning',
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $due) ? $due : null,
    ]);
    $pid = (int)$db->lastInsertId();

    // إضافة المنشئ والأعضاء المختارين
    $members = array_unique(array_map('intval', array_merge([$user['id']], $_POST['members'] ?? [])));
    $add = $db->prepare('INSERT IGNORE INTO project_members (project_id, user_id) SELECT ?, id FROM users WHERE id = ?');
    foreach ($members as $m) {
        $add->execute([$pid, $m]);
    }
    $db->commit();

    flash('تم إنشاء المشروع');
    redirect('project.php?id=' . $pid);
}

// ---- قائمة المشاريع مع نسبة الإنجاز ----
$filter = $_GET['status'] ?? '';
$sql = 'SELECT p.*, d.name AS department, u.full_name AS owner,
               COUNT(t.id) AS total_tasks,
               SUM(t.status = "done") AS done_tasks,
               (SELECT COUNT(*) FROM project_members pm WHERE pm.project_id = p.id) AS members
        FROM projects p
        LEFT JOIN departments d ON d.id = p.department_id
        JOIN users u ON u.id = p.owner_id
        LEFT JOIN tasks t ON t.project_id = p.id';
$params = [];
if (in_array($filter, ['planning', 'active', 'completed', 'on_hold'], true)) {
    $sql .= ' WHERE p.status = ?';
    $params[] = $filter;
}
$sql .= ' GROUP BY p.id ORDER BY p.created_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

$departments = $db->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$employees   = $db->query('SELECT id, full_name FROM users ORDER BY full_name')->fetchAll();

$pageTitle = 'إدارة المشاريع';
$active    = 'projects';
require __DIR__ . '/includes/header.php';
?>

<div class="toolbar">
  <div class="chips">
    <a class="chip <?= !$filter ? 'active' : '' ?>" href="projects.php">الكل</a>
    <?php foreach (['planning', 'active', 'completed', 'on_hold'] as $s): ?>
      <a class="chip <?= $filter === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= label($s) ?></a>
    <?php endforeach; ?>
  </div>
  <button class="btn btn-primary" data-open="projectModal"><?= icon('plus') ?> مشروع جديد</button>
</div>

<div class="projects">
  <?php if (!$projects): ?><p class="muted">لا توجد مشاريع</p><?php endif; ?>
  <?php foreach ($projects as $p):
      $pct = $p['total_tasks'] ? round($p['done_tasks'] / $p['total_tasks'] * 100) : 0; ?>
    <a class="card project" href="project.php?id=<?= $p['id'] ?>">
      <div class="card-head">
        <h3><?= e($p['name']) ?></h3>
        <span class="badge s-<?= $p['status'] ?>"><?= label($p['status']) ?></span>
      </div>
      <p class="muted"><?= e(mb_strimwidth($p['description'] ?? '', 0, 110, '…')) ?></p>
      <div class="progress"><i style="width: <?= $pct ?>%"></i></div>
      <div class="project-meta">
        <span><?= icon('check') ?> <?= (int)$p['done_tasks'] ?>/<?= $p['total_tasks'] ?> مهام (<?= $pct ?>%)</span>
        <span><?= icon('users') ?> <?= $p['members'] ?> أعضاء</span>
        <?php if ($p['due_date']): ?><span><?= icon('clock') ?> <?= e($p['due_date']) ?></span><?php endif; ?>
      </div>
      <small class="muted"><?= e($p['department'] ?? '—') ?> · المسؤول: <?= e($p['owner']) ?></small>
    </a>
  <?php endforeach; ?>
</div>

<!-- نافذة مشروع جديد -->
<dialog id="projectModal" class="modal">
  <form method="post" class="form" data-validate>
    <?= csrf_field() ?>
    <h3>مشروع جديد</h3>
    <label>اسم المشروع <input name="name" required minlength="3" maxlength="150"></label>
    <label>الوصف <textarea name="description" rows="3"></textarea></label>
    <div class="grid-2">
      <label>الإدارة
        <select name="department_id">
          <option value="">—</option>
          <?php foreach ($departments as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>تاريخ التسليم <input type="date" name="due_date"></label>
    </div>
    <label>أعضاء الفريق
      <select name="members[]" multiple size="4">
        <?php foreach ($employees as $emp): if ((int)$emp['id'] === (int)$user['id']) continue; ?>
          <option value="<?= $emp['id'] ?>"><?= e($emp['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
      <small class="muted">اضغط Ctrl / ⌘ لاختيار أكثر من عضو</small>
    </label>
    <div class="actions">
      <button type="button" class="btn" data-close>إلغاء</button>
      <button class="btn btn-primary">إنشاء</button>
    </div>
  </form>
</dialog>

<?php require __DIR__ . '/includes/footer.php'; ?>
