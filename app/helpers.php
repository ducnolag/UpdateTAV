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

/**
 * Đường dẫn file tĩnh kèm ?v=<thời điểm sửa file>: file đổi thì URL đổi, nên máy chủ được phép
 * cho trình duyệt lưu đệm rất lâu (xem public/.htaccess) mà khách vẫn luôn nhận bản mới.
 */
function asset(string $path): string
{
    static $versions = [];
    if (!isset($versions[$path])) {
        $file = BASE_PATH . '/public' . $path;
        $versions[$path] = is_file($file) ? (string) filemtime($file) : '';
    }
    return $versions[$path] === '' ? $path : $path . '?v=' . $versions[$path];
}

/**
 * Thông tin của trang mà view muốn gửi lên layout (tiêu đề, mô tả, ảnh chia sẻ, css/js riêng...).
 * View chạy trước layout nên chỉ cần gọi page_meta([...]) ở đầu view; layout gọi page_meta() để đọc.
 * Khoá dạng danh sách (css, js, jsonld, preload) được cộng dồn, khoá khác thì ghi đè.
 */
function page_meta(?array $set = null): array
{
    static $meta = ['css' => [], 'js' => [], 'jsonld' => [], 'preload' => []];
    if ($set !== null) {
        foreach ($set as $key => $value) {
            if (isset($meta[$key]) && is_array($meta[$key])) {
                $meta[$key] = array_merge($meta[$key], (array) $value);
            } else {
                $meta[$key] = $value;
            }
        }
    }
    return $meta;
}

/** Thẻ <svg> lấy hình từ bộ icon chung /assets/icons.svg (một file, trình duyệt lưu đệm). */
function icon(string $name, string $class = ''): string
{
    return '<svg class="ico' . ($class === '' ? '' : ' ' . e($class)) . '" aria-hidden="true" focusable="false">'
        . '<use href="' . e(asset('/assets/icons.svg')) . '#' . e($name) . '"></use></svg>';
}

/**
 * Giờ nhận đơn của tiệm và trạng thái hiện tại, đọc từ cấu hình chủ tiệm đặt trong trang quản trị.
 * Cùng quy tắc với CheckoutService::isOpen(): giờ đóng nhỏ hơn giờ mở nghĩa là mở qua nửa đêm.
 *
 * @return array{open: string, close: string, overnight: bool, isOpen: bool, phone: string, email: string, address: string}
 */
function shop_info(): array
{
    static $info = null;
    if ($info !== null) {
        return $info;
    }
    $get = static function (string $key): string {
        try {
            return App\Services\System\Settings::get($key);
        } catch (\Throwable $e) {
            // CSDL lỗi thì header vẫn phải hiện được: dùng giá trị mặc định
            return (string) (App\Services\System\Settings::DEFAULTS[$key] ?? '');
        }
    };
    $open  = $get('open_time');
    $close = $get('close_time');
    $valid = '/^([01]\d|2[0-3]):[0-5]\d$/';
    $isOpen = true;
    if (preg_match($valid, $open) && preg_match($valid, $close) && $open !== $close) {
        $now    = date('H:i');
        $isOpen = $open < $close ? ($now >= $open && $now < $close) : ($now >= $open || $now < $close);
    }
    // "04:00" -> "4:00" cho dễ đọc
    $short = static function (string $time): string {
        return ltrim($time, '0') === '' || $time[0] !== '0' ? $time : substr($time, 1);
    };
    return $info = [
        'open'      => $short($open),
        'close'     => $short($close),
        'overnight' => $close < $open,
        'isOpen'    => $isOpen,
        'phone'     => $get('store_phone'),
        'email'     => $get('store_email'),
        'address'   => $get('store_address'),
        'name'      => $get('store_name'),
    ];
}

