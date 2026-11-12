/**
 * لوحة المهام (Kanban): السحب والإفلات لتغيير حالة المهمة
 * تستخدم HTML5 Drag & Drop API وترسل التحديث للخادم عبر AJAX
 */
(() => {
  const board = document.querySelector('.kanban');
  if (!board || board.dataset.editable !== '1') return;

  let dragged = null;

  /** إرسال طلب إلى api/tasks.php */
  async function send(data) {
    const fd = new FormData();
    Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    fd.append('csrf', App.csrf);
    const res = await fetch('api/tasks.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (!res.ok) throw new Error(json.error || 'error');
    return json;
  }

  /** تحديث العدادات وشريط الإنجاز */
  function refreshCounts(progress) {
    board.querySelectorAll('.kanban-col').forEach(col => {
      col.querySelector('.count').textContent = col.querySelectorAll('.task').length;
    });
    if (progress !== undefined) {
      document.getElementById('progressBar').style.width = progress + '%';
      document.getElementById('progressText').textContent = `نسبة الإنجاز: ${progress}%`;
    }
  }

  board.addEventListener('dragstart', e => {
    dragged = e.target.closest('.task');
    dragged?.classList.add('dragging');
  });
  board.addEventListener('dragend', () => {
    dragged?.classList.remove('dragging');
    board.querySelectorAll('.kanban-col').forEach(c => c.classList.remove('over'));
  });

  board.querySelectorAll('.kanban-col').forEach(col => {
    col.addEventListener('dragover', e => { e.preventDefault(); col.classList.add('over'); });
    col.addEventListener('dragleave', () => col.classList.remove('over'));
    col.addEventListener('drop', async e => {
      e.preventDefault();
      col.classList.remove('over');
      if (!dragged) return;
      const from = dragged.closest('.kanban-col');
      if (from === col) return;

      const list = col.querySelector('.kanban-list');
      list.prepend(dragged);                 // تحديث الواجهة فوراً (Optimistic UI)
      refreshCounts();
      try {
        const r = await send({ action: 'move', id: dragged.dataset.id, status: col.dataset.status });
        refreshCounts(r.progress);
        App.toast('تم تحديث حالة المهمة');
      } catch (err) {
        from.querySelector('.kanban-list').prepend(dragged);   // التراجع عند الفشل
        refreshCounts();
        App.toast(err.message, 'error');
      }
    });
  });

  /** حذف مهمة */
  board.addEventListener('click', async e => {
    const btn = e.target.closest('.task-del');
    if (!btn || !confirm('حذف هذه المهمة؟')) return;
    const task = btn.closest('.task');
    try {
      const r = await send({ action: 'delete', id: task.dataset.id });
      task.remove();
      refreshCounts(r.progress);
      App.toast('تم حذف المهمة');
    } catch (err) {
      App.toast(err.message, 'error');
    }
  });
})();
