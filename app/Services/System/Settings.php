<?php
namespace App\Services\System;

use App\Core\Database;

/**
 * Cấu hình chung của cửa hàng (bảng settings), chủ tiệm sửa trong trang quản trị.
 *
 * Khoá hợp lệ đến từ hai nơi, đọc như nhau bằng get() / int() / bool():
 *  - DEFAULTS bên dưới: các khoá có sẵn, mỗi khoá có ô nhập riêng ở trang Cấu hình;
 *  - sổ đăng ký tham số vận hành config/settings/*.php (D-27: mọi con số chính sách là tham số, không viết cứng):
 *    mỗi mô-đun một file, trả về mảng
 *        'khoa_tham_so' => ['default' => 10, 'label' => 'Nhãn ô nhập', 'group' => 'Tên nhóm',
 *                           'type' => 'int' | 'text' | 'bool', 'min' => 1, 'max' => 50, 'help' => 'Giải thích', 'unit' => 'phút'],
 *    Với 'int', min / max là khoảng giá trị; với 'text' là số ký tự; 'unit' và 'help' là tuỳ chọn.
 *    Khối "Tham số vận hành" ở Quản trị > Cấu hình tự vẽ mọi tham số trong sổ đăng ký theo nhóm
 *    (AdminSettingsService::updateParams), nên thêm tham số chỉ cần thêm file / thêm dòng, không sửa giao diện.
 *
 * Giá trị luôn lưu dạng chuỗi trong bảng settings; chưa lưu lần nào thì dùng giá trị mặc định.
 */
class Settings
{
    /** Kiểu tham số của sổ đăng ký. */
    public const TYPES = ['int', 'text', 'bool'];

    /** Khoá tham số: chữ thường, số, gạch dưới; vừa cột settings.key VARCHAR(50). Nên bắt đầu bằng tên mô-đun. */
    private const KEY_PATTERN = '/^[a-z][a-z0-9_]{1,49}$/';

    public const DEFAULTS = [
        // Thông tin cửa hàng
        'store_name'    => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
        'store_phone'   => '0343130254',
        'store_email'   => 'tavntg@gmail.com',
        'store_address' => '68 Ngõ Trung Tiền, P. Khâm Thiên, Q. Đống Đa, Hà Nội, Việt Nam',
        // Liên hệ và mạng xã hội (trang Liên hệ, chân trang, trợ lý trả lời tự động); để trống thì không hiện
        'store_phone_2'        => '19001533',
        'store_map_embed_url'  => 'https://www.google.com/maps?q=68%20Ng%C3%B5%20Trung%20Ti%E1%BB%81n%20H%C3%A0%20N%E1%BB%99i&t=k&z=17&output=embed',
        'social_facebook'      => 'https://www.facebook.com/profile.php?id=61584098903755',
        'social_instagram'     => 'https://www.instagram.com/tiem_an_vat_ngon_nhat_the_gioi/',
        'social_tiktok'        => 'https://www.tiktok.com/@tiemanvatntg?lang=en',
        // Giờ nhận đơn online (HH:MM); giờ đóng nhỏ hơn giờ mở nghĩa là qua nửa đêm
        'open_time'     => '10:30',
        'close_time'    => '04:00',
        // Tài khoản nhận chuyển khoản, dùng để sinh mã VietQR (để trống: chưa bật thanh toán QR)
        'bank_bin'          => '',      // mã BIN ngân hàng theo NAPAS, ví dụ MB Bank: 970422
        'bank_name'         => '',
        'bank_account_no'   => '',
        'bank_account_name' => '',
        'payment_expire_minutes' => '15',   // thời gian chờ chuyển khoản của một đơn
        // Ảnh mã QR nhận tiền có sẵn của tiệm (ví dụ mã QR MoMo). Có ảnh này thì trang thanh toán hiện ảnh
        // khi khách chọn "Quét mã QR của tiệm (MoMo)"; nhân viên là người xác nhận tiền đã về.
        'payment_qr_image'   => '',
        'payment_qr_title'   => 'MÌ TRỘN',
        'payment_qr_caption' => 'Mì trộn ngon nhất thế giới',
        // Thông tin in trên hoá đơn
        'receipt_title'  => 'MI TRON NGON NHAT THE GIOI',
        'receipt_phones' => '0843.373.274 - 0705.518.416',
        'receipt_footer' => 'Hi vọng bạn sẽ có một trải nghiệm tuyệt vời cùng MTNNTG <3',
        // Tích điểm: mỗi loyalty_spend_per_point đồng của đơn hoàn tất được 1 điểm (0: tắt tích điểm)
        'loyalty_spend_per_point' => '10000',
    ];

