<?php
namespace App\Services\Shared;

/**
 * Bản WebP thu nhỏ của ảnh trong public/uploads, để trang gửi đúng cỡ ảnh cho từng màn hình (srcset).
 *
 * Mỗi ảnh gốc "ten.png" có thể có các bản "ten-320.webp", "ten-480.webp"... nằm ngay cạnh nó.
 * Bản thu nhỏ là file sinh ra (không đưa lên Git), tạo bằng bin/images.php hoặc tự tạo khi chủ tiệm tải ảnh lên
 * (ImageStorage). Ảnh gốc không bao giờ bị sửa; thiếu bản thu nhỏ thì trang dùng ảnh gốc.
 */
class ImageVariants
{
    public const QUALITY = 78;

    /** Bề rộng các bản thu nhỏ theo thư mục con đầu tiên trong uploads. */
    private const WIDTHS = [
        'banners'    => [480, 800, 1200, 1600],
        'products'   => [320, 480, 800],
        'categories' => [320, 480, 800],
        'posts'      => [480, 800, 1200],
        'news'       => [480, 800, 1200],
        'home'       => [320, 480, 800, 1200],
        'pages'      => [320, 480, 800],
        'promotions' => [480, 800, 1200],
        'theme'      => [320, 480, 800, 1200, 1600],   // ảnh Giao diện (ThemeRegistry): cỡ đủ cho ảnh nền rộng và ảnh chia sẻ 1200 px
    ];

    /** Tên file là bản thu nhỏ (không lấy làm ảnh gốc). */
    private const VARIANT_PATTERN = '/-\d{3,4}\.webp$/';

    private string $root;

    public function __construct(?string $root = null)
    {
        $this->root = $root ?? BASE_PATH . '/public/uploads';
    }

    /** @return int[] bề rộng cần sinh cho một ảnh trong thư mục con này */
    public function widthsFor(string $folder): array
    {
        return self::WIDTHS[$folder] ?? [];
    }

    public static function isVariant(string $path): bool
    {
        return (bool) preg_match(self::VARIANT_PATTERN, $path);
    }

    /**
     * Sinh các bản WebP còn thiếu hoặc cũ hơn ảnh gốc.
     * @return array{made: int, skipped: int} số bản vừa sinh và số bản đã có sẵn
     */
    public function generate(string $absPath): array
    {
        $result = ['made' => 0, 'skipped' => 0];
        if (self::isVariant($absPath) || !is_file($absPath) || !function_exists('imagewebp')) {
            return $result;
        }
        $relative = $this->relative($absPath);
        if ($relative === null) {
            return $result;
        }
        $folder = explode('/', $relative)[0];
        $info   = @getimagesize($absPath);
        if ($info === false || $info[0] < 1) {
            return $result;
        }
        $origWidth = (int) $info[0];
        $mtime     = (int) filemtime($absPath);

        // Không phóng to ảnh nhỏ: bề rộng vượt ảnh gốc được thay bằng một bản WebP đúng cỡ gốc
        // (ảnh gốc PNG/JPG thường nặng gấp nhiều lần bản WebP cùng cỡ)
        $widths = [];
        foreach ($this->widthsFor($folder) as $width) {
            $widths[] = min($width, $origWidth);
        }
        $widths = array_unique($widths);
        if ($widths && max($widths) === $origWidth && $origWidth < 240) {
            $widths = array_diff($widths, [$origWidth]);     // ảnh rất nhỏ: dùng luôn ảnh gốc
        }

        $todo = [];
        foreach ($widths as $width) {
            $target = $this->variantPath($absPath, $width);
            if (is_file($target) && filemtime($target) >= $mtime) {
                $result['skipped']++;
                continue;
            }
            $todo[$width] = $target;
        }
        if (!$todo) {
            return $result;
        }

        // Đọc theo nội dung thật: vài file đuôi .webp thực chất là PNG
        $source = @imagecreatefromstring((string) file_get_contents($absPath));
        if ($source === false) {
            error_log('Không đọc được ảnh để tạo bản WebP: ' . $relative);
            return $result;
        }
        imagepalettetotruecolor($source);
        foreach ($todo as $width => $target) {
            $height = (int) round(imagesy($source) * $width / imagesx($source));
            $scaled = imagecreatetruecolor($width, $height);
            imagealphablending($scaled, false);
            imagesavealpha($scaled, true);
            imagecopyresampled($scaled, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
            $tmp = $target . '.tmp';
            if (@imagewebp($scaled, $tmp, self::QUALITY) && @rename($tmp, $target)) {
                $result['made']++;
            } else {
                @unlink($tmp);
                error_log('Không ghi được ảnh WebP: ' . $target);
            }
            imagedestroy($scaled);
        }
        imagedestroy($source);
        return $result;
    }

    /** Xoá mọi bản thu nhỏ của một ảnh gốc (khi ảnh gốc bị xoá). */
    public function deleteFor(string $absPath): void
    {
        foreach (glob($this->stem($absPath) . '-*.webp') ?: [] as $file) {
            if (self::isVariant($file)) {
                @unlink($file);
            }
        }
    }

    /**
     * Các bản đang có của một ảnh theo URL "/uploads/...": [bề rộng => URL], kèm kích thước ảnh gốc.
     * Kết quả nhớ trong request để một trang nhiều ảnh không đọc đĩa lặp lại.
     *
     * @return array{width: int, height: int, variants: array<int, string>}|null null khi không phải ảnh trong uploads
     */
    public function describe(string $url): ?array
    {
        static $cache = [];
        if (array_key_exists($url, $cache)) {
            return $cache[$url];
        }
        $cache[$url] = null;
        if (strncmp($url, '/uploads/', 9) !== 0 || strpos($url, '..') !== false) {
            return null;
        }
        $abs = $this->root . substr(rawurldecode(parse_url($url, PHP_URL_PATH) ?: ''), 8);
        if (!is_file($abs)) {
            return null;
        }
        $info = @getimagesize($abs);
        if ($info === false) {
            return null;
        }
        $variants = [];
        $folder   = explode('/', (string) $this->relative($abs))[0];
        $widths   = [];
        foreach ($this->widthsFor($folder) as $width) {
            $widths[] = min($width, (int) $info[0]);
        }
        foreach (array_unique($widths) as $width) {
            if (is_file($this->variantPath($abs, $width))) {
                $variants[$width] = $this->stem($url) . '-' . $width . '.webp';
            }
        }
        ksort($variants);
        return $cache[$url] = ['width' => (int) $info[0], 'height' => (int) $info[1], 'variants' => $variants];
    }

    private function variantPath(string $absPath, int $width): string
    {
        return $this->stem($absPath) . '-' . $width . '.webp';
    }

    /** Đường dẫn bỏ đuôi file: ".../ten.png" -> ".../ten" */
    private function stem(string $path): string
    {
        return (string) preg_replace('/\.[A-Za-z0-9]+$/', '', $path);
    }

    private function relative(string $absPath): ?string
    {
        $root = str_replace('\\', '/', realpath($this->root) ?: $this->root);
        $path = str_replace('\\', '/', realpath($absPath) ?: $absPath);
        if (strncmp($path, $root . '/', strlen($root) + 1) !== 0) {
            return null;
        }
        return substr($path, strlen($root) + 1);
    }
}
