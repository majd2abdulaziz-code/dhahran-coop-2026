-- =====================================================================
--  بوابة تواصل موظفي بلدية الظهران
--  ملف بناء قاعدة البيانات (MySQL / MariaDB)
--  إعداد: مجد عبد العزيز إبراهيم - التدريب التعاوني 2026
-- =====================================================================

SET NAMES utf8mb4;   -- مهم: لضمان حفظ النصوص العربية بشكل صحيح

CREATE DATABASE IF NOT EXISTS dhahran_portal
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dhahran_portal;

-- حذف الجداول القديمة بترتيب يراعي المفاتيح الأجنبية
DROP TABLE IF EXISTS login_attempts, tasks, project_members, projects, events,
                     forum_replies, forum_topics, forum_categories,
                     channel_reads, channel_members, messages, channels,
                     users, departments;

-- ---------------------------------------------------------------------
-- 1) الإدارات
-- ---------------------------------------------------------------------
CREATE TABLE departments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2) الموظفون (المستخدمون)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(120) NOT NULL,
  email          VARCHAR(150) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,           -- كلمة المرور مشفرة (bcrypt)
  job_title      VARCHAR(120) DEFAULT NULL,
  department_id  INT UNSIGNED DEFAULT NULL,
  role           ENUM('admin','employee') NOT NULL DEFAULT 'employee',
  last_seen      DATETIME DEFAULT NULL,           -- لإظهار حالة الاتصال
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3) الدردشة الفورية: القنوات والرسائل
-- ---------------------------------------------------------------------
-- type = public: قناة عامة لجميع الموظفين | direct: محادثة خاصة بين موظفَين
CREATE TABLE channels (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type        ENUM('public','direct') NOT NULL DEFAULT 'public',
  name        VARCHAR(80) DEFAULT NULL,
  description VARCHAR(200) DEFAULT NULL,
  direct_key  VARCHAR(40) DEFAULT NULL UNIQUE      -- مثال: "3-7" يمنع تكرار المحادثة الخاصة
) ENGINE=InnoDB;

-- أعضاء المحادثات الخاصة
CREATE TABLE channel_members (
  channel_id  INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  PRIMARY KEY (channel_id, user_id),
  FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE messages (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  channel_id  INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  body        TEXT NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  INDEX idx_channel_id (channel_id, id)            -- لتسريع جلب الرسائل الجديدة
) ENGINE=InnoDB;

-- آخر رسالة قرأها كل موظف في كل قناة (لحساب الرسائل غير المقروءة والإشعارات)
CREATE TABLE channel_reads (
  user_id      INT UNSIGNED NOT NULL,
  channel_id   INT UNSIGNED NOT NULL,
  last_read_id INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, channel_id),
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4) المنتديات: التصنيفات، المواضيع، الردود
-- ---------------------------------------------------------------------
CREATE TABLE forum_categories (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE forum_topics (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id  INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  title        VARCHAR(200) NOT NULL,
  body         TEXT NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)     REFERENCES users(id)            ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE forum_replies (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id    INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  body        TEXT NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)  REFERENCES users(id)        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5) تقويم الأنشطة
