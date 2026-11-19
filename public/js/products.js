// Tương tác của trang danh sách và trang chi tiết món.
// Món do PHP in sẵn trong trang; file này không tải dữ liệu món và không lưu giỏ hàng ở trình duyệt.
(function () {
  'use strict';

  const toast = (message, ok) => {
    if (window.Site) Site.toast(message, ok);
  };

  // ----- Trang danh sách -----
  function initListing() {
    const sortSelect = document.getElementById('sortSelect');
    if (sortSelect) {
      // Đổi kiểu sắp xếp là tải lại danh sách từ server; có JS thì không cần nút "Xếp"
      sortSelect.addEventListener('change', () => sortSelect.form.submit());
      const submit = sortSelect.form.querySelector('[data-sort-submit]');
      if (submit) submit.hidden = true;
    }

    const gridBtn = document.getElementById('gridView');
    const listBtn = document.getElementById('listView');
    const list = document.getElementById('productList');
    if (!gridBtn || !listBtn || !list) return;
    gridBtn.parentElement.hidden = false;

    const applyView = (mode) => {
      list.classList.toggle('list-view', mode === 'list');
      listBtn.setAttribute('aria-pressed', String(mode === 'list'));
      gridBtn.setAttribute('aria-pressed', String(mode !== 'list'));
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
  }

  // ----- Trang chi tiết: form thêm vào giỏ -----
  function initDetail() {
    const form = document.getElementById('addToCartForm');
    if (!form) return;

    const money = (n) => n.toLocaleString('vi-VN') + '₫';
    const qty = form.querySelector('.qty-input');
    const minQty = Number(qty.min) || 1;
    const maxQty = Number(qty.max) || 99;
    const clampQty = (value) => Math.min(Math.max(value || 1, minQty), maxQty);
    const steppers = form.querySelectorAll('[data-qty-step]');
    const syncSteppers = () => {
      const value = clampQty(parseInt(qty.value, 10));
      steppers.forEach((button) => {
        button.disabled = Number(button.dataset.qtyStep) < 0 ? value <= minQty : value >= maxQty;
      });
    };

    const checkedChoices = () => Array.from(form.querySelectorAll('.tag-item input:checked'));

    // Giá hiển thị = giá món + phụ thu các lựa chọn đang chọn; server luôn tự tính lại khi thêm vào giỏ
    const priceEl = document.getElementById('productPrice');
    const stickyEl = document.getElementById('stickyPrice');
    const basePrice = Number(form.dataset.price);
    const updatePrice = () => {
      const unit = checkedChoices().reduce((sum, input) => sum + Number(input.dataset.delta || 0), basePrice);
      priceEl.textContent = money(unit);
      if (stickyEl) stickyEl.textContent = money(unit * clampQty(parseInt(qty.value, 10)));
    };

    steppers.forEach((button) => {
      button.addEventListener('click', () => {
        qty.value = clampQty(parseInt(qty.value, 10) + Number(button.dataset.qtyStep));
        syncSteppers();
        updatePrice();
      });
    });
    qty.addEventListener('change', () => {
      qty.value = clampQty(parseInt(qty.value, 10));
      syncSteppers();
      updatePrice();
    });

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
      // Chọn lại thì bỏ dòng báo lỗi của nhóm
      group.addEventListener('change', () => setGroupError(group, ''));
    });
    form.querySelectorAll('.tag-item input').forEach((input) => input.addEventListener('change', updatePrice));
    syncSteppers();
    updatePrice();

    function setGroupError(group, message) {
      const error = group.querySelector('.opts__error');
      if (!error) return;
      error.textContent = message;
      error.hidden = message === '';
    }

    // Nhóm chọn nhiều không có kiểm tra sẵn của trình duyệt như radio "required":
    // báo lỗi ngay dưới nhóm còn thiếu và đưa tiêu điểm về đó
    const missingChoice = () => {
      for (const group of groups) {
        if (!group.querySelector('input[type="checkbox"]')) continue;
        const min = Number(group.dataset.min);
        if (group.querySelectorAll('input:checked').length < min) {
          const message = 'Bạn chọn ít nhất ' + min + ' mục cho "' + group.dataset.name + '" nhé.';
          setGroupError(group, message);
          const first = group.querySelector('input:not(:disabled)');
          if (first) first.focus();
          group.scrollIntoView({ block: 'center' });
          return message;
        }
      }
      return null;
    };

    form.addEventListener('submit', async (event) => {
      if (missingChoice()) {
        event.preventDefault();
        return;
      }
      // "Mua ngay" (hoặc thiếu app.js): để form gửi bình thường, server chuyển sang trang giỏ hàng
      const submitter = event.submitter;
      const buyNow = submitter && submitter.hasAttribute('data-buy-now');
      if (buyNow || !window.App) return;

      event.preventDefault();
      const buttons = document.querySelectorAll('.btn-add-cart');
      if (buttons[0].classList.contains('is-loading')) return;
      buttons.forEach((button) => button.classList.add('is-loading'));

      let result;
      try {
        result = await App.post(form.getAttribute('action'), {
          product_id: form.elements.product_id.value,
          choice_ids: checkedChoices().map((input) => input.value),
          quantity: qty.value,
          note: form.elements.note.value,
        });
      } catch (e) {
        result = { ok: false, message: 'Không kết nối được máy chủ, bạn thử lại nhé.' };
      }
      buttons.forEach((button) => button.classList.remove('is-loading'));

      const ok = result.ok === true;
      toast(result.message || (ok ? 'Đã thêm vào giỏ hàng.' : 'Có lỗi xảy ra, bạn thử lại nhé.'), ok);
      if (ok && result.count !== undefined) App.setCartCount(result.count);
    });
  }

  initListing();
  initDetail();
})();