/**
 * Chữ của giao diện khách mà chủ tiệm sửa trong Quản trị > Giao diện (khoá khai báo ở App\Services\Promotion\ThemeRegistry).
 * Trả về chuỗi THÔ: view phải tự escape, ví dụ <?= e(theme('home.order_band.title')) ?>.
 * Chưa sửa thì trả về nội dung mặc định (đúng chữ website đang hiện).
 */
function theme(string $key): string
{
    return App\Services\Promotion\ThemeService::get($key);
}

/**
 * Đường dẫn ảnh của giao diện (logo, ảnh các khối...), '' khi trường không có ảnh.
 * $width > 0: trả về bản WebP thu nhỏ đúng bề rộng đó nếu có (ví dụ 1200 cho ảnh chia sẻ og:image, JSON-LD),
 * không có thì trả về ảnh gốc. Dùng với img() để có srcset: img(theme_img('home.shop_band.photo'), '', [...]).
 */
function theme_img(string $key, int $width = 0): string
{
    $url = App\Services\Promotion\ThemeService::get($key);
    if ($width > 0 && $url !== '') {
        $info = (new App\Services\Shared\ImageVariants())->describe($url);
        if ($info !== null && isset($info['variants'][$width])) {
            return $info['variants'][$width];
        }
    }
    return $url;
}

/** Đường dẫn tuyệt đối (kèm tên miền) cho thẻ chia sẻ, JSON-LD: "/uploads/a.jpg" -> app_url(...); "https://..." (Cloudinary) giữ nguyên. */
function absolute_url(string $url): string
{
    return $url === '' || strncmp($url, 'http', 4) === 0 ? $url : app_url($url);
}

/** Loại MIME của ảnh giao diện theo đuôi file, cho thuộc tính type của <link rel="icon">. */
function theme_img_type(string $key): string
{
    $path = (string) parse_url(theme_img($key), PHP_URL_PATH);
    $types = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'ico' => 'image/x-icon', 'webp' => 'image/webp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'];
    return $types[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'image/png';
}

/**
 * Thuộc tính width/height cho thẻ <img> của ảnh giao diện (giữ chỗ để trang không xô lệch khi ảnh tải xong).
 * Đang dùng ảnh mặc định: in đúng $width × $height view đang ghi sẵn (giao diện giữ nguyên).
 * Ảnh chủ tiệm tải lên: giữ chiều cao $height, bề rộng tính theo tỉ lệ thật của ảnh; không đọc được cỡ ảnh thì in ''.
 */
function theme_img_attrs(string $key, int $width, int $height): string
{
    if (App\Services\Promotion\ThemeService::isDefault($key)) {
        return 'width="' . $width . '" height="' . $height . '"';
    }
    $info = (new App\Services\Shared\ImageVariants())->describe(theme_img($key));
    if ($info === null || $info['height'] < 1) {
        return '';
    }
    return 'width="' . max(1, (int) round($height * $info['width'] / $info['height'])) . '" height="' . $height . '"';
}

/** Phần trăm giảm của một món đang có giá cũ (làm tròn), 0 nếu không giảm. */
function discount_percent(int $price, ?int $priceOld): int
{
    if ($priceOld === null || $priceOld <= $price || $priceOld <= 0) {
        return 0;
    }
    return (int) round(($priceOld - $price) / $priceOld * 100);
}

/**
 * Thẻ <img> có srcset các bản WebP thu nhỏ (bin/images.php, App\Services\Shared\ImageVariants), kèm width/height thật
 * để trang không bị xô lệch khi ảnh tải xong.
 *
 * $opt: sizes (mặc định '100vw'), class, priority (true: ảnh LCP - tải ngay, fetchpriority=high),
 *       lazy (mặc định true khi không priority), width/height (ghi đè), attrs (chuỗi thuộc tính thêm, đã escape).
 */
