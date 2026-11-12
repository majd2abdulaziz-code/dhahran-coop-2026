<?php
/**
 * تفاصيل المشروع: لوحة مهام (Kanban) بالسحب والإفلات + إضافة مهام
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$db   = db();
$id   = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare(
    'SELECT p.*, d.name AS department, u.full_name AS owner FROM projects p
     LEFT JOIN departments d ON d.id = p.department_id
     JOIN users u ON u.id = p.owner_id WHERE p.id = ?'
);
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) {
    flash('المشروع غير موجود', 'error');
    redirect('projects.php');
}

// صلاحية التعديل: أعضاء المشروع والمدير فقط
$isMember = $db->prepare('SELECT 1 FROM project_members WHERE project_id = ? AND user_id = ?');
$isMember->execute([$id, $user['id']]);
$canEdit = (bool)$isMember->fetch() || $user['role'] === 'admin';

$members = $db->prepare(
    'SELECT u.id, u.full_name, u.job_title FROM project_members pm
     JOIN users u ON u.id = pm.user_id WHERE pm.project_id = ? ORDER BY u.full_name'
);
$members->execute([$id]);
$members = $members->fetchAll();

// ---- معالجة النماذج ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$canEdit) {
        flash('لا تملك صلاحية التعديل على هذا المشروع', 'error');
        redirect('project.php?id=' . $id);
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'add_task') {
        $title = trim($_POST['title'] ?? '');
        $assignee = (int)($_POST['assigned_to'] ?? 0);
        $assignee = in_array($assignee, array_map('intval', array_column($members, 'id')), true) ? $assignee : null;
        $priority = in_array($_POST['priority'] ?? '', ['low', 'medium', 'high'], true) ? $_POST['priority'] : 'medium';
        $due      = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['due_date'] ?? '') ? $_POST['due_date'] : null;

        if ($title !== '') {
            $db->prepare('INSERT INTO tasks (project_id, title, assigned_to, priority, due_date) VALUES (?,?,?,?,?)')
               ->execute([$id, mb_substr($title, 0, 200), $assignee, $priority, $due]);
            flash('تمت إضافة المهمة');
        }
    } elseif ($action === 'status') {
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['planning', 'active', 'completed', 'on_hold'], true)) {
            $db->prepare('UPDATE projects SET status = ? WHERE id = ?')->execute([$status, $id]);
            flash('تم تحديث حالة المشروع');
        }
    }
    redirect('project.php?id=' . $id);
}

$tasks = $db->prepare(
    'SELECT t.*, u.full_name AS assignee FROM tasks t
     LEFT JOIN users u ON u.id = t.assigned_to WHERE t.project_id = ?
     ORDER BY FIELD(t.priority, "high", "medium", "low"), t.due_date'
);
$tasks->execute([$id]);
$columns = ['todo' => [], 'in_progress' => [], 'done' => []];
foreach ($tasks->fetchAll() as $t) {
    $columns[$t['status']][] = $t;
}
$total = array_sum(array_map('count', $columns));
$pct   = $total ? round(count($columns['done']) / $total * 100) : 0;

$pageTitle = 'إدارة المشاريع';
$active    = 'projects';
$scripts   = ['kanban.js'];
require __DIR__ . '/includes/header.php';
?>

<p><a class="back-link" href="projects.php"><?= icon('arrow') ?> جميع المشاريع</a></p>

<div class="card project-hero">
  <div class="card-head">
    <div>
      <h2><?= e($project['name']) ?></h2>
      <p class="muted"><?= e($project['description']) ?></p>
    </div>
    <?php if ($canEdit): ?>
      <form method="post" class="inline">
        <?= csrf_field() ?><input type="hidden" name="action" value="status">
        <select name="status" onchange="this.form.submit()">
          <?php foreach (['planning', 'active', 'completed', 'on_hold'] as $s): ?>
            <option value="<?= $s ?>" <?= $project['status'] === $s ? 'selected' : '' ?>><?= label($s) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    <?php else: ?>
      <span class="badge s-<?= $project['status'] ?>"><?= label($project['status']) ?></span>
    <?php endif; ?>
  </div>
  <div class="progress lg"><i style="width: <?= $pct ?>%" id="progressBar"></i></div>
  <div class="project-meta">
    <span id="progressText">نسبة الإنجاز: <?= $pct ?>%</span>
    <span><?= icon('building') ?> <?= e($project['department'] ?? '—') ?></span>
    <span><?= icon('user') ?> <?= e($project['owner']) ?></span>
    <?php if ($project['due_date']): ?><span><?= icon('clock') ?> <?= e($project['due_date']) ?></span><?php endif; ?>
  </div>
  <div class="members">
    <?php foreach ($members as $m): ?>
      <span class="avatar sm" title="<?= e($m['full_name']) ?>"><?= e(initials($m['full_name'])) ?></span>
    <?php endforeach; ?>
  </div>
</div>

<?php if ($canEdit): ?>
<form method="post" class="card form task-form" data-validate>
  <?= csrf_field() ?><input type="hidden" name="action" value="add_task">
  <input name="title" placeholder="عنوان المهمة الجديدة..." required maxlength="200">
  <select name="assigned_to">
    <option value="">غير مسندة</option>
    <?php foreach ($members as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['full_name']) ?></option><?php endforeach; ?>
  </select>
  <select name="priority">
    <option value="medium">أولوية متوسطة</option><option value="high">أولوية عالية</option><option value="low">أولوية منخفضة</option>
  </select>
  <input type="date" name="due_date">
  <button class="btn btn-primary">إضافة</button>
</form>
<?php endif; ?>

<div class="kanban" data-project="<?= $id ?>" data-editable="<?= $canEdit ? '1' : '0' ?>">
  <?php foreach (['todo' => 'task', 'in_progress' => 'progress', 'done' => 'check'] as $status => $ico): ?>
    <div class="kanban-col" data-status="<?= $status ?>">
      <h4><?= icon($ico) ?> <?= label($status) ?> <span class="count"><?= count($columns[$status]) ?></span></h4>
      <div class="kanban-list">
        <?php foreach ($columns[$status] as $t): ?>
          <div class="task" draggable="<?= $canEdit ? 'true' : 'false' ?>" data-id="<?= $t['id'] ?>">
            <strong><?= e($t['title']) ?></strong>
            <div class="task-meta">
              <span class="badge b-<?= $t['priority'] ?>"><?= label($t['priority']) ?></span>
              <?php if ($t['due_date']): ?><small class="meta-line"><?= icon('clock') ?> <?= e($t['due_date']) ?></small><?php endif; ?>
            </div>
            <small class="muted meta-line"><?= icon('user') ?> <?= e($t['assignee'] ?? 'غير مسندة') ?></small>
            <?php if ($canEdit): ?><button class="task-del" title="حذف المهمة" aria-label="حذف">×</button><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
