// Ô captcha (app/Views/shared/captcha.php): "Đổi mã khác" tải ảnh mới mà không tải lại trang.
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
})();
