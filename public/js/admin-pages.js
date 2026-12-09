// Trình soạn thảo nội dung trang thông tin (Quản trị > Trang thông tin, UC-6.6).
// Dựng trên ô <textarea name="body"> chứa HTML: chủ tiệm sửa trực quan (đậm, tiêu đề, danh sách, liên kết),
// khi lưu thì HTML được chép lại vào textarea. Máy chủ luôn lọc lại nội dung (App\Services\Shared\HtmlSanitizer),
// nên phần này chỉ để soạn cho tiện; tắt JavaScript vẫn sửa được thẳng mã HTML trong textarea.
(function () {
  'use strict';

  document.querySelectorAll('[data-rich-editor]').forEach(function (root) {
    var toolbar = root.querySelector('.rich__toolbar');
    var area = root.querySelector('[data-rich-area]');
    var source = root.querySelector('textarea');
    var sourceButton = root.querySelector('[data-rich-source]');
    if (!toolbar || !area || !source || typeof document.execCommand !== 'function') return;

    var form = source.form;
    var visual = true;

    function showVisual() {
      // Giá trị textarea là HTML máy chủ đã lọc (hoặc mã chủ tiệm vừa gõ ở chế độ "Mã HTML" của chính mình)
      area.innerHTML = source.value;
      area.hidden = false;
      source.hidden = true;
      source.required = false;          // ô ẩn mà "required" thì trình duyệt chặn gửi form
      visual = true;
      toolbar.querySelectorAll('button').forEach(function (b) { if (b !== sourceButton) b.disabled = false; });
      if (sourceButton) sourceButton.setAttribute('aria-pressed', 'false');
    }
    function showSource() {
      source.value = area.innerHTML;
      area.hidden = true;
      source.hidden = false;
      source.required = true;
      visual = false;
      toolbar.querySelectorAll('button').forEach(function (b) { if (b !== sourceButton) b.disabled = true; });
      if (sourceButton) sourceButton.setAttribute('aria-pressed', 'true');
      source.focus();
    }

    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) { /* trình duyệt cũ: bỏ qua */ }
    toolbar.hidden = false;
    showVisual();

    // Giữ vùng chọn trong ô soạn thảo khi bấm nút trên thanh công cụ
    toolbar.addEventListener('mousedown', function (e) {
      if (e.target.closest('button')) e.preventDefault();
    });

    toolbar.addEventListener('click', function (e) {
      var button = e.target.closest('button');
      if (!button) return;
      if (button === sourceButton) {
        if (visual) showSource(); else showVisual();
        return;
      }
      if (!visual) return;
      area.focus();
      if (button.dataset.richBlock) {
        document.execCommand('formatBlock', false, '<' + button.dataset.richBlock + '>');
      } else if (button.dataset.richCmd) {
        document.execCommand(button.dataset.richCmd, false, null);
      } else if (button.hasAttribute('data-rich-link')) {
        var url = window.prompt('Địa chỉ liên kết (đường dẫn trong website như /lien-he, hoặc https://...):', '/');
        if (url === null) return;
        url = url.trim();
        // Chỉ nhận dạng liên kết mà máy chủ cũng nhận; dạng khác sẽ bị bỏ khi lưu nên báo ngay
        if (!/^(\/(?!\/)|https?:\/\/|mailto:|tel:|#)/i.test(url) || /[\s<>"'\\]/.test(url)) {
          window.alert('Liên kết phải bắt đầu bằng "/" (trang trong website), https://, mailto: hoặc tel:, và không có khoảng trắng.');
          return;
        }
        document.execCommand('createLink', false, url);
      }
    });

    // Dán: chỉ lấy chữ thuần, để định dạng lạ từ Word hay trang web khác không lọt vào bài
    area.addEventListener('paste', function (e) {
      var data = e.clipboardData || window.clipboardData;
      if (!data) return;
      e.preventDefault();
      document.execCommand('insertText', false, data.getData('text/plain') || data.getData('Text') || '');
    });

    if (form) {
      form.addEventListener('submit', function (e) {
        if (visual) source.value = area.innerHTML;
        if (source.value.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim() === '') {
          e.preventDefault();
          e.stopImmediatePropagation();
          window.alert('Vui lòng nhập nội dung trang.');
          if (visual) area.focus(); else source.focus();
        }
      });
    }
  });
})();
