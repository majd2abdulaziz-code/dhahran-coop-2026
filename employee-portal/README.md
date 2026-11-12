# بوابة التواصل الداخلي لموظفي بلدية الظهران

مشروع البرمجة الذي نفذته في التدريب التعاوني 2026 بإدارة تقنية المعلومات.
فكرته بسيطة: مكان واحد يتواصل فيه الموظفون ويتابعون أعمالهم، بدل أن تتوزع على أكثر من تطبيق.

صور كل الصفحات موجودة في مجلد [`docs/screenshots`](docs/screenshots).

## المزايا

| الميزة | الوصف | الملفات |
|---|---|---|
| تسجيل الدخول والحسابات | تسجيل موظف جديد، دخول آمن، أدوار (مدير / موظف) | `index.php`, `register.php`, `logout.php` |
| لوحة التحكم | إحصائيات، مهامي، الأنشطة القادمة، أحدث النقاشات | `dashboard.php` |
| الدردشة الفورية | قنوات عامة + محادثات خاصة بين الموظفين، تحديث تلقائي كل 3 ثوانٍ، عدد الرسائل غير المقروءة | `chat.php`, `api/chat.php`, `assets/js/chat.js` |
| الإشعارات اللحظية | تنبيه يوضح اسم المرسل ومكان الرسالة (خاصة / قناة)، جرس إشعارات، شارات، إشعارات سطح المكتب | `api/notifications.php`, `assets/js/app.js` |
| الوضع الليلي والنهاري | تبديل بزر في الترويسة ويُحفظ اختيار المستخدم | `includes/head.php`, `assets/css/style.css` |
| المنتديات | تصنيفات، بحث، مواضيع وردود، حذف للكاتب والمدير | `forum.php`, `topic.php` |
| تقويم الأنشطة | عرض شهري تفاعلي، إضافة وحذف الأنشطة | `calendar.php`, `api/events.php`, `assets/js/calendar.js` |
| إدارة المشاريع | مشاريع وأعضاء، لوحة Kanban بالسحب والإفلات، نسبة إنجاز | `projects.php`, `project.php`, `api/tasks.php`, `assets/js/kanban.js` |
| دليل الموظفين | بحث بالاسم والإدارة، حالة الاتصال | `directory.php` |

## التقنيات المستخدمة

- **HTML5**: هيكل الصفحات (RTL، عناصر `dialog`، نماذج)
- **CSS3**: تصميم متجاوب (Grid / Flexbox)، وضع ليلي/نهاري، خط IBM Plex Sans Arabic، أيقونات SVG
- **JavaScript**: Fetch API، السحب والإفلات، التحقق من النماذج
- **PHP 8**: المعالجة الخلفية باستخدام PDO
- **MySQL / MariaDB**: 13 جدولاً مترابطة بمفاتيح أجنبية

## الحماية الأمنية المطبقة

- تشفير كلمات المرور بـ `password_hash` (bcrypt)
- استعلامات مُجهّزة (Prepared Statements) ضد **SQL Injection**
- تهريب جميع المخرجات بـ `htmlspecialchars` و `textContent` ضد **XSS**
- رمز **CSRF** في جميع النماذج وطلبات AJAX
- `session_regenerate_id` عند الدخول ضد **Session Fixation**
- كوكي الجلسة `HttpOnly` و `SameSite`
- التحقق من الصلاحيات في الخادم (عضو المشروع / صاحب المنشور / المدير)
- رسائل خطأ عامة لا تكشف تفاصيل النظام

## التشغيل على MacBook (MAMP أو XAMPP)

1. ثبّت **XAMPP** من apachefriends.org (أو **MAMP** من mamp.info) وشغّل Apache و MySQL.
2. انسخ مجلد `dhahran-portal` إلى:
   - XAMPP: `/Applications/XAMPP/htdocs/`
   - MAMP: `/Applications/MAMP/htdocs/`
3. افتح phpMyAdmin (`http://localhost/phpmyadmin`) ← تبويب **Import** ← اختر `database/schema.sql` ← **Go**.
4. عدّل بيانات الاتصال في `config/db.php` عند الحاجة:
   - XAMPP: المستخدم `root` بدون كلمة مرور (الافتراضي)
   - MAMP: المستخدم `root` وكلمة المرور `root`، والمنفذ `8889`
5. افتح `http://localhost/dhahran-portal/` (أو `http://localhost:8888/dhahran-portal/` في MAMP).

**طريقة بديلة سريعة** (إذا كان PHP و MySQL مثبتين عبر Homebrew):

```bash
mysql -u root < database/schema.sql
php -S localhost:8000
```

## حسابات التجربة

| الدور | البريد | كلمة المرور |
|---|---|---|
| مدير النظام | admin@portal.test | Admin@123 |
| موظف | staff@portal.test | Staff@123 |

> غيّر كلمات المرور قبل أي استخدام فعلي.

## هيكل قاعدة البيانات

```
departments ─┬─< users ─┬─< messages >── channels ─┬─< channel_members
             │          ├─< channel_reads >────────┘
             │          ├─< forum_topics >── forum_categories
             │          │        └─< forum_replies
             │          ├─< events
             └─< projects ─┬─< project_members >── users
                           └─< tasks
```
