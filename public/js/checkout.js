// Trang thanh toán: ẩn/hiện phần nhập theo cách nhận hàng, kiểm tra ô bắt buộc, áp mã giảm giá và cập nhật
// bảng tính tiền không tải lại trang. Mọi con số đều do máy chủ tính; trang không gửi lên khoản tiền nào.
(function () {
  const form = document.getElementById('checkoutForm');
  if (!form || !window.App) return;

  const deliverySection = document.getElementById('deliverySection');
  const receiverSection = document.getElementById('receiverSection');
  const newAddressSection = document.getElementById('newAddressSection');
  const pickupSection = document.getElementById('pickupSection');
  const zoneSelect = document.getElementById('zoneSelect');
  const zoneHint = document.getElementById('zoneHint');
  const summaryRows = document.getElementById('summaryRows');
  const placeButtons = Array.from(form.querySelectorAll('.js-place'));
  const barTotal = document.getElementById('placeBarTotal');

  const couponEntry = document.getElementById('couponEntry');
  const couponInput = document.getElementById('couponInput');
  const couponApply = document.getElementById('couponApply');
  const couponApplied = document.getElementById('couponApplied');
  const couponRemove = document.getElementById('couponRemove');
  const couponCode = document.getElementById('couponCode');
  const couponLabel = document.getElementById('couponLabel');
  const couponError = document.getElementById('couponError');

  const checkedValue = (name) => {
    const el = form.querySelector('input[name="' + name + '"]:checked');
    return el ? el.value : null;
  };

  // ---------- Lựa chọn hiện tại ----------
  function selection() {
    const fulfillment = checkedValue('fulfillment') || 'delivery';
    // Chưa có địa chỉ đã lưu thì address_id là ô ẩn mang giá trị 0
    const hiddenAddress = form.querySelector('input[type="hidden"][name="address_id"]');
    const addressId = hiddenAddress ? '0' : (checkedValue('address_id') || '0');
    return { fulfillment, address_id: addressId, zone_id: addressId === '0' ? zoneSelect.value : '' };
  }

  function syncSections() {
    const s = selection();
    const delivery = s.fulfillment === 'delivery';
    const newAddress = delivery && s.address_id === '0';
    deliverySection.hidden = !delivery;
    newAddressSection.hidden = !newAddress;
    receiverSection.hidden = delivery && !newAddress;
    pickupSection.hidden = delivery;
  }

  // ---------- Kiểm tra ô bắt buộc trước khi gửi (máy chủ vẫn kiểm tra lại) ----------
  function setError(input, message) {
    const box = document.getElementById(input.id + 'Error');
    input.setAttribute('aria-invalid', message ? 'true' : 'false');
    if (box) { box.textContent = message || ''; box.hidden = !message; }
  }
  function validate() {
    const problems = [];
    const check = (input, ok, message) => { setError(input, ok ? '' : message); if (!ok) problems.push(input); };
    if (!receiverSection.hidden) {
      check(form.elements.receiver_name, form.elements.receiver_name.value.trim() !== '', 'Nhập tên người nhận.');
      check(form.elements.phone, /^0\d{9}$/.test(form.elements.phone.value.trim()), 'Nhập số điện thoại 10 chữ số, bắt đầu bằng 0.');
    } else {
      setError(form.elements.receiver_name, '');
      setError(form.elements.phone, '');
    }
    if (!newAddressSection.hidden) {
      check(zoneSelect, zoneSelect.value !== '', 'Chọn quận giao hàng.');
      check(form.elements.address_line, form.elements.address_line.value.trim() !== '', 'Nhập số nhà, ngõ, tên đường.');
    } else {
      setError(zoneSelect, '');
      setError(form.elements.address_line, '');
    }
    if (problems.length) problems[0].focus();
    return problems.length === 0;
  }

  // ---------- Bảng tính tiền ----------
  function renderSummary(summary) {
    if (!summary) return;
    summaryRows.replaceChildren(...summary.rows.map((row) => {
      const line = document.createElement('div');
      line.className = 'summary-line ' + row.kind;
      const label = document.createElement('span');
      label.textContent = row.label;          // textContent: nhãn từ máy chủ không bị hiểu thành HTML
      const amount = document.createElement('span');
      amount.textContent = row.amount;
      line.append(label, amount);
      return line;
    }));
    if (barTotal && summary.total) barTotal.textContent = summary.total;

    const hasCode = !!summary.coupon_code;
    couponEntry.hidden = hasCode;
    couponApplied.hidden = !hasCode;
    couponApplied.classList.toggle('has-error', !!summary.coupon_error);
    couponCode.textContent = summary.coupon_code || '';
    couponLabel.textContent = summary.coupon_label || '';
    if (hasCode) showCouponError(summary.coupon_error);
    zoneHint.hidden = selection().fulfillment !== 'delivery' || summary.zone_selected;
  }
  function showCouponError(message) {
    couponError.textContent = message || '';
    couponError.hidden = !message;
  }

  let refreshSeq = 0;
  async function refreshSummary() {
    const seq = ++refreshSeq;
    summaryRows.classList.add('is-loading');
    try {
      const response = await fetch('/thanh-toan?' + new URLSearchParams(selection()), { headers: { Accept: 'application/json' } });
      const json = await response.json();
      // Khách đổi lựa chọn liên tiếp: chỉ dùng kết quả của lần hỏi mới nhất
      if (seq === refreshSeq && json.ok) renderSummary(json.summary);
    } catch (e) {
      // Mất mạng: giữ bảng cũ; lúc đặt hàng máy chủ vẫn tính lại từ đầu
    }
    if (seq === refreshSeq) summaryRows.classList.remove('is-loading');
  }

  form.addEventListener('change', (e) => {
    const name = e.target.name;
    if (name === 'fulfillment' || name === 'address_id' || name === 'zone_id') {
      syncSections();
      refreshSummary();
    }
    if (name === 'payment_method') {
      form.querySelectorAll('.payment-option').forEach((option) => option.classList.toggle('active', option.contains(e.target)));
      form.querySelectorAll('[data-payment-hint]').forEach((hint) => { hint.hidden = hint.dataset.paymentHint !== e.target.value; });
    }
    if (e.target.getAttribute('aria-invalid') === 'true') setError(e.target, '');
  });

  // ---------- Mã giảm giá ----------
  async function sendCoupon(action) {
    const data = Object.assign({ coupon_action: action, coupon_code: couponInput.value.trim() }, selection());
    couponApply.disabled = true;
    couponRemove.disabled = true;
    let json;
    try {
      json = await App.post('/thanh-toan/ma-giam-gia', data);
    } catch (e) {
      json = { ok: false, message: 'Không kết nối được máy chủ. Bạn thử lại nhé.' };
    }
    couponApply.disabled = false;
    couponRemove.disabled = false;
    renderSummary(json.summary);
    if (json.ok) {
      couponInput.value = '';
      if (action === 'remove') showCouponError('');
      if (window.Site) Site.toast(json.message);
    } else {
      showCouponError(json.message);
    }
    return !!json.ok;
  }
  couponApply.addEventListener('click', (e) => {
    e.preventDefault();
    if (couponInput.value.trim() === '') {
      showCouponError('Nhập mã giảm giá rồi bấm Áp dụng.');
      couponInput.focus();
      return;
    }
    sendCoupon('apply');
  });
  couponRemove.addEventListener('click', (e) => {
    e.preventDefault();
    sendCoupon('remove');
  });

  // Enter trong ô mã = bấm "Áp dụng"; Enter ở các ô chữ khác không gửi form (nút đầu tiên của form là nút áp mã)
  form.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter' || e.target.tagName !== 'INPUT') return;
    e.preventDefault();
    if (e.target === couponInput) couponApply.click();
  });

  // ---------- Đặt hàng ----------
  let submitting = false;
  const lock = () => placeButtons.forEach((b) => { b.disabled = true; b.classList.add('is-loading'); });
  form.addEventListener('submit', async (e) => {
    if (e.submitter && !e.submitter.classList.contains('js-place')) return;   // nút áp/gỡ mã khi JS lỗi giữa chừng
    if (submitting) { e.preventDefault(); return; }                            // chặn bấm hai lần
    if (!validate()) { e.preventDefault(); return; }
    // Khách gõ mã nhưng quên bấm "Áp dụng": áp trước, mã lỗi thì dừng lại để khách biết
    if (!couponEntry.hidden && couponInput.value.trim() !== '') {
      e.preventDefault();
      if (await sendCoupon('apply')) {
        submitting = true;
        lock();
        form.submit();
      } else {
        couponInput.focus();
      }
      return;
    }
    submitting = true;
    setTimeout(lock, 0);   // khoá sau khi trình duyệt đã lấy dữ liệu form để gửi
  });

  syncSections();
})();
