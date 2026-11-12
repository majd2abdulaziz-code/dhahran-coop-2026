<?php
/**
 * إعدادات التطبيق العامة
 * يمكن تغيير أي قيمة من متغيرات البيئة دون تعديل الكود.
 */

// السماح بإنشاء حسابات جديدة (يُغلق في نسخة العرض العامة: ALLOW_REGISTRATION=0)
define('ALLOW_REGISTRATION', getenv('ALLOW_REGISTRATION') !== '0');

// نسخة العرض: تُظهر شريطًا يوضح أن البيانات تجريبية (DEMO_MODE=1)
define('DEMO_MODE', getenv('DEMO_MODE') === '1');

// إنهاء الجلسة بعد مدة عدم نشاط (بالثواني)
define('SESSION_IDLE_SECONDS', 30 * 60);

// الحد من محاولات الدخول الخاطئة: عدد المحاولات خلال المدة (بالدقائق)
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_WINDOW_MINUTES', 15);
