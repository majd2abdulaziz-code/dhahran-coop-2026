/**
 * تقويم الأنشطة - بناء الشبكة الشهرية وجلب الأنشطة عبر AJAX
 */
(() => {
  const MONTHS = ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
  const DAYS   = ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];

  const grid     = document.getElementById('calendar');
  // بيانات المستخدم الحالي من خصائص العنصر (بدل سكربت داخل الصفحة)
  const CURRENT_USER = { id: Number(grid.dataset.userId), admin: grid.dataset.admin === '1' };
  const title    = document.getElementById('monthTitle');
  const panel    = document.getElementById('dayPanel');
  const dayTitle = document.getElementById('dayTitle');
  const dayList  = document.getElementById('dayEvents');
  const form     = document.getElementById('eventForm');
  const modal    = document.getElementById('eventModal');

  let current  = new Date();
  current.setDate(1);
  let byDate   = {};             // الأنشطة مجمعة حسب التاريخ
  let selected = null;

  const pad = n => String(n).padStart(2, '0');
  const iso = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;
  const todayIso = (() => { const t = new Date(); return iso(t.getFullYear(), t.getMonth(), t.getDate()); })();

  /** جلب أنشطة الشهر الحالي ثم الرسم */
  async function load() {
    const y = current.getFullYear(), m = current.getMonth();
    title.textContent = `${MONTHS[m]} ${y}`;
    const res  = await fetch(`api/events.php?month=${y}-${pad(m + 1)}`);
    const data = await res.json();
    byDate = {};
    (data.events || []).forEach(ev => (byDate[ev.event_date] ??= []).push(ev));
    render();
    if (selected) showDay(selected);
  }

  /** رسم شبكة الأيام */
  function render() {
    const y = current.getFullYear(), m = current.getMonth();
    const firstDay = new Date(y, m, 1).getDay();       // 0 = الأحد
    const daysIn   = new Date(y, m + 1, 0).getDate();

    grid.innerHTML = '';
    DAYS.forEach(d => {
      const h = document.createElement('div');
      h.className = 'cal-dow';
      h.textContent = d;
      grid.appendChild(h);
    });

    for (let i = 0; i < firstDay; i++) {
      grid.appendChild(Object.assign(document.createElement('div'), { className: 'cal-cell empty' }));
    }

    for (let d = 1; d <= daysIn; d++) {
      const date = iso(y, m, d);
      const cell = document.createElement('button');
      cell.type = 'button';
      cell.className = 'cal-cell' + (date === todayIso ? ' today' : '') + (date === selected ? ' selected' : '');
      const num = document.createElement('span');
      num.className = 'cal-num';
      num.textContent = d;
      cell.appendChild(num);

      (byDate[date] || []).slice(0, 3).forEach(ev => {
        const tag = document.createElement('span');
        tag.className = `cal-ev b-${ev.category}`;
        tag.textContent = ev.title;
        cell.appendChild(tag);
      });
      const extra = (byDate[date] || []).length - 3;
      if (extra > 0) {
        const more = document.createElement('small');
        more.textContent = `+${extra} أخرى`;
        cell.appendChild(more);
      }

      cell.addEventListener('click', () => { selected = date; render(); showDay(date); });
      grid.appendChild(cell);
    }
  }

  /** عرض تفاصيل أنشطة يوم محدد */
  function showDay(date) {
    panel.hidden = false;
    dayTitle.textContent = `أنشطة يوم ${date}`;
    dayList.innerHTML = '';
    const list = byDate[date] || [];
    if (!list.length) {
      dayList.innerHTML = '<li class="muted">لا توجد أنشطة في هذا اليوم</li>';
    }
    list.forEach(ev => {
      const li = document.createElement('li');
      const strong = document.createElement('strong');
      strong.textContent = ev.title;
      const meta = document.createElement('small');
      meta.className = 'muted';
      meta.textContent = [ev.start_time && `الساعة ${ev.start_time}`, ev.location && `المكان: ${ev.location}`, `بواسطة ${ev.creator}`]
        .filter(Boolean).join(' · ');
      li.append(strong, meta);
      if (ev.description) {
        const p = document.createElement('p');
        p.textContent = ev.description;
        li.appendChild(p);
      }
      if (ev.created_by == CURRENT_USER.id || CURRENT_USER.admin) {
        const del = document.createElement('button');
        del.className = 'link-danger';
        del.textContent = 'حذف';
        del.onclick = () => remove(ev.id);
        li.appendChild(del);
      }
      dayList.appendChild(li);
    });
    // تعبئة تاريخ النموذج تلقائياً بالتاريخ المختار
    form.event_date.value = date;
  }

  async function remove(id) {
    if (!confirm('حذف هذا النشاط؟')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    fd.append('csrf', App.csrf);
    const res = await fetch('api/events.php', { method: 'POST', body: fd });
    if (res.ok) { App.toast('تم حذف النشاط'); load(); }
    else App.toast('تعذر الحذف', 'error');
  }

  /** حفظ نشاط جديد */
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!form.checkValidity()) return;
    const fd = new FormData(form);
    fd.append('action', 'create');
    fd.append('csrf', App.csrf);
    const res = await fetch('api/events.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!res.ok) return App.toast(data.error || 'خطأ', 'error');

    const [y, m] = fd.get('event_date').split('-').map(Number);
    current = new Date(y, m - 1, 1);
    selected = fd.get('event_date');
    form.reset();
    modal.close();
    App.toast('تمت إضافة النشاط');
    load();
  });

  document.getElementById('prevMonth').onclick = () => { current.setMonth(current.getMonth() - 1); selected = null; panel.hidden = true; load(); };
  document.getElementById('nextMonth').onclick = () => { current.setMonth(current.getMonth() + 1); selected = null; panel.hidden = true; load(); };
  document.getElementById('todayBtn').onclick  = () => { current = new Date(); current.setDate(1); selected = todayIso; load(); };

  load();
})();
