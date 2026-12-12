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
    if (isError && scopedContent) showError(message);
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
  const scopedContent = document.querySelector('.adm-content[data-confirm-actions]');
  const errorDialog = document.getElementById('admError');
  function showError(message) {
    if (!message) return;
    if (!errorDialog || typeof errorDialog.showModal !== 'function') { window.alert(message); return; }
    errorDialog.querySelector('#admErrorText').textContent = message;
    if (!errorDialog.open) errorDialog.showModal();
  }
  if (errorDialog) errorDialog.querySelector('[data-error-close]').addEventListener('click', () => errorDialog.close());
  if (scopedContent) {
    const errors = Array.from(scopedContent.querySelectorAll('.alert--error')).map(el => el.textContent.trim()).filter(Boolean);
    if (errors.length) showError(errors.join('\n\n'));
    let invalidShown = false;
    scopedContent.addEventListener('invalid', e => {
      if (invalidShown) return;
      invalidShown = true;
      showError(e.target.validationMessage || 'Vui lòng kiểm tra lại thông tin đã nhập.');
      setTimeout(() => { invalidShown = false; }, 0);
    }, true);
  }
  let pendingForm = null;
  let pendingSubmitter = null;
  document.addEventListener('submit', e => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || e.defaultPrevented || form.dataset.confirmed === '1') return;
    const scoped = scopedContent && scopedContent.contains(form) && form.method.toLowerCase() === 'post';
    if (!form.dataset.confirm && !scoped) return;
    const submitter = e.submitter;
    const label = submitter ? (submitter.textContent || submitter.value || '').trim().replace(/\s+/g, ' ') : '';
    const message = form.dataset.confirm || ('Bạn có chắc muốn thực hiện thao tác' + (label ? ' “' + label + '”' : ' này') + '?');
    e.preventDefault();
    if (!dialog || typeof dialog.showModal !== 'function') {
      // Trình duyệt cũ không có <dialog>: dùng hộp hỏi mặc định
      if (window.confirm(message)) {
        form.dataset.confirmed = '1';
        if (form.requestSubmit) form.requestSubmit(submitter || undefined); else HTMLFormElement.prototype.submit.call(form);
        delete form.dataset.confirmed;
      }
      return;
    }
    pendingForm = form;
    pendingSubmitter = submitter;
    dialog.querySelector('[data-confirm-text]').textContent = message;
    const ok = dialog.querySelector('[data-confirm-ok]');
    ok.textContent = form.dataset.confirmLabel || 'Đồng ý';
    dialog.showModal();
  });
  if (dialog) {
    dialog.querySelector('[data-confirm-ok]').addEventListener('click', () => {
      const form = pendingForm;
      const submitter = pendingSubmitter;
      pendingForm = null;
      dialog.close();
      if (form) {
        form.dataset.confirmed = '1';
        if (form.requestSubmit) form.requestSubmit(submitter || undefined); else HTMLFormElement.prototype.submit.call(form);
        delete form.dataset.confirmed;
      }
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
        if (!window.confirm('Xoá lựa chọn này khỏi sản phẩm? Thay đổi sẽ được lưu khi bạn lưu sản phẩm.')) return;
        btn.closest('.choice-row').remove();
      } else if (btn.dataset.action === 'remove-group') {
        if (!window.confirm('Xoá nhóm và các lựa chọn trong nhóm? Thay đổi sẽ được lưu khi bạn lưu sản phẩm.')) return;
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
  // Mọi trang quản trị hỏi máy chủ theo chu kỳ (data-pulse-seconds: tham số "admin_order_pulse_seconds", mặc định 20 giây)
  // để cập nhật huy hiệu "Đơn hàng" ở menu.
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
      // Cho các phần khác của trang dùng chung một lượt hỏi (ví dụ báo đơn bị sàn huỷ ở cuối file)
      document.dispatchEvent(new CustomEvent('admin:pulse', { detail: data }));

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
    const POLL_MS = (parseInt(document.body.dataset.pulseSeconds, 10) || 20) * 1000;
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
    const other   = document.getElementById('summaryOther');    // khoản khấu trừ khác (UC-3.2)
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
      // Tiền nhận = doanh thu - phí sàn - khấu trừ khác (cùng công thức với máy chủ)
      const minus = other ? parseInt(other.value, 10) || 0 : 0;
      netHint.textContent = 'Tiệm phải nhận ' + vnd(amount - used - minus) + ' sau phí sàn và khấu trừ khác. Để trống: chưa đối soát.';
    };
    [channel, gross, fee, other].forEach(input => input && input.addEventListener('input', refresh));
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

  // ---------- Tiền COD: chênh lệch = thực nhận - tổng phải nộp; lệch thì bắt buộc ghi lý do ----------
  const codForm = document.getElementById('codForm');
  if (codForm) {
    const amount   = document.getElementById('codAmount');
    const note     = document.getElementById('codNote');
    const hint     = document.getElementById('codDiff');
    const expected = parseInt(codForm.dataset.expected, 10) || 0;
    const vnd = n => n.toLocaleString('vi-VN') + 'đ';
    const refresh = () => {
      const digits = amount.value.replace(/[.,\s]/g, '');
      hint.className = 'field__hint';
      if (!/^\d+$/.test(digits)) {
        hint.textContent = 'Chênh lệch = thực nhận − tổng phải nộp.';
        note.required = false;
        return;
      }
      const difference = parseInt(digits, 10) - expected;
      note.required = difference !== 0;
      if (difference === 0) {
        hint.textContent = 'Đủ tiền.';
        hint.classList.add('cod-diff--even');
      } else if (difference < 0) {
        hint.textContent = 'Thiếu ' + vnd(-difference) + ': phải ghi lý do.';
        hint.classList.add('cod-diff--short');
      } else {
        hint.textContent = 'Thừa ' + vnd(difference) + ': phải ghi lý do.';
        hint.classList.add('cod-diff--over');
      }
    };
    amount.addEventListener('input', refresh);
    refresh();
  }

  // ---------- QT-7: chép vào bộ nhớ tạm (khoá API vừa tạo) ----------
  document.querySelectorAll('[data-copy]').forEach(button => {
    const source = document.querySelector(button.dataset.copy);
    if (!source) return;
    source.addEventListener('focus', () => source.select());
    button.addEventListener('click', () => {
      const text = source.value !== undefined ? source.value : source.textContent;
      const done = () => toast('Đã chép.');
      const fallback = () => {
        source.select();
        try { document.execCommand('copy'); done(); } catch (e) { toast('Không chép được, hãy bôi đen và chép tay.', true); }
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done, fallback);
      } else {
        fallback();
      }
    });
  });

  // ---------- QT-7: xuất CSV (UC-7.10) - tải file bằng fetch để vừa tải vừa hiện được thông báo ----------
  document.querySelectorAll('a[data-export]').forEach(link => {
    link.addEventListener('click', event => {
      if (!window.fetch || !window.URL || !URL.createObjectURL) return; // trình duyệt cũ: để liên kết tự tải file
      event.preventDefault();
      if (link.classList.contains('is-busy')) return;
      link.classList.add('is-busy');
      fetch(link.href, { headers: { 'X-Export': '1', 'Accept': 'text/csv, application/json' }, credentials: 'same-origin' })
        .then(response => {
          const type = response.headers.get('Content-Type') || '';
          if (!response.ok || type.indexOf('text/csv') !== 0) {
            return response.text().then(body => {
              let message = 'Không xuất được file. Hãy thử lại.';
              try { message = JSON.parse(body).message || message; } catch (e) { /* không phải JSON: giữ câu chung */ }
              toast(message, true);
            });
          }
          const empty = response.headers.get('X-Export-Empty') === '1';
          const match = /filename="([^"]+)"/.exec(response.headers.get('Content-Disposition') || '');
          return response.blob().then(blob => {
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = match ? match[1] : 'xuat-du-lieu.csv';
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
            toast(empty ? 'Không có dữ liệu trong khoảng đã chọn.' : 'Đã xuất file CSV.', empty);
          });
        })
        .catch(() => toast('Không xuất được file. Hãy thử lại.', true))
        .then(() => link.classList.remove('is-busy'));
    });
  });

  // ---------- QT-7: trang Tổng quan (UC-7.11) - hỏi lại máy chủ định kỳ, cập nhật các ô, không tải lại trang ----------
  const dashboardTiles = document.getElementById('dashboardTiles');
  if (dashboardTiles && window.fetch) {
    const seconds = Math.max(10, parseInt(dashboardTiles.dataset.refreshSeconds, 10) || 60);
    const updated = document.getElementById('dashboardUpdated');
    const refreshDashboard = () => {
      if (document.hidden) return;
      fetch(dashboardTiles.dataset.refreshUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(response => (response.ok ? response.json() : null))
        .then(data => {
          if (!data || !data.tiles) return;
          Object.keys(data.tiles).forEach(key => {
            const el = document.querySelector('[data-tile="' + key + '"]');
            if (el && el.textContent !== data.tiles[key]) el.textContent = data.tiles[key];
          });
          Object.keys(data.channels || {}).forEach(id => {
            const el = document.querySelector('[data-channel="' + id + '"]');
            if (el && el.textContent !== data.channels[id]) el.textContent = data.channels[id];
          });
          if (updated && data.time) updated.textContent = 'Cập nhật lúc ' + data.time + '.';
        })
        .catch(() => { /* mất mạng tạm thời: giữ số cũ, lần sau hỏi lại */ });
    };
    setInterval(refreshDashboard, seconds * 1000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshDashboard(); });
  }

  // ---------- QT-7: mã QR gọi món tại quán ở trang Cấu hình (UC-7.4) ----------
  document.querySelectorAll('[data-qr]').forEach(box => {
    if (typeof window.qrcode !== 'function') {
      box.textContent = 'Không tải được thư viện vẽ mã QR. Hãy kiểm tra kết nối mạng rồi tải lại trang.';
      return;
    }
    const qr = window.qrcode(0, 'M');
    qr.addData(box.dataset.qr);
    qr.make();
    box.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 4, scalable: true });
  });
  document.querySelectorAll('[data-print-qr]').forEach(button => {
    button.addEventListener('click', () => {
      const box = document.querySelector(button.dataset.printQr);
      const svg = box && box.querySelector('svg');
      if (!svg) return;
      const page = window.open('', '_blank', 'width=520,height=640');
      if (!page) { toast('Trình duyệt chặn cửa sổ in. Hãy cho phép mở cửa sổ rồi thử lại.', true); return; }
      const title = document.createElement('h1');
      title.textContent = button.dataset.printTitle || '';
      page.document.title = title.textContent;
      const style = page.document.createElement('style');
      style.textContent = 'body{font-family:sans-serif;text-align:center;margin:24px}h1{font-size:22px}svg{width:320px;height:320px}';
      page.document.head.appendChild(style);
      page.document.body.appendChild(page.document.importNode(title, true));
      page.document.body.appendChild(page.document.importNode(svg, true));
      page.focus();
      page.print();
    });
  });

  // ---------- Đơn sàn nhận tự động (UC-3.3): báo nhân viên dừng làm món khi sàn huỷ đơn ----------
  // Lượt hỏi "đơn mới" trả kèm id của lần sàn báo huỷ gần nhất; id lớn hơn id đã xem (lưu ở trình duyệt) thì hiện
  // một thanh báo ở đầu trang, ở lại cho tới khi nhân viên bấm "Đã biết".
  document.addEventListener('admin:pulse', event => {
    const data = event.detail || {};
    const id = parseInt(data.platform_cancel_id, 10) || 0;
    if (id < 1) return;
    const KEY = 'admin.platformCancelSeen';
    let seen = null;
    try { seen = window.localStorage.getItem(KEY); } catch (err) { return; }
    if (seen === null) {                      // lần đầu dùng trình duyệt này: lấy mốc, không báo chuyện cũ
      try { window.localStorage.setItem(KEY, String(id)); } catch (err) { /* không lưu được thì thôi */ }
      return;
    }
    if (id <= (parseInt(seen, 10) || 0) || document.getElementById('platformCancelBar')) return;

    const bar = document.createElement('div');
    bar.id = 'platformCancelBar';
    bar.className = 'alert alert--error order-new';
    bar.setAttribute('role', 'alert');
    const icon = document.createElement('i');
    icon.className = 'fa-solid fa-ban';
    const text = document.createElement('span');
    const strong = document.createElement('strong');
    strong.textContent = 'Sàn vừa huỷ đơn' + (data.platform_cancel_code ? ' ' + data.platform_cancel_code : '') + ': dừng làm món của đơn này.';
    const link = document.createElement('a');
    link.href = '/admin/don-hang?trang-thai=cancelled';
    link.textContent = 'Xem đơn đã huỷ';
    text.append(strong, ' ', link);
    const ok = document.createElement('button');
    ok.type = 'button';
    ok.className = 'btn btn--sm';
    ok.textContent = 'Đã biết';
    ok.addEventListener('click', () => {
      try { window.localStorage.setItem(KEY, String(id)); } catch (err) { /* không lưu được thì thôi */ }
      bar.remove();
    });
    bar.append(icon, text, ok);
    const main = document.querySelector('.adm-content');
    if (main) main.prepend(bar);
    if (window.AdminPulse) window.AdminPulse.beep();
  });

  window.AdminUI = { toast };
})();
