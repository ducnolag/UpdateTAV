// Hành vi chung của trang quản trị. Cần /js/app.js (App.post gửi kèm CSRF token) nạp trước.
(function () {
  'use strict';

  // ---------- Thông báo nổi (kết quả các thao tác gửi ngầm) ----------
  let toastTimer = null;
  function toast(message, isError) {
    let el = document.getElementById('admToast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'admToast';
      el.className = 'toast';
      el.setAttribute('role', 'status');
      document.body.appendChild(el);
    }
    el.textContent = message;
    el.classList.toggle('is-error', !!isError);
    el.classList.add('is-shown');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('is-shown'), 3500);
  }

  // ---------- Menu bên trái trên màn hình nhỏ ----------
  const menuBtn = document.getElementById('admMenuBtn');
  const overlay = document.getElementById('admOverlay');
  function setMenu(open) {
    document.body.classList.toggle('is-menu-open', open);
    if (menuBtn) menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (menuBtn) menuBtn.addEventListener('click', () => setMenu(!document.body.classList.contains('is-menu-open')));
  if (overlay) overlay.addEventListener('click', () => setMenu(false));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') setMenu(false); });

  // ---------- Hộp xác nhận cho thao tác không hoàn tác được ----------
  // Form có data-confirm="câu hỏi": chặn lần gửi đầu, hỏi lại, đồng ý mới gửi thật.
  const dialog = document.getElementById('admConfirm');
  let pendingForm = null;
  document.addEventListener('submit', e => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') return;
    e.preventDefault();
    if (!dialog || typeof dialog.showModal !== 'function') {
      // Trình duyệt cũ không có <dialog>: dùng hộp hỏi mặc định
      if (window.confirm(form.dataset.confirm)) { form.dataset.confirmed = '1'; form.submit(); }
      return;
    }
    pendingForm = form;
    dialog.querySelector('[data-confirm-text]').textContent = form.dataset.confirm;
    const ok = dialog.querySelector('[data-confirm-ok]');
    ok.textContent = form.dataset.confirmLabel || 'Đồng ý';
    dialog.showModal();
  });
  if (dialog) {
    dialog.querySelector('[data-confirm-ok]').addEventListener('click', () => {
      dialog.close();
      if (pendingForm) { pendingForm.dataset.confirmed = '1'; pendingForm.submit(); }
    });
    dialog.querySelector('[data-confirm-cancel]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { if (pendingForm && pendingForm.dataset.confirmed !== '1') pendingForm = null; });
  }

  // ---------- Tự sinh slug từ tên (cùng quy tắc với slugify() phía PHP) ----------
  function slugify(text) {
    const map = {
      a: 'áàảãạăắằẳẵặâấầẩẫậ', e: 'éèẻẽẹêếềểễệ', i: 'íìỉĩị',
      o: 'óòỏõọôốồổỗộơớờởỡợ', u: 'úùủũụưứừửữự', y: 'ýỳỷỹỵ', d: 'đ',
    };
    text = text.toLowerCase();
    Object.keys(map).forEach(ascii => { text = text.replace(new RegExp('[' + map[ascii] + ']', 'g'), ascii); });
    return text.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
  }
  document.querySelectorAll('[data-slug-from]').forEach(target => {
    const source = document.querySelector(target.dataset.slugFrom);
    if (!source) return;
    // Chỉ tự điền khi ô slug đang trống hoặc vẫn là bản tự sinh; chủ tiệm đã gõ tay thì giữ nguyên
    let auto = target.value === '' || target.value === slugify(source.value);
    source.addEventListener('input', () => { if (auto) target.value = slugify(source.value); });
    target.addEventListener('input', () => { auto = target.value === ''; });
  });

  // ---------- Xem trước ảnh vừa chọn ----------
  document.querySelectorAll('[data-image-input]').forEach(input => {
    const preview = document.querySelector(input.dataset.imageInput);
    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (!file || !preview) return;
      if (file.size > 3 * 1024 * 1024) {
        toast('Ảnh quá lớn. Dung lượng tối đa là 3 MB.', true);
        input.value = '';
        return;
      }
      preview.src = URL.createObjectURL(file);
      preview.hidden = false;
    });
  });

  // ---------- Hiện/ẩn ô theo lựa chọn của một <select> ----------
  // <select data-toggle-group="coupon"> ... <div data-toggle-for="coupon" data-toggle-values="percent">
  document.querySelectorAll('select[data-toggle-group]').forEach(select => {
    const apply = () => {
      document.querySelectorAll('[data-toggle-for="' + select.dataset.toggleGroup + '"]').forEach(el => {
        const show = el.dataset.toggleValues.split(',').includes(select.value);
        el.hidden = !show;
        // Ô bị ẩn không gửi lên để máy chủ không nhận giá trị thừa của loại khác
        el.querySelectorAll('input, select, textarea').forEach(field => { field.disabled = !show; });
      });
      document.querySelectorAll('[data-label-for="' + select.dataset.toggleGroup + '"]').forEach(el => {
        const label = el.dataset['label' + select.value.replace(/(^|_)(\w)/g, (m, a, c) => c.toUpperCase())];
        if (label) el.textContent = label;
      });
    };
    select.addEventListener('change', apply);
    apply();
  });

  // ---------- Bật/tắt nhanh "tạm hết" trong danh sách sản phẩm ----------
  document.querySelectorAll('input[data-status-url]').forEach(input => {
    input.addEventListener('change', async () => {
      const status = input.checked ? 'available' : 'sold_out';
      input.disabled = true;
      const result = await window.App.post(input.dataset.statusUrl, { status }).catch(() => ({ ok: false }));
      input.disabled = false;
      if (!result || !result.ok) {
        input.checked = !input.checked;       // trả công tắc về trạng thái thật trong CSDL
        toast((result && result.message) || 'Không đổi được trạng thái, vui lòng thử lại.', true);
        return;
      }
      const badge = document.querySelector(input.dataset.statusBadge);
      if (badge) {
        badge.textContent = result.label;
        badge.className = 'badge ' + (result.status === 'available' ? 'badge--green' : 'badge--amber');
      }
      toast(result.message);
    });
  });

  // ---------- Soạn nhóm lựa chọn của sản phẩm ----------
  const editor = document.getElementById('optionEditor');
  if (editor) {
    const groupTpl  = document.getElementById('tplOptionGroup').innerHTML;
    const choiceTpl = document.getElementById('tplOptionChoice').innerHTML;
    const maxGroups  = parseInt(editor.dataset.maxGroups, 10);
    const maxChoices = parseInt(editor.dataset.maxChoices, 10);
    const empty = document.getElementById('optionEmpty');
    let seq = Date.now();        // khoá tạm cho tên trường; máy chủ không dùng giá trị này

    const fromHtml = html => {
      const box = document.createElement('div');
      box.innerHTML = html.trim();
      return box.firstElementChild;
    };
    const refresh = () => { if (empty) empty.hidden = editor.querySelector('.option-group') !== null; };

    function addChoice(group) {
      const list = group.querySelector('[data-choices]');
      if (list.querySelectorAll('.choice-row').length >= maxChoices) {
        toast('Mỗi nhóm có tối đa ' + maxChoices + ' lựa chọn.', true);
        return null;
      }
      const row = fromHtml(choiceTpl.replace(/__G__/g, group.dataset.key).replace(/__C__/g, 'n' + (++seq)));
      list.appendChild(row);
      return row;
    }

    function addGroup() {
      if (editor.querySelectorAll('.option-group').length >= maxGroups) {
        toast('Mỗi sản phẩm có tối đa ' + maxGroups + ' nhóm lựa chọn.', true);
        return;
      }
      const key = 'n' + (++seq);
      const group = fromHtml(groupTpl.replace(/__G__/g, key));
      group.dataset.key = key;
      editor.appendChild(group);
      addChoice(group);
      refresh();
      group.querySelector('input[type="text"]').focus();
    }

    document.getElementById('addOptionGroup').addEventListener('click', addGroup);
    editor.addEventListener('click', e => {
      const btn = e.target.closest('button[data-action]');
      if (!btn) return;
      const group = btn.closest('.option-group');
      if (btn.dataset.action === 'add-choice') {
        const row = addChoice(group);
        if (row) row.querySelector('input[type="text"]').focus();
      } else if (btn.dataset.action === 'remove-choice') {
        btn.closest('.choice-row').remove();
      } else if (btn.dataset.action === 'remove-group') {
        group.remove();
        refresh();
      }
    });
    refresh();
  }

  // ---------- Ô chọn tự gửi form khi đổi giá trị (ví dụ chọn số ngày xem) ----------
  document.querySelectorAll('select[data-auto-submit]').forEach(select => {
    select.addEventListener('change', () => { if (select.form) select.form.submit(); });
  });

  // ---------- Báo đơn mới ----------
  // Mọi trang quản trị hỏi máy chủ mỗi 20 giây để cập nhật huy hiệu "Đơn hàng" ở menu.
  // Riêng trang danh sách đơn còn hiện thanh "Có đơn mới" và phát một tiếng bíp.
  const pulseUrl = document.body.dataset.pulseUrl;
  if (pulseUrl) {
    const badge  = document.getElementById('admOrderBadge');
    const newBar = document.getElementById('orderNewBar');      // chỉ có ở trang danh sách đơn
    let latestId = parseInt(document.body.dataset.pulseLatest, 10) || 0;
    let notified = parseInt(document.body.dataset.pulseNotified, 10) || 0;

    // Trình duyệt chặn âm thanh tự phát: chỉ tạo AudioContext sau lần chạm/bấm phím đầu tiên của người dùng.
    // Tiếng báo được tổng hợp bằng WebAudio (hai nốt ngắn), không cần file âm thanh.
    let audio = null;
    const unlockAudio = () => {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx || audio) return;
      try { audio = new Ctx(); } catch (err) { audio = null; }
    };
    if (newBar) {
      ['pointerdown', 'keydown'].forEach(type => document.addEventListener(type, unlockAudio, { once: true }));
    }
    function beep() {
      if (!audio) return false;                 // người dùng chưa tương tác với trang: im lặng
      if (audio.state === 'suspended') audio.resume();
      [[880, 0], [1175, 0.18]].forEach(([frequency, delay]) => {
        const osc  = audio.createOscillator();
        const gain = audio.createGain();
        const t    = audio.currentTime + delay;
        osc.type = 'sine';
        osc.frequency.value = frequency;
        gain.gain.setValueAtTime(0.0001, t);
        gain.gain.exponentialRampToValueAtTime(0.25, t + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.16);
        osc.connect(gain).connect(audio.destination);
        osc.start(t);
        osc.stop(t + 0.17);
      });
      return true;
    }

    async function poll() {
      let data;
      try {
        const response = await fetch(pulseUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (!response.ok || response.redirected) return;       // hết phiên đăng nhập: thôi, lần tải trang sau sẽ về trang đăng nhập
        data = await response.json();
      } catch (err) {
        return;                                                 // mất mạng tạm thời: thử lại ở lượt sau
      }
      if (!data || !data.ok) return;

      if (badge) {
        badge.textContent = data.pending;
        badge.hidden = data.pending < 1;
        badge.classList.toggle('is-urgent', data.notified > 0);
      }
      // "Mới" = có đơn khách đặt sau lúc tải trang, hoặc thêm khách vừa báo đã chuyển khoản
      const hasNew = data.latest_id > latestId || data.notified > notified;
      latestId = Math.max(latestId, data.latest_id);
      notified = data.notified;
      if (hasNew && newBar) {
        newBar.hidden = false;
        newBar.dataset.beeped = beep() ? '1' : '0';
        document.title = '(Đơn mới) ' + document.title.replace(/^\(Đơn mới\) /, '');
      }
    }
    const POLL_MS = 20000;
    setInterval(poll, POLL_MS);
    window.AdminPulse = { poll, beep };
  }

  // ---------- Tổng kết sàn: gợi ý phí sàn và tiền tiệm nhận ----------
  const summaryForm = document.getElementById('summaryForm');
  if (summaryForm) {
    const channel = document.getElementById('summaryChannel');
    const gross   = document.getElementById('summaryGross');
    const fee     = document.getElementById('summaryFee');
    const feeHint = document.getElementById('summaryFeeHint');
    const netHint = document.getElementById('summaryNetHint');
    const vnd = n => n.toLocaleString('vi-VN') + 'đ';
    const refresh = () => {
      const option = channel.options[channel.selectedIndex];
      const rate   = option && option.dataset.rate ? parseFloat(option.dataset.rate) : null;
      const amount = parseInt(gross.value, 10);
      if (rate === null || isNaN(amount)) {
        fee.placeholder = '';
        return;
      }
      // Cùng công thức với máy chủ: doanh thu x % phí, làm tròn tới đồng
      const suggested = Math.round(amount * rate / 100);
      fee.placeholder = String(suggested);
      feeHint.textContent = 'Gợi ý theo phí ' + rate + '%: ' + vnd(suggested) + '. Để trống để dùng số này, hoặc nhập số sàn thực thu.';
      const used = fee.value === '' ? suggested : parseInt(fee.value, 10) || 0;
      netHint.textContent = 'Tiệm phải nhận ' + vnd(Math.max(0, amount - used)) + ' sau phí. Để trống: chưa đối soát.';
    };
    [channel, gross, fee].forEach(input => input.addEventListener('input', refresh));
    refresh();
  }

  // ---------- Biểu đồ: ô chú thích khi rê chuột hoặc dùng bàn phím ----------
  document.querySelectorAll('.chart').forEach(chart => {
    const tip = chart.querySelector('.chart__tip');
    if (!tip) return;
    const show = (target, x, y) => {
      tip.textContent = target.dataset.tip;
      tip.hidden = false;
      const box = chart.getBoundingClientRect();
      const left = Math.min(Math.max(0, x - box.left + 12), box.width - tip.offsetWidth);
      tip.style.left = left + 'px';
      tip.style.top = Math.max(0, y - box.top - tip.offsetHeight - 8) + 'px';
    };
    chart.querySelectorAll('[data-tip]').forEach(day => {
      day.addEventListener('mousemove', e => show(day, e.clientX, e.clientY));
      day.addEventListener('mouseleave', () => { tip.hidden = true; });
      day.addEventListener('focus', () => {
        const r = day.getBoundingClientRect();
        show(day, r.left + r.width / 2, r.top + 40);
      });
      day.addEventListener('blur', () => { tip.hidden = true; });
    });
  });

  window.AdminUI = { toast };
})();