-- ---------------------------------------------------------------------
CREATE TABLE events (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(150) NOT NULL,
  description  TEXT DEFAULT NULL,
  location     VARCHAR(150) DEFAULT NULL,
  event_date   DATE NOT NULL,
  start_time   TIME DEFAULT NULL,
  category     ENUM('meeting','training','event','holiday') NOT NULL DEFAULT 'meeting',
  created_by   INT UNSIGNED NOT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_event_date (event_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6) إدارة المشاريع: المشاريع، الأعضاء، المهام
-- ---------------------------------------------------------------------
CREATE TABLE projects (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(150) NOT NULL,
  description   TEXT DEFAULT NULL,
  department_id INT UNSIGNED DEFAULT NULL,
  owner_id      INT UNSIGNED NOT NULL,
  status        ENUM('planning','active','completed','on_hold') NOT NULL DEFAULT 'planning',
  due_date      DATE DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
  FOREIGN KEY (owner_id)      REFERENCES users(id)       ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE project_members (
  project_id  INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  PRIMARY KEY (project_id, user_id),
  FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tasks (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id   INT UNSIGNED NOT NULL,
  title        VARCHAR(200) NOT NULL,
  assigned_to  INT UNSIGNED DEFAULT NULL,
  status       ENUM('todo','in_progress','done') NOT NULL DEFAULT 'todo',
  priority     ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  due_date     DATE DEFAULT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (project_id)  REFERENCES projects(id) ON DELETE CASCADE,
  FOREIGN KEY (assigned_to) REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 14) محاولات الدخول الخاطئة (للإيقاف المؤقت بعد تكرار المحاولات)
-- ---------------------------------------------------------------------
CREATE TABLE login_attempts (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(190) NOT NULL,
  ip            VARCHAR(45)  NOT NULL,
  attempted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_time (email, attempted_at),
  INDEX idx_ip_time (ip, attempted_at)
) ENGINE=InnoDB;

-- =====================================================================
--  بيانات أولية (Seed Data) للتجربة
--  حساب المدير:  admin@portal.test  /  Admin@123
--  حساب موظف:   staff@portal.test  /  Staff@123
--  تنبيه: يجب تغيير كلمات المرور بعد أول تسجيل دخول
-- =====================================================================
INSERT INTO departments (name) VALUES
('إدارة تقنية المعلومات'), ('إدارة صحة البيئة'), ('إدارة الأسواق'),
('إدارة الإعلام والتواصل المؤسسي'), ('إدارة المشهد الحضري'),
('إدارة الإنارة والكراج'), ('إدارة الشؤون الإدارية والمالية'),
('وحدة البلاغات والطوارئ');

INSERT INTO users (full_name, email, password_hash, job_title, department_id, role) VALUES
('مدير النظام', 'admin@portal.test',
 '$2y$12$DS/qtSwPfvAok5EP/Q8hy.Z6uQ0.NQ4alwhFPJJHvjSESlw4YZqiS', 'مسؤول تقنية المعلومات', 1, 'admin'),
('موظف تجريبي', 'staff@portal.test',
 '$2y$12$0iFEcHshpi2.Woy6RuTeu.09R3JLz50h7wupyJFg07IOgYOu4YXtS', 'أخصائي بيانات', 2, 'employee');

INSERT INTO channels (type, name, description) VALUES
('public', 'العامة', 'قناة التواصل العامة لجميع موظفي البلدية'),
('public', 'تقنية المعلومات', 'نقاشات إدارة تقنية المعلومات والدعم الفني'),
('public', 'الإعلانات', 'التعاميم والإعلانات الرسمية');

-- محادثة خاصة تجريبية بين المدير والموظف
INSERT INTO channels (type, direct_key) VALUES ('direct', '1-2');
INSERT INTO channel_members (channel_id, user_id) VALUES (4, 1), (4, 2);

INSERT INTO messages (channel_id, user_id, body) VALUES
(1, 1, 'أهلاً بكم في بوابة تواصل موظفي بلدية الظهران.'),
(1, 2, 'شكراً، المنصة ممتازة وتسهّل التواصل بين الإدارات.'),
(4, 1, 'السلام عليكم، نأمل تزويدنا ببيانات إدارة صحة البيئة لشهر سبتمبر.');

INSERT INTO forum_categories (name, description) VALUES
('الإعلانات الرسمية', 'تعاميم وقرارات الإدارة العليا'),
('الدعم التقني', 'استفسارات وحلول تقنية'),
('الأفكار والمبادرات', 'مقترحات لتطوير العمل البلدي');

INSERT INTO forum_topics (category_id, user_id, title, body) VALUES
(2, 1, 'طريقة الوصول إلى لوحة مؤشرات Power BI',
 'تم نشر لوحة مؤشرات أداء الإدارات، ويمكن الوصول إليها عبر الرابط المرسل لكل إدارة.');

INSERT INTO forum_replies (topic_id, user_id, body) VALUES
(1, 2, 'تم الاطلاع، شكراً على التوضيح.');

INSERT INTO events (title, description, location, event_date, start_time, category, created_by) VALUES
('اجتماع إدارة تقنية المعلومات الأسبوعي', 'مراجعة سير المشاريع', 'قاعة الاجتماعات', CURDATE(), '09:00', 'meeting', 1),
('دورة تدريبية: Power BI للمبتدئين', 'تدريب موظفي الإدارات على قراءة اللوحات', 'معمل الحاسب', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:00', 'training', 1),
('اليوم الوطني السعودي', NULL, NULL, CONCAT(YEAR(CURDATE()), '-09-23'), NULL, 'holiday', 1);

INSERT INTO projects (name, description, department_id, owner_id, status, due_date) VALUES
('لوحة مؤشرات أداء الإدارات', 'بناء لوحات Power BI لقياس أداء إدارات البلدية', 1, 1, 'active', DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
('بوابة تواصل الموظفين', 'تطوير منصة تواصل داخلية', 1, 1, 'active', DATE_ADD(CURDATE(), INTERVAL 45 DAY));

INSERT INTO project_members (project_id, user_id) VALUES (1,1),(1,2),(2,1);

INSERT INTO tasks (project_id, title, assigned_to, status, priority, due_date) VALUES
(1, 'جمع بيانات الإدارات في Excel', 2, 'done', 'high', CURDATE()),
(1, 'رفع الملفات إلى SharePoint', 1, 'in_progress', 'high', DATE_ADD(CURDATE(), INTERVAL 5 DAY)),
(1, 'تصميم لوحة Power BI', 1, 'todo', 'medium', DATE_ADD(CURDATE(), INTERVAL 12 DAY)),
(2, 'بناء قاعدة البيانات', 1, 'done', 'high', CURDATE()),
(2, 'تطوير وحدة الدردشة', 1, 'in_progress', 'medium', DATE_ADD(CURDATE(), INTERVAL 7 DAY));
