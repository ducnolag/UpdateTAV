// Kiểm thử cảnh báo khi đổi lựa chọn sau xem trước, không cần trình duyệt hoặc CSDL.
const fs = require('fs');
const vm = require('vm');
const listeners = {};
const values = { 'danh-muc': '', 'huong': 'down', 'cach-tinh': 'percent', 'muc': '10', 'lam-tron': '0' };
const button = { disabled: false };
const warning = { hidden: true };
const form = { addEventListener: (event, callback) => { listeners[event] = callback; } };
const apply = { querySelector: () => button };
const elements = { bulkPriceForm: form, bulkPriceApply: apply, bulkPriceChanged: warning };
class FormDataStub {
  constructor() { this.values = { ...values }; }
  get(name) { return this.values[name] ?? null; }
}
vm.runInNewContext(fs.readFileSync('public/js/admin-bulk-price.js', 'utf8'), {
  document: { getElementById: id => elements[id] }, FormData: FormDataStub,
});
values.muc = '20';
listeners.input();
if (warning.hidden || !button.disabled) throw new Error('Đổi lựa chọn phải cảnh báo và chặn áp dụng bảng cũ.');
values.muc = '10';
listeners.input();
if (!warning.hidden || button.disabled) throw new Error('Trả lại lựa chọn cũ phải cho áp dụng lại.');
values['danh-muc'] = '3';
listeners.change();
if (warning.hidden || !button.disabled) throw new Error('Đổi danh mục phải yêu cầu xem trước lại.');
console.log('Kiểm thử cảnh báo bảng giá thành công.');

// Bỏ tích bớt món ở bảng xem trước: câu xác nhận nêu đúng số món, bỏ hết thì khoá nút.
{
  const listeners2 = {};
  const pickListeners = [];
  const button2 = { disabled: false };
  const form2 = { addEventListener: (event, callback) => { listeners2[event] = callback; } };
  const apply2 = {
    querySelector: () => button2,
    dataset: { blocked: '0', confirmHead: 'Tăng 10% cho ', confirmTail: ' món thuộc tất cả danh mục?' },
  };
  const selected = { textContent: '' };
  const picks = [1, 2, 3].map(() => ({ checked: true, addEventListener: (event, callback) => pickListeners.push(callback) }));
  const elements2 = { bulkPriceForm: form2, bulkPriceApply: apply2, bulkPriceChanged: { hidden: true }, bulkPriceSelected: selected };
  vm.runInNewContext(fs.readFileSync('public/js/admin-bulk-price.js', 'utf8'), {
    document: { getElementById: id => elements2[id], querySelectorAll: () => picks }, FormData: FormDataStub,
  });
  if (apply2.dataset.confirm !== 'Tăng 10% cho 3 món thuộc tất cả danh mục?') throw new Error('Câu xác nhận phải nêu số món: ' + apply2.dataset.confirm);
  picks[0].checked = false;
  pickListeners[0]();
  if (apply2.dataset.confirm !== 'Tăng 10% cho 2 món thuộc tất cả danh mục?' || button2.disabled) throw new Error('Bỏ một món phải còn 2 món.');
  if (selected.textContent.indexOf('2 / 3') === -1) throw new Error('Dòng đếm phải hiện 2 / 3 món.');
  picks.forEach(pick => { pick.checked = false; });
  pickListeners[0]();
  if (!button2.disabled) throw new Error('Bỏ chọn hết phải khoá nút áp dụng.');
  console.log('Kiểm thử chọn món đổi giá thành công.');
}
