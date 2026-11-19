// Tương tác của trang danh sách và trang chi tiết sản phẩm.
// Sản phẩm do PHP in sẵn trong trang; file này không tải dữ liệu sản phẩm và không lưu giỏ hàng ở trình duyệt.
(function () {
  'use strict';

  // ----- Thông báo nổi (dùng kiểu .toast có sẵn trong detail.css) -----
  function toast(message, ok) {
    let box = document.getElementById('toast-box');
    if (!box) {
      box = document.createElement('div');
      box.id = 'toast-box';
      box.setAttribute('role', 'status');
      document.body.appendChild(box);
    }
    const item = document.createElement('div');
    item.className = 'toast' + (ok ? '' : ' toast-error');
    const icon = document.createElement('i');
    icon.className = 'icon fas ' + (ok ? 'fa-check-circle' : 'fa-exclamation-circle');
    const text = document.createElement('div');
    text.className = 'toast-msg';
    text.textContent = message; // textContent: thông điệp từ server không bị hiểu là HTML
    item.append(icon, text);
    box.appendChild(item);
    setTimeout(() => item.classList.add('show'), 50);
    setTimeout(() => item.remove(), 3500);
  }

  // ----- Trang danh sách -----
  function initListing() {
    const gridBtn = document.getElementById('gridView');
    const listBtn = document.getElementById('listView');
    if (!gridBtn || !listBtn) return;

    const list = document.getElementById('productList');
    const applyView = (mode) => {
      if (list) list.classList.toggle('list-view', mode === 'list');
      listBtn.classList.toggle('active', mode === 'list');
      gridBtn.classList.toggle('active', mode !== 'list');
    };
    // Kiểu xem lưới/danh sách chỉ là tuỳ chọn giao diện nên được nhớ ở trình duyệt
    const remember = (mode) => {
      applyView(mode);
      try { localStorage.setItem('productView', mode); } catch (e) { /* trình duyệt chặn lưu trữ */ }
    };
    let saved = 'grid';
    try { saved = localStorage.getItem('productView') || 'grid'; } catch (e) { /* giữ mặc định */ }
    applyView(saved);
    gridBtn.addEventListener('click', () => remember('grid'));
    listBtn.addEventListener('click', () => remember('list'));

    // Đổi kiểu sắp xếp là tải lại danh sách từ server
    const sortSelect = document.getElementById('sortSelect');
    if (sortSelect) sortSelect.addEventListener('change', () => sortSelect.form.submit());

    // Thanh danh mục trượt ra trên điện thoại
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.getElementById('menuToggle');
    if (sidebar && overlay && toggle) {
      const setOpen = (open) => {
        sidebar.classList.toggle('active', open);
        overlay.classList.toggle('active', open);
        document.body.style.overflow = open ? 'hidden' : '';
      };
      toggle.addEventListener('click', () => setOpen(true));
      overlay.addEventListener('click', () => setOpen(false));
    }
  }

  // ----- Trang chi tiết: form thêm vào giỏ -----
  function initDetail() {
    const form = document.getElementById('addToCartForm');
    if (!form) return;

    const qty = form.querySelector('.qty-input');
    const clampQty = (value) => Math.min(Math.max(value || 1, Number(qty.min) || 1), Number(qty.max) || 99);
    form.querySelectorAll('[data-qty-step]').forEach((button) => {
      button.addEventListener('click', () => {
        qty.value = clampQty(parseInt(qty.value, 10) + Number(button.dataset.qtyStep));
      });
    });
    qty.addEventListener('change', () => { qty.value = clampQty(parseInt(qty.value, 10)); });

    const checkedChoices = () => Array.from(form.querySelectorAll('.tag-item input:checked'));

    // Giá hiển thị = giá món + phụ thu các lựa chọn đang chọn; server luôn tự tính lại khi thêm vào giỏ
    const priceEl = document.getElementById('productPrice');
    const basePrice = Number(form.dataset.price);
    const updatePrice = () => {
      const total = checkedChoices().reduce((sum, input) => sum + Number(input.dataset.delta || 0), basePrice);
      priceEl.textContent = total.toLocaleString('vi-VN') + '₫';
    };

    // Nhóm chọn nhiều: đủ số lượng tối đa thì khoá các ô còn lại
    const groups = Array.from(form.querySelectorAll('.option-group'));
    groups.forEach((group) => {
      const boxes = group.querySelectorAll('input[type="checkbox"]:not([data-unavailable])');
      const max = Number(group.dataset.max);
      const limit = () => {
        const full = group.querySelectorAll('input[type="checkbox"]:checked').length >= max;
        boxes.forEach((box) => { if (!box.checked) box.disabled = full; });
      };
      boxes.forEach((box) => box.addEventListener('change', limit));
      limit();
    });
    form.querySelectorAll('.tag-item input').forEach((input) => input.addEventListener('change', updatePrice));
    updatePrice();

    // Nhóm chọn nhiều không có kiểm tra sẵn của trình duyệt như radio "required"
    const missingChoice = () => {
      for (const group of groups) {
        if (!group.querySelector('input[type="checkbox"]')) continue;
        const min = Number(group.dataset.min);
        if (group.querySelectorAll('input:checked').length < min) {
          group.scrollIntoView({ behavior: 'smooth', block: 'center' });
          return 'Vui lòng chọn ít nhất ' + min + ' lựa chọn cho "' + group.dataset.name + '".';
        }
      }
      return null;
    };

    form.addEventListener('submit', async (event) => {
      const problem = missingChoice();
      if (problem) {
        event.preventDefault();
        toast(problem, false);
        return;
      }
      // "Mua ngay" (hoặc thiếu app.js): để form gửi bình thường, server chuyển sang trang giỏ hàng
      const buyNow = event.submitter && event.submitter.hasAttribute('data-buy-now');
      if (buyNow || !window.App) return;

      event.preventDefault();
      const button = form.querySelector('.btn-add-cart');
      if (button.classList.contains('btn-loading')) return;
      button.classList.add('btn-loading');

      let result;
      try {
        result = await App.post(form.getAttribute('action'), {
          product_id: form.elements.product_id.value,
          choice_ids: checkedChoices().map((input) => input.value),
          quantity: qty.value,
          note: form.elements.note.value,
        });
      } catch (e) {
        result = { ok: false, message: 'Không kết nối được máy chủ, vui lòng thử lại.' };
      }
      button.classList.remove('btn-loading');

      const ok = result.ok === true;
      toast(result.message || (ok ? 'Đã thêm vào giỏ hàng.' : 'Có lỗi xảy ra, vui lòng thử lại.'), ok);
      if (ok && result.count !== undefined) {
        // Cập nhật số món trên biểu tượng giỏ hàng ở header
        document.querySelectorAll('.cart-count').forEach((badge) => { badge.textContent = result.count; });
      }
    });
  }

  initListing();
  initDetail();
})();
