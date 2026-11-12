<p align="center"><a href="#english">English</a> · <a href="#arabic">العربية</a></p>

<a id="english"></a>

# Internal Employee Portal: Dhahran Municipality

The programming project I delivered during my 2026 co-op training in the IT Department. It gives municipality staff one place to communicate and follow their work, instead of spreading it across several applications.

> **Note:** All data shown is sample data. This portal is a training prototype and is not an official system of Dhahran Municipality.

**Video walkthrough:** [docs/walkthrough.mp4](docs/walkthrough.mp4) (54 seconds) · **Screenshots:** [docs/screenshots](docs/screenshots)

## Features

| Feature | Description | Files |
|---|---|---|
| Accounts and sign-in | Staff registration, secure sign-in, admin and employee roles | `index.php`, `register.php`, `logout.php` |
| Dashboard | Statistics, my tasks, upcoming activities, latest discussions | `dashboard.php` |
| Instant chat | Public channels and private conversations, refreshed every 3 seconds, unread counters | `chat.php`, `api/chat.php`, `assets/js/chat.js` |
| Notifications | Alerts showing the sender and conversation, notification bell, desktop notifications | `api/notifications.php`, `assets/js/app.js` |
| Light and dark mode | Toggle in the header; the choice is remembered | `assets/js/theme-init.js`, `assets/css/style.css` |
| Forums | Categories, search, topics and replies; authors and admins can delete | `forum.php`, `topic.php` |
| Activities calendar | Interactive monthly view; add and delete activities | `calendar.php`, `api/events.php`, `assets/js/calendar.js` |
| Project management | Projects and members, drag-and-drop task board, progress percentage | `projects.php`, `project.php`, `api/tasks.php`, `assets/js/kanban.js` |
| Staff directory | Search by name and department, online status | `directory.php` |

## Technologies

- **HTML5:** right-to-left page structure, `dialog` elements, forms
- **CSS3:** responsive layout (Grid and Flexbox), light and dark themes, IBM Plex Sans Arabic, SVG icons
- **JavaScript:** Fetch API, drag and drop, form validation
- **PHP 8:** server-side logic with PDO
- **MySQL / MariaDB:** 14 related tables with foreign keys

## Security controls

| Risk | Control |
|---|---|
| SQL injection | Prepared statements for every query, with emulated prepares disabled |
| Cross-site scripting (XSS) | All output escaped with `htmlspecialchars` and `textContent`, plus a strict Content Security Policy with no inline scripts |
| Cross-site request forgery (CSRF) | Token on every form and AJAX request; sign-out accepts POST only |
| Password theft | Passwords stored as bcrypt hashes |
| Password guessing | Sign-in is paused for 15 minutes after 5 failed attempts from the same email or address |
| Session hijacking | Session ID regenerated at sign-in, strict mode, `HttpOnly` and `SameSite` cookies, automatic sign-out after 30 minutes of inactivity |
| Account enumeration | Identical messages whether or not an email is registered, and constant-time password checks |
| Privilege escalation | Server-side checks for project membership, content ownership and admin role |
| Clickjacking | `X-Frame-Options: DENY` and `frame-ancestors 'none'` |
| Information disclosure | Generic error messages; `.htaccess` rules block the `config`, `database` and `includes` folders |

## Settings

Set through environment variables, without editing the code:

| Variable | Default | Purpose |
|---|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | `127.0.0.1`, `3306`, `dhahran_portal`, `root`, empty | Database connection |
| `ALLOW_REGISTRATION` | on | Set to `0` to close registration (public demo) |
| `DEMO_MODE` | off | Set to `1` to show a banner stating that all data is sample data |

## Running locally (XAMPP or MAMP)

1. Install XAMPP or MAMP and start Apache and MySQL.
2. Copy the `employee-portal` folder into `htdocs`.
3. In phpMyAdmin, import `database/schema.sql`.
4. Adjust the connection settings in `config/db.php` if needed.
5. Open `http://localhost/employee-portal/`.

Alternatively, with PHP and MySQL installed through Homebrew:

```bash
mysql -u root < database/schema.sql
php -S localhost:8000
```

The built-in PHP server ignores `.htaccess`; use it for local testing only.

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Administrator | admin@portal.test | Admin@123 |
| Employee | staff@portal.test | Staff@123 |

Change these passwords before any real use.

## Database structure

```
departments ─┬─< users ─┬─< messages >── channels ─┬─< channel_members
             │          ├─< channel_reads >────────┘
             │          ├─< forum_topics >── forum_categories
             │          │        └─< forum_replies
             │          ├─< events
             └─< projects ─┬─< project_members >── users
                           └─< tasks
login_attempts (sign-in throttling)
```

---

<a id="arabic"></a>

<div dir="rtl" align="right">

# بوابة التواصل الداخلي لموظفي بلدية الظهران

مشروع البرمجة الذي نفذته خلال التدريب التعاوني 2026 في إدارة تقنية المعلومات. وتجمع البوابة أدوات التواصل ومتابعة الأعمال لموظفي البلدية في مكان واحد، بدلًا من توزعها على عدة تطبيقات.

