<?php
// Hàm tiện ích dùng chung trong controller và view.

function env(string $key, ?string $default = null): ?string
{
    return App\Core\Env::get($key, $default);
}

/** Escape đầu ra HTML - dùng cho MỌI dữ liệu in ra view để chống XSS. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(int $amount): string
{
    return number_format($amount, 0, ',', '.') . '₫';
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Chuyển tiêu đề tiếng Việt thành slug không dấu: "Mì cay hải sản" -> "mi-cay-hai-san". */
function slugify(string $text): string
{
    $map = [
        'a' => 'áàảãạăắằẳẵặâấầẩẫậ', 'e' => 'éèẻẽẹêếềểễệ', 'i' => 'íìỉĩị',
        'o' => 'óòỏõọôốồổỗộơớờởỡợ', 'u' => 'úùủũụưứừửữự', 'y' => 'ýỳỷỹỵ', 'd' => 'đ',
    ];
    $text = mb_strtolower($text);
    foreach ($map as $ascii => $chars) {
        $text = preg_replace('/[' . $chars . ']/u', $ascii, $text);
    }
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(App\Core\Csrf::token()) . '">';
}

/** Thông báo một lần: flash('error', '...') để đặt, flash('error') để lấy ra rồi xoá. */
function flash(string $key, $value = null)
{
    if ($value !== null) {
        $_SESSION['_flash'][$key] = $value;
        return null;
    }
    $v = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $v;
}

/** Giá trị người dùng vừa nhập ở lần gửi form bị lỗi, để điền lại vào form. */
function old(string $key, string $default = ''): string
{
    static $old = null;
    if ($old === null) {
        $old = flash('_old') ?? [];
    }
    return (string) ($old[$key] ?? $default);
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** Đường dẫn đầy đủ (kèm tên miền) - dùng trong email và khi chuyển hướng sang dịch vụ ngoài. */
function app_url(string $path = ''): string
{
    return rtrim(env('APP_URL', 'http://localhost:8000'), '/') . $path;
}

/**
 * Chạy một việc chậm (ví dụ gửi thư) SAU KHI đã trả phản hồi cho trình duyệt, để người dùng không phải chờ.
 * Phiên được đóng trước khi chạy để yêu cầu kế tiếp của cùng người dùng không bị khoá phiên chặn lại.
 */
function defer(callable $task): void
{
    register_shutdown_function(function () use ($task) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            ignore_user_abort(true);
            if (!headers_sent()) {
                header('Connection: close');
                header('Content-Length: ' . (int) ob_get_length());
            }
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            flush();
        }
        try {
            $task();
        } catch (\Throwable $e) {
            error_log($e);
        }
    });
}