    private static ?array $cache = null;

    /** @var array<string, array>|null sổ đăng ký tham số đã nạp từ config/settings/*.php */
    private static ?array $registry = null;

    public static function get(string $key): string
    {
        if (self::$cache === null) {
            self::$cache = Database::run('SELECT `key`, `value` FROM settings')->fetchAll(\PDO::FETCH_KEY_PAIR);
        }
        return (string) (self::$cache[$key] ?? self::defaultOf($key));
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    /** Tham số kiểu 'bool' (lưu "1" / "0"). */
    public static function bool(string $key): bool
    {
        $value = self::get($key);
        return $value !== '' && $value !== '0';
    }

    /** Giá trị mặc định (dạng chuỗi) của một khoá trong DEFAULTS hoặc trong sổ đăng ký; khoá lạ trả về chuỗi rỗng. */
    public static function defaultOf(string $key): string
    {
        if (array_key_exists($key, self::DEFAULTS)) {
            return (string) self::DEFAULTS[$key];
        }
        $definition = self::registry()[$key] ?? null;
        return $definition === null ? '' : $definition['default'];
    }

    /** Chỉ nhận các khoá đã khai báo trong DEFAULTS hoặc trong sổ đăng ký config/settings/*.php. */
    public static function set(string $key, string $value): void
    {
        if (!array_key_exists($key, self::DEFAULTS) && !isset(self::registry()[$key])) {
            throw new \InvalidArgumentException("Khoá cấu hình không hợp lệ: $key");
        }
        Database::run(
            'INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
            [$key, $value]
        );
        self::$cache = null;
    }

    /**
     * Sổ đăng ký tham số vận hành: gộp mọi file config/settings/*.php (theo thứ tự tên file).
     * Mỗi định nghĩa được chuẩn hoá: 'default' thành chuỗi (bool -> "1"/"0"), đủ các khoá label, group, type, min, max, help, unit.
     *
     * @return array<string, array{default: string, label: string, group: string, type: string, min: ?int, max: ?int, help: string, unit: string}>
     * @throws \LogicException khi file khai báo sai (lỗi của người viết mã, cần sửa file)
     */
    public static function registry(): array
    {
        if (self::$registry !== null) {
            return self::$registry;
        }
        $registry = [];
        foreach (glob(BASE_PATH . '/config/settings/*.php') ?: [] as $file) {
            $name        = 'config/settings/' . basename($file);
            $definitions = require $file;
            if (!is_array($definitions)) {
                throw new \LogicException("$name phải trả về một mảng khoá => định nghĩa.");
            }
            foreach ($definitions as $key => $definition) {
                if (!is_string($key) || !preg_match(self::KEY_PATTERN, $key)) {
                    throw new \LogicException("$name: khoá \"$key\" không hợp lệ (chữ thường, số, gạch dưới; tối đa 50 ký tự).");
                }
                if (array_key_exists($key, self::DEFAULTS) || isset($registry[$key])) {
                    throw new \LogicException("$name: khoá \"$key\" đã được khai báo ở nơi khác.");
                }
                $type = is_array($definition) ? ($definition['type'] ?? null) : null;
                if ($type === null || !array_key_exists('default', $definition) || !in_array($type, self::TYPES, true)) {
                    throw new \LogicException("$name: tham số \"$key\" cần có 'default' và 'type' là một trong: " . implode(', ', self::TYPES) . '.');
                }
                $default = $definition['default'];
                $registry[$key] = [
                    'default' => is_bool($default) ? ($default ? '1' : '0') : (string) $default,
                    'label'   => (string) ($definition['label'] ?? $key),
                    'group'   => (string) ($definition['group'] ?? 'Khác'),
                    'type'    => $type,
                    'min'     => isset($definition['min']) ? (int) $definition['min'] : null,
                    'max'     => isset($definition['max']) ? (int) $definition['max'] : null,
                    'help'    => (string) ($definition['help'] ?? ''),
                    'unit'    => (string) ($definition['unit'] ?? ''),
                ];
            }
        }
        return self::$registry = $registry;
    }
}
