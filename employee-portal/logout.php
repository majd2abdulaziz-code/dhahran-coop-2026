<?php
/**
 * تسجيل الخروج: إنهاء الجلسة بالكامل
 */
require_once __DIR__ . '/includes/functions.php';

// الخروج بطلب POST فقط مع رمز التحقق، حتى لا يُخرج رابط خارجي المستخدم دون علمه
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(current_user() ? 'dashboard.php' : 'index.php');
}
verify_csrf();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('Location: index.php');
exit;
