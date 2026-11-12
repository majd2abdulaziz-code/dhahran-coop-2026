<?php
/**
 * الدوال المساعدة العامة: الجلسات، الحماية، التحقق من الدخول
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/icons.php';

// ---------- ترويسات الحماية في المتصفح ----------
if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data:; connect-src 'self'; object-src 'none'; base-uri 'self'; "
        . "form-action 'self'; frame-ancestors 'none'");
    header('X-Frame-Options: DENY');                 // منع عرض البوابة داخل موقع آخر
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

// ---------- إعداد جلسة آمنة ----------
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');      // رفض أرقام الجلسات غير الصادرة من الخادم
    session_set_cookie_params([
        'httponly' => true,       // منع JavaScript من قراءة الكوكي (حماية من XSS)
        'samesite' => 'Lax',      // حماية إضافية من CSRF
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();

    // إنهاء الجلسة تلقائيًا بعد مدة عدم النشاط
    $now = time();
    if (!empty($_SESSION['user_id']) && isset($_SESSION['last_activity'])
        && $now - $_SESSION['last_activity'] > SESSION_IDLE_SECONDS) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'] = ['msg' => 'انتهت الجلسة لعدم النشاط، سجّل الدخول من جديد', 'type' => 'error'];
    }
    $_SESSION['last_activity'] = $now;
}

/* ---------- الحد من محاولات الدخول الخاطئة ---------- */

/** هل تجاوز هذا البريد أو هذا العنوان الحد المسموح من المحاولات الخاطئة؟ */
function login_locked(string $email, string $ip): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE (email = ? OR ip = ?) AND attempted_at > NOW() - INTERVAL ' . (int)LOGIN_WINDOW_MINUTES . ' MINUTE'
    );
    $stmt->execute([mb_strtolower($email), $ip]);
    return (int)$stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

/** تسجيل محاولة دخول خاطئة */
function record_failed_login(string $email, string $ip): void
{
    db()->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')
        ->execute([mb_substr(mb_strtolower($email), 0, 190), $ip]);
}

/** مسح المحاولات الخاطئة بعد دخول ناجح */
function clear_failed_logins(string $email): void
{
    db()->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([mb_strtolower($email)]);
}

/** تهريب المخرجات لمنع هجمات XSS */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** توليد رمز CSRF مرة واحدة لكل جلسة */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** حقل مخفي يحتوي رمز CSRF لاستخدامه داخل النماذج */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** التحقق من رمز CSRF في طلبات POST */
function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('انتهت صلاحية الطلب، أعد تحميل الصفحة.');
    }
}

/** المستخدم الحالي أو null */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $stmt = db()->prepare(
                'SELECT u.*, d.name AS department FROM users u
                 LEFT JOIN departments d ON d.id = u.department_id WHERE u.id = ?'
            );
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
        }
    }
    return $user;
}

/** حماية الصفحات: تحويل غير المسجلين لصفحة الدخول */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: index.php');
        exit;
    }
    // تحديث آخر ظهور (لإظهار المتصلين الآن)
    db()->prepare('UPDATE users SET last_seen = NOW() WHERE id = ?')->execute([$user['id']]);
    return $user;
}

/** نسخة API من require_login: تُرجع JSON بدلاً من التحويل */
function require_login_api(): array
{
    $user = current_user();
    if (!$user) {
        json_out(['error' => 'unauthorized'], 401);
    }
    db()->prepare('UPDATE users SET last_seen = NOW() WHERE id = ?')->execute([$user['id']]);
    return $user;
}

