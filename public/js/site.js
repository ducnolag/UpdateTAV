// Tương tác của khung trang: menu điện thoại, menu danh mục, xác nhận đăng xuất, thông báo nổi,
// bảng trợ giúp và hộp "Hôm nay ăn gì?". Trang vẫn dùng được khi file này không chạy
// (menu mở bằng :target, đăng xuất gửi form thẳng, nút trợ giúp dẫn sang trang Liên hệ).
(function () {
  'use strict';

  const ICONS = '/assets/icons.svg';
  const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])';

  function icon(name) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'ico');
    svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', ICONS + '#' + name);
    svg.appendChild(use);
    return svg;
  }

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;   // textContent: chữ từ server không bị hiểu thành HTML
    return node;
  }

  // ---------- Thông báo nổi ----------
  function toast(message, ok = true) {
    let box = document.querySelector('.site-toasts');
    if (!box) {
      box = el('div', 'site-toasts');
      box.setAttribute('role', 'status');
      box.setAttribute('aria-live', 'polite');
      document.body.appendChild(box);
    }
    const item = el('div', 'site-toast' + (ok ? '' : ' site-toast--err'));
    item.append(icon(ok ? 'circle-check' : 'circle-alert'), el('span', '', message));
    box.appendChild(item);
    setTimeout(() => {
      item.classList.add('is-leaving');
      setTimeout(() => item.remove(), 250);
    }, 3500);
  }

  // ---------- Hộp xác nhận: trả về Promise<boolean> ----------
  function confirmBox(title, message, okLabel = 'Đồng ý') {
    return new Promise((resolve) => {
      const dialog = el('dialog', 'site-dialog');
      if (typeof dialog.showModal !== 'function') {
        resolve(window.confirm(message));   // trình duyệt quá cũ: dùng hộp có sẵn
        return;
      }
      const cancel = el('button', 'site-btn', 'Huỷ');
      const ok = el('button', 'site-btn site-btn--main', okLabel);
      cancel.type = ok.type = 'button';
      const actions = el('div', 'site-dialog__actions');
      actions.append(cancel, ok);
      const heading = el('h2', '', title);
      heading.id = 'site-confirm-title';
      dialog.setAttribute('aria-labelledby', heading.id);
      dialog.append(heading, el('p', '', message), actions);
      document.body.appendChild(dialog);

      let answer = false;
      ok.addEventListener('click', () => { answer = true; dialog.close(); });
      cancel.addEventListener('click', () => dialog.close());
      dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });   // bấm ra nền
      dialog.addEventListener('close', () => { dialog.remove(); resolve(answer); });
      dialog.showModal();   // <dialog> tự giữ tiêu điểm bên trong, Esc để đóng, đóng xong trả tiêu điểm về chỗ cũ
      ok.focus();
    });
  }

  // ---------- Menu trượt trên điện thoại ----------
  function initDrawer() {
    const drawer = document.getElementById('site-menu');
    const opener = document.querySelector('[data-drawer-open]');
    if (!drawer || !opener) return;
    const panel = drawer.querySelector('.site-drawer__panel');

    const setOpen = (open) => {
      drawer.classList.toggle('is-open', open);
      opener.setAttribute('aria-expanded', String(open));
      document.documentElement.style.overflow = open ? 'hidden' : '';
      if (open) {
        // Chờ một nhịp để menu hết bị ẩn (visibility) rồi mới đưa tiêu điểm vào được
        const first = panel.querySelector(FOCUSABLE);
        if (first) setTimeout(() => first.focus(), 60);
      } else {
        opener.focus();   // trả tiêu điểm về nút đã mở menu
      }
    };
    const isOpen = () => drawer.classList.contains('is-open');

    opener.addEventListener('click', (e) => { e.preventDefault(); setOpen(true); });
    drawer.querySelectorAll('[data-drawer-close]').forEach((btn) => {
      btn.addEventListener('click', (e) => { e.preventDefault(); setOpen(false); });
    });
    drawer.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') { setOpen(false); return; }
      if (e.key !== 'Tab') return;
      // Giữ tiêu điểm đi vòng trong menu
      const items = Array.from(panel.querySelectorAll(FOCUSABLE)).filter((n) => n.offsetParent !== null);
      if (!items.length) return;
      const first = items[0];
      const last = items[items.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    });
    // Xoay ngang / mở rộng cửa sổ sang giao diện máy tính thì đóng menu để không khoá cuộn trang
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => {
      if (e.matches && isOpen()) {
        drawer.classList.remove('is-open');
        opener.setAttribute('aria-expanded', 'false');
        document.documentElement.style.overflow = '';
      }
    });
  }

  // ---------- Menu danh mục trên máy tính ----------
  function initMega() {
    const button = document.querySelector('[data-mega]');
    if (!button) return;
    const item = button.closest('.site-nav__item');
    const setOpen = (open) => button.setAttribute('aria-expanded', String(open));

    button.addEventListener('click', () => {
      item.classList.remove('is-closed');
      setOpen(button.getAttribute('aria-expanded') !== 'true');
    });
    item.addEventListener('keydown', (e) => {
      if (e.key !== 'Escape') return;
      setOpen(false);
      item.classList.add('is-closed');   // CSS còn mở theo :hover/:focus-within nên phải ép đóng
      button.focus();
    });
    item.addEventListener('mouseleave', () => item.classList.remove('is-closed'));
    item.addEventListener('focusout', (e) => {
      if (!item.contains(e.relatedTarget)) { setOpen(false); item.classList.remove('is-closed'); }
    });
    document.addEventListener('click', (e) => { if (!item.contains(e.target)) setOpen(false); });
  }

  // Trang tĩnh cũ lấy header qua một đường dẫn khác nên PHP không biết đang ở trang nào: đánh dấu mục hiện tại ở đây
  function markCurrentNav() {
    if (document.querySelector('.site-nav__link[aria-current]')) return;
    const path = location.pathname;
    document.querySelectorAll('.site-nav__link, .site-drawer__list a').forEach((link) => {
      if (link.getAttribute('href') === path) link.setAttribute('aria-current', 'page');
    });
  }

  // ---------- Đăng xuất: hỏi lại trước khi gửi form ----------
  function initLogout() {
    const form = document.getElementById('logoutForm');
    if (!form) return;
    document.querySelectorAll('[data-logout]').forEach((button) => {
      button.addEventListener('click', async (e) => {
        e.preventDefault();
        if (await confirmBox('Đăng xuất', 'Bạn muốn đăng xuất khỏi tài khoản này?', 'Đăng xuất')) form.submit();
      });
    });
  }

  // ---------- Bảng trợ giúp ----------
  function initHelp() {
    const opener = document.querySelector('[data-help-open]');
    const panel = document.getElementById('site-help');
    if (!opener || !panel) return;

    const setOpen = (open, returnFocus = true) => {
      panel.hidden = !open;
      opener.setAttribute('aria-expanded', String(open));
      if (open) panel.querySelector('a, button').focus();
      else if (returnFocus) opener.focus();
    };
    opener.addEventListener('click', (e) => { e.preventDefault(); setOpen(panel.hidden); });
    panel.querySelector('[data-help-close]').addEventListener('click', () => setOpen(false));
    panel.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
    document.addEventListener('click', (e) => {
      if (!panel.hidden && !panel.contains(e.target) && !opener.contains(e.target)) setOpen(false, false);
    });
  }

  // ---------- "Hôm nay ăn gì?": chọn ngẫu nhiên một món đang bán ----------
  let dishes = null;   // chỉ tải danh sách món khi khách bấm lần đầu

  async function loadDishes() {
    if (dishes) return dishes;
    const response = await fetch('/data/product.json', { headers: { Accept: 'application/json' } });
    const data = await response.json();
    dishes = Object.values(data).flat().filter((d) => d.status === 'available' && d.slug);
    return dishes;
  }

  async function openPicker() {
    const dialog = el('dialog', 'site-dialog site-pick');
    if (typeof dialog.showModal !== 'function') { location.href = '/san-pham'; return; }
    const heading = el('h2', 'site-sr', 'Hôm nay ăn gì?');
    heading.id = 'site-pick-title';
    dialog.setAttribute('aria-labelledby', heading.id);

    const photo = el('img', 'site-pick__photo');
    photo.alt = '';
    photo.width = photo.height = 200;
    const name = el('p', 'site-pick__name', 'Đang chọn món');
    const price = el('p', 'site-pick__price', ' ');
    const again = el('button', 'site-btn', 'Chọn món khác');
    again.type = 'button';
    const go = el('a', 'site-btn site-btn--main', 'Xem món này');
    go.href = '/san-pham';
    const close = el('button', 'site-iconbtn site-help__close');
    close.type = 'button';
    close.setAttribute('aria-label', 'Đóng');
    close.appendChild(icon('x'));
    const actions = el('div', 'site-dialog__actions');
    actions.append(again, go);
    const live = el('div');
    live.setAttribute('aria-live', 'polite');
    live.append(name, price);
    dialog.append(heading, close, photo, live, actions);
    document.body.appendChild(dialog);

    let current = null;
    const pick = async () => {
      try {
        const list = await loadDishes();
        if (!list.length) throw new Error('empty');
        let next = current;
        while (list.length > 1 && next === current) next = list[Math.floor(Math.random() * list.length)];
        current = next || list[0];
        photo.src = current.image || '/assets/logo.svg';
        name.textContent = current.title;
        price.textContent = Number(current.price_current).toLocaleString('vi-VN') + '₫';
        go.href = '/san-pham/' + encodeURIComponent(current.slug);
      } catch (err) {
        name.textContent = 'Chưa tải được thực đơn';
        price.textContent = 'Bạn thử lại sau hoặc xem cả thực đơn nhé.';
      }
    };
    again.addEventListener('click', pick);
    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => dialog.remove());
    dialog.showModal();
    again.focus();
    pick();
  }

  function initPicker() {
    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('[data-pick-open]');
      if (!trigger) return;
      e.preventDefault();
      const help = document.getElementById('site-help');
      if (help) help.hidden = true;
      openPicker();
    });
  }

  let started = false;
  function init() {
    if (started || !document.querySelector('.site-header')) return;
    started = true;
    initDrawer();
    initMega();
    markCurrentNav();
    initLogout();
    initHelp();
  }

  window.Site = { toast, confirm: confirmBox, icon };
  // Trang tĩnh cũ gọi tên hàm này từ nút "Thử vận may"
  window.fsbOpenRandom = openPicker;

  initPicker();
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
  // Trang tĩnh cũ chèn header/footer sau bằng JS rồi mới phát sự kiện này
  document.addEventListener('htmlIncluded', init);
})();
