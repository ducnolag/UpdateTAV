/* === FLOATING SIDEBAR - PRO VERSION (FIXED UI) === */
// sự kiện load trang
window.addEventListener('load', () => {
    // Load FontAwesome
    if (!document.querySelector('link[href*="fontawesome"]')) {// kiểm tra nếu chưa có fontawesome thì thêm vào
        const fa = document.createElement('link');
        fa.rel = 'stylesheet';
        fa.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css';
        document.head.appendChild(fa);
    }
    
    createSafeNav();// tạo thanh điều hướng an toàn
    initSafeScroll();// khởi tạo sự kiện scroll
});
// Hàm tạo thanh điều hướng an toàn
function createSafeNav() {
    const style = document.createElement('style');// tạo thẻ style để chứa CSS
    style.innerHTML = `
        :root {
            --fsb-home: #2980b9; --fsb-cart: #e67e22; --fsb-map: #c0392b; 
            --fsb-mess: #0984e3; --fsb-top: #7f8c8d; --fsb-dice: #9b59b6;
            --fsb-toggle: linear-gradient(135deg, #ff6b35, #e03e28);
        }

        /* === CONTAINER CHUNG === */
        .fsb-widget {
            position: fixed; z-index: 99999; top: 50%;
            transform: translateY(-50%) translateX(60px); 
            opacity: 0; visibility: hidden; display: flex;
            transition: all 0.5s cubic-bezier(0.25, 1, 0.5, 1);
            pointer-events: none; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .fsb-widget.is-visible { opacity: 1; visibility: visible; transform: translateY(-50%) translateX(0); pointer-events: auto; }

        .fsb-item {
            display: flex; justify-content: center; align-items: center;
            text-decoration: none; cursor: pointer; border: none; background: transparent;
            position: relative; transition: all 0.2s ease; color: var(--icon-c);
            padding: 0; margin: 0; box-sizing: border-box;
        }
        
        .fsb-badge {
            position: absolute; top: 4px; right: 4px; background: #ff0000; color: white;
            font-size: 10px; font-weight: bold; width: 16px; height: 16px; 
            border-radius: 50%; display: flex; justify-content: center; align-items: center; 
            border: 2px solid white; line-height: 1; z-index: 2;
        }

        /* === DESKTOP STYLE === */
        @media (min-width: 941px) {
            .fsb-widget {
                right: 0; width: 46px; background: rgba(255, 255, 255, 0.95);
                backdrop-filter: blur(8px); border: 1px solid #eee; border-radius: 12px 0 0 12px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1); flex-direction: column; padding: 8px 0;
            }
            .fsb-toggle-btn { display: none; }
            .fsb-content { display: contents; }
            .fsb-item { width: 100%; height: 44px; font-size: 20px; margin-bottom: 5px; }
            .fsb-item:hover { background: #f8f9fa; }
            .fsb-item:hover::before {
                content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px;
                background: var(--icon-c); border-radius: 0 4px 4px 0;
            }
            .fsb-tooltip {
                position: absolute; right: 55px; background: #2d3436; color: white;
                padding: 5px 10px; border-radius: 6px; font-size: 12px; white-space: nowrap;
                opacity: 0; visibility: hidden; transform: translateX(10px); transition: 0.2s; pointer-events: none;
            }
            .fsb-item:hover .fsb-tooltip { opacity: 1; visibility: visible; transform: translateX(0); }
        }

        /* === MOBILE STYLE (Sửa lỗi đè chữ) === */
        @media (max-width: 941px) {
            .fsb-widget { right: -70px; flex-direction: row; align-items: flex-start; transition: right 0.3s ease; }
            .fsb-widget.is-open { right: 0; } 
            
            /* Tăng kích thước vùng chứa để icon không bị tràn */
            .fsb-content {
                background: white; width: 70px; padding: 15px 0; display: flex;
                flex-direction: column; align-items: center; border-radius: 0 0 0 16px; 
                min-height: 300px; box-shadow: -5px 0 15px rgba(0,0,0,0.1);
            }

            .fsb-toggle-btn {
                width: 45px; height: 50px; background: var(--fsb-toggle);
                color: white; border: none; border-radius: 12px 0 0 12px; font-size: 18px;
                cursor: pointer; display: flex; align-items: center; justify-content: center;
            }
            
            .fsb-item { width: 45px; height: 45px; background: #f1f2f6; border-radius: 10px; margin-bottom: 12px; font-size: 22px; }

            /* FIX: Ẩn tooltip trên mobile để tránh bị đè chữ như trong hình */
            .fsb-tooltip { display: none !important; }
        }

        /* === RANDOM PICKER MODAL STYLE (Giữ nguyên) === */
        .fsb-overlay {
            position: fixed; inset: 0; background: rgba(0,0,0,0.7); z-index: 100000;
            display: flex; justify-content: center; align-items: center;
            opacity: 0; visibility: hidden; transition: 0.3s; backdrop-filter: blur(5px);
        }
        .fsb-overlay.show { opacity: 1; visibility: visible; }
        .fsb-box {
            background: white; width: 90%; max-width: 350px; padding: 25px;
            border-radius: 24px; text-align: center; transform: translateY(20px); transition: 0.3s;
        }
        .fsb-overlay.show .fsb-box { transform: translateY(0); }
        
        .fsb-food-display { min-height: 220px; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .fsb-food-img { width: 180px; height: 180px; border-radius: 20px; object-fit: cover; margin-bottom: 15px; border: 5px solid #ff5722; transition: 0.1s; }
        .fsb-food-name { font-weight: bold; font-size: 1.3rem; color: #c8102e; margin-bottom: 5px; }
        .fsb-food-price { color: #ff5722; font-weight: bold; font-size: 1.1rem; }

        .fsb-btn-group { display: flex; gap: 10px; margin-top: 20px; }
        .fsb-btn { flex: 1; padding: 12px; border: none; border-radius: 12px; font-weight: bold; cursor: pointer; transition: 0.2s; }
        .fsb-btn-spin { background: #c8102e; color: white; }
        .fsb-btn-add { background: #ff5722; color: white; display: none; }
        .fsb-btn:disabled { opacity: 0.5; cursor: not-allowed; }

        .fsb-dice-shake { animation: fsb-shake 0.5s infinite; }
        @keyframes fsb-shake {
            0% { transform: rotate(0); }
            25% { transform: rotate(15deg); }
            50% { transform: rotate(-15deg); }
            100% { transform: rotate(0); }
        }
    `;
    document.head.appendChild(style);// thêm CSS vào thẻ head

    const html = `
        <div id="fsb-widget" class="fsb-widget">
            <button class="fsb-toggle-btn" onclick="toggleFSB()">
                <i class="fa-solid fa-angles-left"></i>
            </button>
            <div class="fsb-content">
                <button class="fsb-item" style="--icon-c: var(--fsb-home)" onclick="fsbGoHome()">
                    <i class="fa-solid fa-house"></i>
                    <span class="fsb-tooltip">Trang chủ</span>
                </button>
                <button class="fsb-item" style="--icon-c: var(--fsb-cart)" onclick="fsbShowCart()">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span id="fsb-badge" class="fsb-badge" style="display:none">0</span>
                    <span class="fsb-tooltip">Giỏ hàng</span>
                </button>
                
                <button class="fsb-item" style="--icon-c: var(--fsb-dice)" onclick="fsbOpenRandom()">
                    <i class="fa-solid fa-dice"></i>
                    <span class="fsb-tooltip">Hôm nay ăn gì?</span>
                </button>

                <a href="https://www.facebook.com/messages/t/888891197636534" target="_blank" class="fsb-item" style="--icon-c: var(--fsb-mess)">
                    <i class="fa-brands fa-facebook-messenger"></i>
                    <span class="fsb-tooltip">Chat Messenger</span>
                </a>
                <button class="fsb-item" style="--icon-c: var(--fsb-top); margin-top: auto" onclick="fsbScrollTop()">
                    <i class="fa-solid fa-arrow-up"></i>
                    <span class="fsb-tooltip">Lên đầu trang</span>
                </button>
            </div>
        </div>

        <div id="fsb-random-overlay" class="fsb-overlay" onclick="fsbCloseRandom(event)">
            <div class="fsb-box">
                <h3 style="margin-top:0; color:#ff5722"><i class="fa-solid fa-wand-magic-sparkles"></i> Món ngon định mệnh</h3>
                <div id="fsb-random-display" class="fsb-food-display">
                    <i class="fa-solid fa-dice-five fa-4x" style="color: #ddd"></i>
                    <p>Đang chờ bạn tung xúc xắc...</p>
                </div>
                <div class="fsb-btn-group">
                    <button id="fsb-spin-btn" class="fsb-btn fsb-btn-spin" onclick="fsbStartSpin()">Tung xúc xắc</button>
                    <button id="fsb-add-btn" class="fsb-btn fsb-btn-add">Thêm vào giỏ</button>
                </div>
            </div>
        </div>
    `;
    document.body.insertAdjacentHTML('beforeend', html);
}

