<?php
namespace App\Services\Promotion;


use App\Services\System\Settings;
use App\Services\Shared\ImageStorage;
use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
use App\Core\ValidationException;
use App\Repositories\Promotion\ThemeRepository;

/**
 * Ảnh và chữ của giao diện khách do chủ tiệm sửa (Quản trị > Giao diện). Danh sách trường ở ThemeRegistry.
 *
 * Lưu trong bảng settings, khoá "theme.<khoá trường>". Trường chưa sửa (hoặc đã khôi phục mặc định) thì không có dòng,
 * và get() trả về giá trị mặc định của ThemeRegistry. Toàn bộ dòng theme.* được đọc MỘT lần mỗi request
 * (giống Settings::get), view gọi bao nhiêu lần cũng không truy vấn thêm.
 */
class ThemeService
{
    /** @var array<string, string>|null khoá trường (không kèm tiền tố) => giá trị đang lưu */
    private static ?array $cache = null;

    private ThemeRepository $repo;
    private ImageStorage $images;

    public function __construct(?ThemeRepository $repo = null, ?ImageStorage $images = null)
    {
        $this->repo   = $repo ?? new ThemeRepository();
        $this->images = $images ?? new ImageStorage();
    }

    // ------------------------------------------------------------------
    // Đọc (view dùng qua theme(), theme_img())
    // ------------------------------------------------------------------

    /**
     * Giá trị hiện tại của một trường: giá trị chủ tiệm đã lưu, hoặc mặc định.
     * Khoá không có trong ThemeRegistry: ghi log (lỗi gõ khoá trong view) và trả ''.
     * CSDL lỗi thì vẫn trả mặc định để trang khách hiện được.
     */
    public static function get(string $key): string
    {
        if (!ThemeRegistry::has($key)) {
            error_log("Khoá giao diện không có trong ThemeRegistry: $key");
            return '';
        }
        $stored = self::stored();
        return array_key_exists($key, $stored) ? $stored[$key] : ThemeRegistry::default($key);
    }

    /** true khi trường đang dùng giá trị mặc định (chưa sửa). */
    public static function isDefault(string $key): bool
    {
        return !array_key_exists($key, self::stored());
    }

