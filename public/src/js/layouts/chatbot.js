// chatbot.js - khung chat "Trợ lý Tiệm Ăn Vặt".
// Câu trả lời lấy từ GET /api/tro-ly?q=... (giờ mở cửa, giao hàng, thanh toán, ưu đãi, tìm món... đọc từ CSDL),
// nên luôn khớp với dữ liệu thật của tiệm. Mọi nội dung từ máy chủ được gán bằng textContent, không chèn HTML.

// 1. Gắn các hàm vào window để HTML gọi được (Xử lý lỗi scope của module)
window.toggleProBot = function() {
    const w = document.getElementById('pro-bot-window');
    if (w) {
        w.style.display = (w.style.display === 'flex') ? 'none' : 'flex';
    }
};

// Thêm một tin nhắn (phần tử DOM hoặc chữ thuần) vào khung chat
function pushNode(node, type) {
    const b = document.getElementById('pro-bot-body');
    if (!b) return null;
    const d = document.createElement('div');
    d.className = `msg-wrap msg-${type}`;
    if (typeof node === 'string') {
        d.textContent = node;
        d.style.whiteSpace = 'pre-line';
    } else {
        d.appendChild(node);
    }
    b.appendChild(d);
    b.scrollTop = b.scrollHeight;// tự động cuộn xuống cuối
    return d;
}

// Giữ tên hàm cũ cho mã khác có thể đang gọi; chỉ nhận chữ thuần
window.pushProMsg = function(text, type) {
    pushNode(String(text), type);
};

// Hàm xử lý gửi tin nhắn
window.proSend = function() {
    const i = document.getElementById('pro-bot-input');
    if(!i || !i.value.trim()) return;
    const v = i.value.trim().slice(0, 200);
    pushNode(v, 'right');//Hiển thị tin nhắn bên phải
    i.value = '';// Xóa nội dung ô nhập
    askBot(v);
};

// Hàm xử lý chọn nút
window.proSelect = function(t) {
    if (t === 'menu') {
        pushNode('Xem thực đơn', 'right');
        askBot('menu');
    } else if (t === 'promo' || t === 'ưu đãi') {
        pushNode('Ưu đãi hôm nay', 'right');
        askBot('khuyến mãi');
    } else if (t === 'call') {
        pushNode('Liên hệ hotline', 'right');
        askBot('liên hệ');
    }
};

function formatPrice(n) {
    return Number(n).toLocaleString('vi-VN') + 'đ';
}

function productCard(p) {
    const item = document.createElement('div');
    item.className = 'bot-prod-item';
    if (p.image) {
        const img = document.createElement('img');
        img.src = p.image;
        img.alt = '';
        img.loading = 'lazy';
        item.appendChild(img);
    }
    const info = document.createElement('div');
    info.className = 'bot-prod-info';
    const name = document.createElement('b');
    name.textContent = p.name;
    const price = document.createElement('span');
    price.textContent = formatPrice(p.price);
    const link = document.createElement('a');
    link.className = 'bot-prod-btn';
    link.href = p.url;
    link.textContent = 'Chi tiết ngay →';
    info.append(name, price, link);
    item.appendChild(info);
    return item;
}

function linkList(links) {
    const wrap = document.createElement('div');
    wrap.className = 'pro-bot-opts';
    links.forEach((l) => {
        const a = document.createElement('a');
        a.className = 'pro-btn-opt';
        a.href = l.url;
        a.textContent = l.label;
        if (/^https:\/\//.test(l.url)) {
            a.target = '_blank';
            a.rel = 'noopener';
        }
        wrap.appendChild(a);
    });
    return wrap;
}

// 2. Hỏi máy chủ và hiển thị câu trả lời
async function askBot(question) {
    const waiting = pushNode('Đang trả lời...', 'left');
    try {
        const res = await fetch('/api/tro-ly?q=' + encodeURIComponent(question), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        });
        const data = await res.json();
        if (waiting) waiting.remove();
        pushNode(data.answer || 'Xin lỗi, mình chưa trả lời được câu này.', 'left');
        (data.products || []).forEach((p) => pushNode(productCard(p), 'left'));
        if (data.links && data.links.length) pushNode(linkList(data.links), 'left');
    } catch (e) {
        if (waiting) waiting.remove();
        pushNode('Xin lỗi, kết nối đang gián đoạn. Bạn thử lại sau ít phút nhé.', 'left');
    }
}