/* === TOÀN BỘ PHẦN LOGIC RANDOM DƯỚI ĐÂY ĐƯỢC GIỮ NGUYÊN === */
// Hàm khởi tạo sự kiện scroll để hiển thị nút
function initSafeScroll() {
    // Số trên nút giỏ hàng đi theo số ở header. Trang tĩnh cũ nạp header sau (sự kiện htmlIncluded) nên phải chờ.
    if (!watchHeaderCartCount()) {
        document.addEventListener('htmlIncluded', watchHeaderCartCount, { once: true });
    }
    const widget = document.getElementById('fsb-widget');// Lấy phần tử widget
    const checkScroll = () => {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        if (scrollTop > 150) widget.classList.add('is-visible');// Hiển thị nút khi cuộn xuống hơn 150px
        else {
            widget.classList.remove('is-visible');// Ẩn nút khi ở trên cùng
            widget.classList.remove('is-open');// Đóng thanh khi ẩn
        }
    };
    window.addEventListener('scroll', checkScroll);// Gắn sự kiện scroll
    checkScroll();
}
// Hàm khởi tạo hộp thông báo toast
window.initToastBox = function() {
    if (!document.getElementById('toast-container')) {// kiểm tra nếu chưa có hộp thông báo thì tạo mới
        const toastContainer = document.createElement('div');
        toastContainer.id = 'toast-container';
        toastContainer.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 100000; display: flex; flex-direction: column; gap: 10px;';
        document.body.appendChild(toastContainer);
        
        if (!document.getElementById('toast-styles')) {// Thêm CSS cho hiệu ứng nếu chưa có
            const style = document.createElement('style');
            style.id = 'toast-styles';
            style.innerHTML = `
                @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
                @keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
            `;
            document.head.appendChild(style);
        }
    }
};