function img(?string $url, string $alt, array $opt = []): string
{
    // Chưa có ảnh: dùng "Ảnh thay thế khi chưa có ảnh" của Quản trị > Giao diện (mặc định /assets/logo.svg)
    $url = ($url === null || $url === '') ? theme_img('brand.placeholder') : $url;
    $info = (new App\Services\Shared\ImageVariants())->describe($url);
    $priority = !empty($opt['priority']);
    $lazy = $opt['lazy'] ?? !$priority;

    $src = $url;
    $srcset = '';
    if ($info !== null && $info['variants']) {
        $parts = [];
        foreach ($info['variants'] as $width => $variantUrl) {
            $parts[] = $variantUrl . ' ' . $width . 'w';
        }
        // Chưa có bản WebP đúng cỡ gốc thì ảnh gốc là bản lớn nhất trong srcset
        if (!isset($info['variants'][$info['width']])) {
            $parts[] = $url . ' ' . $info['width'] . 'w';
        }
        $srcset = implode(', ', $parts);
        // src dự phòng: bản 480 hoặc bản nhỏ nhất có sẵn
        $src = $info['variants'][480] ?? reset($info['variants']);
    }
    $width  = $opt['width'] ?? ($info['width'] ?? null);
    $height = $opt['height'] ?? ($info['height'] ?? null);

    $html = '<img src="' . e($src) . '"';
    if ($srcset !== '') {
        $html .= ' srcset="' . e($srcset) . '" sizes="' . e($opt['sizes'] ?? '100vw') . '"';
    }
    $html .= ' alt="' . e($alt) . '"';
    if ($width && $height) {
        $html .= ' width="' . (int) $width . '" height="' . (int) $height . '"';
    }
    if (!empty($opt['class'])) {
        $html .= ' class="' . e($opt['class']) . '"';
    }
    $html .= $lazy ? ' loading="lazy" decoding="async"' : ' decoding="async"';
    if ($priority) {
        $html .= ' fetchpriority="high"';
    }
    if (!empty($opt['attrs'])) {
        $html .= ' ' . $opt['attrs'];
    }
    return $html . '>';
}

/** Chuỗi srcset của một ảnh (dùng cho thẻ <link rel="preload" imagesrcset> của ảnh LCP); '' nếu không có bản thu nhỏ. */
function img_srcset(string $url): string
{
    $info = (new App\Services\Shared\ImageVariants())->describe($url);
    if ($info === null || !$info['variants']) {
        return '';
    }
    $parts = [];
    foreach ($info['variants'] as $width => $variantUrl) {
        $parts[] = $variantUrl . ' ' . $width . 'w';
    }
    if (!isset($info['variants'][$info['width']])) {
        $parts[] = $url . ' ' . $info['width'] . 'w';
    }
    return implode(', ', $parts);
}

/** Giá tiền dạng "37.350₫" trong thẻ <data> để máy đọc được giá trị số. */
function price_tag(int $amount, string $class = 'price'): string
{
    return '<data class="' . e($class) . '" value="' . $amount . '">' . e(money($amount)) . '</data>';
}

/**
 * Chữ ngắn cho cuống vé của mã giảm giá: "Giảm 10% (tối đa 30.000₫)" -> ['Giảm', '10%'],
 * "Miễn phí giao hàng đến 15.000₫" -> ['Free ship', '15K'].
 * @return array{0: string, 1: string}
 */
function coupon_stub(string $label): array
{
    $small = stripos($label, 'giao') !== false || stripos($label, 'ship') !== false ? 'Phí giao' : 'Giảm';
    if (preg_match('/(\d+)\s*%/u', $label, $m)) {
        return [$small, $m[1] . '%'];
    }
    if (preg_match('/([\d.]+)\s*(₫|đ)/u', $label, $m)) {
        $amount = (int) str_replace('.', '', $m[1]);
        return [$small, $amount >= 1000 && $amount % 1000 === 0 ? ($amount / 1000) . 'K' : number_format($amount, 0, ',', '.') . '₫'];
    }
    return [$small, ''];
}
