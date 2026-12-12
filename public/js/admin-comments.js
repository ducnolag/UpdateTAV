// Ô đếm ký tự dùng cho trang Bình luận và form Tin tức: phần tử có data-count-target="#id"
(function () {
  'use strict';
  document.querySelectorAll('[data-count-target]').forEach((area) => {
    const out = document.querySelector(area.dataset.countTarget);
    if (!out) return;
    const sync = () => { out.textContent = String([...area.value].length); };
    sync();
    area.addEventListener('input', sync);
  });
})();