> **ملاحظة:** جميع البيانات المعروضة بيانات تجريبية. والبوابة نموذج تدريبي، وليست نظامًا رسميًا لبلدية الظهران.

**فيديو جولة في البوابة:** [docs/walkthrough.mp4](docs/walkthrough.mp4) (54 ثانية) · **الصور:** [docs/screenshots](docs/screenshots)

## المزايا

| الميزة | الوصف |
|---|---|
| الحسابات وتسجيل الدخول | تسجيل موظف جديد، ودخول آمن، وصلاحيات للمدير والموظف |
| الصفحة الرئيسية | إحصائيات عامة، ومهام الموظف، والأنشطة القادمة، وأحدث النقاشات |
| المحادثات الفورية | قنوات عامة ومحادثات خاصة تتحدث كل ثلاث ثوانٍ، مع عدد الرسائل غير المقروءة |
| التنبيهات | تنبيه يوضح اسم المرسل والمحادثة، وجرس للتنبيهات، وتنبيهات سطح المكتب |
| الوضع الليلي والنهاري | زر للتبديل في أعلى الصفحة، مع حفظ اختيار المستخدم |
| المنتديات | تصنيفات وبحث ومواضيع وردود، ويستطيع الكاتب والمدير الحذف |
| تقويم الأنشطة | عرض شهري تفاعلي، مع إضافة الأنشطة وحذفها |
| إدارة المشاريع | مشاريع وأعضاء، ولوحة مهام بالسحب والإفلات، ونسبة إنجاز لكل مشروع |
| دليل الموظفين | بحث بالاسم والإدارة، وعرض حالة الاتصال |

## التقنيات المستخدمة

- **HTML5:** هيكل الصفحات من اليمين إلى اليسار، والنوافذ المنبثقة، والنماذج.
- **CSS3:** تصميم يتكيف مع جميع الشاشات، ووضع ليلي ونهاري، وخط IBM Plex Sans Arabic، وأيقونات SVG.
- **JavaScript:** جلب البيانات دون إعادة تحميل الصفحة، والسحب والإفلات، والتحقق من النماذج.
- **PHP 8:** البرمجة الخلفية باستخدام PDO.
- **MySQL / MariaDB:** أربعة عشر جدولًا مرتبطة بمفاتيح أجنبية.

## الحماية الأمنية

| الخطر | طريقة الحماية |
|---|---|
| حقن قواعد البيانات | استعلامات مُجهّزة في جميع العمليات |
| حقن الأكواد في الصفحات | تنظيف جميع المخرجات قبل عرضها، وسياسة أمان للمحتوى تمنع تشغيل أي سكربت داخل الصفحة |
| تزوير الطلبات | رمز تحقق في كل نموذج وطلب، وتسجيل الخروج بطلب POST فقط |
| سرقة كلمات المرور | حفظ كلمات المرور مشفرة بخوارزمية bcrypt |
| تخمين كلمات المرور | إيقاف تسجيل الدخول 15 دقيقة بعد 5 محاولات خاطئة من البريد أو العنوان نفسه |
| سرقة الجلسة | تجديد رقم الجلسة عند الدخول، وحماية ملفات الارتباط، وإنهاء الجلسة تلقائيًا بعد 30 دقيقة من عدم النشاط |
| كشف الحسابات المسجلة | رسائل موحدة سواء كان البريد مسجلًا أم لا، ومدة تحقق ثابتة |
| تجاوز الصلاحيات | التحقق في الخادم من العضوية والملكية وصلاحية المدير قبل أي تعديل أو حذف |
| عرض البوابة داخل موقع آخر | منع ذلك عبر ترويسات الحماية في المتصفح |
| كشف معلومات النظام | رسائل خطأ عامة، ومنع الوصول المباشر إلى مجلدات الإعدادات وقاعدة البيانات |

## الإعدادات

تُضبط من متغيرات البيئة دون تعديل الكود:

| المتغير | القيمة الافتراضية | الاستخدام |
|---|---|---|
| `DB_HOST` و`DB_PORT` و`DB_NAME` و`DB_USER` و`DB_PASS` | `127.0.0.1` و`3306` و`dhahran_portal` و`root` وبدون كلمة مرور | الاتصال بقاعدة البيانات |
| `ALLOW_REGISTRATION` | مفعّل | القيمة `0` تغلق إنشاء الحسابات (نسخة العرض العامة) |
| `DEMO_MODE` | غير مفعّل | القيمة `1` تُظهر شريطًا يوضح أن البيانات تجريبية |

## التشغيل على الجهاز

1. تثبيت XAMPP أو MAMP، وتشغيل Apache وMySQL.
2. نسخ مجلد `employee-portal` إلى المجلد `htdocs`.
3. استيراد الملف `database/schema.sql` من phpMyAdmin.
4. تعديل بيانات الاتصال في `config/db.php` عند الحاجة.
5. فتح الرابط `http://localhost/employee-portal/`.

## الحسابات التجريبية

| الدور | البريد | كلمة المرور |
|---|---|---|
| مدير النظام | admin@portal.test | Admin@123 |
| موظف | staff@portal.test | Staff@123 |

يجب تغيير كلمات المرور قبل أي استخدام فعلي.

</div>
