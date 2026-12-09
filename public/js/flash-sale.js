// Flash sale (UC-6.4): đồng hồ đếm ngược của các thẻ có data-flash-left (số giây còn lại lúc máy chủ dựng trang).
// Tính theo đồng hồ của trình duyệt kể từ lúc tải trang nên không phụ thuộc lệch giờ giữa máy khách và máy chủ.
(function () {
  const tags = Array.from(document.querySelectorAll('[data-flash-left]'));
  if (!tags.length) return;
  const loadedAt = Date.now();
  const pad = (n) => String(n).padStart(2, '0');

  function text(left) {
    if (left <= 0) return 'đã kết thúc';
    const days = Math.floor(left / 86400);
    const hours = Math.floor((left % 86400) / 3600);
    const minutes = Math.floor((left % 3600) / 60);
    return 'kết thúc sau ' + (days > 0 ? days + ' ngày ' : '') + pad(hours) + ':' + pad(minutes) + ':' + pad(left % 60);
  }

  function tick() {
    const passed = Math.floor((Date.now() - loadedAt) / 1000);
    let running = false;
    tags.forEach((tag) => {
      const left = Math.max(0, (Number(tag.dataset.flashLeft) || 0) - passed);
      const clock = tag.querySelector('[data-flash-countdown]');
      if (clock) clock.textContent = text(left);
      tag.classList.toggle('is-ended', left <= 0);
      if (left > 0) running = true;
    });
    if (!running) clearInterval(timer);
  }

  const timer = setInterval(tick, 1000);
  tick();
})();
