// Chuyển qua lại giữa hai bảng Đăng nhập / Đăng ký và bật/tắt hiển thị mật khẩu.
function setPanel(register) {
  document.querySelector('.container').classList.toggle('log-in', register);
  document.querySelectorAll('.mobile-toggle .btn').forEach((btn, i) => btn.classList.toggle('active', i === (register ? 1 : 0)));
  history.replaceState(null, '', register ? '/dang-ky' : '/dang-nhap');
}
function toggleForms() {
  setPanel(!document.querySelector('.container').classList.contains('log-in'));
}
function togglePasswordVisibility(inputId, icon) {
  const input = document.getElementById(inputId);
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  icon.classList.toggle('fa-eye', show);
  icon.classList.toggle('fa-eye-slash', !show);
}
