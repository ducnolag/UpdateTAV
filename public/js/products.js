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

  // Kiểu xem lưới / danh sách chỉ là tuỳ chọn giao diện nên nhớ ở trình duyệt, không gửi lên máy chủ
  const viewButtons = Array.from(document.querySelectorAll('.menu-tools__view [data-view]'));
  if (viewButtons.length) {
    const grids = Array.from(document.querySelectorAll('.menu-body .p-grid'));
    const applyView = (mode) => {
      grids.forEach((grid) => grid.classList.toggle('is-list', mode === 'list'));
      viewButtons.forEach((button) => button.setAttribute('aria-pressed', button.dataset.view === mode ? 'true' : 'false'));
    };
    let saved = 'grid';
    try { saved = localStorage.getItem('tav_product_view') || 'grid'; } catch (e) { /* trình duyệt chặn lưu trữ */ }
    applyView(saved);
    viewButtons.forEach((button) => button.addEventListener('click', () => {
      applyView(button.dataset.view);
      try { localStorage.setItem('tav_product_view', button.dataset.view); } catch (e) { /* bỏ qua */ }
    }));
  }

  const tabs = document.getElementById('menuTabs');
  // Điện thoại: ô chọn danh mục sổ xuống, dựng từ chính các viên của thanh (cùng liên kết, cùng data-spy)
  let pickValue = null;
  let closePick = () => {};
  if (tabs) {
    // Chỉ lấy hàng "Danh mục" (hàng đầu); hàng Loại / Nhãn vẫn hiện dạng viên cuộn ngang trên điện thoại
    const chips = Array.from(tabs.querySelectorAll('.menu-filter-row:not(.menu-filter-row--sub):not(.menu-filter-row--tags) .menu-tabs__inner .chip'));
    const sprite = (document.querySelector('use[href*="icons.svg"]') || { getAttribute: () => '/assets/icons.svg#x' }).getAttribute('href').split('#')[0];
    const pick = document.createElement('div');
    pick.className = 'menu-pick';
    pick.innerHTML = '<button type="button" class="menu-pick__btn" aria-expanded="false" aria-haspopup="true"><span>Danh mục</span>'
      + '<strong class="menu-pick__value"></strong><svg class="ico" aria-hidden="true" focusable="false"><use href="' + sprite + '#chevron-down"></use></svg></button>'
      + '<ul class="menu-pick__list" hidden></ul>';
    const button = pick.querySelector('.menu-pick__btn');
    pickValue = pick.querySelector('.menu-pick__value');
    const list = pick.querySelector('.menu-pick__list');
    chips.forEach((chip) => {
      const item = chip.cloneNode(true);
      item.className = 'menu-pick__item';
      const li = document.createElement('li');
      li.append(item);
      list.append(li);
    });
    const current = () => chips.find((c) => c.hasAttribute('aria-current')) || chips[0];
    pickValue.textContent = current() ? current().textContent.trim() : '';
    const setOpen = (open) => {
      list.hidden = !open;
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    closePick = () => setOpen(false);
    button.addEventListener('click', () => setOpen(list.hidden));
    list.addEventListener('click', (event) => {
      const item = event.target.closest('.menu-pick__item');
      if (!item) return;
      if (item.dataset.spy) {
        // Trang cả thực đơn: cuộn tới mục, nhãn ô chọn đổi theo
        pickValue.textContent = item.textContent.trim();
      }
      closePick();
    });
    document.addEventListener('click', (event) => { if (!pick.contains(event.target)) closePick(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closePick(); });
    tabs.prepend(pick);   // ô chọn đứng trên hàng Loại / Nhãn
  }

  const spyLinks = tabs ? Array.from(tabs.querySelectorAll('[data-spy]')) : [];
  if (spyLinks.length) {
    const scroller = tabs.querySelector('.menu-tabs__inner');
    let lock = 0;
    const setActive = (id) => {
      spyLinks.forEach((link) => {
        const on = link.dataset.spy === id;
        if (on) {
          link.setAttribute('aria-current', 'true');
          if (link.closest('.menu-tabs__inner')) {
            // Đưa chip đang chọn vào giữa thanh cuộn ngang (không cuộn cả trang)
            const left = link.offsetLeft - (scroller.clientWidth - link.clientWidth) / 2;
            scroller.scrollTo({ left, behavior: 'smooth' });
          } else if (pickValue) {
            pickValue.textContent = link.textContent.trim();
          }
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
    const unit = base + (window.Site && Site.optionDelta ? Site.optionDelta(form) : checked().reduce((sum, input) => sum + Number(input.dataset.delta || 0), 0));
    priceEl.textContent = money(unit);
    const total = money(unit * clampQty());
    totals.forEach((node) => { node.textContent = total; });
    // Nhóm chọn nhiều: đủ số phần tối đa thì khoá các ô còn lại và nút + (số phần từng topping: site.js, D-104)
    groups.forEach((group) => {
      if (window.Site && Site.lockFullGroup) { Site.lockFullGroup(group); return; }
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
        group.classList.add('is-open');
        group.querySelector('.opt-group__head').setAttribute('aria-expanded', 'true');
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
        choice_ids: Site.optionPicks(form),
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
