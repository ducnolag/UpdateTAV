// Trang giỏ hàng: tăng/giảm số lượng, xoá món, xoá hết mà không tải lại trang.
// Giỏ nằm trên server; mọi con số (thành tiền, tạm tính, số trên header) đều lấy từ phản hồi của server.
(function () {
  const list = document.getElementById('cartItems');
  if (!list || !window.App) return;

  const itemCount = document.getElementById('itemCount');
  const subtotal = document.getElementById('subtotal');
  const checkoutBtn = document.getElementById('checkoutBtn');
  const pickedCount = document.getElementById('pickedCount');
  const selectAll = document.getElementById('selectAll');
  let canCheckout = !checkoutBtn.disabled;   // giỏ có ít nhất một món còn đặt được (theo server)

  // ---------- Chọn món để thanh toán ----------
  // Tạm tính = tổng thành tiền (do server tính, lưu ở data-total) của các món đang được tích chọn.
  // Đây chỉ là con số hiển thị; khi đặt hàng server tính lại toàn bộ từ CSDL.
  function formatMoney(value) {
    return Math.round(value).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '₫';
  }

  function selectableBoxes() {
    return Array.from(list.querySelectorAll('.line-select:not(:disabled)'));
  }

  function refreshSelection() {
    const boxes = selectableBoxes();
    let total = 0;
    let picked = 0;
    boxes.forEach((box) => {
      const item = box.closest('.cart-item');
      item.classList.toggle('is-unpicked', !box.checked);
      if (box.checked) {
        picked += 1;
        total += Number(item.dataset.total) || 0;
      }
    });
    if (pickedCount) pickedCount.textContent = picked;
    subtotal.textContent = formatMoney(total);
    if (selectAll) {
      selectAll.disabled = boxes.length === 0;
      selectAll.checked = boxes.length > 0 && picked === boxes.length;
      selectAll.indeterminate = picked > 0 && picked < boxes.length;
    }
    setCheckoutEnabled(canCheckout && picked > 0);
  }

  list.addEventListener('change', (e) => {
    if (e.target.classList.contains('line-select')) refreshSelection();
    if (e.target === selectAll) {
      selectableBoxes().forEach((box) => { box.checked = selectAll.checked; });
      refreshSelection();
    }
  });

  // ---------- Thông báo nhanh ----------
  const ICONS = {
    success: 'fa-circle-check',
    error: 'fa-circle-xmark',
    info: 'fa-circle-info',
  };

  function notify(message, type = 'info') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'toast ' + type;

    const icon = document.createElement('span');
    icon.className = 'toast-icon';
    icon.innerHTML = '<i class="fa-solid ' + (ICONS[type] || ICONS.info) + '"></i>';

    const text = document.createElement('span');
    text.className = 'toast-text';
    text.textContent = message;          // textContent: thông báo từ server không bị hiểu thành HTML

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'toast-close';
    close.textContent = '✕';
    close.addEventListener('click', () => toast.remove());

    toast.append(icon, text, close);
    container.appendChild(toast);
    setTimeout(() => {
      toast.classList.add('remove');
      setTimeout(() => toast.remove(), 300);
    }, 3000);
  }

  // ---------- Hộp xác nhận ----------
  const modal = document.getElementById('confirmModal');
  const confirmButton = document.getElementById('confirmButton');
  let pendingAction = null;

  function askConfirm(title, message, action) {
    document.getElementById('confirmTitle').textContent = title;
    document.getElementById('confirmMessage').textContent = message;
    pendingAction = action;
    modal.classList.add('active');
    confirmButton.focus();
  }

  function closeConfirm() {
    modal.classList.remove('active');
    pendingAction = null;
  }

  modal.addEventListener('click', (e) => {
    if (e.target === modal || e.target.closest('[data-confirm-close]')) closeConfirm();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeConfirm();
  });
  confirmButton.addEventListener('click', () => {
    const action = pendingAction;
    closeConfirm();
    if (action) action();
  });

  // Mất mạng thì fetch ném lỗi; đổi thành kết quả thất bại để giao diện không bị kẹt ở trạng thái đang gửi
  async function post(url, data) {
    try {
      return await App.post(url, data);
    } catch (err) {
      return { ok: false, message: 'Không kết nối được máy chủ. Vui lòng thử lại.' };
    }
  }

  // ---------- Cập nhật giao diện theo số liệu server trả về ----------
  function applySummary(res) {
    if (typeof res.count === 'number') App.setCartCount(res.count);
    if (typeof res.line_count === 'number') itemCount.textContent = res.line_count;
    if (typeof res.can_checkout === 'boolean') canCheckout = res.can_checkout;
    refreshSelection();
  }

  function setCheckoutEnabled(enabled) {
    checkoutBtn.classList.toggle('is-disabled', !enabled);
    checkoutBtn.disabled = !enabled;
  }

  function showEmptyCart() {
    list.replaceChildren(document.getElementById('emptyCartTemplate').content.cloneNode(true));
  }

  function setQuantity(form, quantity) {
    const max = Number(form.dataset.max) || 50;
    const [minus, plus] = form.querySelectorAll('.qty-btn');
    form.querySelector('.qty-display').textContent = quantity;
    // value của hai nút là số lượng sẽ gửi đi nếu trình duyệt tự gửi form (khi JS lỗi)
    minus.value = quantity - 1;
    plus.value = quantity + 1;
    minus.disabled = quantity <= 1;
    plus.disabled = quantity >= max;
  }

  // ---------- Tăng / giảm số lượng ----------
  async function changeQuantity(form, quantity) {
    const item = form.closest('.cart-item');
    item.classList.add('is-updating');
    const res = await post('/gio-hang/cap-nhat', { line: item.dataset.line, quantity });
    item.classList.remove('is-updating');

    if (!res.ok) {
      notify(res.message || 'Không cập nhật được số lượng.', 'error');
      return;
    }
    setQuantity(form, res.line.quantity);
    item.dataset.total = res.line.line_total_value;
    item.querySelector('.item-price').textContent = res.line.unit_price;
    item.querySelector('.item-total span').textContent = res.line.line_total;
    applySummary(res);
  }

  // ---------- Xoá một món ----------
  async function removeItem(item) {
    item.classList.add('is-updating');
    const res = await post('/gio-hang/xoa', { line: item.dataset.line });
    if (!res.ok) {
      item.classList.remove('is-updating');
      notify(res.message || 'Không xoá được món này.', 'error');
      return;
    }
    item.remove();
    if (res.line_count === 0) showEmptyCart();
    applySummary(res);
    notify(res.message, 'success');
  }

  // ---------- Xoá hết ----------
  async function clearCart() {
    const res = await post('/gio-hang/xoa-het');
    if (!res.ok) {
      notify(res.message || 'Không xoá được giỏ hàng.', 'error');
      return;
    }
    showEmptyCart();
    document.getElementById('clearCartForm')?.remove();
    applySummary(res);
    notify(res.message, 'success');
  }

  // Một bộ lắng nghe cho cả danh sách: các form trong từng món đều gửi qua đây
  list.addEventListener('submit', (e) => {
    const form = e.target;
    e.preventDefault();

    if (form.classList.contains('quantity-control')) {
      const step = Number(e.submitter && e.submitter.dataset.step) || 0;
      const current = Number(form.querySelector('.qty-display').textContent) || 1;
      if (step !== 0) changeQuantity(form, current + step);
    } else if (form.classList.contains('remove-form')) {
      const item = form.closest('.cart-item');
      const name = item.querySelector('.item-name').textContent.trim();
      askConfirm('Xác nhận xoá', 'Bạn có chắc muốn xoá "' + name + '" khỏi giỏ hàng?', () => removeItem(item));
    } else if (form.id === 'clearCartForm') {
      askConfirm('Xoá toàn bộ giỏ hàng', 'Bạn có chắc muốn xoá tất cả món trong giỏ hàng?', clearCart);
    }
  });

  refreshSelection();
})();
