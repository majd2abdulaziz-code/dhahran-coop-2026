<?php
/**
 * المنتديات: عرض المواضيع حسب التصنيف وإنشاء موضوع جديد
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$db   = db();

// ---- إنشاء موضوع جديد ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $cat   = (int)($_POST['category_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $body  = trim($_POST['body'] ?? '');

    $catOk = $db->prepare('SELECT 1 FROM forum_categories WHERE id = ?');
    $catOk->execute([$cat]);

    if (!$catOk->fetch()) {
        flash('التصنيف غير صالح', 'error');
    } elseif (mb_strlen($title) < 5 || mb_strlen($body) < 10) {
        flash('العنوان (5 أحرف على الأقل) والمحتوى (10 أحرف على الأقل) مطلوبان', 'error');
    } else {
        $db->prepare('INSERT INTO forum_topics (category_id, user_id, title, body) VALUES (?,?,?,?)')
           ->execute([$cat, $user['id'], $title, $body]);
        flash('تم نشر الموضوع بنجاح');
        redirect('topic.php?id=' . $db->lastInsertId());
    }
    redirect('forum.php');
}

$categories = $db->query(
    'SELECT c.*, (SELECT COUNT(*) FROM forum_topics t WHERE t.category_id = c.id) AS topics
     FROM forum_categories c ORDER BY c.id'
)->fetchAll();

// ---- تصفية وبحث ----
$catFilter = (int)($_GET['cat'] ?? 0);
$search    = trim($_GET['q'] ?? '');
$where     = [];
$params    = [];
if ($catFilter) { $where[] = 't.category_id = ?'; $params[] = $catFilter; }
if ($search !== '') { $where[] = '(t.title LIKE ? OR t.body LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }

$sql = 'SELECT t.id, t.title, t.created_at, u.full_name, c.name AS category,
               (SELECT COUNT(*) FROM forum_replies r WHERE r.topic_id = t.id) AS replies,
               (SELECT MAX(created_at) FROM forum_replies r WHERE r.topic_id = t.id) AS last_reply
        FROM forum_topics t
        JOIN users u ON u.id = t.user_id
        JOIN forum_categories c ON c.id = t.category_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY COALESCE(last_reply, t.created_at) DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$topics = $stmt->fetchAll();

$pageTitle = 'المنتديات';
$active    = 'forum';
require __DIR__ . '/includes/header.php';
?>

<div class="toolbar">
  <form class="search-box" method="get"><?= icon('search') ?>
    <?php if ($catFilter): ?><input type="hidden" name="cat" value="<?= $catFilter ?>"><?php endif; ?>
    <input name="q" placeholder="ابحث في المواضيع..." value="<?= e($search) ?>">
  </form>
  <button class="btn btn-primary" data-open="topicModal"><?= icon('plus') ?> موضوع جديد</button>
</div>

<div class="chips">
  <a class="chip <?= !$catFilter ? 'active' : '' ?>" href="forum.php">الكل</a>
  <?php foreach ($categories as $c): ?>
    <a class="chip <?= $catFilter === (int)$c['id'] ? 'active' : '' ?>" href="?cat=<?= $c['id'] ?>" title="<?= e($c['description']) ?>">
      <?= e($c['name']) ?> <small>(<?= $c['topics'] ?>)</small>
    </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <table class="table">
    <thead><tr><th>الموضوع</th><th>التصنيف</th><th>الكاتب</th><th>الردود</th><th>آخر نشاط</th></tr></thead>
    <tbody>
    <?php if (!$topics): ?>
      <tr><td colspan="5" class="muted center">لا توجد مواضيع</td></tr>
    <?php endif; ?>
    <?php foreach ($topics as $t): ?>
      <tr>
        <td><a href="topic.php?id=<?= $t['id'] ?>"><strong><?= e($t['title']) ?></strong></a></td>
        <td><span class="badge"><?= e($t['category']) ?></span></td>
        <td><?= e($t['full_name']) ?></td>
        <td><?= $t['replies'] ?></td>
        <td class="muted"><?= fmt_dt($t['last_reply'] ?? $t['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- نافذة موضوع جديد -->
<dialog id="topicModal" class="modal">
  <form method="post" class="form" data-validate>
    <?= csrf_field() ?>
    <h3>موضوع جديد</h3>
    <label>التصنيف
      <select name="category_id" required>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $catFilter === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>العنوان <input name="title" required minlength="5" maxlength="200"></label>
    <label>المحتوى <textarea name="body" rows="6" required minlength="10"></textarea></label>
    <div class="actions">
      <button type="button" class="btn" data-close>إلغاء</button>
      <button class="btn btn-primary">نشر</button>
    </div>
  </form>
</dialog>

<?php require __DIR__ . '/includes/footer.php'; ?>
