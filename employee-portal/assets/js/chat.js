/**
 * الدردشة الفورية - جهة العميل
 * - قائمة القنوات والمحادثات الخاصة مع عدد الرسائل غير المقروءة
 * - جلب الرسائل الجديدة كل 3 ثوانٍ (Polling)
 * - بدء محادثة خاصة مع أي موظف
 */
(() => {
  const root       = document.getElementById('chat');
  const box        = document.getElementById('messages');
  const form       = document.getElementById('chatForm');
  const input      = document.getElementById('msgInput');
  const sendBtn    = form.querySelector('button');
  const chName     = document.getElementById('chName');
  const chDesc     = document.getElementById('chDesc');
  const chAvatar   = document.getElementById('chAvatar');
  const publicList = document.getElementById('publicList');
  const directList = document.getElementById('directList');

  const HASH = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 9h14M5 15h14M10 4 8 20M16 4l-2 16"/></svg>';

  let channelId = 0;
  let lastId    = 0;
  let lastDate  = '';
  let channels  = [];
  let msgTimer  = null;

  /* ---------------- أدوات مساعدة ---------------- */
  const el = (tag, cls, text) => {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;   // textContent يمنع XSS
    return n;
  };

  /* ---------------- قائمة المحادثات ---------------- */
  function threadButton(c) {
    const b = el('button', 'thread' + (c.id === channelId ? ' active' : '') + (c.unread ? ' has-unread' : ''));
    b.type = 'button';
    b.dataset.channel = c.id;

    const av = el('span', 'avatar sm' + (c.type === 'direct' && c.online ? ' is-online' : '') + (c.type === 'public' ? ' hash' : ''));
    if (c.type === 'public') av.innerHTML = HASH; else av.textContent = c.name.charAt(0);

    const txt = el('span', 'thread-text');
    txt.appendChild(el('strong', '', c.name));
    if (c.type === 'direct') txt.appendChild(el('small', '', c.online ? 'متصل الآن' : 'غير متصل'));

    b.append(av, txt);
    if (c.unread) b.appendChild(el('b', 'count-badge', c.unread > 99 ? '99+' : c.unread));
    b.addEventListener('click', () => open(c.id));
    return b;
  }

  async function loadList() {
    const res = await fetch('api/chat.php?list=1');
    if (!res.ok) return;
    channels = (await res.json()).channels;

    publicList.replaceChildren(...channels.filter(c => c.type === 'public').map(threadButton));
    const direct = channels.filter(c => c.type === 'direct');
    if (direct.length) directList.replaceChildren(...direct.map(threadButton));

    // تحديث حالة الطرف الآخر في رأس المحادثة الخاصة
    const cur = channels.find(c => c.id === channelId);
    if (cur && cur.type === 'direct') chDesc.textContent = cur.online ? 'متصل الآن' : 'غير متصل';
  }

  /* ---------------- عرض الرسائل ---------------- */
  function renderMessage(m) {
    if (m.date !== lastDate) {                       // فاصل التاريخ
      box.appendChild(el('div', 'day-sep', m.date));
      lastDate = m.date;
    }
    const row = el('div', 'msg' + (m.mine ? ' mine' : ''));
    const bubble = el('div', 'bubble');

    const meta = el('div', 'msg-meta');
    meta.appendChild(el('strong', '', m.mine ? 'أنت' : m.name));
    if (!m.mine && m.role) meta.appendChild(el('span', '', m.role));

    bubble.append(meta, el('p', '', m.body), el('time', '', m.time));
    if (!m.mine) row.appendChild(el('span', 'avatar sm', m.name.charAt(0)));
    row.appendChild(bubble);
    box.appendChild(row);
  }

  async function loadMessages() {
    if (!channelId) return;
    const req = channelId;
    try {
      const res = await fetch(`api/chat.php?channel=${req}&after=${lastId}`);
      if (!res.ok || req !== channelId) return;
      const list = (await res.json()).messages.filter(m => m.id > lastId);
      if (!list.length) {
        if (lastId === 0) box.replaceChildren(el('p', 'empty', 'لا توجد رسائل بعد، ابدأ المحادثة'));
        return;
      }
      const nearBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 120;
      const first = lastId === 0;
      box.querySelector('.empty')?.remove();
      list.forEach(m => { renderMessage(m); lastId = m.id; });
      if (first || nearBottom) box.scrollTop = box.scrollHeight;

      // تحديث الشارة محلياً (الرسائل صارت مقروءة)
      const c = channels.find(x => x.id === channelId);
      if (c && c.unread) { c.unread = 0; loadList(); App.refreshNotifications(); }
    } catch (e) { console.error(e); }
  }

  /* ---------------- فتح محادثة ---------------- */
  async function open(id) {
    if (!channels.length) await loadList();
    const c = channels.find(x => x.id === id);
    if (!c) return;

    channelId = id;
    window.ACTIVE_CHANNEL = id;                      // يمنع إظهار إشعار لمحادثة مفتوحة
    lastId = 0; lastDate = '';
    box.replaceChildren(el('p', 'empty', 'جارٍ التحميل...'));

    chName.textContent = c.name;
    if (c.type === 'public') {
      chAvatar.innerHTML = HASH;
      chAvatar.classList.add('hash');
      chDesc.textContent = 'قناة عامة لجميع الموظفين';
    } else {
      chAvatar.textContent = c.name.charAt(0);
      chAvatar.classList.remove('hash');
      chDesc.textContent = c.online ? 'متصل الآن' : 'غير متصل';
    }
    input.disabled = sendBtn.disabled = false;
    input.placeholder = c.type === 'public' ? `اكتب رسالة في قناة ${c.name}...` : `اكتب رسالة إلى ${c.name}...`;
    root.classList.add('show-thread');               // للجوال: إظهار الرسائل
    history.replaceState(null, '', `chat.php?c=${id}`);

    document.querySelectorAll('.thread').forEach(t => t.classList.toggle('active', +t.dataset.channel === id));
    await loadMessages();
    input.focus();
    clearInterval(msgTimer);
    msgTimer = setInterval(loadMessages, 3000);
  }

  /* ---------------- بدء محادثة خاصة ---------------- */
  document.getElementById('peopleList').addEventListener('click', async e => {
    const btn = e.target.closest('.person-item');
    if (!btn) return;
    const res = await fetch(`api/chat.php?dm=${btn.dataset.user}`);
    const data = await res.json();
    if (!res.ok) return App.toast(data.error || 'تعذر فتح المحادثة', 'error');
    await loadList();
    open(data.channel);
  });

  document.getElementById('peopleFilter').addEventListener('input', e => {
    const q = e.target.value.trim();
    document.querySelectorAll('.person-item').forEach(p => { p.hidden = q && !p.dataset.search.includes(q); });
  });

  document.getElementById('chatBack').addEventListener('click', () => root.classList.remove('show-thread'));

  /* ---------------- إرسال رسالة ---------------- */
  form.addEventListener('submit', async e => {
    e.preventDefault();
    const body = input.value.trim();
    if (!body || !channelId) return;
    input.value = '';

    const fd = new FormData();
    fd.append('channel', channelId);
    fd.append('body', body);
    fd.append('csrf', App.csrf);

    const res = await fetch('api/chat.php', { method: 'POST', body: fd });
    if (!res.ok) {
      App.toast((await res.json()).error || 'تعذر إرسال الرسالة', 'error');
      input.value = body;
      return;
    }
    loadMessages();
  });

  /* ---------------- التشغيل ---------------- */
  (async () => {
    await loadList();
    const want = +root.dataset.open;
    const start = channels.find(c => c.id === want) || channels.find(c => c.type === 'public');
    if (start && (want || innerWidth > 860)) open(start.id);
    setInterval(loadList, 5000);                     // تحديث الشارات وحالة الاتصال
  })();
})();
