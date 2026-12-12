<?php
namespace App\Services\System;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Repositories\System\ApiKeyRepository;
use App\Services\Shared\AdminInput;

/**
 * Khoá API cho ứng dụng ngoài (UC-7.8) và việc kiểm tra khoá khi ứng dụng gọi /api/v1 (UC-7.9).
 *
 * Khoá là chuỗi ngẫu nhiên có tiền tố "tav_". Hệ thống chỉ lưu bản băm SHA-256 và 6 ký tự đầu để nhận diện;
 * khoá gốc được trả về đúng một lần ở create() để chủ tiệm chép, mất thì phải tạo khoá mới. Khoá hết hạn sau số ngày của tham số api_key_ttl_days
 * và không gia hạn được. Khoá gốc không bao giờ được ghi vào nhật ký (D-69).
 */
class ApiKeyService
{
    public const SCOPE_MENU   = 'menu';
    public const SCOPE_ORDERS = 'orders';

    /** Quyền của khoá (UC-7.8 bước 2). Khoá "Đọc đơn hàng" đọc được cả thực đơn. */
    public const SCOPES = [
        self::SCOPE_MENU   => 'Chỉ đọc thực đơn',
        self::SCOPE_ORDERS => 'Đọc đơn hàng',
    ];

    private const PREFIX = 'tav_';

    private ApiKeyRepository $repo;

    public function __construct(?ApiKeyRepository $repo = null)
    {
        $this->repo = $repo ?? new ApiKeyRepository();
    }

    public static function ttlDays(): int
    {
        return max(1, Settings::int('api_key_ttl_days'));
    }

    public static function expiringDays(): int
    {
        return max(1, Settings::int('api_key_expiring_days'));
    }

    /**
     * Danh sách khoá cho trang Khoá API, mới tạo trước.
     *
     * @return array<int, array{id: int, name: string, key_prefix: ?string, scope: string, scope_label: string, created_at: string, expires_at: string,
     *                          last_used_at: ?string, revoked_at: ?string, created_by_name: ?string, state: string}>
     *         state: 'active' | 'expiring' (còn dưới api_key_expiring_days ngày) | 'expired' | 'revoked'
     */
    public function all(): array
    {
        return array_map([$this, 'view'], $this->repo->all());
    }

    /**
     * Tạo khoá mới (UC-7.8 bước 2 - 3).
     *
     * @param array $input name (tên ứng dụng), scope (quyền)
     * @return array{id: int, name: string, key: string} key: khoá gốc, chỉ có ở đây
     */
    public function create(array $input): array
    {
        $name  = AdminInput::text($input['name'] ?? null, 'tên ứng dụng', 2, 100);
        $scope = AdminInput::choice($input['scope'] ?? null, array_keys(self::SCOPES), 'quyền của khoá');

        $key = self::PREFIX . bin2hex(random_bytes(24));
        $id  = $this->repo->insert($name, $scope, self::hash($key), substr($key, 0, 6), Auth::id(), self::ttlDays());

        ActivityLog::record('api_key.create', 'api_key', $id, $name . ' - ' . self::SCOPES[$scope] . ' - hạn ' . self::ttlDays() . ' ngày');
        return ['id' => $id, 'name' => $name, 'key' => $key];
    }

    /** Thu hồi khoá: hết tác dụng ngay (UC-7.8 bước 6). Trả về tên ứng dụng của khoá. */
    public function revoke(int $id): string
    {
        $row = $this->repo->find($id);
        if ($row === null) {
            throw new ValidationException('Khoá API không tồn tại.');
        }
        if ($row['revoked_at'] !== null) {
            throw new ValidationException('Khoá này đã được thu hồi trước đó.');
        }
        if ($this->repo->revoke($id, Auth::id())) {
            ActivityLog::record('api_key.revoke', 'api_key', $id, $row['name'] . ' - ' . (self::SCOPES[$row['scope']] ?? $row['scope']));
        }
        return $row['name'];
    }

    /**
     * Kiểm tra khoá ứng dụng gửi lên (UC-7.9 bước 2): tồn tại, chưa thu hồi, chưa hết hạn.
     *
     * @return array{ok: bool, error: ?string, key: ?array}
     *         error: 'invalid_key' | 'key_revoked' | 'key_expired'; key: id, name, scope khi ok
     */
    public function verify(string $plainKey): array
    {
        $fail = static function (string $error): array {
            return ['ok' => false, 'error' => $error, 'key' => null];
        };
        // Khoá sai dạng thì khỏi tra CSDL
        if (!preg_match('/^' . self::PREFIX . '[0-9a-f]{48}$/', $plainKey)) {
            return $fail('invalid_key');
        }
        $row = $this->repo->findByHash(self::hash($plainKey));
        if ($row === null) {
            return $fail('invalid_key');
        }
        if ($row['revoked_at'] !== null) {
            return $fail('key_revoked');
        }
        if ((int) $row['expired'] === 1) {
            return $fail('key_expired');
        }
        return ['ok' => true, 'error' => null, 'key' => ['id' => (int) $row['id'], 'name' => $row['name'], 'scope' => $row['scope']]];
    }

    /** Khoá có quyền $scope đủ dùng cho địa chỉ cần quyền $required không. Khoá "Đọc đơn hàng" đọc được cả thực đơn. */
    public static function allows(string $scope, string $required): bool
    {
        return $scope === $required || $scope === self::SCOPE_ORDERS;
    }

    /** Ghi lần dùng gần nhất của khoá; lỗi ghi không làm hỏng câu trả lời đã có. */
    public function touch(int $id): void
    {
        try {
            $this->repo->touch($id);
        } catch (\Throwable $e) {
            error_log('Không ghi được lần dùng gần nhất của khoá API: ' . $e);
        }
    }

    // ------------------------------------------------------------------

    private static function hash(string $plainKey): string
    {
        return hash('sha256', $plainKey);
    }

    private function view(array $row): array
    {
        if ($row['revoked_at'] !== null) {
            $state = 'revoked';
        } elseif ((int) $row['expired'] === 1) {
            $state = 'expired';
        } elseif ((int) $row['seconds_left'] < self::expiringDays() * 86400) {
            $state = 'expiring';
        } else {
            $state = 'active';
        }
        return [
            'id'              => (int) $row['id'],
            'name'            => $row['name'],
            'key_prefix'      => $row['key_prefix'],
            'scope'           => $row['scope'],
            'scope_label'     => self::SCOPES[$row['scope']] ?? $row['scope'],
            'created_at'      => $row['created_at'],
            'expires_at'      => $row['expires_at'],
            'last_used_at'    => $row['last_used_at'],
            'revoked_at'      => $row['revoked_at'],
            'created_by_name' => $row['created_by_name'],
            'state'           => $state,
        ];
    }
}
