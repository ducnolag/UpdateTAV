// Bảng xem trước là ảnh chụp lựa chọn lúc gửi, không phải các ô vừa sửa trên trang.
// Chủ tiệm có thể bỏ tích bớt món ở bảng xem trước; câu xác nhận và nút "Áp dụng" theo đúng số món còn tích.
(() => {
  'use strict';
  const form = document.getElementById('bulkPriceForm');
  const apply = document.getElementById('bulkPriceApply');
  const warning = document.getElementById('bulkPriceChanged');
  if (!form || !apply || !warning) return;

  const button = apply.querySelector('button[type="submit"]');
  const selected = document.getElementById('bulkPriceSelected');
  const pickAll = document.getElementById('bulkPickAll');
  const picks = typeof document.querySelectorAll === 'function'
    ? Array.from(document.querySelectorAll('[data-bulk-pick]')) : [];
  const blocked = apply.dataset && apply.dataset.blocked === '1';

  const initial = new FormData(form);
  const fields = ['danh-muc', 'huong', 'cach-tinh', 'muc', 'lam-tron'];
  let optionsChanged = false;

  const render = () => {
    const total = picks.length;
    const count = picks.filter(pick => pick.checked).length;
    warning.hidden = !optionsChanged;
    button.disabled = optionsChanged || blocked || (total > 0 && count === 0);
    if (total > 0 && apply.dataset) {
      apply.dataset.confirm = (apply.dataset.confirmHead || '') + count + (apply.dataset.confirmTail || ' món?');
    }
    if (selected && total > 0) {
      selected.textContent = count === 0
        ? 'Chưa chọn món nào. Tích ít nhất một món để áp dụng.'
        : 'Đã chọn ' + count + ' / ' + total + ' món sẽ đổi giá. Món bỏ tích giữ nguyên giá hiện tại.';
    }
    if (pickAll) {
      pickAll.checked = count === total;
      pickAll.indeterminate = count > 0 && count < total;
    }
  };

  const sync = () => {
    const current = new FormData(form);
    optionsChanged = fields.some(name => current.get(name) !== initial.get(name));
    render();
  };
  form.addEventListener('input', sync);
  form.addEventListener('change', sync);
  picks.forEach(pick => pick.addEventListener('change', render));
  if (pickAll) {
    pickAll.addEventListener('change', () => {
      picks.forEach(pick => { pick.checked = pickAll.checked; });
      render();
    });
  }
  render();
})();
