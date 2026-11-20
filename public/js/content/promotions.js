// Trang Khuyến mãi: xem chi tiết ưu đãi (hộp thoại), phóng to ảnh, sao chép mã giảm giá.
// Nội dung lấy từ thuộc tính data-* do PHP in ra và chỉ được gán bằng textContent (không chèn HTML).
(function () {
    const modal = document.getElementById('detailModal');
    const lightbox = document.getElementById('lightbox');
    const modalImg = document.getElementById('modalImg');
    const lightboxImg = document.getElementById('lightboxImg');
    if (!modal) return;

    let lastFocus = null;

    function openModal(card) {
        document.getElementById('modalTitle').textContent = card.dataset.title || 'Chi Tiết Ưu Đãi';
        document.getElementById('modalDetailContent').textContent = card.dataset.detail || '';
        document.getElementById('modalTermsContent').textContent = card.dataset.terms || '';

        const img = card.querySelector('.cc-thumb img');
        const banner = modal.querySelector('.modal-banner');
        if (img) {
            modalImg.src = img.src;
            modalImg.alt = img.alt;
            lightboxImg.src = img.src;
            banner.hidden = false;
        } else {
            banner.hidden = true;
        }
        lastFocus = document.activeElement;
        modal.classList.add('show');
        document.body.classList.add('modal-open');
        modal.querySelector('[data-modal-close]').focus({ preventScroll: true });
    }

    function closeModal() {
        modal.classList.remove('show');
        document.body.classList.remove('modal-open');
        if (lastFocus) lastFocus.focus({ preventScroll: true });
    }

    function closeLightbox() {
        lightbox.classList.remove('show');
    }

    modal.addEventListener('click', (e) => {
        if (e.target === modal || e.target.closest('[data-modal-close]')) closeModal();
        if (e.target.closest('[data-lightbox-open]')) lightbox.classList.add('show');
    });
    lightbox.addEventListener('click', closeLightbox);
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (lightbox.classList.contains('show')) closeLightbox();
        else if (modal.classList.contains('show')) closeModal();
    });

    document.querySelectorAll('.common-card').forEach((card) => {
        card.addEventListener('click', (e) => {
            // Bấm vào nút/đường dẫn (class no-modal) thì không mở hộp thoại
            if (!e.target.closest('.no-modal')) openModal(card);
        });
        card.addEventListener('keydown', (e) => {
            if ((e.key === 'Enter' || e.key === ' ') && e.target === card) {
                e.preventDefault();
                openModal(card);
            }
        });
    });

    // Toast
    const toastBox = document.createElement('div');
    toastBox.id = 'toast-box';
    toastBox.setAttribute('aria-live', 'polite');
    document.body.appendChild(toastBox);

    function showToast(code) {
        const toast = document.createElement('div');
        toast.className = 'toast';
        const icon = document.createElement('i');
        icon.className = 'fas fa-check-circle icon';
        const msg = document.createElement('div');
        msg.className = 'toast-msg';
        msg.append('Đã lưu mã ');
        const strong = document.createElement('strong');
        strong.textContent = code;
        msg.append(strong, ' vào bộ nhớ tạm!');
        const close = document.createElement('div');
        close.className = 'toast-close';
        close.innerHTML = '<i class="fas fa-times"></i>';
        close.addEventListener('click', () => toast.remove());
        toast.append(icon, msg, close);
        toastBox.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 100);
        setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 500); }, 3000);
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }
        // Trình duyệt cũ hoặc trang không chạy HTTPS: chép bằng ô nhập tạm
        return new Promise((resolve, reject) => {
            const input = document.createElement('textarea');
            input.value = text;
            input.setAttribute('readonly', '');
            input.style.position = 'fixed';
            input.style.opacity = '0';
            document.body.appendChild(input);
            input.select();
            const ok = document.execCommand('copy');
            input.remove();
            ok ? resolve() : reject(new Error('copy'));
        });
    }

    document.querySelectorAll('[data-copy-code]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const code = btn.dataset.copyCode;
            copyText(code).then(() => showToast(code)).catch(() => window.prompt('Sao chép mã:', code));
        });
    });
})();
