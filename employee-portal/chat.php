<?php
/**
 * الدردشة الفورية: القنوات العامة + المحادثات الخاصة بين الموظفين
 * تُجلب القوائم والرسائل عبر AJAX من api/chat.php
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login();

// فتح محادثة خاصة مباشرة من دليل الموظفين: chat.php?dm=5
if (isset($_GET['dm'])) {
    $other = db()->prepare('SELECT id FROM users WHERE id = ?');
    $other->execute([(int)$_GET['dm']]);
    if (($oid = (int)$other->fetchColumn()) && $oid !== (int)$user['id']) {
        redirect('chat.php?c=' . direct_channel((int)$user['id'], $oid));
    }
    redirect('chat.php');
}

// قائمة الموظفين لبدء محادثة خاصة
$people = db()->prepare(
    'SELECT u.id, u.full_name, u.job_title, d.name AS department,
            (u.last_seen >= NOW() - INTERVAL 5 MINUTE) AS online
     FROM users u LEFT JOIN departments d ON d.id = u.department_id
     WHERE u.id <> ? ORDER BY online DESC, u.full_name'
);
$people->execute([$user['id']]);
$people = $people->fetchAll();

$pageTitle = 'الدردشة الفورية';
$pageDesc  = 'تواصل مع زملائك عبر القنوات العامة أو المحادثات الخاصة';
$active    = 'chat';
$scripts   = ['chat.js'];
require __DIR__ . '/includes/header.php';
?>

<div class="chat" id="chat" data-open="<?= (int)($_GET['c'] ?? 0) ?>">
  <!-- قائمة المحادثات -->
  <aside class="chat-side">
    <div class="chat-side-section">
      <h4>القنوات العامة</h4>
      <div id="publicList" class="thread-list"></div>
    </div>
    <div class="chat-side-section">
      <h4>المحادثات الخاصة</h4>
      <div id="directList" class="thread-list"><p class="empty">لا توجد محادثات خاصة بعد</p></div>
    </div>
    <div class="chat-side-section">
      <h4>بدء محادثة جديدة</h4>
      <div class="search-box"><?= icon('search') ?><input id="peopleFilter" placeholder="ابحث عن موظف..."></div>
      <div class="thread-list" id="peopleList">
        <?php foreach ($people as $p): ?>
          <button class="thread person-item" data-user="<?= $p['id'] ?>" data-search="<?= e($p['full_name'] . ' ' . $p['job_title'] . ' ' . $p['department']) ?>">
            <span class="avatar sm <?= $p['online'] ? 'is-online' : '' ?>"><?= e(initials($p['full_name'])) ?></span>
            <span class="thread-text">
              <strong><?= e($p['full_name']) ?></strong>
              <small><?= e($p['job_title'] ?: ($p['department'] ?? '')) ?></small>
            </span>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
  </aside>

  <!-- منطقة الرسائل -->
  <section class="chat-main">
    <header class="chat-head">
      <button class="icon-btn chat-back" id="chatBack" type="button" aria-label="رجوع للمحادثات"><?= icon('arrow') ?></button>
      <span class="avatar" id="chAvatar"><?= icon('hash') ?></span>
      <div>
        <strong id="chName">اختر محادثة</strong>
        <small id="chDesc" class="muted"></small>
      </div>
    </header>
    <div class="chat-messages" id="messages" aria-live="polite">
      <p class="empty">اختر قناة أو موظفاً من القائمة لبدء المحادثة</p>
    </div>
    <form class="chat-form" id="chatForm" autocomplete="off">
      <input id="msgInput" maxlength="1000" placeholder="اكتب رسالتك..." required disabled>
      <button class="btn btn-primary" type="submit" disabled aria-label="إرسال"><?= icon('send') ?><span>إرسال</span></button>
    </form>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
