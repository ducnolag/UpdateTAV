// Trang đăng nhập / đăng ký: chuyển qua lại hai bảng không tải lại trang, bật/tắt hiện mật khẩu.
// Màn nhập mã đặt lại mật khẩu (auth/reset.php): nút "Gửi lại mã" đếm ngược theo giới hạn gửi lại, hết giờ mới bấm được (D-105, D-107).
(function () {
  const short = (seconds) => seconds + 's';
  // Gửi lại mã: đếm ngược rồi mới hiện nút gửi
  const resend = document.querySelector('[data-resend-wait]');
  if (resend) {
    let wait = parseInt(resend.getAttribute('data-resend-wait'), 10) || 0;
    const timer = resend.querySelector('[data-resend-timer]');
    const form = resend.querySelector('[data-resend-form]');
    const count = timer ? timer.querySelector('b') : null;
    const step = () => {
      if (wait <= 0) {
        if (timer) timer.hidden = true;
        if (form) form.hidden = false;
        return;
      }
      if (form) form.hidden = true;
      if (timer) timer.hidden = false;
      if (count) count.textContent = short(wait);
      wait -= 1;
      setTimeout(step, 1000);
    };
    step();
  }

  const card = document.querySelector('[data-auth]');
  if (card) {
    const tabs = Array.from(card.querySelectorAll('[role="tab"]'));
    const show = (panel, focus) => {
      tabs.forEach((tab) => {
        const on = tab.dataset.panel === panel;
        tab.setAttribute('aria-selected', String(on));
        tab.tabIndex = on ? 0 : -1;
        document.getElementById(tab.getAttribute('aria-controls')).hidden = !on;
      });
      history.replaceState(null, '', panel === 'register' ? '/dang-ky' : '/dang-nhap');
      document.title = document.title.replace(/^(Đăng nhập|Đăng ký)/, panel === 'register' ? 'Đăng ký' : 'Đăng nhập');
      if (focus) {
        const first = document.querySelector(panel === 'register' ? '#regName' : '#loginEmail');
        if (first) first.focus();
      }
    };
    card.addEventListener('click', (e) => {
      const link = e.target.closest('[data-panel]');
      if (!link) return;
      e.preventDefault();
      show(link.dataset.panel, !link.matches('[role="tab"]'));
    });
    // Phím mũi tên trái/phải chuyển tab
    card.querySelector('[role="tablist"]').addEventListener('keydown', (e) => {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      e.preventDefault();
      const next = tabs[(tabs.indexOf(document.activeElement) + 1) % tabs.length];
      next.focus();
      show(next.dataset.panel, false);
    });
    tabs.forEach((tab) => { tab.tabIndex = tab.getAttribute('aria-selected') === 'true' ? 0 : -1; });
  }
  document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-toggle-password]');
    if (!button) return;
    const input = document.getElementById(button.dataset.togglePassword);
    const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(reveal));
    button.setAttribute('aria-label', reveal ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    const use = button.querySelector('use');
    use.setAttribute('href', use.getAttribute('href').replace(/#.*$/, reveal ? '#eye-off' : '#eye'));
  });
})();
