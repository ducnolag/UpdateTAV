// Trang giỏ hàng: tăng/giảm số lượng, xoá món, xoá hết mà không tải lại trang.
// Giỏ nằm trên server; mọi con số (thành tiền, tạm tính, số trên header) đều lấy từ phản hồi của server.
(function () {
  const list = document.getElementById('cartItems');
  if (!list || !window.App || !window.Site) return;   // thiếu script chung: để các form tự gửi như bình thường

  const itemCount = document.getElementById('itemCount');
  const subtotal = document.getElementById('subtotal');
  const checkoutBtn = document.getElementById('checkoutBtn');

  const notify = (message, type) => Site.toast(message, type !== 'error');

  // Mất mạng thì fetch ném lỗi; đổi thành kết quả thất bại để giao diện không bị kẹt ở trạng thái đang gửi
  async function post(url, data) {
    try {
      return await App.post(url, data);
    } catch (err) {
      return { ok: false, message: 'Không kết nối được máy chủ. Bạn thử lại nhé.' };
    }
  }

  // ---------- Cập nhật giao diện theo số liệu server trả về ----------
  function applySummary(res) {
    if (typeof res.count === 'number') App.setCartCount(res.count);
    if (typeof res.line_count === 'number') itemCount.textContent = res.line_count;
    if (typeof res.subtotal === 'string') subtotal.textContent = res.subtotal;
    if (typeof res.can_checkout === 'boolean') setCheckoutEnabled(res.can_checkout);
  }

  function setCheckoutEnabled(enabled) {
    checkoutBtn.classList.toggle('is-disabled', !enabled);
    if (enabled) {
      checkoutBtn.removeAttribute('aria-disabled');
      checkoutBtn.removeAttribute('tabindex');
    } else {
      checkoutBtn.setAttribute('aria-disabled', 'true');
      checkoutBtn.setAttribute('tabindex', '-1');
    }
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
  async function changeQuantity(form, quantity, button) {
    const item = form.closest('.cart-item');
    item.classList.add('is-updating');
    const res = await post('/gio-hang/cap-nhat', { line: item.dataset.line, quantity });
    item.classList.remove('is-updating');

    if (!res.ok) {
      notify(res.message || 'Không cập nhật được số lượng.', 'error');
      return;
    }
    setQuantity(form, res.line.quantity);
    item.querySelector('.item-price').textContent = res.line.unit_price;
    item.querySelector('.item-total .price').textContent = res.line.line_total;
    applySummary(res);
    // Nút vừa bấm có thể đã bị khoá (chạm mức tối thiểu/tối đa): chuyển tiêu điểm sang nút còn lại
    if (button && button.disabled) {
      const other = Array.from(form.querySelectorAll('.qty-btn')).find((b) => !b.disabled);
      if (other) other.focus();
    }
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
    // Dòng vừa xoá biến mất: đưa tiêu điểm về liên kết gần nhất còn lại để người dùng bàn phím không bị lạc
    const next = list.querySelector('.item-name, .btn');
    if (next) next.focus();
  }

  // ---------- Xoá hết ----------
  async function clearCart() {
    const res = await post('/gio-hang/xoa-het');
    if (!res.ok) {
      notify(res.message || 'Không xoá được giỏ hàng.', 'error');
      return;
    }
    showEmptyCart();
    applySummary(res);
    notify(res.message, 'success');
    const next = list.querySelector('.btn');
    if (next) next.focus();
  }

  // Một bộ lắng nghe cho cả danh sách: các form trong từng món đều gửi qua đây
  list.addEventListener('submit', async (e) => {
    const form = e.target;
    e.preventDefault();

    if (form.classList.contains('quantity-control')) {
      const step = Number(e.submitter && e.submitter.dataset.step) || 0;
      const current = Number(form.querySelector('.qty-display').textContent) || 1;
      if (step !== 0) changeQuantity(form, current + step, e.submitter);
    } else if (form.classList.contains('remove-form')) {
      const item = form.closest('.cart-item');
      const name = item.querySelector('.item-name').textContent.trim();
      if (await Site.confirm('Xoá món này', 'Xoá "' + name + '" khỏi giỏ hàng?', 'Xoá')) removeItem(item);
    } else if (form.id === 'clearCartForm') {
      if (await Site.confirm('Xoá hết giỏ hàng', 'Xoá tất cả món đang có trong giỏ?', 'Xoá hết')) clearCart();
    }
  });

  // Nút thanh toán là thẻ <a>: chặn bấm khi giỏ không có món nào mua được
  checkoutBtn.addEventListener('click', (e) => {
    if (checkoutBtn.classList.contains('is-disabled')) e.preventDefault();
  });
})();