// Hàm hiển thị thông báo toast
window.showToastMessage = function(message, type = 'success') {
    initToastBox();
    let toastContainer = document.getElementById('toast-container');// Lấy hộp thông báo
    const toast = document.createElement('div');// Tạo thẻ thông báo mới
    const color = type === 'success' ? '#10b981' : '#ef4444';
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    
    toast.innerHTML = `<i class="fa-solid ${icon}" style="color: ${color}; font-size: 18px;"></i><div style="color: #333;"></div>`;
    toast.querySelector('div').textContent = message;// textContent: thông báo (có thể từ server) không bị hiểu thành HTML
    toast.style.cssText = `background: white; padding: 12px 20px; border-radius: 8px; border-left: 4px solid ${color}; box-shadow: 0 4px 12px rgba(0,0,0,0.15); display: flex; align-items: center; gap: 12px; animation: slideIn 0.3s ease; font-size: 14px; font-weight: 500;`;
    toastContainer.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
};
// Hàm chuyển đổi trạng thái thanh điều hướng
window.toggleFSB = () => {
    const w = document.getElementById('fsb-widget');// Lấy phần tử widget
    w.classList.toggle('is-open');
    document.querySelector('.fsb-toggle-btn i').className = w.classList.contains('is-open') ? 'fa-solid fa-angles-right' : 'fa-solid fa-angles-left';
}

window.fsbGoHome = () => window.location.href = '/index.htm';
window.fsbShowCart = () => window.location.href = '/gio-hang';
window.fsbScrollTop = () => window.scrollTo({ top: 0, behavior: 'smooth' });

// Hàm cập nhật số lượng món trong giỏ hàng
// Giỏ hàng nằm trên server: không truyền số lượng thì lấy con số PHP đã in ở header (.cart-count)
window.updateFSBBadge = (count) => {
    const badge = document.getElementById('fsb-badge');
    if (!badge) return;
    if (typeof count === 'undefined') {
        const headerCount = document.querySelector('.cart-count');
        count = headerCount ? parseInt(headerCount.textContent, 10) || 0 : 0;
    }
    badge.textContent = count;
    badge.style.display = count > 0 ? 'flex' : 'none';
}

