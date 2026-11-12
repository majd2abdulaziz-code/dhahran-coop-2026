</main>

<footer class="footer">
  <div class="container footer-row">
    <div>
      <strong>بلدية الظهران</strong>
      <small>إدارة تقنية المعلومات — بوابة التواصل الداخلي للموظفين</small>
    </div>
    <div class="credit">
      <small>تصميم وتطوير المتدربة</small>
      <strong>مجد عبد العزيز علي إبراهيم</strong>
      <small>برنامج التدريب التعاوني <?= date('Y') ?> — أكاديمية التعلم</small>
    </div>
  </div>
  <div class="container footer-bottom">
    <small>نموذج تدريبي ضمن التدريب التعاوني 2026، وليس نظامًا رسميًا لبلدية الظهران.</small>
  </div>
</footer>

<div class="toasts" id="toasts" aria-live="polite"></div>
<script src="assets/js/app.js"></script>
<?php foreach ($scripts ?? [] as $s): ?>
<script src="assets/js/<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
