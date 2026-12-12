// Trợ giúp ở form món và form danh mục (UC-5.1, UC-5.2, UC-5.3).
// Câu xác nhận được gán vào form.dataset.confirm trước khi admin.js đọc nó (admin.js nghe "submit" ở document).
(() => {
  'use strict';

  // Giá gạch và giá bán vẫn là dữ liệu được lưu; % chỉ giúp tính giá và xem trước nhãn.
  const price = document.getElementById('price');
  const oldPrice = document.getElementById('price_old');
  const mode = document.querySelector('[data-price-mode]');
  const percent = document.querySelector('[data-price-percent]');
  const modeControl = document.querySelector('[data-price-mode-control]');
  const percentControl = document.querySelector('[data-price-percent-control]');
  const discount = document.querySelector('[data-price-discount]');
  if (price && oldPrice && mode && percent && modeControl && percentControl && discount) {
    modeControl.hidden = false;
    let previousAmount = price.value;
    const sync = () => {
      const byPercent = mode.value === 'percent';
      percentControl.hidden = false;
      percent.required = byPercent;
      percent.readOnly = !byPercent;
      document.querySelector('[data-price-percent-hint]').textContent = byPercent
        ? 'Giá bán được tính từ giá gạch ngang, làm tròn đến đồng.'
        : 'Phần trăm được tính từ giá gạch ngang và giá bán, làm tròn.';
      oldPrice.required = byPercent;
      price.readOnly = byPercent;
      if (byPercent) {
        const old = Number(oldPrice.value);
        const rate = Number(percent.value);
        price.value = oldPrice.value && oldPrice.validity.valid && percent.value && percent.validity.valid
          ? String(Math.round(old * (100 - rate) / 100)) : '';
      }
      const current = Number(price.value);
      const old = Number(oldPrice.value);
      const amount = old > current && current > 0 ? Math.round((old - current) / old * 100) : 0;
      if (!byPercent) percent.value = amount > 0 ? String(amount) : '';
      discount.textContent = amount > 0 ? 'Nhãn trên website: -' + amount + '% (làm tròn).' : 'Chưa có nhãn giảm giá.';
    };
    mode.addEventListener('change', () => {
      if (mode.value === 'percent') previousAmount = price.value;
      else if (!price.value) price.value = previousAmount;
      sync();
    });
    [price, oldPrice, percent].forEach(input => input.addEventListener('input', sync));
    sync();
  }

  // ---------- Đếm nhãn đã chọn, khoá các ô còn lại khi đủ số nhãn tối đa ----------
  document.querySelectorAll('[data-max-tags]').forEach(box => {
    const max = parseInt(box.dataset.maxTags, 10) || 0;
    const counter = box.parentElement ? box.parentElement.querySelector('[data-tag-counter]') : null;
    const inputs = Array.from(box.querySelectorAll('input[type="checkbox"]'));
    const sync = () => {
      const checked = inputs.filter(input => input.checked).length;
      if (counter) {
        counter.textContent = 'Đã chọn ' + checked + '/' + max + ' nhãn'
          + (max > 0 && checked >= max ? ' (đã đủ, bỏ một nhãn để chọn nhãn khác)' : '');
      }
      inputs.forEach(input => {
        input.disabled = max > 0 && checked >= max && !input.checked;
        const label = input.closest('label');
        if (label) label.title = input.disabled ? 'Mỗi món gắn tối đa ' + max + ' nhãn.' : '';
      });
    };
    box.addEventListener('change', sync);
    sync();
  });

  // ---------- Form món: hỏi lại khi chuyển món đang mở bán sang "Đang ẩn" ----------
  document.querySelectorAll('form[data-product-form]').forEach(form => {
    const status = form.querySelector('[name="status"]');
    const name = form.querySelector('[name="name"]');
    const original = form.dataset.originalStatus || '';
    if (!status || original === '' || original === 'hidden') return;
    const sync = () => {
      if (status.value === 'hidden') {
        const label = name && name.value.trim() !== '' ? name.value.trim() : 'này';
        form.dataset.confirm = 'Ẩn món ' + label + '? Khách sẽ không thấy và không đặt được món này.';
        form.dataset.confirmLabel = 'Ẩn món';
      } else {
        delete form.dataset.confirm;
        delete form.dataset.confirmLabel;
      }
    };
    form.addEventListener('change', sync);
    form.addEventListener('submit', sync);
    sync();
  });

  // ---------- Form danh mục: hỏi lại khi tắt danh mục đang bật ----------
  document.querySelectorAll('form[data-category-form]').forEach(form => {
    const active = form.querySelector('[name="is_active"]');
    const name = form.querySelector('[name="name"]');
    if (!active || form.dataset.wasActive !== '1') return;
    const count = parseInt(form.dataset.productCount, 10) || 0;
    const sync = () => {
      if (!active.checked) {
        const label = name && name.value.trim() !== '' ? name.value.trim() : 'này';
        form.dataset.confirm = 'Tắt danh mục ' + label + '? ' + count + ' món trong danh mục sẽ ẩn với khách.';
        form.dataset.confirmLabel = 'Tắt danh mục';
      } else {
        delete form.dataset.confirm;
        delete form.dataset.confirmLabel;
      }
    };
    form.addEventListener('change', sync);
    form.addEventListener('submit', sync);
    sync();
  });
})();
