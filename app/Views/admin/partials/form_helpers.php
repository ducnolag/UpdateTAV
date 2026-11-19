<?php
/**
 * Hàm điền lại form, nạp bằng "require" ở đầu các view form quản trị.
 * Khi form vừa bị trả về vì lỗi ($submitted) thì lấy giá trị người dùng vừa nhập (old()),
 * còn không thì lấy giá trị đang lưu trong CSDL.
 *
 *   $val('name', $category->name ?? '')        giá trị cho ô nhập
 *   $chk('is_active', $category->isActive ?? true)   trạng thái ô đánh dấu
 */
$submitted = old('_submitted') === '1';

$val = function (string $key, $current = '') use ($submitted): string {
    return $submitted ? old($key) : (string) ($current ?? '');
};

// Ô đánh dấu không được tích thì trình duyệt không gửi gì, nên phải dựa vào $submitted để biết là "đã bỏ tích"
$chk = function (string $key, bool $current) use ($submitted): bool {
    return $submitted ? old($key) !== '' && old($key) !== '0' : $current;
};

// 'Y-m-d H:i:s' trong CSDL -> giá trị cho ô <input type="datetime-local">
$dt = function (?string $value): string {
    return $value === null || $value === '' ? '' : date('Y-m-d\TH:i', strtotime($value));
};
