// Chuông thông báo ở thanh đầu trang quản trị (layouts/admin.php). Bảng thông báo là thẻ <details> nên mở / đóng được
// cả khi tắt JS; file này chỉ thêm: bấm ra ngoài hoặc nhấn Esc thì đóng bảng.
(function () {
  'use strict';

  const bell = document.getElementById('admBell');
  if (!bell) {
    return;
  }

  document.addEventListener('click', (event) => {
    if (bell.open && !bell.contains(event.target)) {
      bell.open = false;
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && bell.open) {
      bell.open = false;
      const button = bell.querySelector('summary');
      if (button) {
        button.focus();
      }
    }
  });
})();
