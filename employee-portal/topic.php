<?php
/**
 * عرض موضوع في المنتدى مع الردود وإضافة رد / حذف
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$db   = db();
$id   = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare(
    'SELECT t.*, u.full_name, u.job_title, c.name AS category
     FROM forum_topics t JOIN users u ON u.id = t.user_id
     JOIN forum_categories c ON c.id = t.category_id WHERE t.id = ?'
);
$stmt->execute([$id]);
$topic = $stmt->fetch();
if (!$topic) {
    flash('الموضوع غير موجود', 'error');
    redirect('forum.php');
}

$canModerate = fn(int $ownerId) => $ownerId === (int)$user['id'] || $user['role'] === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'reply';

    if ($action === 'reply') {
        $body = trim($_POST['body'] ?? '');
        if (mb_strlen($body) < 2) {
            flash('لا يمكن إرسال رد فارغ', 'error');
        } else {
            $db->prepare('INSERT INTO forum_replies (topic_id, user_id, body) VALUES (?,?,?)')
               ->execute([$id, $user['id'], $body]);
            flash('تمت إضافة الرد');
        }
    } elseif ($action === 'delete_reply') {
        $r = $db->prepare('SELECT user_id FROM forum_replies WHERE id = ? AND topic_id = ?');
        $r->execute([(int)$_POST['reply_id'], $id]);
        $owner = $r->fetchColumn();
        if ($owner && $canModerate((int)$owner)) {
            $db->prepare('DELETE FROM forum_replies WHERE id = ?')->execute([(int)$_POST['reply_id']]);
            flash('تم حذف الرد');
        }
    } elseif ($action === 'delete_topic' && $canModerate((int)$topic['user_id'])) {
        $db->prepare('DELETE FROM forum_topics WHERE id = ?')->execute([$id]);
        flash('تم حذف الموضوع');
        redirect('forum.php');
    }
    redirect('topic.php?id=' . $id);
}

$replies = $db->prepare(
    'SELECT r.*, u.full_name, u.job_title FROM forum_replies r
     JOIN users u ON u.id = r.user_id WHERE r.topic_id = ? ORDER BY r.created_at'
);
$replies->execute([$id]);
$replies = $replies->fetchAll();

$pageTitle = 'المنتديات';
$active    = 'forum';
require __DIR__ . '/includes/header.php';
?>

<p><a class="back-link" href="forum.php"><?= icon('arrow') ?> العودة إلى المنتديات</a></p>

<article class="card post">
  <div class="post-head">
    <span class="avatar"><?= e(initials($topic['full_name'])) ?></span>
    <div>
      <strong><?= e($topic['full_name']) ?></strong>
      <small class="muted"><?= e($topic['job_title']) ?> · <?= fmt_dt($topic['created_at']) ?></small>
    </div>
    <span class="badge"><?= e($topic['category']) ?></span>
  </div>
  <h2><?= e($topic['title']) ?></h2>
  <div class="post-body"><?= nl2br(e($topic['body'])) ?></div>
  <?php if ($canModerate((int)$topic['user_id'])): ?>
    <form method="post" data-confirm="هل تريد حذف الموضوع وجميع ردوده؟">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete_topic">
      <button class="btn btn-danger sm">حذف الموضوع</button>
    </form>
  <?php endif; ?>
</article>

<h3><?= count($replies) ?> ردود</h3>
<?php foreach ($replies as $r): ?>
  <div class="card reply">
    <div class="post-head">
      <span class="avatar sm"><?= e(initials($r['full_name'])) ?></span>
      <div>
        <strong><?= e($r['full_name']) ?></strong>
        <small class="muted"><?= fmt_dt($r['created_at']) ?></small>
      </div>
      <?php if ($canModerate((int)$r['user_id'])): ?>
        <form method="post" data-confirm="حذف هذا الرد؟">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete_reply">
          <input type="hidden" name="reply_id" value="<?= $r['id'] ?>">
          <button class="link-danger">حذف</button>
        </form>
      <?php endif; ?>
    </div>
    <div class="post-body"><?= nl2br(e($r['body'])) ?></div>
  </div>
<?php endforeach; ?>

<form method="post" class="card form" data-validate>
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="reply">
  <label>أضف رداً <textarea name="body" rows="4" required minlength="2"></textarea></label>
  <div class="actions"><button class="btn btn-primary">إرسال الرد</button></div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
