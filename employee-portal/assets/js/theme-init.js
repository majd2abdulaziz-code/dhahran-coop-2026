// تطبيق الوضع المحفوظ (أو وضع النظام) فورًا قبل رسم الصفحة لمنع الوميض
(function () {
  var t = null;
  try { t = localStorage.getItem('theme'); } catch (e) {}
  if (!t) t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  document.documentElement.setAttribute('data-theme', t);
})();
