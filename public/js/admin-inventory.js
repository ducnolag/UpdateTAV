// Màn hình Kho: thêm/bỏ dòng ở phiếu nhập, yêu cầu nhập hàng và định mức, tính thành tiền tạm (máy chủ tính lại khi lưu),
// lọc nhanh bảng theo tên. Không có JS thì form vẫn gửi được với các dòng có sẵn.
(function () {
  'use strict';

  const money = n => Math.round(n).toLocaleString('vi-VN') + '₫';
  // "1,5" hoặc "1.5" -> 1.5; "25.000" (giá tiền) -> 25000
  const number = (text, isMoney) => {
    text = String(text || '').trim().replace(/\s/g, '');
    if (isMoney) return Number(text.replace(/[.,]/g, '')) || 0;
    return Number(text.replace(',', '.')) || 0;
  };

  document.querySelectorAll('[data-inv-lines]').forEach(table => {
    const body = table.tBodies[0];
    const form = table.closest('form');
    const template = body.querySelector('[data-inv-line]').cloneNode(true);
    template.querySelectorAll('input').forEach(i => { i.value = ''; });
    template.querySelectorAll('select').forEach(s => { s.selectedIndex = 0; });
    const amountCell = template.querySelector('[data-inv-amount]');
    if (amountCell) amountCell.textContent = '—';

    function recalc() {
      if (!table.hasAttribute('data-inv-amounts')) return;
      let total = 0;
      body.querySelectorAll('[data-inv-line]').forEach(row => {
        const qty = number(row.querySelector('[data-inv-qty]').value, false);
        const cost = number(row.querySelector('[data-inv-cost]').value, true);
        const cell = row.querySelector('[data-inv-amount]');
        const amount = qty * cost;
        cell.textContent = qty && cost ? money(amount) : '—';
        total += amount;
      });
      table.querySelector('[data-inv-total]').textContent = money(total);
    }

    form.querySelector('[data-inv-add]').addEventListener('click', () => {
      const row = template.cloneNode(true);
      body.append(row);
      const select = row.querySelector('select');
      if (select) select.focus();
    });
    body.addEventListener('click', e => {
      const button = e.target.closest('[data-inv-remove]');
      if (!button) return;
      const row = button.closest('[data-inv-line]');
      if (body.querySelectorAll('[data-inv-line]').length > 1) {
        row.remove();
      } else {
        row.querySelectorAll('input').forEach(i => { i.value = ''; });
        row.querySelectorAll('select').forEach(s => { s.selectedIndex = 0; });
      }
      recalc();
    });
    // Chọn nguyên liệu ở phiếu nhập: gợi ý đơn giá bằng giá vốn bình quân hiện tại nếu ô còn trống
    body.addEventListener('change', e => {
      if (e.target.matches('select') && table.hasAttribute('data-inv-amounts')) {
        const option = e.target.selectedOptions[0];
        const cost = e.target.closest('[data-inv-line]').querySelector('[data-inv-cost]');
        if (option && option.dataset.cost && Number(option.dataset.cost) > 0 && !cost.value) cost.value = option.dataset.cost;
      }
      recalc();
    });
    body.addEventListener('input', recalc);
    recalc();
  });

  // Phiếu nhập: chọn một yêu cầu nhập hàng đã duyệt thì mở lại form với nhà cung cấp và các dòng dự kiến của yêu cầu đó
  // (chỉ ở form tạo mới; không có JS thì vẫn chọn và gửi được, chỉ là không điền sẵn dòng)
  document.querySelectorAll('select[data-request-url]').forEach(select => {
    select.addEventListener('change', () => {
      if (select.value) window.location.href = select.dataset.requestUrl + encodeURIComponent(select.value);
    });
  });

  // Lọc bảng theo tên (định mức món)
  document.querySelectorAll('[data-filter-table]').forEach(input => {
    const table = document.querySelector(input.dataset.filterTable);
    if (!table) return;
    const plain = t => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd');
    input.addEventListener('input', () => {
      const keyword = plain(input.value.trim());
      table.querySelectorAll('tbody tr').forEach(row => {
        row.hidden = keyword !== '' && !plain(row.dataset.filterText || '').includes(keyword);
      });
    });
  });
})();
