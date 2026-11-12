<?php
/**
 * وسم <head> المشترك بين جميع الصفحات (بما فيها صفحات الدخول)
 * يطبّق الوضع الليلي/النهاري قبل رسم الصفحة لمنع الوميض
 */
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= csrf_token() ?>">
  <meta name="author" content="المتدربة: مجد عبد العزيز علي إبراهيم">
  <title><?= e($pageTitle ?? 'البوابة') ?> | بوابة موظفي بلدية مدينة الظهران</title>
  <script>
    // تطبيق الوضع المحفوظ (أو وضع النظام) فوراً
    (function () {
      var t = null;
      try { t = localStorage.getItem('theme'); } catch (e) {}
      if (!t) t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      document.documentElement.setAttribute('data-theme', t);
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
