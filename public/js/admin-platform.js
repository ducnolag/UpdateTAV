// Trang Kết nối sàn (UC-3.3): hiện / ẩn khoá bí mật và "sàn giả lập" của bản đồ án (D-06).
// Sàn giả lập: máy chủ dựng và ký một lần gửi bằng khoá bí mật dùng chung (/admin/ket-noi-san/{id}/gia-lap), rồi trình duyệt
// gửi đúng nội dung đó tới địa chỉ nhận đơn công khai của tiệm kèm header chữ ký, không kèm phiên đăng nhập,
// như một máy chủ sàn gọi tới. Nhờ vậy đơn mẫu đi qua đúng đường xác thực của đơn thật.
(function () {
  'use strict';

  const toast = (message, isError) => window.AdminUI && window.AdminUI.toast(message, isError);

  // ---------- Hiện / ẩn khoá bí mật ----------
  document.querySelectorAll('[data-secret-toggle]').forEach(button => {
    button.addEventListener('click', () => {
      const input = document.querySelector(button.dataset.secretToggle);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.lastChild.textContent = show ? ' Ẩn' : ' Hiện';
    });
  });

  // ---------- Sàn giả lập ----------
  const STATUS_TEXT = {
    200: 'Tiệm đã nhận',
    401: 'Tiệm từ chối: xác thực thất bại',
    404: 'Tiệm không tìm thấy (sàn chưa kết nối hoặc không có đơn này)',
    409: 'Tiệm không huỷ: đơn đã hoàn tất',
    413: 'Tiệm từ chối: nội dung quá lớn',
    422: 'Tiệm từ chối: nội dung sai định dạng',
  };

  document.querySelectorAll('[data-sim]').forEach(box => {
    const result = box.querySelector('[data-sim-result]');
    const show = (status, request, response) => {
      result.hidden = false;
      result.querySelector('[data-sim-status]').textContent = status;
      result.querySelector('[data-sim-request]').textContent = request;
      result.querySelector('[data-sim-response]').textContent = response;
    };

    box.querySelectorAll('[data-sim-form]').forEach(form => {
      form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
          // 1. Máy chủ dựng nội dung và ký (chỉ chủ tiệm gọi được)
          const built = await fetch(box.dataset.sim, {
            method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin',
          }).then(r => r.json());
          if (!built.ok) { toast(built.message || 'Không dựng được đơn mẫu.', true); return; }

          // 2. "Sàn" gửi tới địa chỉ nhận đơn của tiệm: nội dung nguyên văn + header chữ ký, không cookie
          const headers = { 'Content-Type': 'application/json', Accept: 'application/json' };
          headers[built.header] = built.signature;
          const response = await fetch(built.url, { method: 'POST', headers, body: built.body, credentials: 'omit', cache: 'no-store' });
          const text = await response.text();
          let pretty = text;
          try { pretty = JSON.stringify(JSON.parse(text), null, 2); } catch (err) { /* không phải JSON: in nguyên văn */ }
          let sent = built.body;
          try { sent = JSON.stringify(JSON.parse(built.body), null, 2); } catch (err) { /* in nguyên văn */ }

          show(
            'HTTP ' + response.status + ' - ' + (STATUS_TEXT[response.status] || 'Tiệm trả lời') + '.',
            'Sàn gửi: POST ' + built.url + '\n' + built.header + ': ' + built.signature + '\n\n' + sent,
            'Tiệm trả lời:\n' + pretty
          );
          if (window.AdminPulse) window.AdminPulse.poll();      // cập nhật ngay huy hiệu đơn mới / thanh báo sàn huỷ
        } catch (err) {
          toast('Không kết nối được máy chủ. Vui lòng thử lại.', true);
        } finally {
          button.disabled = false;
        }
      });
    });

    const reload = box.querySelector('[data-sim-reload]');
    if (reload) reload.addEventListener('click', event => { event.preventDefault(); window.location.reload(); });
  });
})();
