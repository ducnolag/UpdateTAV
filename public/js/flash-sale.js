// Flash sale (UC-6.4): đồng hồ đếm ngược.
//  - Thẻ có data-flash-left: số giây tới lúc đợt kết thúc (lúc máy chủ dựng trang). Về 0 thì báo đợt đã kết thúc,
//    làm mờ thẻ (lớp is-ended có sẵn) để khách biết giá đang hiện không còn đúng.
//  - Thẻ có data-flash-starts: số giây tới lúc đợt bắt đầu (đợt sắp chạy ở trang Khuyến mãi): "Bắt đầu sau 01:20:00".
// Tính theo đồng hồ của trình duyệt kể từ lúc tải trang nên không phụ thuộc lệch giờ giữa máy khách và máy chủ.
(function () {
  const ending = Array.from(document.querySelectorAll('[data-flash-left]'));
  const starting = Array.from(document.querySelectorAll('[data-flash-starts]'));
  if (!ending.length && !starting.length) return;
  const loadedAt = Date.now();
  const pad = (n) => String(n).padStart(2, '0');

  function duration(left) {
    const days = Math.floor(left / 86400);
    const hours = Math.floor((left % 86400) / 3600);
    const minutes = Math.floor((left % 3600) / 60);
    return (days > 0 ? days + ' ngày ' : '') + pad(hours) + ':' + pad(minutes) + ':' + pad(left % 60);
  }

  function endText(left) {
    return left <= 0 ? 'Đợt đã kết thúc. Tải lại trang để xem giá hiện tại.' : 'kết thúc sau ' + duration(left);
  }

  function startText(left) {
    return left <= 0 ? 'Đợt đã bắt đầu. Tải lại trang để xem giá flash.' : 'Bắt đầu sau ' + duration(left);
  }

  function tick() {
    const passed = Math.floor((Date.now() - loadedAt) / 1000);
    let running = false;
    ending.forEach((tag) => {
      const left = Math.max(0, (Number(tag.dataset.flashLeft) || 0) - passed);
      const clock = tag.querySelector('[data-flash-countdown]') || tag;
      clock.textContent = endText(left);
      tag.classList.toggle('is-ended', left <= 0);
      tag.classList.toggle('muted', left <= 0);
      if (left > 0) running = true;
    });
    starting.forEach((tag) => {
      const left = Math.max(0, (Number(tag.dataset.flashStarts) || 0) - passed);
      const clock = tag.querySelector('[data-flash-countdown]') || tag;
      clock.textContent = startText(left);
      if (left > 0) running = true;
    });
    if (!running) clearInterval(timer);
  }

  const timer = setInterval(tick, 1000);
  tick();
})();
