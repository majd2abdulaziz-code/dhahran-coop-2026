<?php
/**
 * واجهة برمجة المهام (JSON API)
 *   POST action=move   id, status  → نقل المهمة بين الأعمدة
 *   POST action=delete id          → حذف مهمة
 */
require_once __DIR__ . '/../includes/functions.php';
$user = require_login_api();
$db   = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'method not allowed'], 405);
}
verify_csrf();

$taskId = (int)($_POST['id'] ?? 0);

// التحقق من أن المستخدم عضو في مشروع المهمة (أو مدير)
$stmt = $db->prepare(
    'SELECT t.project_id,
            EXISTS(SELECT 1 FROM project_members pm WHERE pm.project_id = t.project_id AND pm.user_id = ?) AS member
     FROM tasks t WHERE t.id = ?'
);
$stmt->execute([$user['id'], $taskId]);
$row = $stmt->fetch();
if (!$row) json_out(['error' => 'المهمة غير موجودة'], 404);
if (!$row['member'] && $user['role'] !== 'admin') json_out(['error' => 'لا تملك الصلاحية'], 403);

$action = $_POST['action'] ?? '';
if ($action === 'move') {
    $status = $_POST['status'] ?? '';
    if (!in_array($status, ['todo', 'in_progress', 'done'], true)) {
        json_out(['error' => 'حالة غير صالحة'], 422);
    }
    $db->prepare('UPDATE tasks SET status = ? WHERE id = ?')->execute([$status, $taskId]);
} elseif ($action === 'delete') {
    $db->prepare('DELETE FROM tasks WHERE id = ?')->execute([$taskId]);
} else {
    json_out(['error' => 'إجراء غير معروف'], 400);
}

// إرجاع نسبة الإنجاز المحدثة
$p = $db->prepare('SELECT COUNT(*) AS total, SUM(status = "done") AS done FROM tasks WHERE project_id = ?');
$p->execute([$row['project_id']]);
$p = $p->fetch();
$pct = $p['total'] ? round($p['done'] / $p['total'] * 100) : 0;

json_out(['ok' => true, 'progress' => $pct]);