// Theo dõi .cart-count ở header: trang nào đổi con số đó (App.setCartCount hoặc gán thẳng) thì nút nổi đổi theo
function watchHeaderCartCount() {
    const headerCount = document.querySelector('.cart-count');
    if (!headerCount) return false;
    new MutationObserver(() => updateFSBBadge()).observe(headerCount, { childList: true, characterData: true, subtree: true });
    updateFSBBadge();
    return true;
}
// Biến lưu kết quả món được chọn gần nhất
window.fsbOpenRandom = () => {
    document.getElementById('fsb-random-overlay').classList.add('show');
    if(!window.lastRandomResult) fsbStartSpin();
};
// Đóng hộp thoại 
window.fsbCloseRandom = (e) => {
    if(e.target === e.currentTarget) document.getElementById('fsb-random-overlay').classList.remove('show');
};
// Hàm bắt đầu tung xúc xắc chọn món
window.fsbStartSpin = async () => {
    const display = document.getElementById('fsb-random-display');
    const spinBtn = document.getElementById('fsb-spin-btn');
    const addBtn = document.getElementById('fsb-add-btn');
    
    spinBtn.disabled = true;// vô hiệu hóa nút trong quá trình tung
    spinBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang chọn...';// thay đổi nội dung nút
    addBtn.style.display = 'none';// ẩn nút thêm vào giỏ

    let allItems = [];
    try {
        const rawData = JSON.parse(localStorage.getItem('products_data')); // Lấy dữ liệu từ localStorage
        if(rawData) allItems = Object.values(rawData).flat();// lấy dữ liệu từ rawdata chuyển đổi thành object thành mảng phẳng
    } catch(e) { console.error("Lỗi dữ liệu", e); }

    if (allItems.length === 0) {
        display.innerHTML = "Không tìm thấy dữ liệu món ăn!";
        spinBtn.disabled = false;
        return;
    }
    // Hiệu ứng tung xúc xắc
    let counter = 0;// đếm số lần lặp
    const maxSteps = 12;// số lần lặp tối đa
    const shuffleInterval = setInterval(() => {
        const tempItem = allItems[Math.floor(Math.random() * allItems.length)];// Chọn ngẫu nhiên món ăn tạm thời
        // Hiển thị món ăn tạm thời
        display.innerHTML = `
            <img src="${tempItem.image}" class="fsb-food-img fsb-dice-shake" onerror="this.src='https://placehold.co/200x200?text=Food'">
            <div class="fsb-food-name">${tempItem.title}</div>
            <div class="fsb-food-price">${tempItem.price_current.toLocaleString()}đ</div>
        `;
        counter++;// tăng bộ đếm
        if (counter >= maxSteps) {
            clearInterval(shuffleInterval);// dừng hiệu ứng sau khi đạt số lần lặp
            const finalItem = allItems[Math.floor(Math.random() * allItems.length)];// Chọn món ăn cuối cùng
            window.lastRandomResult = finalItem;// Lưu kết quả vào biến toàn cục
            // Hiển thị món ăn được chọn
            display.innerHTML = `
                <img src="${finalItem.image}" class="fsb-food-img" style="border-color: #27ae60; transform: scale(1.05)">
                <div class="fsb-food-name">✨ ${finalItem.title} ✨</div>
                <div class="fsb-food-price">${finalItem.price_current.toLocaleString()}đ</div>
            `;
            
            spinBtn.disabled = false;
            spinBtn.innerText = "Xoay lại";
            addBtn.style.display = 'block';
            addBtn.disabled = false;
            addBtn.onclick = async () => {
                // Giỏ hàng nằm trên server: chỉ gửi id món và số lượng, server tự kiểm tra và tính giá
                addBtn.disabled = true;
                let res;
                try {
                    if (!window.App) await import('/js/app.js');// trang tĩnh cũ chưa nạp sẵn app.js
                    res = await App.post('/gio-hang/them', { product_id: finalItem.id, quantity: 1 });
                } catch (e) {
                    res = { ok: false, message: 'Không kết nối được máy chủ. Vui lòng thử lại.' };
                }
                addBtn.disabled = false;

                if (!res.ok) {
                    // Món có lựa chọn bắt buộc (độ cay, cấp độ...) không thêm thẳng từ đây được
                    const hint = finalItem.options && finalItem.options.length ? ' Hãy mở trang của món để chọn rồi thêm vào giỏ.' : '';
                    showToastMessage(res.message + hint, 'error');
                    return;
                }
                App.setCartCount(res.count);// nút giỏ hàng nổi tự đổi theo số ở header
                showToastMessage(res.message, 'success');
                document.getElementById('fsb-random-overlay').classList.remove('show');// Đóng hộp thoại
                if (window.location.pathname === '/gio-hang') window.location.reload();// đang ở trang giỏ hàng: tải lại để thấy món vừa thêm
            };
        }
    }, 100);
};