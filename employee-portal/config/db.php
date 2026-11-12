<?php
/**
 * إعدادات الاتصال بقاعدة البيانات
 * ---------------------------------------------------------------
 * يتم إنشاء اتصال واحد (PDO) واستخدامه في جميع الصفحات.
 * عدّل القيم أدناه بما يتوافق مع خادم MySQL لديك (XAMPP / MAMP).
 */

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'dhahran_portal');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

function db(): PDO
{
    static $pdo = null;              // نمط Singleton: اتصال واحد لكل طلب
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // رمي استثناء عند الخطأ
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,                  // استعلامات مُجهزة حقيقية ضد SQL Injection
            ]);
        } catch (PDOException $e) {
            // لا نعرض تفاصيل الخطأ للمستخدم لأسباب أمنية
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            exit('تعذر الاتصال بقاعدة البيانات. تأكد من إعدادات config/db.php');
        }
    }
    return $pdo;
}
