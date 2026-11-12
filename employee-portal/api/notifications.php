<?php
/**
 * واجهة الإشعارات (JSON API) — تُستدعى دورياً من جميع الصفحات
 *   GET api/notifications.php?since=120
 *   تُرجع: إجمالي غير المقروء + الرسائل الجديدة (بعد since) مع اسم المرسل والمحادثة
 */
require_once __DIR__ . '/../includes/functions.php';
$user = require_login_api();
$uid  = (int)$user['id'];
$db   = db();

$since = (int)($_GET['since'] ?? 0);

// المحادثات التي فيها رسائل غير مقروءة (لقائمة الجرس)
$channels = user_channels($uid);
$total    = array_sum(array_column($channels, 'unread'));
$threads  = [];
$lastMsg  = $db->prepare(
    'SELECT m.body, m.created_at, u.full_name FROM messages m JOIN users u ON u.id = m.user_id
     WHERE m.channel_id = ? AND m.user_id <> ? ORDER BY m.id DESC LIMIT 1'
);
foreach ($channels as $c) {
    if ((int)$c['unread'] === 0) continue;
    $lastMsg->execute([$c['id'], $uid]);
    $lm = $lastMsg->fetch();
    $threads[] = [
        'channel' => (int)$c['id'],
        'direct'  => $c['type'] === 'direct',
        'name'    => $c['type'] === 'direct' ? $c['other_name'] : 'قناة ' . $c['name'],
        'sender'  => $lm['full_name'] ?? '',
        'preview' => mb_strimwidth($lm['body'] ?? '', 0, 70, '…', 'UTF-8'),
        'time'    => $lm ? date('H:i', strtotime($lm['created_at'])) : '',
        'count'   => (int)$c['unread'],
    ];
}

// أحدث رقم رسالة (يُستخدم كنقطة بداية عند أول تحميل للصفحة)
$latest = (int)$db->query('SELECT COALESCE(MAX(id), 0) FROM messages')->fetchColumn();

$items = [];
if ($since > 0) {
    // الرسائل الجديدة من الآخرين في محادثات المستخدم ولم تُقرأ بعد
    $stmt = $db->prepare(
        "SELECT m.id, m.body, m.channel_id, c.type, c.name AS channel_name,
                u.full_name AS sender, u.job_title
         FROM messages m
         JOIN channels c ON c.id = m.channel_id
         JOIN users u ON u.id = m.user_id
         LEFT JOIN channel_reads r ON r.channel_id = c.id AND r.user_id = :uid2
         WHERE m.id > :since AND m.user_id <> :uid3
           AND m.id > COALESCE(r.last_read_id, 0)
           AND " . CHANNEL_ACCESS_SQL . "
         ORDER BY m.id ASC LIMIT 10"
    );
    $stmt->execute(['since' => $since, 'uid' => $uid, 'uid2' => $uid, 'uid3' => $uid]);
    foreach ($stmt->fetchAll() as $m) {
        $items[] = [
            'id'      => (int)$m['id'],
            'channel' => (int)$m['channel_id'],
            'sender'  => $m['sender'],
            'title'   => $m['job_title'],
            'where'   => $m['type'] === 'direct' ? 'رسالة خاصة' : 'في قناة ' . $m['channel_name'],
            'direct'  => $m['type'] === 'direct',
            'preview' => mb_strimwidth($m['body'], 0, 90, '…', 'UTF-8'),
        ];
    }
}

json_out(['unread' => $total, 'latest' => $latest, 'items' => $items, 'threads' => $threads]);
