<?php
/**
 * واجهة برمجة الدردشة (JSON API)
 *   GET  api/chat.php?channel=1&after=0   → جلب الرسائل الأحدث من after (ويُعلَّم كمقروء)
 *   GET  api/chat.php?dm=5                → فتح محادثة خاصة مع الموظف رقم 5
 *   GET  api/chat.php?list=1              → قائمة القنوات والمحادثات مع عدد غير المقروء
 *   POST api/chat.php  (channel, body)     → إرسال رسالة جديدة
 */
require_once __DIR__ . '/../includes/functions.php';
$user = require_login_api();
$uid  = (int)$user['id'];
$db   = db();

// ---------------- إرسال رسالة ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $channel = (int)($_POST['channel'] ?? 0);
    $body    = trim($_POST['body'] ?? '');

    if ($body === '' || mb_strlen($body) > 1000) {
        json_out(['error' => 'الرسالة فارغة أو تتجاوز 1000 حرف'], 422);
    }
    if (!can_access_channel($uid, $channel)) {
        json_out(['error' => 'لا تملك صلاحية الإرسال في هذه المحادثة'], 403);
    }
    $db->prepare('INSERT INTO messages (channel_id, user_id, body) VALUES (?,?,?)')
       ->execute([$channel, $uid, $body]);
    $id = (int)$db->lastInsertId();
    mark_read($uid, $channel, $id);
    json_out(['ok' => true, 'id' => $id]);
}

// ---------------- فتح محادثة خاصة ----------------
if (isset($_GET['dm'])) {
    $other = (int)$_GET['dm'];
    $stmt  = $db->prepare('SELECT id, full_name, job_title FROM users WHERE id = ?');
    $stmt->execute([$other]);
    $person = $stmt->fetch();
    if (!$person || $other === $uid) {
        json_out(['error' => 'الموظف غير موجود'], 404);
    }
    json_out(['channel' => direct_channel($uid, $other), 'name' => $person['full_name'], 'title' => $person['job_title']]);
}

// ---------------- قائمة المحادثات ----------------
if (isset($_GET['list'])) {
    $list = array_map(fn($c) => [
        'id'     => (int)$c['id'],
        'type'   => $c['type'],
        'name'   => $c['type'] === 'direct' ? $c['other_name'] : $c['name'],
        'other'  => $c['other_id'] ? (int)$c['other_id'] : null,
        'online' => (bool)$c['other_online'],
        'unread' => (int)$c['unread'],
    ], user_channels($uid));
    json_out(['channels' => $list]);
}

// ---------------- جلب الرسائل ----------------
$channel = (int)($_GET['channel'] ?? 0);
$after   = (int)($_GET['after'] ?? 0);

if (!can_access_channel($uid, $channel)) {
    json_out(['error' => 'لا تملك صلاحية الوصول'], 403);
}

$select = 'SELECT m.id, m.body, m.created_at, m.user_id, u.full_name, u.job_title, d.name AS department
           FROM messages m JOIN users u ON u.id = m.user_id
           LEFT JOIN departments d ON d.id = u.department_id';

if ($after === 0) {
    // أول تحميل: آخر 50 رسالة
    $stmt = $db->prepare("SELECT * FROM ($select WHERE m.channel_id = ? ORDER BY m.id DESC LIMIT 50) x ORDER BY id ASC");
    $stmt->execute([$channel]);
} else {
    // التحديث الدوري: الرسائل الجديدة فقط
    $stmt = $db->prepare("$select WHERE m.channel_id = ? AND m.id > ? ORDER BY m.id ASC LIMIT 100");
    $stmt->execute([$channel, $after]);
}
$rows = $stmt->fetchAll();

// تعليم الرسائل كمقروءة
if ($rows) {
    mark_read($uid, $channel, (int)end($rows)['id']);
}

json_out(['messages' => array_map(fn($r) => [
    'id'    => (int)$r['id'],
    'body'  => $r['body'],                 // يُهرَّب في JavaScript عبر textContent
    'time'  => date('H:i', strtotime($r['created_at'])),
    'date'  => date('Y/m/d', strtotime($r['created_at'])),
    'name'  => $r['full_name'],
    'role'  => $r['job_title'] ?: ($r['department'] ?? ''),
    'mine'  => (int)$r['user_id'] === $uid,
], $rows)]);