    /** @return array<string, string> các giá trị đã lưu (khoá trường không kèm tiền tố) */
    private static function stored(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                $prefixLength = strlen(ThemeRegistry::PREFIX);
                foreach ((new ThemeRepository())->all(ThemeRegistry::PREFIX) as $fullKey => $value) {
                    self::$cache[substr((string) $fullKey, $prefixLength)] = (string) $value;
                }
            } catch (\Throwable $e) {
                error_log('Không đọc được cấu hình giao diện, dùng mặc định: ' . $e->getMessage());
            }
        }
        return self::$cache;
    }

    private static function forget(): void
    {
        self::$cache = null;
    }

    // ------------------------------------------------------------------
    // Trang quản trị
    // ------------------------------------------------------------------

    /**
     * Dữ liệu cho một thẻ của trang Giao diện.
     * @return array<string, array{field: array, value: string, isDefault: bool}>
     */
    public function fieldsOf(string $group): array
    {
        $info = ThemeRegistry::group($group);
        if ($info === null) {
            return [];
        }
        $rows = [];
        foreach (array_keys($info['fields']) as $key) {
            $rows[$key] = [
                'field'     => ThemeRegistry::field($key),
                'value'     => self::get($key),
                'isDefault' => self::isDefault($key),
            ];
        }
        return $rows;
    }

    /**
     * Lưu các ô chữ của một nhóm. Ô bằng đúng giá trị mặc định thì xoá dòng đã lưu (trường quay về "mặc định").
     *
     * @param array $input $_POST: khoá là khoá trường với dấu chấm đổi thành "__" (PHP đổi "." trong tên ô thành "_")
     * @return int số trường đã đổi
     * @throws ValidationException
     */
    public function saveTexts(string $group, array $input): int
    {
        $info = ThemeRegistry::group($group);
        if ($info === null) {
            throw new ValidationException('Nhóm giao diện không tồn tại.');
        }
        $new = [];
        foreach ($info['fields'] as $key => $definition) {
            if ($definition['type'] === 'image') {
                continue;
            }
            $new[$key] = $this->validateText($key, $input[self::inputName($key)] ?? null);
        }

        $changed = [];
        foreach ($new as $key => $value) {
            if ($value !== self::get($key)) {
                $changed[$key] = $value;
            }
        }
        if (!$changed) {
            return 0;
        }
        $this->repo->transaction(function () use ($changed): void {
            foreach ($changed as $key => $value) {
                if ($value === ThemeRegistry::default($key)) {
                    $this->repo->delete(ThemeRegistry::PREFIX . $key);
                } else {
                    $this->repo->save(ThemeRegistry::PREFIX . $key, $value);
                }
            }
        });
        self::forget();
        ActivityLog::record('theme.update', 'theme', null, $info['label'] . ' - đã đổi: ' . implode(', ', array_keys($changed)));
        return count($changed);
    }

    /**
     * Tải ảnh mới cho một trường ảnh; ảnh cũ do chủ tiệm tải trước đó bị xoá (ảnh mặc định thì giữ nguyên).
     * @throws ValidationException
     */
    public function saveImage(string $key, $file): void
    {
        $field = $this->imageField($key);
        if (!ImageStorage::hasUpload($file)) {
            throw new ValidationException('Vui lòng chọn ảnh cho "' . $field['label'] . '".');
        }
        $old    = self::get($key);
        $wasSet = !self::isDefault($key);
        $url    = $this->images->store($file, 'theme', ThemeRegistry::imageRules($key))['url'];

        try {
            $this->repo->save(ThemeRegistry::PREFIX . $key, $url);
        } catch (\Throwable $e) {
            $this->images->delete($url);     // không ghi được thì không để lại file mồ côi
            throw $e;
        }
        self::forget();
        if ($wasSet && $old !== '' && $old !== $url) {
            $this->images->delete($old);
        }
        ActivityLog::record('theme.image', 'theme', null, $field['label'] . ' (' . $key . '): ảnh mới ' . $url);
    }

    /**
     * Khôi phục một trường (chữ hoặc ảnh) về mặc định: xoá dòng đã lưu, xoá file ảnh đã tải lên.
     * @return bool false khi trường vốn đang là mặc định
     * @throws ValidationException
     */
    public function reset(string $key): bool
    {
        $field = ThemeRegistry::field($key);
        if ($field === null) {
            throw new ValidationException('Mục giao diện không tồn tại.');
        }
        if (self::isDefault($key)) {
            return false;
        }
        $old = self::get($key);
        $this->repo->delete(ThemeRegistry::PREFIX . $key);
        self::forget();
        if ($field['type'] === 'image' && $old !== '') {
            $this->images->delete($old);
        }
        ActivityLog::record('theme.reset', 'theme', null, $field['label'] . ' (' . $key . ')');
        return true;
    }

    /** Tên ô trong form của một khoá: PHP đổi dấu chấm trong tên ô thành "_", nên dùng "__" thay cho dấu chấm. */
    public static function inputName(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    // ------------------------------------------------------------------

    private function imageField(string $key): array
    {
        $field = ThemeRegistry::field($key);
        if ($field === null || $field['type'] !== 'image') {
            throw new ValidationException('Mục ảnh giao diện không tồn tại.');
        }
        return $field;
    }

    private function validateText(string $key, $raw): string
    {
        $field = ThemeRegistry::field($key);
        $label = '"' . $field['label'] . '"';
        $min   = $field['required'] ? 1 : 0;
        $max   = (int) $field['max'];

        // Đoạn văn (textarea) cũng lưu một dòng: xuống dòng được đổi thành dấu cách
        $value = AdminInput::text($raw, $label, $min, $max);
        if ($field['type'] === 'url' && $value !== '') {
            $value = $this->validateUrl($value, $field);
        }
        return $value;
    }

    /** Chỉ nhận https:// thuộc các tên miền khai báo ở 'hosts' của trường. */
    private function validateUrl(string $url, array $field): string
    {
        $host  = strtolower((string) parse_url($url, PHP_URL_HOST));
        $hosts = $field['hosts'] ?? [];
        $okHost = $hosts === [];
        foreach ($hosts as $domain) {
            if ($host === $domain || substr($host, -strlen('.' . $domain)) === '.' . $domain) {
                $okHost = true;
            }
        }
        if (strncmp($url, 'https://', 8) !== 0 || !filter_var($url, FILTER_VALIDATE_URL) || !$okHost
            || strpbrk($url, "\"'<> ") !== false) {
            throw new ValidationException(
                '"' . $field['label'] . '" phải bắt đầu bằng https://' . ($hosts ? ' và thuộc ' . implode(', ', $hosts) : '') . '.'
            );
        }
        return $url;
    }
}
