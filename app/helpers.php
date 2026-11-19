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
