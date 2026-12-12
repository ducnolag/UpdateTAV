// Ô captcha (app/Views/shared/captcha.php): "Đổi mã khác" tải ảnh mới mà không tải lại trang;
// form đang bị khoá vì sai captcha nhiều lần thì khoá nút gửi và đếm ngược (D-105).
(function () {
  if (window.__captchaBound) return;
  window.__captchaBound = true;
  document.addEventListener('click', function (e) {
    var link = e.target.closest('[data-captcha-refresh]');
    if (!link) return;
    var key = link.getAttribute('data-captcha-refresh');
    var img = document.querySelector('[data-captcha-img="' + key + '"]');
    if (!img) return;
    e.preventDefault();
    img.src = '/captcha/' + encodeURIComponent(key) + '?v=' + Date.now();
    var field = link.closest('.captcha-field');
    var input = field ? field.querySelector('input') : null;
    if (input) { input.value = ''; input.focus(); }
  });

  // "9 phút 59 giây" cho câu báo khoá; "60s" cho nút gửi lại mã
  var clock = function (seconds) {
    var m = Math.floor(seconds / 60), s = seconds % 60;
    return m > 0 ? m + ' phút ' + s + ' giây' : s + ' giây';
  };

  // Form bị khoá: nút gửi tắt cho tới khi hết giờ
  Array.prototype.forEach.call(document.querySelectorAll('[data-captcha-blocked]'), function (field) {
    var left = parseInt(field.getAttribute('data-captcha-blocked'), 10) || 0;
    var form = field.closest('form');
    var submit = form ? form.querySelector('button[type="submit"], button:not([type])') : null;
    var label = field.querySelector('[data-captcha-countdown]');
    var tick = function () {
      if (left <= 0) {
        if (submit) submit.disabled = false;
        if (label) label.textContent = '0s';
        return;
      }
      if (submit) submit.disabled = true;
      if (label) label.textContent = clock(left);
      left -= 1;
      setTimeout(tick, 1000);
    };
    tick();
  });

})();
