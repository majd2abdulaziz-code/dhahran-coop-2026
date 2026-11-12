<?php
/**
 * تقويم الأنشطة: عرض شهري تفاعلي (يُبنى بـ JavaScript) مع إضافة الأنشطة
 */
require_once __DIR__ . '/includes/functions.php';
$user = require_login();

$pageTitle = 'تقويم الأنشطة';
$active    = 'calendar';
$scripts   = ['calendar.js'];
require __DIR__ . '/includes/header.php';
?>

<div class="toolbar">
  <div class="cal-nav">
    <button class="btn" id="prevMonth" aria-label="الشهر السابق">›</button>
    <h2 id="monthTitle"></h2>
    <button class="btn" id="nextMonth" aria-label="الشهر التالي">‹</button>
    <button class="btn" id="todayBtn">اليوم</button>
  </div>
  <button class="btn btn-primary" data-open="eventModal"><?= icon('plus') ?> نشاط جديد</button>
</div>

<div class="legend">
  <span class="badge b-meeting">اجتماع</span>
  <span class="badge b-training">تدريب</span>
  <span class="badge b-event">فعالية</span>
  <span class="badge b-holiday">إجازة</span>
</div>

<div class="card">
  <div class="calendar" id="calendar"></div>
</div>

<!-- تفاصيل يوم محدد -->
<div class="card" id="dayPanel" hidden>
  <div class="card-head"><h3 id="dayTitle"></h3></div>
  <ul class="list" id="dayEvents"></ul>
</div>

<!-- نافذة إضافة نشاط -->
<dialog id="eventModal" class="modal">
  <form class="form" id="eventForm" data-validate>
    <h3>إضافة نشاط</h3>
    <label>عنوان النشاط <input name="title" required maxlength="150"></label>
    <div class="grid-2">
      <label>التاريخ <input type="date" name="event_date" required></label>
      <label>الوقت <input type="time" name="start_time"></label>
    </div>
    <div class="grid-2">
      <label>النوع
        <select name="category">
          <option value="meeting">اجتماع</option>
          <option value="training">تدريب</option>
          <option value="event">فعالية</option>
          <option value="holiday">إجازة</option>
        </select>
      </label>
      <label>المكان <input name="location" maxlength="150"></label>
    </div>
    <label>الوصف <textarea name="description" rows="3"></textarea></label>
    <div class="actions">
      <button type="button" class="btn" data-close>إلغاء</button>
      <button class="btn btn-primary">حفظ</button>
    </div>
  </form>
</dialog>

<script>
  // بيانات المستخدم الحالي لتحديد صلاحية الحذف
  window.CURRENT_USER = { id: <?= (int)$user['id'] ?>, admin: <?= $user['role'] === 'admin' ? 'true' : 'false' ?> };
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
