// Trang đơn hàng: vẽ mã VietQR, sao chép thông tin chuyển khoản, đếm ngược hạn thanh toán
// và hỏi server trạng thái đơn mỗi 3 giây để tự chuyển sang "Đã nhận thanh toán" mà không tải lại trang.
(function () {
  const page = document.getElementById('orderPage');
  if (!page) return;

  // ---------- Sao chép ----------
  page.querySelectorAll('.copy-btn').forEach((button) => {
    button.addEventListener('click', async () => {
      const text = button.dataset.copy || '';
      try {
        await navigator.clipboard.writeText(text);
      } catch (e) {
        // Trình duyệt cũ hoặc trang không chạy trên https: dùng ô chữ tạm
        const area = document.createElement('textarea');
        area.value = text;
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        document.execCommand('copy');
        area.remove();
      }
      const label = button.textContent;
      button.textContent = 'Đã chép';
      button.classList.add('copied');
      setTimeout(() => {
        button.textContent = label;
        button.classList.remove('copied');
      }, 1500);
    });
  });

  const card = document.getElementById('payCard');
  if (!card || page.dataset.waiting !== '1') return;

  // ---------- Mã QR ----------
  // Chuỗi VietQR do server dựng (tài khoản, số tiền, nội dung); ở đây chỉ vẽ thành hình.
  const qrBox = document.getElementById('qrBox');
  if (qrBox) {
    if (typeof window.qrcode === 'function') {
      const qr = window.qrcode(0, 'M');
      qr.addData(qrBox.dataset.payload);
      qr.make();
      qrBox.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
    } else {
      qrBox.textContent = 'Không tải được mã QR. Bạn vui lòng chuyển khoản theo thông tin bên cạnh.';
    }
  }

  // ---------- Đếm ngược ----------
  const countdown = document.getElementById('payCountdown');
  const waitingBox = document.getElementById('payWaiting');
  const doneBox = document.getElementById('payDone');
  const expiredBox = document.getElementById('payExpired');
  const statusBadge = document.getElementById('orderStatusBadge');
  const paymentBadge = document.getElementById('paymentStatusBadge');

  // Mốc hết hạn tính theo đồng hồ của máy khách kể từ lúc tải trang, nên không lệch dù giờ máy sai
  let deadline = Date.now() + Number(card.dataset.secondsLeft || 0) * 1000;
  let finished = false;

  function renderCountdown() {
    if (!countdown) return;        // khách đã báo chuyển khoản: không còn đồng hồ đếm ngược
    const left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
    const minutes = String(Math.floor(left / 60)).padStart(2, '0');
    const seconds = String(left % 60).padStart(2, '0');
    countdown.textContent = minutes + ':' + seconds;
  }

  function finish(state) {
    if (finished) return;
    finished = true;
    clearInterval(tickTimer);
    clearInterval(pollTimer);
    waitingBox.hidden = true;
    if (state === 'paid') {
      doneBox.hidden = false;
      card.classList.add('is-paid');
    } else {
      expiredBox.hidden = false;
      card.classList.add('is-expired');
    }
  }

  function applyStatus(data) {
    if (statusBadge) {
      statusBadge.textContent = data.status_label;
      statusBadge.className = 'order-badge status-' + data.status;
    }
    if (paymentBadge) {
      paymentBadge.textContent = data.payment_status_label;
      paymentBadge.className = 'pay-badge pay-' + data.payment_status;
    }
    if (data.paid) {
      finish('paid');
      return;
    }
    if (data.status === 'cancelled' || !data.payment || data.payment.status !== 'pending') {
      finish('expired');
      return;
    }
    deadline = Date.now() + data.payment.seconds_left * 1000;      // chỉnh lại theo đồng hồ của server
  }

  // ---------- Hỏi trạng thái ----------
  let polling = false;
  async function poll() {
    if (polling || finished) return;
    polling = true;
    try {
      const response = await fetch(page.dataset.statusUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (response.ok) {
        const data = await response.json();
        if (data.ok) applyStatus(data);
      }
    } catch (e) {
      // Mất mạng tạm thời: lần hỏi sau thử lại
    }
    polling = false;
  }

  const tickTimer = setInterval(renderCountdown, 1000);
  const pollTimer = setInterval(poll, 3000);
  renderCountdown();
  // Quay lại tab sau khi chuyển khoản ở app ngân hàng thì hỏi ngay, không chờ đủ 3 giây
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) poll();
  });
})();
