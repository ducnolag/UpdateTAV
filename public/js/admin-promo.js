// Form mã giảm giá (UC-6.2) và chương trình khuyến mãi (UC-6.1): câu xem trước luật, cảnh báo, hỏi xác nhận khi tắt.
// Hộp xác nhận do admin.js lo: nó đọc form.dataset.confirm lúc gửi, nên ở đây chỉ cần đặt / bỏ câu hỏi.
(() => {
  'use strict';

  const num = v => Number(v).toLocaleString('vi-VN');
  const money = v => num(v) + 'đ';
  const intOf = input => {
    if (!input || input.value.trim() === '') return null;
    const v = parseInt(input.value, 10);
    return Number.isFinite(v) ? v : null;
  };
  // 'YYYY-MM-DDTHH:MM' -> 'DD/MM' (thêm năm khi hai đầu khác năm)
  const dayOf = (value, withYear) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(value || '');
    if (!m) return '';
    return m[3] + '/' + m[2] + (withYear ? '/' + m[1] : '');
  };
  const dateRange = (startInput, endInput) => {
    const s = startInput ? startInput.value : '';
    const e = endInput ? endInput.value : '';
    if (!s || !e) return '';
    const withYear = s.slice(0, 4) !== e.slice(0, 4);
    return dayOf(s, withYear) + '–' + dayOf(e, withYear);
  };
  const setConfirm = (form, text) => {
    if (text) form.dataset.confirm = text;
    else delete form.dataset.confirm;
  };
  const watch = (form, fn) => {
    form.addEventListener('input', fn);
    form.addEventListener('change', fn);
    fn();
  };

  // ---------- Mã giảm giá ----------
  const coupon = document.getElementById('couponForm');
  if (coupon) {
    const f = name => coupon.elements.namedItem(name);
    const preview = document.getElementById('couponPreview');
    const warn = document.getElementById('couponUsageWarn');
    const used = parseInt(coupon.dataset.used || '0', 10) || 0;
    const wallet = parseInt(coupon.dataset.wallet || '0', 10) || 0;
    const wasActive = coupon.dataset.wasActive === '1';

    watch(coupon, () => {
      const type = f('type') ? f('type').value : 'percent';
      const value = intOf(f('value'));
      const max = intOf(f('max_discount'));
      const min = intOf(f('min_order')) || 0;
      const limit = intOf(f('usage_limit'));
      const perUser = intOf(f('per_user_limit'));
      const points = intOf(f('points_cost'));
      const code = (f('code') ? f('code').value : '').trim().toUpperCase();

      // Câu xem trước, ví dụ: "Giảm 10%, tối đa 30.000đ, cho đơn từ 100.000đ · 100 lượt · mỗi khách 1 lượt · 12/12–31/12"
      if (preview) {
        const parts = [];
        let head;
        if (value === null) head = 'Chưa nhập mức giảm';
        else if (type === 'percent') head = 'Giảm ' + value + '%' + (max !== null ? ', tối đa ' + money(max) : '');
        else if (type === 'fixed') head = 'Giảm ' + money(value);
        else head = 'Miễn phí giao hàng tới ' + money(value);
        head += min > 0 ? ', cho đơn từ ' + money(min) : ', không cần đơn tối thiểu';
        parts.push(head);
        parts.push(limit !== null ? num(limit) + ' lượt' : 'không giới hạn lượt');
        if (perUser !== null) parts.push('mỗi khách ' + num(perUser) + ' lượt');
        if (points !== null) parts.push('đổi bằng ' + num(points) + ' điểm');
        if (f('new_customer_only') && f('new_customer_only').checked) parts.push('chỉ khách chưa có đơn');
        const range = dateRange(f('starts_at'), f('ends_at'));
        if (range) parts.push(range);
        preview.textContent = (code ? code + ': ' : '') + parts.join(' · ');
        preview.hidden = false;
      }

      // Cảnh báo tổng lượt nhỏ hơn số đã dùng / số đã nằm trong ví khách
      let usageWarning = '';
      if (limit !== null && limit < used) {
        usageWarning = 'Tổng lượt (' + num(limit) + ') nhỏ hơn số lượt đã dùng (' + num(used) + '): mã sẽ hết lượt ngay khi lưu.';
      } else if (limit !== null && wallet > 0 && limit < used + wallet) {
        usageWarning = 'Tổng lượt (' + num(limit) + ') nhỏ hơn số lượt đã dùng cộng mã đang nằm trong ví khách ('
          + num(used + wallet) + '): một số khách đã đổi mã sẽ không dùng được.';
      }
      if (warn) {
        warn.textContent = usageWarning;
        warn.hidden = usageWarning === '';
      }

      const questions = [];
      if (wasActive && f('is_active') && !f('is_active').checked) {
        questions.push('Lưu và tắt mã' + (code ? ' "' + code + '"' : '') + '? Khách sẽ không dùng được mã này, kể cả mã đã đổi trong ví.');
      }
      if (usageWarning) questions.push(usageWarning + ' Vẫn lưu?');
      setConfirm(coupon, questions.join(' '));
    });
  }

  // ---------- Chương trình khuyến mãi ----------
  const promo = document.getElementById('promotionForm');
  if (promo) {
    const f = name => promo.elements.namedItem(name);
    const preview = document.getElementById('promotionPreview');
    const wasActive = promo.dataset.wasActive === '1';
    const categoryName = select => {
      if (!select || !select.value) return '';
      const option = select.options[select.selectedIndex];
      return option ? option.textContent.replace(/^(—\s*)+/, '').trim() : '';
    };

    watch(promo, () => {
      // Ví dụ: "Giảm 20% Mì Cay khi mua kèm Nước Uống, 11:00–14:00, 01/12–31/12"
      if (preview) {
        const percent = intOf(f('discount_percent'));
        const target = categoryName(f('target_category_id')) || '(chưa chọn danh mục được giảm)';
        let text = 'Giảm ' + (percent !== null ? percent + '%' : '…%') + ' ' + target;
        if (f('type') && f('type').value === 'buy_x_discount_y') {
          text += ' khi mua kèm ' + (categoryName(f('trigger_category_id')) || '(chưa chọn danh mục phải mua kèm)');
        }
        const from = f('daily_start') ? f('daily_start').value : '';
        const to = f('daily_end') ? f('daily_end').value : '';
        if (from && to) text += ', ' + from + '–' + to + (to < from ? ' (qua nửa đêm)' : '');
        else if (!from && !to) text += ', cả ngày';
        else text += ', khung giờ chưa đủ hai đầu';
        const range = dateRange(f('starts_at'), f('ends_at'));
        if (range) text += ', ' + range;
        preview.textContent = text;
        preview.hidden = false;
      }

      setConfirm(promo, wasActive && f('is_active') && !f('is_active').checked
        ? 'Lưu và tắt chương trình? Đơn đặt từ lúc này không còn được giảm theo chương trình; đơn đã đặt giữ nguyên số tiền đã giảm.'
        : '');
    });
  }
})();
