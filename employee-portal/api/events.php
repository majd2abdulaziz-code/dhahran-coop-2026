<?php
/**
 * واجهة برمجة الأنشطة (JSON API)
 *   GET  api/events.php?month=2026-09       → أنشطة الشهر
 *   POST api/events.php  action=create      → إضافة نشاط
 *   POST api/events.php  action=delete&id=  → حذف نشاط (المنشئ أو المدير)
 */
require_once __DIR__ . '/../includes/functions.php';
$user = require_login_api();
$db   = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        $stmt = $db->prepare('SELECT created_by FROM events WHERE id = ?');
        $stmt->execute([(int)$_POST['id']]);
        $owner = $stmt->fetchColumn();
        if (!$owner) json_out(['error' => 'غير موجود'], 404);
        if ((int)$owner !== (int)$user['id'] && $user['role'] !== 'admin') {
            json_out(['error' => 'لا تملك صلاحية الحذف'], 403);
        }
        $db->prepare('DELETE FROM events WHERE id = ?')->execute([(int)$_POST['id']]);
        json_out(['ok' => true]);
    }

    // ---- إنشاء ----
    $title    = trim($_POST['title'] ?? '');
    $date     = $_POST['event_date'] ?? '';
    $time     = $_POST['start_time'] ?? '';
    $category = $_POST['category'] ?? 'meeting';

    $validDate = DateTime::createFromFormat('Y-m-d', $date);
    if ($title === '' || !$validDate || $validDate->format('Y-m-d') !== $date) {
        json_out(['error' => 'العنوان والتاريخ مطلوبان'], 422);
    }
    if (!in_array($category, ['meeting', 'training', 'event', 'holiday'], true)) {
        $category = 'meeting';
    }
    if ($time !== '' && !preg_match('/^\d{2}:\d{2}$/', $time)) {
        $time = '';
    }

    $db->prepare(
        'INSERT INTO events (title, description, location, event_date, start_time, category, created_by)
         VALUES (?,?,?,?,?,?,?)'
    )->execute([
        mb_substr($title, 0, 150),
        trim($_POST['description'] ?? '') ?: null,
        trim($_POST['location'] ?? '') ?: null,
        $date,
        $time ?: null,
        $category,
        $user['id'],
    ]);
    json_out(['ok' => true, 'id' => (int)$db->lastInsertId()]);
}

// ---- GET: أنشطة الشهر ----
$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$start = $month . '-01';
$end   = date('Y-m-t', strtotime($start));

$stmt = $db->prepare(
    'SELECT e.id, e.title, e.description, e.location, e.event_date, e.category, e.created_by,
            TIME_FORMAT(e.start_time, "%H:%i") AS start_time, u.full_name AS creator
     FROM events e JOIN users u ON u.id = e.created_by
     WHERE e.event_date BETWEEN ? AND ? ORDER BY e.event_date, e.start_time'
);
$stmt->execute([$start, $end]);
json_out(['events' => $stmt->fetchAll()]);
