/**
 * السكربت العام للبوابة
 * - الوضع الليلي / النهاري
 * - القائمة في الجوال والقوائم المنسدلة
 * - النوافذ المنبثقة والتحقق من النماذج
 * - نظام الإشعارات اللحظية (اسم المرسل + المحادثة)
 */
const App = {
  csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',
  baseTitle: document.title,
  since: 0,

  /** إنشاء عنصر بنص آمن */
  el(tag, cls, text) {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  },

  /**
   * تنبيه منبثق
   * @param {string} msg   نص التنبيه
   * @param {string} type  success | error | message
   * @param {object} opt   { title, href } لإشعارات الرسائل
   */
  toast(msg, type = 'success', opt = {}) {
    const wrap = document.getElementById('toasts') || document.body;
    const t = App.el(opt.href ? 'a' : 'div', `toast toast-${type}`);
    if (opt.href) t.href = opt.href;
    if (opt.avatar) t.appendChild(App.el('span', 'avatar sm', opt.avatar));
    const body = App.el('div', 'toast-body');
    if (opt.title) body.appendChild(App.el('strong', '', opt.title));
    if (opt.sub) body.appendChild(App.el('small', '', opt.sub));
    body.appendChild(App.el('span', '', msg));
    t.appendChild(body);
    wrap.appendChild(t);
    requestAnimationFrame(() => t.classList.add('show'));
    setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, opt.title ? 6000 : 3000);
  },

  /* ---------------- الإشعارات ---------------- */
  async refreshNotifications() {
    if (!document.getElementById('bellBtn')) return;
    try {
      const res = await fetch(`api/notifications.php?since=${App.since}`);
      if (!res.ok) return;
      const data = await res.json();

      // 1) شارات عدد الرسائل غير المقروءة
      document.querySelectorAll('[data-unread-badge]').forEach(b => {
        b.hidden = !data.unread;
        b.textContent = data.unread > 99 ? '99+' : data.unread;
      });
      document.title = data.unread ? `(${data.unread}) ${App.baseTitle}` : App.baseTitle;

      // 2) قائمة الجرس: المحادثات التي فيها رسائل جديدة
      const list = document.getElementById('notifList');
      if (data.threads.length) {
        list.replaceChildren(...data.threads.map(t => {
          const a = App.el('a', 'notif-item');
          a.href = `chat.php?c=${t.channel}`;
          a.appendChild(App.el('span', 'avatar sm', t.sender.charAt(0)));
          const txt = App.el('div', 'notif-text');
          const head = App.el('div', 'notif-head');
          head.append(App.el('strong', '', t.sender), App.el('time', '', t.time));
          txt.append(head,
            App.el('small', 'notif-where', t.direct ? 'رسالة خاصة' : t.name),
            App.el('p', '', t.preview));
          a.append(txt, App.el('b', 'count-badge', t.count));
          return a;
        }));
      } else {
        list.replaceChildren(App.el('p', 'empty', 'لا توجد رسائل جديدة'));
      }

      // 3) تنبيه منبثق لكل رسالة جديدة يوضح من المرسل وأين
      if (App.since) {
        data.items.forEach(m => {
          const viewing = window.ACTIVE_CHANNEL === m.channel && !document.hidden;
          if (viewing) return;
          App.toast(m.preview, 'message', {
            title: m.sender,
            sub: m.direct ? 'أرسل لك رسالة خاصة' : `كتب ${m.where}`,
            avatar: m.sender.charAt(0),
            href: `chat.php?c=${m.channel}`,
          });
          // إشعار سطح المكتب إذا كانت الصفحة في الخلفية
          if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
            const n = new Notification(`${m.sender} — ${m.direct ? 'رسالة خاصة' : m.where}`, { body: m.preview, tag: 'msg-' + m.id });
            n.onclick = () => { window.focus(); location.href = `chat.php?c=${m.channel}`; };
          }
        });
      }
      App.since = Math.max(App.since, data.latest);
    } catch (e) { /* تجاهل أخطاء الشبكة المؤقتة */ }
  },
};

