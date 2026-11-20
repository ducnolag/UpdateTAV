// Trang thực đơn (sắp xếp, thanh danh mục theo vị trí cuộn) và trang chi tiết món (lựa chọn, tổng tiền, thêm vào giỏ).
// Món do PHP in sẵn; giỏ hàng nằm trên máy chủ, giá luôn được máy chủ tính lại.
(function () {
  'use strict';
  const money = (n) => Number(n).toLocaleString('vi-VN') + '₫';

  // ---------- Thực đơn ----------
  const tools = document.getElementById('menuTools');
  if (tools) {
    const sort = document.getElementById('sortSelect');
    tools.addEventListener('submit', () => {
      // Ô tìm để trống thì không gửi "q=" lên địa chỉ
      const q = tools.elements.q;
      if (q && q.value.trim() === '') q.disabled = true;
    });
    sort.addEventListener('change', () => tools.requestSubmit ? tools.requestSubmit() : tools.submit());
  }

  const tabs = document.getElementById('menuTabs');
  const spyLinks = tabs ? Array.from(tabs.querySelectorAll('[data-spy]')) : [];
  if (spyLinks.length) {
    const scroller = tabs.querySelector('.menu-tabs__inner');
    let lock = 0;
    const setActive = (id) => {
      spyLinks.forEach((link) => {
        const on = link.dataset.spy === id;
        if (on) {
          link.setAttribute('aria-current', 'true');
          // Đưa chip đang chọn vào giữa thanh cuộn ngang (không cuộn cả trang)
          const left = link.offsetLeft - (scroller.clientWidth - link.clientWidth) / 2;
          scroller.scrollTo({ left, behavior: 'smooth' });
        } else {
          link.removeAttribute('aria-current');
        }
      });
    };
    const sections = spyLinks.map((link) => document.getElementById(link.dataset.spy)).filter(Boolean);
    const io = new IntersectionObserver((entries) => {
      if (Date.now() < lock) return;
      const visible = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
      if (visible.length) setActive(visible[0].target.id);
    }, { rootMargin: '-160px 0px -55% 0px' });
    sections.forEach((s) => io.observe(s));
    spyLinks.forEach((link) => link.addEventListener('click', () => {
      lock = Date.now() + 900;          // khi đang cuộn tới mục vừa bấm, không đổi chip theo các mục đi qua
      setActive(link.dataset.spy);
    }));
  }

  // ---------- Chi tiết món ----------
  const form = document.getElementById('addToCartForm');
  if (!form) return;

  const qty = form.querySelector('#qtyInput');
  const priceEl = document.getElementById('productPrice');
  const totals = Array.from(document.querySelectorAll('.js-total'));
  const groups = Array.from(form.querySelectorAll('.option-group'));
  const error = document.getElementById('addError');
  const base = Number(form.dataset.price);
  const checked = () => Array.from(form.querySelectorAll('.opt input:checked'));

  function clampQty() {
    const min = Number(qty.min) || 1;
    const max = Number(qty.max) || 50;
    const value = Math.min(max, Math.max(min, parseInt(qty.value, 10) || min));
    if (String(value) !== qty.value) qty.value = value;
    return value;
  }
  function refresh() {
    const unit = checked().reduce((sum, input) => sum + Number(input.dataset.delta || 0), base);
    priceEl.textContent = money(unit);
    const total = money(unit * clampQty());
    totals.forEach((node) => { node.textContent = total; });
    // Nhóm chọn nhiều: đủ số tối đa thì khoá các ô còn lại
    groups.forEach((group) => {
      const boxes = Array.from(group.querySelectorAll('input[type="checkbox"]:not([data-unavailable])'));
      if (!boxes.length) return;
      const full = boxes.filter((b) => b.checked).length >= Number(group.dataset.max);
      boxes.forEach((b) => { if (!b.checked) b.disabled = full; });
    });
  }
  form.addEventListener('change', refresh);
  qty.addEventListener('input', refresh);
  refresh();

  function missingChoice() {
    for (const group of groups) {
      const min = Number(group.dataset.min);
      group.classList.remove('has-error');
      if (min > 0 && group.querySelectorAll('input:checked').length < min) {
        group.classList.add('has-error');
        return { group, message: 'Bạn chọn ' + (min > 1 ? 'ít nhất ' + min + ' lựa chọn' : 'một lựa chọn') + ' cho "' + group.dataset.name + '" nhé.' };
      }
    }
    return null;
  }

  form.addEventListener('submit', async (event) => {
    error.hidden = true;
    const problem = missingChoice();
    if (problem) {
      event.preventDefault();
      error.textContent = problem.message;
      error.hidden = false;
      problem.group.scrollIntoView({ block: 'center' });
      const first = problem.group.querySelector('input:not(:disabled)');
      if (first) first.focus({ preventScroll: true });
      return;
    }
    // "Mua ngay" (hoặc thiếu app.js): để form gửi bình thường, máy chủ chuyển sang trang giỏ hàng
    const buyNow = event.submitter && event.submitter.hasAttribute('data-buy-now');
    if (buyNow || !window.App || !window.Site) return;
    event.preventDefault();

    const buttons = Array.from(document.querySelectorAll('.btn-add-cart'));
    if (buttons.some((b) => b.classList.contains('is-loading'))) return;
    const button = event.submitter && event.submitter.classList.contains('btn-add-cart') ? event.submitter : buttons[0];
    button.classList.add('is-loading');
    let result;
    try {
      result = await App.post(form.getAttribute('action'), {
        product_id: form.elements.product_id.value,
        choice_ids: checked().map((input) => input.value),
        quantity: clampQty(),
        note: form.elements.note.value,
      });
    } catch (e) {
      result = { ok: false, message: 'Không kết nối được máy chủ. Bạn thử lại nhé.' };
    }
    button.classList.remove('is-loading');
    if (!result.ok) {
      error.textContent = result.message || 'Chưa thêm được món, bạn thử lại nhé.';
      error.hidden = false;
      return;
    }
    Site.added(result);
  });

  // Thanh mua dưới đáy hiện khi nút thêm vào giỏ chính đã cuộn khuất
  const bar = document.getElementById('buyBar');
  const mainButton = form.querySelector('.pd__buy');
  if (bar && mainButton) {
    new IntersectionObserver(([entry]) => {
      bar.classList.toggle('is-visible', !entry.isIntersecting);
    }).observe(mainButton);
  }
})();
