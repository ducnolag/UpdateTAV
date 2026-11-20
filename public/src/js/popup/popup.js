(function() {
    // 1. Cấu hình: ảnh, liên kết và tiêu đề do PHP in vào #sitePopupData (bảng banners, loại 'popup').
    //    Không có thẻ này (chưa có popup đang bật, hoặc đang ở trang thanh toán/tài khoản) thì không làm gì.
    const data = document.getElementById('sitePopupData');
    if (!data || !data.dataset.image) return;

    const imgUrl = data.dataset.image;
    const targetLink = data.dataset.link || '';
    const title = data.dataset.title || 'Khuyến mãi';
    const isExternal = data.dataset.external === '1';
    const displayDuration = 5000;
    const STORAGE_KEY = 'tav_popup_seen';
    // Mỗi ngày hiện tối đa một lần; đổi ảnh popup thì hiện lại
    const today = new Date();
    const seenValue = today.getFullYear() + '-' + (today.getMonth() + 1) + '-' + today.getDate() + '|' + (data.dataset.key || imgUrl);

    function alreadySeen() {
        try {
            if (localStorage.getItem(STORAGE_KEY) === seenValue) return true;
        } catch (e) { /* trình duyệt chặn lưu trữ: dùng sessionStorage bên dưới */ }
        try {
            return sessionStorage.getItem(STORAGE_KEY) === seenValue;
        } catch (e) {
            return false;
        }
    }

    function markSeen() {
        try { localStorage.setItem(STORAGE_KEY, seenValue); } catch (e) { /* bỏ qua */ }
        try { sessionStorage.setItem(STORAGE_KEY, seenValue); } catch (e) { /* bỏ qua */ }
    }

    // 2. Chèn CSS (Giữ nguyên)
    const css = `
        #js-popup-overlay {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 999999;
            cursor: pointer;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        #js-popup-overlay.active {
            opacity: 1;
        }
        .js-popup-container {
            position: relative;
            max-width: 90%;
            max-height: 90%;
            cursor: default;
        }
        .js-popup-container img {
            width: 100%;
            height: auto;
            border-radius: 8px;
            display: block;
        }
        .js-popup-close {
            position: absolute;
            top: -15px; right: -15px;
            width: 35px; height: 35px;
            color: #fff;
            background: none;
            border: 0;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 50px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .js-popup-close:hover {
            transform: scale(1.1);
            color: #e76b3eff;
        }
    `;

    // 3. Hàm hiển thị Popup (dựng bằng DOM, không ghép chuỗi HTML từ dữ liệu)
    function showImagePopup() {
        if (document.getElementById('js-popup-overlay')) return;

        const styleSheet = document.createElement('style');
        styleSheet.textContent = css;
        document.head.appendChild(styleSheet);

        const overlay = document.createElement('div');
        overlay.id = 'js-popup-overlay';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', title);

        const container = document.createElement('div');
        container.className = 'js-popup-container';

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'js-popup-close';
        closeBtn.setAttribute('aria-label', 'Đóng');
        closeBtn.textContent = '×';

        const img = document.createElement('img');
        img.src = imgUrl;
        img.alt = title;

        container.appendChild(closeBtn);
        if (targetLink) {
            const link = document.createElement('a');
            link.href = targetLink;
            if (isExternal) {
                link.target = '_blank';
                link.rel = 'noopener';
            }
            link.appendChild(img);
            container.appendChild(link);
        } else {
            container.appendChild(img);
        }
        overlay.appendChild(container);
        document.body.appendChild(overlay);
        markSeen();

        requestAnimationFrame(() => {
            overlay.classList.add('active');
        });

        let closed = false;
        const onKey = (e) => { if (e.key === 'Escape') closePopup(); };
        const closePopup = () => {
            if (closed) return;
            closed = true;
            document.removeEventListener('keydown', onKey);
            overlay.classList.remove('active');
            setTimeout(() => overlay.remove(), 300);
        };

        closeBtn.addEventListener('click', closePopup);
        overlay.addEventListener('click', (e) => { if (e.target === overlay) closePopup(); });
        document.addEventListener('keydown', onKey);
        closeBtn.focus({ preventScroll: true });

        if (displayDuration > 0) {
            setTimeout(closePopup, displayDuration);
        }
    }

    // 4. Kích hoạt: chỉ khi hôm nay trình duyệt này chưa thấy popup
    function checkAndRun() {
        if (!alreadySeen()) showImagePopup();
    }

    if (document.readyState === 'complete') {
        checkAndRun();
    } else {
        window.addEventListener('load', checkAndRun);
    }
})();
