// Phần chung của mọi trang khách: header, menu điện thoại, giỏ hàng trượt, thêm nhanh, thông báo,
// "vừa có khách đặt", nút nổi, "Hôm nay ăn gì?", khung chat, popup quảng cáo.
// Mọi dữ liệu từ máy chủ được gán bằng textContent/thuộc tính, không chèn chuỗi HTML.
(function () {
  'use strict';

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const money = (n) => Number(n).toLocaleString('vi-VN') + '₫';
  const SPRITE = (document.querySelector('use[href*="icons.svg"]') || { getAttribute: () => '/assets/icons.svg#x' }).getAttribute('href').split('#')[0];
  // Ảnh thay thế khi món chưa có ảnh (Quản trị > Giao diện), layouts/main.php đặt vào body
  const PLACEHOLDER = document.body.dataset.placeholder || '/assets/logo.svg';

  function el(tag, attrs = {}, ...children) {
    const node = document.createElement(tag);
    for (const [key, value] of Object.entries(attrs)) {
      if (value === null || value === undefined || value === false) continue;
      if (key === 'class') node.className = value;
      else if (key === 'text') node.textContent = value;
      else if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
      else node.setAttribute(key, value === true ? '' : value);
    }
    for (const child of children) if (child) node.append(child);
    return node;
  }
  function icon(name, cls = '') {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'ico' + (cls ? ' ' + cls : ''));
    svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', SPRITE + '#' + name);
    svg.append(use);
    return svg;
  }
  async function getJson(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    return response.json();
  }
  async function post(url, data) {
    try {
      return await window.App.post(url, data);
    } catch (e) {
      return { ok: false, message: 'Không kết nối được máy chủ. Bạn thử lại nhé.' };
    }
  }
  function announce(text) {
    const live = $('#liveRegion');
    if (!live) return;
    live.textContent = '';
    setTimeout(() => { live.textContent = text; }, 60);
  }

  // ---------- Thông báo nổi ----------
  function toast(message, type = 'ok', action = null) {
    const box = $('#toasts');
    if (!box) return;
    const item = el('div', { class: 'toast' + (type === 'err' ? ' toast--err' : ''), role: type === 'err' ? 'alert' : 'status' },
      el('span', { class: 'toast__text', text: message }));
    if (action) item.append(el('a', { class: 'toast__action', href: action.href, text: action.label, onclick: action.onclick }));
    const close = () => { item.classList.add('is-leaving'); setTimeout(() => item.remove(), 160); };
    item.append(el('button', { type: 'button', class: 'toast__close', 'aria-label': 'Đóng thông báo', onclick: close }, icon('x', 'ico--sm')));
    box.append(item);
    while (box.children.length > 3) box.firstElementChild.remove();
    setTimeout(close, type === 'err' ? 6000 : 4000);
  }
  window.Site = { toast };

  // ---------- Hộp nổi: giữ tiêu điểm bên trong, Esc để đóng, trả tiêu điểm về chỗ cũ ----------
  const scrim = $('#scrim');
  const stack = [];
  const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

  function openLayer(layer, opener, { onClose } = {}) {
    if (!layer || stack.some((s) => s.layer === layer)) return;
    const isDialog = layer.classList.contains('dialog');
    layer.hidden = false;
    if (!isDialog) {
      scrim.hidden = false;
      requestAnimationFrame(() => scrim.classList.add('is-open'));
    }
    requestAnimationFrame(() => layer.classList.add('is-open'));
    document.body.classList.add('has-panel');
    stack.push({ layer, opener: opener || document.activeElement, onClose });
    if (opener && opener.hasAttribute('aria-expanded')) opener.setAttribute('aria-expanded', 'true');
    setTimeout(() => {
      const first = layer.querySelector('[autofocus]') || layer.querySelector(FOCUSABLE) || layer;
      first.focus({ preventScroll: true });
    }, 30);
  }
  function closeLayer(layer) {
    const index = stack.findIndex((s) => s.layer === layer);
    if (index < 0) return;
    const [entry] = stack.splice(index, 1);
    layer.classList.remove('is-open');
    if (!stack.some((s) => !s.layer.classList.contains('dialog'))) {
      scrim.classList.remove('is-open');
      setTimeout(() => { if (!scrim.classList.contains('is-open')) scrim.hidden = true; }, 250);
    }
    if (!stack.length) document.body.classList.remove('has-panel');
    setTimeout(() => { if (!layer.classList.contains('is-open') && layer.classList.contains('dialog')) layer.hidden = true; }, 250);
    if (entry.opener && entry.opener.hasAttribute && entry.opener.hasAttribute('aria-expanded')) entry.opener.setAttribute('aria-expanded', 'false');
    if (entry.opener && entry.opener.focus && document.contains(entry.opener)) entry.opener.focus({ preventScroll: true });
    if (entry.onClose) entry.onClose();
  }
  const topLayer = () => (stack.length ? stack[stack.length - 1].layer : null);

  document.addEventListener('keydown', (e) => {
    const layer = topLayer();
    if (e.key === 'Escape') {
      if (layer) { closeLayer(layer); return; }
      closeMenus();
      if (chat && chat.classList.contains('is-open')) closeChat();
      return;
    }
    if (e.key === 'Tab' && layer && layer.getAttribute('aria-modal') === 'true') {
      const items = $$(FOCUSABLE, layer).filter((n) => n.offsetParent !== null || n === document.activeElement);
      if (!items.length) return;
      const first = items[0];
      const last = items[items.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });
  // Tiêu điểm lọt ra ngoài hộp đang mở (bấm chuột, phím tắt của trình duyệt...): kéo về lại hộp
  document.addEventListener('focusin', (e) => {
    const layer = topLayer();
    if (!layer || layer.getAttribute('aria-modal') !== 'true' || layer.contains(e.target)) return;
    const first = layer.querySelector(FOCUSABLE) || layer;
    first.focus({ preventScroll: true });
  });
  if (scrim) scrim.addEventListener('click', () => { const layer = topLayer(); if (layer) closeLayer(layer); });
  document.addEventListener('click', (e) => {
    const closer = e.target.closest('[data-close]');
    if (closer) {
      const layer = closer.closest('.panel, .dialog');
      if (layer) closeLayer(layer);
    }
    const dialog = e.target.classList && e.target.classList.contains('dialog') ? e.target : null;
    if (dialog) closeLayer(dialog);
  });

  // ---------- Header: menu tài khoản, mega menu, tìm kiếm trên điện thoại ----------
  function closeMenus(except) {
    $$('[data-menu]').forEach((menu) => {
      if (menu === except) return;
      const button = menu.querySelector('button[aria-expanded]');
      const panel = menu.querySelector('.account-menu__panel');
      if (button) button.setAttribute('aria-expanded', 'false');
      if (panel) panel.hidden = true;
    });
  }
  $$('[data-menu]').forEach((menu) => {
    const button = menu.querySelector('button[aria-expanded]');
    const panel = menu.querySelector('.account-menu__panel');
    button.addEventListener('click', () => {
      const open = button.getAttribute('aria-expanded') !== 'true';
      closeMenus(menu);
      button.setAttribute('aria-expanded', String(open));
      panel.hidden = !open;
    });
  });
  document.addEventListener('click', (e) => { if (!e.target.closest('[data-menu]')) closeMenus(); });

  $$('[data-mega]').forEach((item) => {
    let timer;
    item.addEventListener('mouseenter', () => { clearTimeout(timer); timer = setTimeout(() => item.classList.add('is-open'), 120); });
    item.addEventListener('mouseleave', () => { clearTimeout(timer); timer = setTimeout(() => item.classList.remove('is-open'), 150); });
  });

  const searchToggle = $('[data-toggle-search]');
  if (searchToggle) {
    searchToggle.addEventListener('click', () => {
      const row = $('#mobileSearch');
      const open = row.hidden;
      row.hidden = !open;
      searchToggle.setAttribute('aria-expanded', String(open));
      if (open) $('#mobileSearchInput').focus();
    });
  }

  // Menu con (Thực đơn) trong menu điện thoại
  $$('[data-mnav-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const group = btn.closest('.mnav__group');
      const sub = document.getElementById(btn.getAttribute('aria-controls') || '');
      if (!group || !sub) return;
      const open = !group.classList.contains('is-open');
      group.classList.toggle('is-open', open);
      btn.setAttribute('aria-expanded', String(open));
      if (open) {
        sub.removeAttribute('aria-hidden');
        sub.inert = false;
      } else {
        sub.setAttribute('aria-hidden', 'true');
        sub.inert = true;
      }
    });
  });

  // Nút mở ngăn trượt: menu điện thoại, giỏ hàng (liên kết /gio-hang vẫn chạy khi không có JS)
  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-open]');
    if (!opener) return;
    const target = document.getElementById(opener.dataset.open);
    if (!target) return;
    if (target.id === 'miniCart' && (document.body.hasAttribute('data-transactional') || e.metaKey || e.ctrlKey)) return;
    e.preventDefault();
    if (target.id === 'miniCart') loadMiniCart();
    openLayer(target, opener);
  });

  // ---------- Trạng thái giỏ hàng ----------
  const cartBar = $('#cartBar');
  function applyCart(res) {
    if (typeof res.count === 'number') {
      window.App.setCartCount(res.count);
      $$('.cart-count').forEach((badge) => {
        badge.classList.remove('is-bump');
        void badge.offsetWidth;
        badge.classList.add('is-bump');
      });
      $$('.cart-count-text').forEach((node) => { node.textContent = res.count; });
      $$('.cart-btn').forEach((link) => link.setAttribute('aria-label', 'Giỏ hàng, ' + res.count + ' món'));
      document.body.dataset.cartCount = res.count;
      if (cartBar) {
        const show = res.count > 0;
        cartBar.hidden = !show;
        requestAnimationFrame(() => cartBar.classList.toggle('is-visible', show));
        document.body.classList.toggle('has-cartbar', show);
      }
    }
    if (typeof res.subtotal === 'string') $$('.cart-subtotal').forEach((node) => { node.textContent = res.subtotal; });
    document.dispatchEvent(new CustomEvent('cart:changed', { detail: res }));
  }
  window.Site.applyCart = applyCart;

  function addedFeedback(res) {
    applyCart(res);
    announce((res.message || 'Đã thêm vào giỏ.') + ' Giỏ có ' + res.count + ' món.');
    toast(res.message || 'Đã thêm vào giỏ.', 'ok', document.body.hasAttribute('data-transactional') ? null : {
      href: '/gio-hang', label: 'Xem giỏ',
      onclick: (e) => { e.preventDefault(); loadMiniCart(); openLayer($('#miniCart')); },
    });
  }

  window.Site.added = addedFeedback;

  // Nút "+" của món không có lựa chọn: cũng mở bảng chọn nhanh tại chỗ (UC-2.1) để chọn số lượng, ghi chú.
  // Trang không có bảng chọn thì gửi ngầm; tắt JS thì form tự gửi như thường.
  document.addEventListener('submit', async (e) => {
    const form = e.target.closest('[data-add-form]');
    if (!form || !window.App) return;
    e.preventDefault();
    const button = form.querySelector('button');
    if ($('#quickAdd')) { window.Site.openQuickAdd(form.elements.product_id.value, button); return; }
    if (button.classList.contains('is-loading')) return;
    button.classList.add('is-loading');
    const res = await post('/gio-hang/them', { product_id: form.elements.product_id.value, quantity: form.elements.quantity.value });
    button.classList.remove('is-loading');
    if (!res.ok) { toast(res.message || 'Chưa thêm được món, bạn thử lại nhé.', 'err'); return; }
    button.classList.add('is-done');
    setTimeout(() => button.classList.remove('is-done'), 1200);
    addedFeedback(res);
  });

  // ---------- Bảng chọn món (thêm nhanh) ----------
  const sheet = $('#quickAdd');
  const sheetForm = $('#quickAddForm');
  const sheetSubmit = $('#quickAddSubmit');
  const sheetQty = sheet ? sheet.querySelector('input[name="quantity"]') : null;
  let sheetProduct = null;

  function sheetTotal() {
    if (!sheetProduct) return 0;
    return (sheetProduct.price + optionDelta(sheetForm)) * Math.max(1, Number(sheetQty.value) || 1);
  }
  function refreshSheet() {
    if (!sheetProduct) return;
    sheetSubmit.textContent = 'Thêm vào giỏ · ' + money(sheetTotal());
    // Nhóm chọn nhiều: đủ số phần tối đa thì khoá các ô còn lại và nút +
    $$('fieldset[data-max]', sheetForm).forEach(lockFullGroup);
  }
  function spiceLevel(groupName, choiceName) {
    if (!/cay|cấp/i.test(groupName)) return null;
    const m = choiceName.match(/(\d+)/);
    return m ? Math.min(7, Number(m[1])) : null;
  }
  function renderSheet(product) {
    sheetProduct = product;
    const hero = el('div', { class: 'qa__hero' },
      el('img', { src: product.image || PLACEHOLDER, srcset: product.srcset || null, sizes: '96px', alt: '', width: 96, height: 96 }),
      el('div', {},
        el('p', { class: 'qa__name', id: 'quickAddName', text: product.name }),
        el('p', {}, el('span', { class: 'price', text: money(product.price) }), product.priceOld ? el('s', { class: 'price-old', text: ' ' + money(product.priceOld) }) : null),
        product.description ? el('p', { class: 'qa__desc', text: product.description }) : null));
    const nodes = [hero];
    product.options.forEach((group) => {
      const single = group.max === 1;
      const required = group.min > 0;
      const fieldset = el('fieldset', { class: 'opt-group' + (required ? ' is-open' : ''), 'data-min': group.min, 'data-max': group.max, 'data-name': group.name });
      let hint = 'Chọn 1';
      if (!single) hint = group.min === group.max ? 'Chọn đúng ' + group.max : (required ? 'Chọn ' + group.min + '–' + group.max : 'Chọn tối đa ' + group.max);
      fieldset.append(el('legend', { class: 'opt-group__legend' },
        el('button', { type: 'button', class: 'opt-group__head', 'aria-expanded': required ? 'true' : 'false' },
          el('span', { class: 'opt-group__title', text: group.name }),
          el('span', { class: 'opt-group__rule' + (required ? ' opt-group__rule--req' : ''), text: (required ? 'Bắt buộc' : 'Tuỳ chọn') + ' · ' + hint }),
          el('span', { class: 'opt-group__picked', 'data-picked': '' }),
          icon('chevron-down', 'opt-group__chevron'))));
      const wrap = el('div', { class: 'opt-choices' });
      let preselected = false;
      group.choices.forEach((choice) => {
        const level = spiceLevel(group.name, choice.name);
        const input = el('input', {
          type: single ? 'radio' : 'checkbox', name: single ? 'choice_ids[' + group.id + ']' : 'choice_ids[]',
          value: choice.id, 'data-delta': choice.delta,
          disabled: !choice.available, 'data-unavailable': !choice.available ? '1' : null,
        });
        // Nhóm bắt buộc chọn một: chọn sẵn lựa chọn đầu tiên còn phục vụ (giống trang chi tiết)
        if (single && required && !preselected && choice.available) { input.checked = true; preselected = true; }
        const name = el('span', { class: 'opt__name', text: choice.name });
        if (!choice.available) name.append(el('small', { text: 'Tạm hết' }));
        wrap.append(el('label', { class: 'opt' + (single ? '' : ' opt--multi opt--qty') + (level !== null ? ' spice-' + level : '') },
          input,
          level !== null ? el('span', { class: 'opt__swatch', 'aria-hidden': 'true' }) : null,
          name,
          choice.delta ? el('span', { class: 'opt__price', text: (choice.delta > 0 ? '+' : '−') + money(Math.abs(choice.delta)) }) : null,
          single ? null : choiceQtyControl(),
          el('span', { class: 'opt__mark', 'aria-hidden': 'true' })));
      });
      fieldset.append(wrap);
      syncOptionGroup(fieldset);
      nodes.push(fieldset);
    });
    nodes.push(el('div', { class: 'field qa__note' },
      el('label', { class: 'label', for: 'qaNote' }, document.createTextNode('Ghi chú cho món '), el('span', { class: 'muted', text: '(không bắt buộc)' })),
      el('input', { class: 'input', id: 'qaNote', name: 'note', maxlength: 200, placeholder: 'Ví dụ: không hành, ít đá' })));
    nodes.push(el('p', { class: 'field-error', id: 'qaError', role: 'alert', hidden: true }));
    sheetForm.replaceChildren(...nodes);
    sheetQty.max = product.maxQuantity || 50;
    sheetQty.value = 1;
    $('#quickAddTitle').textContent = product.options.length ? 'Chọn món' : 'Thêm vào giỏ';
    refreshSheet();
  }

  async function openQuickAdd(id, opener) {
    if (!sheet) return false;
    sheetProduct = null;
    sheetForm.replaceChildren(el('div', { class: 'sheet-skeleton', 'aria-hidden': 'true' }, el('i'), el('i'), el('i')));
    sheetSubmit.textContent = 'Thêm vào giỏ';
    openLayer(sheet, opener);
    let data;
    try { data = await getJson('/api/mon/' + encodeURIComponent(id)); } catch (e) { data = { ok: false }; }
    if (!data.ok) {
      closeLayer(sheet);
      toast(data.message || 'Không tải được món, bạn thử lại nhé.', 'err');
      return true;
    }
    if (data.product.soldOut) {
      closeLayer(sheet);
      toast('Món này đang tạm hết.', 'err');
      return true;
    }
    renderSheet(data.product);
    return true;
  }
  window.Site.openQuickAdd = openQuickAdd;

  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-quick-add]');
    if (!trigger || !sheet) return;
    e.preventDefault();
    openQuickAdd(trigger.dataset.quickAdd, trigger);
  });

  if (sheetForm) {
    sheetForm.addEventListener('change', refreshSheet);
    sheetQty.addEventListener('input', refreshSheet);
    sheetForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!sheetProduct || sheetSubmit.classList.contains('is-loading')) return;
      const error = $('#qaError');
      error.hidden = true;
      $$('.opt-group', sheetForm).forEach((g) => g.classList.remove('has-error'));
      for (const group of $$('fieldset[data-min]', sheetForm)) {
        const min = Number(group.dataset.min);
        if ($$('input:checked', group).length < min) {
          group.classList.add('has-error');
          openOptionGroup(group, true);
          error.textContent = 'Bạn chọn ' + (min > 1 ? 'ít nhất ' + min + ' lựa chọn' : 'một lựa chọn') + ' cho "' + group.dataset.name + '" nhé.';
          error.hidden = false;
          group.querySelector('input:not(:disabled)').focus();
          return;
        }
      }
      sheetSubmit.classList.add('is-loading');
      const res = await post('/gio-hang/them', {
        product_id: sheetProduct.id,
        choice_ids: optionPicks(sheetForm),
        quantity: sheetQty.value,
        note: sheetForm.elements.note.value,
      });
      sheetSubmit.classList.remove('is-loading');
      if (!res.ok) {
        error.textContent = res.message || 'Chưa thêm được món, bạn thử lại nhé.';
        error.hidden = false;
        return;
      }
      closeLayer(sheet);
      addedFeedback(res);
    });
  }

  // Bộ tăng giảm dùng chung (bảng chọn món, trang chi tiết)
  document.addEventListener('click', (e) => {
    const step = e.target.closest('[data-stepper] [data-step]');
    if (!step) return;
    const input = step.closest('[data-stepper]').querySelector('input');
    const min = Number(input.min) || 1;
    const max = Number(input.max) || 50;
    input.value = Math.min(max, Math.max(min, (Number(input.value) || 1) + Number(step.dataset.step)));
    input.dispatchEvent(new Event('input', { bubbles: true }));
  });

  // ---------- Giỏ hàng trượt ----------
  const miniBody = $('#miniCartBody');
  const miniFoot = $('#miniCartFoot');
  let maxQty = 50;
  function renderMiniCart(data) {
    maxQty = data.max_quantity || 50;
    if (!data.lines.length) {
      miniFoot.hidden = true;
      miniBody.replaceChildren(el('div', { class: 'mini-cart__empty' },
        el('p', { text: 'Giỏ hàng đang trống.' }),
        el('a', { class: 'btn', href: '/san-pham', text: 'Xem thực đơn' })));
      return;
    }
    const list = el('ul', { class: 'mini-cart__list' });
    data.lines.forEach((line) => {
      const info = el('div', {},
        el('a', { class: 'mini-line__name', href: line.url, text: line.name }),
        line.options ? el('p', { class: 'mini-line__meta', text: line.options }) : null,
        line.note ? el('p', { class: 'mini-line__meta', text: 'Ghi chú: ' + line.note }) : null,
        !line.available ? el('p', { class: 'mini-line__meta', text: line.reason || 'Hiện không đặt được' }) : null);
      if (line.available) {
        const stepper = el('div', { class: 'stepper stepper--sm' },
          el('button', { type: 'button', 'aria-label': 'Bớt một phần ' + line.name, disabled: line.quantity <= 1, onclick: () => updateLine(line.key, line.quantity - 1) }, icon('minus')),
          el('output', { text: line.quantity, 'aria-label': 'Số lượng' }),
          el('button', { type: 'button', 'aria-label': 'Thêm một phần ' + line.name, disabled: line.quantity >= maxQty, onclick: () => updateLine(line.key, line.quantity + 1) }, icon('plus')));
        info.append(stepper);
      }
      const side = el('div', {},
        el('p', { class: 'mini-line__total', text: line.available ? line.line_total : '' }),
        el('button', { type: 'button', class: 'mini-line__remove', 'aria-label': 'Xoá ' + line.name + ' khỏi giỏ', onclick: () => removeLine(line.key, line.name), text: 'Xoá' }));
      list.append(el('li', { class: 'mini-line' + (line.available ? '' : ' is-unavailable') },
        el('img', { src: line.image, alt: '', width: 64, height: 64, loading: 'lazy' }), info, side));
    });
    miniBody.replaceChildren(list);
    miniFoot.hidden = false;
    $('#miniCartSubtotal').textContent = data.subtotal;
    const checkout = $('#miniCartCheckout');
    checkout.classList.toggle('is-disabled', !data.can_checkout);
    if (!data.can_checkout) checkout.setAttribute('aria-disabled', 'true'); else checkout.removeAttribute('aria-disabled');
  }
  async function loadMiniCart() {
    if (!miniBody) return;
    try {
      const data = await getJson('/gio-hang');
      if (data.ok) { renderMiniCart(data); applyCart(data); }
    } catch (e) {
      miniBody.replaceChildren(el('p', { class: 'alert alert--err', text: 'Không tải được giỏ hàng. Bạn mở trang giỏ hàng nhé.' }));
    }
  }
  async function updateLine(key, quantity) {
    const res = await post('/gio-hang/cap-nhat', { line: key, quantity });
    if (!res.ok) toast(res.message || 'Không cập nhật được số lượng.', 'err');
    loadMiniCart();
    if (res.ok) announce('Đã cập nhật. Tạm tính ' + res.subtotal + '.');
  }
  async function removeLine(key, name) {
    const res = await post('/gio-hang/xoa', { line: key });
    if (!res.ok) { toast(res.message || 'Không xoá được món.', 'err'); return; }
    loadMiniCart();
    announce('Đã xoá ' + name + ' khỏi giỏ.');
  }
  const miniCheckout = $('#miniCartCheckout');
  if (miniCheckout) miniCheckout.addEventListener('click', (e) => { if (miniCheckout.classList.contains('is-disabled')) e.preventDefault(); });

  // Form cần hỏi lại trước khi gửi (xoá địa chỉ...): <form data-confirm="câu hỏi">
  document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) e.preventDefault();
  });

  // ---------- Sao chép (mã giảm giá...) ----------
  document.addEventListener('click', async (e) => {
    const button = e.target.closest('[data-copy]');
    if (!button) return;
    const text = button.dataset.copy;
    try { await navigator.clipboard.writeText(text); } catch (err) {
      const area = el('textarea', { class: 'sr-only' });
      area.value = text;
      document.body.append(area);
      area.select();
      document.execCommand('copy');
      area.remove();
    }
    const label = button.dataset.copyLabel || button.textContent;
    button.dataset.copyLabel = label;
    button.textContent = 'Đã chép';
    announce('Đã chép ' + text);
    setTimeout(() => { button.textContent = label; }, 1600);
  });

  // ---------- Nút lên đầu trang ----------
  const topButton = $('[data-fab="top"]');
  if (topButton) {
    const sentinel = el('div', { 'aria-hidden': 'true' });
    // Mốc ở nửa màn hình: cuộn quá đó thì cụm nút nổi (và nút lên đầu trang) mới hiện
    sentinel.style.cssText = 'position:absolute;top:50vh;left:0;width:1px;height:1px';
    document.body.append(sentinel);
    new IntersectionObserver(([entry]) => {
      const scrolled = entry.boundingClientRect.top < 0;
      topButton.classList.toggle('is-visible', scrolled);
      topButton.parentElement.classList.toggle('is-scrolled', scrolled);
    }).observe(sentinel);
    topButton.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
      $('#main').focus({ preventScroll: true });
    });
  }

  // ---------- Nhóm lựa chọn của món (trang món và bảng chọn nhanh): gập / mở, dòng "đã chọn" ----------
  function openOptionGroup(group, open) {
    group.classList.toggle('is-open', open);
    const head = group.querySelector('.opt-group__head');
    if (head) head.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  function syncOptionGroup(group) {
    const picked = group.querySelector('[data-picked]');
    if (!picked) return;
    picked.textContent = $$('.opt', group).filter(choiceCount)
      .map((label) => label.querySelector('.opt__name').firstChild.textContent.trim() + (choiceCount(label) > 1 ? ' ×' + choiceCount(label) : '')).join(', ');
  }
  // Số phần của một lựa chọn trong nhóm chọn nhiều (D-104): data-count trên nhãn .opt; mỗi phần thêm là một ô ẩn
  // choice_ids[] cùng giá trị, nên gửi form thường (không JS, "Mua ngay") máy chủ vẫn nhận đủ. Tổng số phần của nhóm ≤ data-max.
  function choiceCount(label) {
    const input = label.querySelector('input');
    return input && input.checked ? Math.max(1, Number(label.dataset.count) || 1) : 0;
  }
  function groupCount(group) { return $$('.opt', group).reduce((n, label) => n + choiceCount(label), 0); }
  function setChoiceCount(label, n) {
    const input = label.querySelector('input');
    const group = label.closest('.opt-group');
    if (!input || !group) return;
    const room = (Number(group.dataset.max) || 1) - (groupCount(group) - choiceCount(label));
    n = Math.max(0, Math.min(n, room));
    input.checked = n > 0;
    label.dataset.count = Math.max(1, n);
    $$('.opt__extra', label).forEach((x) => x.remove());
    for (let i = 1; i < n; i++) label.append(el('input', { type: 'hidden', class: 'opt__extra', name: input.name, value: input.value }));
    const count = label.querySelector('[data-opt-count]');
    if (count) count.textContent = Math.max(1, n);
    input.dispatchEvent(new Event('change', { bubbles: true }));
  }
  function choiceQtyControl() {
    return el('span', { class: 'opt__qty' },
      el('button', { type: 'button', 'data-opt-step': '-1', 'aria-label': 'Bớt một phần' }, icon('minus')),
      el('b', { 'data-opt-count': '', text: '1' }),
      el('button', { type: 'button', 'data-opt-step': '1', 'aria-label': 'Thêm một phần' }, icon('plus')));
  }
  /** id các lựa chọn đã chọn trong form, id lặp theo số phần (đúng thứ tự gửi lên máy chủ) */
  function optionPicks(form) {
    return $$('.opt', form).flatMap((label) => Array(choiceCount(label)).fill(label.querySelector('input').value));
  }
  /** tổng phụ thu của các lựa chọn đã chọn, nhân theo số phần */
  function optionDelta(form) {
    return $$('.opt', form).reduce((sum, label) => sum + choiceCount(label) * Number(label.querySelector('input').dataset.delta || 0), 0);
  }
  /** nhóm chọn nhiều đã đủ số phần tối đa: khoá các ô chưa tích và nút + */
  function lockFullGroup(group) {
    const boxes = $$('input[type="checkbox"]:not([data-unavailable])', group);
    if (!boxes.length) return;
    const full = groupCount(group) >= (Number(group.dataset.max) || 1);
    boxes.forEach((b) => { if (!b.checked) b.disabled = full; });
    $$('[data-opt-step="1"]', group).forEach((btn) => { btn.disabled = full; });
  }
  window.Site.optionPicks = optionPicks;
  window.Site.optionDelta = optionDelta;
  window.Site.lockFullGroup = lockFullGroup;
  document.addEventListener('click', (event) => {
    const step = event.target.closest('[data-opt-step]');
    if (step) {
      event.preventDefault();
      const label = step.closest('.opt');
      setChoiceCount(label, choiceCount(label) + Number(step.dataset.optStep));
      return;
    }
    const head = event.target.closest('.opt-group__head');
    if (!head) return;
    const group = head.closest('.opt-group');
    openOptionGroup(group, !group.classList.contains('is-open'));
  });
  document.addEventListener('change', (event) => {
    const label = event.target.closest('.opt');
    if (label && event.target.type === 'checkbox' && !event.target.checked && Number(label.dataset.count) > 1) {
      // Bỏ tích cả mục: về 1 phần cho lần chọn sau
      label.dataset.count = 1;
      $$('.opt__extra', label).forEach((x) => x.remove());
      const count = label.querySelector('[data-opt-count]');
      if (count) count.textContent = '1';
    }
    const group = event.target.closest('.opt-group');
    if (group) syncOptionGroup(group);
  });
  $$('.opt-group').forEach(syncOptionGroup);

  // ---------- Hàng trượt ngang trên điện thoại ----------
  // Danh mục, hàng thẻ món, mã giảm giá, thanh danh mục: mờ mép phải khi còn mục khuất, dãy chấm báo đang ở đoạn nào
  // (thanh danh mục chỉ mờ mép, không chấm). Màn hình rộng không cuộn thì không hiện gì.
  $$('.cats, .scroller, .menu-tabs__inner').forEach((rail) => {
    const wantDots = !rail.classList.contains('menu-tabs__inner');
    const dots = el('div', { class: 'rail-dots', 'aria-hidden': 'true' });
    dots.hidden = true;
    if (wantDots) rail.after(dots);
    const update = () => {
      const max = rail.scrollWidth - rail.clientWidth;
      rail.classList.toggle('rail--more', max >= 8 && rail.scrollLeft < max - 4);
      if (!wantDots) return;
      if (max < 8) { dots.hidden = true; return; }
      const pages = Math.max(2, Math.ceil(rail.scrollWidth / rail.clientWidth));
      const active = Math.round(rail.scrollLeft / max * (pages - 1));
      if (dots.childElementCount !== pages) dots.replaceChildren(...Array.from({ length: pages }, () => el('span')));
      Array.from(dots.children).forEach((dot, i) => dot.setAttribute('aria-current', i === active ? 'true' : 'false'));
      dots.hidden = false;
    };
    rail.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  });

  // ---------- Hôm nay ăn gì? ----------
  const picker = $('#picker');
  let pickerCategory = '';
  let pickerResult = null;
  let menuNames = null;
  async function spin() {
    const stage = $('#pickerStage');
    const spinButton = $('#pickerSpin');
    const addButton = $('#pickerAdd');
    spinButton.disabled = true;
    addButton.hidden = true;
    const dice = el('div', { class: 'picker__dice is-rolling' }, icon('dices'));
    const name = el('p', { class: 'picker__name', text: 'Đang chọn...' });
    stage.replaceChildren(dice, name);
    const request = getJson('/api/goi-y-mon' + (pickerCategory ? '?danh-muc=' + encodeURIComponent(pickerCategory) : '')).catch(() => ({}));
    // Xáo tên món trong chưa đầy một giây cho vui (bỏ qua khi người dùng muốn giảm chuyển động)
    if (!reduceMotion) {
      if (!menuNames) {
        try {
          const menu = await getJson('/api/thuc-don');
          menuNames = menu.categories.reduce((all, c) => all.concat(c.products.map((p) => p.name)), []);
        } catch (e) { menuNames = []; }
      }
      for (let i = 0; i < 8 && menuNames.length; i++) {
        name.textContent = menuNames[Math.floor(Math.random() * menuNames.length)];
        await new Promise((r) => setTimeout(r, 90));
      }
    }
    const data = await request;
    spinButton.disabled = false;
    spinButton.textContent = 'Chọn lại';
    if (!data.product) {
      stage.replaceChildren(el('div', { class: 'picker__dice' }, icon('dices')), el('p', { class: 'picker__name', text: data.message || 'Chưa chọn được món, bạn thử lại nhé.' }));
      return;
    }
    pickerResult = data.product;
    stage.replaceChildren(
      el('img', { class: 'picker__img', src: data.product.image || PLACEHOLDER, alt: '', width: 180, height: 180 }),
      el('a', { class: 'picker__name', href: data.product.url, text: data.product.name }),
      el('p', { class: 'price', text: money(data.product.price) + (data.product.category ? ' · ' + data.product.category : '') }));
    addButton.hidden = false;
  }
  function openPicker(opener) {
    if (!picker) return;
    const mnav = $('#mnav');
    if (mnav && mnav.classList.contains('is-open')) closeLayer(mnav);
    openLayer(picker, opener);
    if (!pickerResult) spin();
  }
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-picker]');
    if (trigger) { e.preventDefault(); openPicker(trigger); }
    const cat = e.target.closest('[data-picker-cat]');
    if (cat) {
      pickerCategory = cat.dataset.pickerCat;
      $$('[data-picker-cat]').forEach((c) => { const on = c === cat; c.classList.toggle('is-active', on); c.setAttribute('aria-pressed', String(on)); });
      spin();
    }
  });
  if (picker) {
    $('#pickerSpin').addEventListener('click', spin);
    $('#pickerAdd').addEventListener('click', async () => {
      if (!pickerResult) return;
      const res = await post('/gio-hang/them', { product_id: pickerResult.id, quantity: 1 });
      if (res.ok) { closeLayer(picker); addedFeedback(res); return; }
      // Món có lựa chọn bắt buộc (độ cay...): mở bảng chọn món
      closeLayer(picker);
      openQuickAdd(pickerResult.id);
    });
  }

  // ---------- Khung chat ----------
  const chat = $('#chat');
  const chatToggle = $('#chatToggle');
  function openChat() {
    chat.hidden = false;
    requestAnimationFrame(() => chat.classList.add('is-open'));
    chatToggle.setAttribute('aria-expanded', 'true');
    setTimeout(() => $('#chatInput').focus(), 50);
  }
  function closeChat() {
    chat.classList.remove('is-open');
    chatToggle.setAttribute('aria-expanded', 'false');
    setTimeout(() => { if (!chat.classList.contains('is-open')) chat.hidden = true; }, 250);
    chatToggle.focus();
  }
  function pushMsg(node) {
    const body = $('#chatBody');
    body.append(node);
    body.scrollTop = body.scrollHeight;
    return node;
  }
  async function ask(question) {
    pushMsg(el('p', { class: 'msg msg--me', text: question }));
    const waiting = pushMsg(el('p', { class: 'msg msg--bot msg--typing', text: 'Đang trả lời...' }));
    let data;
    try {
      const response = await fetch('/api/tro-ly?q=' + encodeURIComponent(question), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      data = await response.json();
    } catch (e) {
      data = { answer: 'Kết nối đang chập chờn, bạn thử lại sau ít phút nhé.', products: [], links: [] };
    }
    waiting.remove();
    pushMsg(el('p', { class: 'msg msg--bot', text: data.answer || 'Mình chưa trả lời được câu này.' }));
    if (data.products && data.products.length) {
      const list = el('div', { class: 'chat__products' });
      data.products.slice(0, 6).forEach((p) => {
        list.append(el('div', { class: 'chat-prod' },
          el('img', { src: p.image || PLACEHOLDER, alt: '', width: 56, height: 56, loading: 'lazy' }),
          el('div', {}, el('a', { href: p.url, text: p.name }), el('span', { class: 'price', text: money(p.price) })),
          p.id ? el('button', { type: 'button', class: 'add-btn', 'data-quick-add': p.id, 'aria-label': 'Thêm ' + p.name + ' vào giỏ' }, icon('plus')) : null));
      });
      pushMsg(list);
    }
    if (data.links && data.links.length) {
      const chips = el('div', { class: 'chat__chips' });
      data.links.forEach((l) => {
        const external = /^https:\/\//.test(l.url);
        chips.append(el('a', { class: 'chip', href: l.url, text: l.label, target: external ? '_blank' : null, rel: external ? 'noopener' : null }));
      });
      pushMsg(chips);
    }
  }
  if (chat) {
    chatToggle.addEventListener('click', () => (chat.classList.contains('is-open') ? closeChat() : openChat()));
    $('[data-chat-close]', chat).addEventListener('click', closeChat);
    $('#chatForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const input = $('#chatInput');
      const question = input.value.trim().slice(0, 200);
      if (!question) return;
      input.value = '';
      ask(question);
    });
    chat.addEventListener('click', (e) => {
      const chip = e.target.closest('[data-ask]');
      if (chip) ask(chip.dataset.ask);
    });
  }

  // ---------- Thông báo "vừa có khách đặt" (đơn thật, không có dữ liệu cá nhân) ----------
  function startSocialProof() {
    if (document.body.hasAttribute('data-transactional')) return;
    let shownThisSession = 0;
    try {
      if (sessionStorage.getItem('tav_proof_off') === '1') return;
      shownThisSession = Number(sessionStorage.getItem('tav_proof_count') || 0);
    } catch (e) { /* bỏ qua */ }
    const MAX_PER_PAGE = 3;
    const MAX_PER_SESSION = 8;
    let shown = 0;
    let feed = [];
    let index = 0;
    let timer;
    const schedule = (ms) => { timer = setTimeout(showNext, ms); };
    async function showNext() {
      if (document.hidden || stack.length || (chat && chat.classList.contains('is-open'))) { schedule(15000); return; }
      if (!feed.length) {
        try { feed = await getJson('/api/don-hang-gan-day'); } catch (e) { feed = []; }
        if (!Array.isArray(feed) || !feed.length) return;          // không có đơn thật nào: không hiện gì
      }
      const item = feed[index++ % feed.length];
      const when = item.minutes_ago < 1 ? 'vừa xong' : (item.minutes_ago < 60 ? item.minutes_ago + ' phút trước' : Math.floor(item.minutes_ago / 60) + ' giờ trước');
      const card = el('div', { class: 'social-proof', role: 'status' },
        el('span', {}, document.createTextNode(item.first_name_initial + ' vừa đặt '), el('strong', { text: item.product_name }), document.createTextNode(' · ' + when)));
      const close = el('button', { type: 'button', class: 'icon-btn', 'aria-label': 'Tắt thông báo đơn hàng gần đây' }, icon('x', 'ico--sm'));
      card.append(close);
      const remove = () => { card.classList.add('is-leaving'); setTimeout(() => card.remove(), 160); };
      close.addEventListener('click', () => {
        remove();
        clearTimeout(timer);
        try { sessionStorage.setItem('tav_proof_off', '1'); } catch (e) { /* bỏ qua */ }
      });
      document.body.append(card);
      setTimeout(remove, 6000);
      shown++;
      shownThisSession++;
      try { sessionStorage.setItem('tav_proof_count', String(shownThisSession)); } catch (e) { /* bỏ qua */ }
      if (shown < MAX_PER_PAGE && shownThisSession < MAX_PER_SESSION) schedule(25000 + Math.random() * 15000);
    }
    if (shownThisSession < MAX_PER_SESSION) schedule(12000 + Math.random() * 8000);
  }

  // ---------- Popup quảng cáo: tối đa một lần mỗi ngày (tham số popup_max_per_day) ----------
  function startPopup() {
    const data = $('#sitePopupData');
    if (!data || !data.dataset.image) return;
    // Đếm theo ngày, không theo từng popup: đổi popup trong ngày cũng không hiện thêm (UC-6.5)
    const today = new Date();
    const day = today.getFullYear() + '-' + (today.getMonth() + 1) + '-' + today.getDate();
    const maxPerDay = Math.max(1, Number(data.dataset.maxPerDay) || 1);
    let shownToday = 0;
    try {
      const saved = (localStorage.getItem('tav_popup_seen') || '').split('|');
      if (saved[0] === day) shownToday = Number(saved[1]) || 1;
    } catch (e) { /* trình duyệt chặn lưu trữ */ }
    if (shownToday >= maxPerDay) return;
    const image = el('img', { src: data.dataset.image, srcset: data.dataset.srcset || null, sizes: '(min-width: 480px) 440px, 92vw', alt: data.dataset.title, width: 440, height: 440 });
    const content = data.dataset.link
      ? el('a', { href: data.dataset.link, target: data.dataset.external === '1' ? '_blank' : null, rel: data.dataset.external === '1' ? 'noopener' : null }, image)
      : image;
    const dialog = el('div', { class: 'dialog dialog--promo', role: 'dialog', 'aria-modal': 'true', 'aria-label': data.dataset.title, hidden: true },
      el('div', { class: 'dialog__box' },
        el('button', { type: 'button', class: 'icon-btn dialog__close', 'data-close': true, 'aria-label': 'Đóng quảng cáo' }, icon('x', 'ico--lg')),
        content));
    document.body.append(dialog);
    const show = () => {
      if (stack.length) return;
      openLayer(dialog, null, { onClose: () => setTimeout(() => dialog.remove(), 300) });
      try { localStorage.setItem('tav_popup_seen', day + '|' + (shownToday + 1)); } catch (e) { /* bỏ qua */ }
    };
    // Chờ ảnh tải xong rồi mới hiện để khung không trống
    const preload = new Image();
    preload.onload = () => setTimeout(show, 1200);
    preload.srcset = data.dataset.srcset || '';
    preload.sizes = '440px';
    preload.src = data.dataset.image;
  }

  // Chờ trang yên rồi mới chạy các phần phụ
  const idle = window.requestIdleCallback || ((fn) => setTimeout(fn, 1200));
  window.addEventListener('load', () => idle(() => { startPopup(); startSocialProof(); }));
})();
