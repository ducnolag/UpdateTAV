// Trang bài viết (UC-4.5): khoá nút "Gửi bình luận" trong thời gian phải chờ giữa hai bình luận và đếm ngược.
// Máy chủ vẫn kiểm tra lại; đoạn này chỉ để khách biết còn phải đợi bao lâu thay vì bấm rồi mới bị báo lỗi.
(function () {
  'use strict';
  document.querySelectorAll('button[data-wait-seconds]').forEach((btn) => {
    let left = Number(btn.dataset.waitSeconds) || 0;
    const form = btn.closest('form');
    const hint = form ? form.querySelector('[data-wait-hint]') : null;
    const out = hint ? hint.querySelector('[data-wait-left]') : null;
    if (left <= 0) return;
    const label = btn.textContent;
    const tick = () => {
      if (left <= 0) {
        btn.disabled = false;
        btn.textContent = label;
        if (hint) hint.hidden = true;
        return;
      }
      btn.disabled = true;
      btn.textContent = label + ' (' + left + ' giây)';
      if (out) out.textContent = String(left);
      left -= 1;
      setTimeout(tick, 1000);
    };
    tick();
  });
})();