document.addEventListener('DOMContentLoaded', () => {
  // إرسال النموذج تلقائيًا عند تغيير القائمة (بدل onchange داخل الصفحة)
  document.querySelectorAll('select[data-autosubmit]').forEach((sel) => {
    sel.addEventListener('change', () => sel.form && sel.form.submit());
  });

  const html = document.documentElement;

  /* ---------------- الوضع الليلي / النهاري ---------------- */
  document.querySelectorAll('#themeToggle').forEach(btn => btn.addEventListener('click', () => {
    const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);
    try { localStorage.setItem('theme', next); } catch (e) {}
  }));

  /* ---------------- القائمة في الجوال ---------------- */
  const nav = document.getElementById('mainNav');
  document.getElementById('menuBtn')?.addEventListener('click', e => {
    e.stopPropagation();
    nav.classList.toggle('open');
  });

  /* ---------------- القوائم المنسدلة (الإشعارات / المستخدم) ---------------- */
  const pairs = [['bellBtn', 'notifPanel'], ['userBtn', 'userPanel']];
  const closeAll = () => pairs.forEach(([b, p]) => {
    document.getElementById(p)?.setAttribute('hidden', '');
    document.getElementById(b)?.setAttribute('aria-expanded', 'false');
  });
  pairs.forEach(([b, p]) => {
    const btn = document.getElementById(b), panel = document.getElementById(p);
    btn?.addEventListener('click', e => {
      e.stopPropagation();
      const wasOpen = !panel.hidden;
      closeAll();
      if (!wasOpen) { panel.hidden = false; btn.setAttribute('aria-expanded', 'true'); }
    });
    panel?.addEventListener('click', e => e.stopPropagation());
  });
  document.addEventListener('click', () => { closeAll(); nav?.classList.remove('open'); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeAll(); });

  // تفعيل إشعارات سطح المكتب
  const desk = document.getElementById('enableDesktop');
  if (desk) {
    if (!('Notification' in window) || Notification.permission === 'granted') desk.hidden = true;
    desk.addEventListener('click', async () => {
      const p = await Notification.requestPermission();
      if (p === 'granted') { desk.hidden = true; App.toast('تم تفعيل إشعارات سطح المكتب'); }
    });
  }

  /* ---------------- النوافذ المنبثقة ---------------- */
  document.querySelectorAll('[data-open]').forEach(btn =>
    btn.addEventListener('click', () => document.getElementById(btn.dataset.open)?.showModal()));
  document.querySelectorAll('[data-close]').forEach(btn =>
    btn.addEventListener('click', () => btn.closest('dialog')?.close()));
  document.querySelectorAll('dialog').forEach(d =>
    d.addEventListener('click', e => { if (e.target === d) d.close(); }));

  /* ---------------- تأكيد قبل الحذف ---------------- */
  document.querySelectorAll('form[data-confirm]').forEach(f =>
    f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

  /* ---------------- التحقق من النماذج ---------------- */
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', e => {
      let ok = true;
      form.querySelectorAll('input, textarea, select').forEach(field => {
        field.classList.remove('invalid');
        if (field.dataset.match) {
          const other = document.getElementById(field.dataset.match);
          field.setCustomValidity(other && other.value !== field.value ? 'كلمتا المرور غير متطابقتين' : '');
        }
        if (!field.checkValidity()) { field.classList.add('invalid'); ok = false; }
      });
      if (!ok) {
        e.preventDefault();
        e.stopImmediatePropagation();
        App.toast('يرجى تعبئة الحقول المطلوبة بشكل صحيح', 'error');
      }
    });
  });

  /* ---------------- مؤشر قوة كلمة المرور ---------------- */
  const pw = document.getElementById('pw'), bar = document.getElementById('pwBar');
  pw?.addEventListener('input', () => {
    const v = pw.value;
    const score = [v.length >= 8, /[A-Z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
    bar.style.width = (score * 25) + '%';
    bar.dataset.level = score;
  });

  /* ---------------- إخفاء رسائل التنبيه تلقائياً ---------------- */
  document.querySelectorAll('.content > .alert').forEach(a => setTimeout(() => a.classList.add('fade'), 4000));

  /* ---------------- تشغيل الإشعارات كل 5 ثوانٍ ---------------- */
  if (document.getElementById('bellBtn')) {
    App.refreshNotifications();
    setInterval(App.refreshNotifications, 5000);
  }
});