/** إرسال استجابة JSON وإنهاء التنفيذ */
function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** رسائل تنبيه مؤقتة (Flash) تظهر مرة واحدة */
function flash(string $msg, string $type = 'success'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function get_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** إعادة التوجيه */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** أول حرف من الاسم لاستخدامه في الصورة الرمزية */
function initials(string $name): string
{
    return mb_substr(trim($name), 0, 1, 'UTF-8');
}

/** ترجمة القيم إلى العربية لعرضها */
function label(string $key): string
{
    static $map = [
        'planning' => 'تخطيط', 'active' => 'قيد التنفيذ', 'completed' => 'مكتمل', 'on_hold' => 'متوقف',
        'todo' => 'للتنفيذ', 'in_progress' => 'جارٍ العمل', 'done' => 'منجز',
        'low' => 'منخفضة', 'medium' => 'متوسطة', 'high' => 'عالية',
        'meeting' => 'اجتماع', 'training' => 'تدريب', 'event' => 'فعالية', 'holiday' => 'إجازة',
        'admin' => 'مدير نظام', 'employee' => 'موظف',
    ];
    return $map[$key] ?? $key;
}

/** تنسيق التاريخ والوقت بشكل مختصر */
function fmt_dt(string $dt): string
{
    return date('Y/m/d - H:i', strtotime($dt));
}

/* =====================================================================
   دوال الدردشة والإشعارات
   ===================================================================== */

/** شرط SQL: القنوات التي يحق للمستخدم الوصول إليها (العامة + محادثاته الخاصة) */
const CHANNEL_ACCESS_SQL = "(c.type = 'public' OR EXISTS (
    SELECT 1 FROM channel_members cm WHERE cm.channel_id = c.id AND cm.user_id = :uid))";

/** التحقق من صلاحية الوصول إلى قناة */
function can_access_channel(int $userId, int $channelId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM channels c WHERE c.id = :cid AND ' . CHANNEL_ACCESS_SQL);
    $stmt->execute(['cid' => $channelId, 'uid' => $userId]);
    return (bool)$stmt->fetchColumn();
}

/**
 * قائمة القنوات والمحادثات الخاصة مع عدد الرسائل غير المقروءة لكل منها
 * للمحادثة الخاصة يُعرض اسم الطرف الآخر بدلاً من اسم القناة
 */
function user_channels(int $userId): array
{
    $sql = "SELECT c.id, c.type, c.name, c.description,
                   other.id AS other_id, other.full_name AS other_name, other.job_title AS other_title,
                   (other.last_seen >= NOW() - INTERVAL 5 MINUTE) AS other_online,
                   (SELECT COUNT(*) FROM messages m
                     WHERE m.channel_id = c.id AND m.user_id <> :uid2
                       AND m.id > COALESCE(r.last_read_id, 0)) AS unread,
                   (SELECT MAX(m2.id) FROM messages m2 WHERE m2.channel_id = c.id) AS last_msg
            FROM channels c
            LEFT JOIN channel_reads r ON r.channel_id = c.id AND r.user_id = :uid3
            LEFT JOIN channel_members om ON om.channel_id = c.id AND c.type = 'direct' AND om.user_id <> :uid4
            LEFT JOIN users other ON other.id = om.user_id
            WHERE " . CHANNEL_ACCESS_SQL . "
            ORDER BY c.type DESC, last_msg DESC, c.id";
    $stmt = db()->prepare($sql);
    $stmt->execute(['uid' => $userId, 'uid2' => $userId, 'uid3' => $userId, 'uid4' => $userId]);
    return $stmt->fetchAll();
}

/** تحديث آخر رسالة مقروءة في قناة */
function mark_read(int $userId, int $channelId, int $lastId): void
{
    db()->prepare(
        'INSERT INTO channel_reads (user_id, channel_id, last_read_id) VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE last_read_id = GREATEST(last_read_id, VALUES(last_read_id))'
    )->execute([$userId, $channelId, $lastId]);
}

/** فتح (أو إنشاء) محادثة خاصة بين موظفَين وإرجاع رقمها */
function direct_channel(int $a, int $b): int
{
    $key = min($a, $b) . '-' . max($a, $b);
    $db  = db();
    $stmt = $db->prepare("SELECT id FROM channels WHERE direct_key = ?");
    $stmt->execute([$key]);
    if ($id = $stmt->fetchColumn()) {
        return (int)$id;
    }
    $db->beginTransaction();
    $db->prepare("INSERT INTO channels (type, direct_key) VALUES ('direct', ?)")->execute([$key]);
    $id = (int)$db->lastInsertId();
    $db->prepare('INSERT INTO channel_members (channel_id, user_id) VALUES (?,?), (?,?)')->execute([$id, $a, $id, $b]);
    $db->commit();
    return $id;
}
