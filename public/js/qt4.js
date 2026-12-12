// QT-4 Sau bán và chăm sóc khách hàng: hộp hỏi lại trước khi gửi form và ghi chú "1-2 sao không nhận thưởng".
// Trang khách cấm script nội tuyến (CSP) nên mọi hành vi đều gắn qua thuộc tính data-*.
(() => {
  'use strict';

  // ---------- Hộp hỏi lại: <form data-ask="câu hỏi" data-ask-ok="Xác nhận" data-ask-cancel="Huỷ"> ----------
  let dialog = null;
  let pending = null;

  const close = () => {
    if (!dialog) return;
    dialog.classList.remove('is-open');
    dialog.hidden = true;
    const opener = pending && pending.opener;
    pending = null;
    if (opener && typeof opener.focus === 'function') opener.focus();
  };

  const build = () => {
    dialog = document.createElement('div');
    dialog.className = 'dialog';
    dialog.hidden = true;
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-labelledby', 'qt4AskText');

    const box = document.createElement('div');
    box.className = 'dialog__box';
    const text = document.createElement('p');
    text.id = 'qt4AskText';
    text.className = 'qt4-ask__text';
    const actions = document.createElement('div');
    actions.className = 'dialog__actions';
    const cancel = document.createElement('button');
    cancel.type = 'button';
    cancel.className = 'btn btn--soft';
    cancel.dataset.askRole = 'cancel';
    const ok = document.createElement('button');
    ok.type = 'button';
    ok.className = 'btn';
    ok.dataset.askRole = 'ok';
    actions.append(cancel, ok);
    box.append(text, actions);
    dialog.append(box);
    document.body.append(dialog);

    cancel.addEventListener('click', close);
    dialog.addEventListener('click', (e) => { if (e.target === dialog) close(); });
    ok.addEventListener('click', () => {
      if (!pending) return;
      const { form, submitter } = pending;
      form.dataset.askDone = '1';
      dialog.classList.remove('is-open');
      dialog.hidden = true;
      pending = null;
      if (typeof form.requestSubmit === 'function') form.requestSubmit(submitter || undefined);
      else form.submit();
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && pending) close(); });
  };

  document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-ask]');
    if (!form) return;
    if (form.dataset.askDone === '1') {
      delete form.dataset.askDone;
      return;
    }
    e.preventDefault();
    if (!dialog) build();
    pending = { form, submitter: e.submitter || null, opener: document.activeElement };
    dialog.querySelector('#qt4AskText').textContent = form.dataset.ask;
    dialog.querySelector('[data-ask-role="ok"]').textContent = form.dataset.askOk || 'Xác nhận';
    dialog.querySelector('[data-ask-role="cancel"]').textContent = form.dataset.askCancel || 'Huỷ';
    dialog.hidden = false;
    requestAnimationFrame(() => dialog.classList.add('is-open'));
    dialog.querySelector('[data-ask-role="ok"]').focus();
  });

  // ---------- Đánh giá đơn: chọn 1-2 sao thì hiện ghi chú ngay dưới ô sao ----------
  const syncLowStar = (form) => {
    const note = form.querySelector('[data-low-star-note]');
    if (!note) return;
    const checked = form.querySelector('input[name="rating"]:checked');
    const select = form.querySelector('select[name="rating"]');
    const value = Number(checked ? checked.value : (select ? select.value : 0));
    note.hidden = !(value >= 1 && value <= 2);
  };
  document.querySelectorAll('form[data-review-form]').forEach((form) => {
    syncLowStar(form);
    form.addEventListener('change', (e) => { if (e.target.name === 'rating') syncLowStar(form); });
  });

  // ---------- Ô chấm sao: tô sao đến vị trí đang chọn / đang rê chuột, ghi chữ "n sao · Ngon" ----------
  document.querySelectorAll('[data-star-pick]').forEach((pick) => {
    const stars = Array.from(pick.querySelectorAll('.star-pick__star'));
    const text = pick.querySelector('[data-star-text]');
    let words = {};
    try { words = JSON.parse(pick.dataset.words || '{}'); } catch (e) { words = {}; }
    const value = () => { const c = pick.querySelector('input:checked'); return c ? Number(c.value) : 0; };
    const paint = (n, cls) => stars.forEach((s, i) => s.classList.toggle(cls, i < n));
    const sync = () => {
      const v = value();
      paint(v, 'is-on');
      pick.classList.toggle('has-value', v > 0);
      if (text) text.textContent = v > 0 ? v + ' sao · ' + (words[v] || '') : 'Chạm vào sao để chấm điểm';
    };
    stars.forEach((s, i) => {
      s.addEventListener('mouseenter', () => { paint(i + 1, 'is-hover'); if (text) text.textContent = (i + 1) + ' sao · ' + (words[i + 1] || ''); });
      s.addEventListener('mouseleave', () => { paint(0, 'is-hover'); sync(); });
    });
    pick.addEventListener('change', sync);
    sync();
  });

  // ---------- Ô đếm ký tự: <textarea data-count-target="#id"> ----------
  document.querySelectorAll('textarea[data-count-target]').forEach((area) => {
    const out = document.querySelector(area.dataset.countTarget);
    if (!out) return;
    const sync = () => { out.textContent = String(area.value.length); };
    sync();
    area.addEventListener('input', sync);
  });
})();
