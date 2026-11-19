// Hàm dùng chung cho mọi trang: gửi yêu cầu POST kèm CSRF token và nhận kết quả JSON.
window.App = {
  csrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) return meta.content;
    // Trang tĩnh cũ không có thẻ meta: lấy token trong form đăng xuất của header (do PHP sinh)
    const field = document.querySelector('#logoutForm input[name="_csrf"]');
    return field ? field.value : '';
  },

  /** Cập nhật số trên biểu tượng giỏ hàng ở header; n là "count" server trả về sau mỗi lần giỏ thay đổi. */
  setCartCount(n) {
    document.querySelectorAll('.cart-count').forEach(el => { el.textContent = n; });
  },

  /** data: object thường; giá trị là mảng sẽ được gửi dạng key[]. Trả về JSON của server. */
  async post(url, data = {}) {
    const body = new URLSearchParams();
    Object.entries(data).forEach(([key, value]) => {
      if (Array.isArray(value)) value.forEach(v => body.append(key + '[]', v));
      else body.append(key, value);
    });
    const response = await fetch(url, {
      method: 'POST',
      headers: { 'X-CSRF-Token': this.csrfToken(), 'Accept': 'application/json' },
      body,
    });
    const json = await response.json().catch(() => ({ ok: false, message: 'Có lỗi xảy ra, vui lòng thử lại.' }));
    return json;
  },
};
