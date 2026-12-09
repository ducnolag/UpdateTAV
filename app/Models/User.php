<?php
namespace App\Models;

class User
{
    // Vai trò của tài khoản (cột users.role). Mọi nơi so sánh / hiển thị vai trò dùng các hằng dưới đây.
    public const ROLE_CUSTOMER  = 'customer';
    public const ROLE_STAFF     = 'staff';
    public const ROLE_WAREHOUSE = 'warehouse';
    public const ROLE_SHIPPER   = 'shipper';
    public const ROLE_OWNER     = 'owner';

    /** 4 vai trò nội bộ (D-12), theo thứ tự hiện ở ô chọn "Vai trò" của form nhân viên (UC-7.1, UC-7.2). */
    public const INTERNAL_ROLE_LABELS = [
        self::ROLE_STAFF     => 'Nhân viên',
        self::ROLE_WAREHOUSE => 'Nhân viên kho',
        self::ROLE_SHIPPER   => 'Người giao hàng',
        self::ROLE_OWNER     => 'Chủ tiệm',
    ];
    public const ROLE_LABELS = [self::ROLE_CUSTOMER => 'Khách hàng'] + self::INTERNAL_ROLE_LABELS;

    /** Các vai trò nội bộ; dùng trong câu SQL lọc tài khoản nhân viên. */
    public const INTERNAL_ROLES = [self::ROLE_STAFF, self::ROLE_WAREHOUSE, self::ROLE_SHIPPER, self::ROLE_OWNER];
    /** Các vai trò vào được trang quản trị /admin (người giao hàng chỉ vào /giao-hang, D-05). */
    public const ADMIN_ROLES = [self::ROLE_STAFF, self::ROLE_WAREHOUSE, self::ROLE_OWNER];

    /** Trang mở đầu của từng vai trò sau khi đăng nhập (UC-1.2 bước 6). */
    private const HOME_PATHS = [
        self::ROLE_CUSTOMER  => '/',
        self::ROLE_STAFF     => '/admin',
        self::ROLE_WAREHOUSE => '/admin',
        self::ROLE_SHIPPER   => '/giao-hang',
        self::ROLE_OWNER     => '/admin',
    ];

    public int $id;
    public string $fullName;
    public string $email;
    public ?string $phone;
    public ?string $passwordHash;
    public ?string $avatarUrl;
    public string $role;
    public string $status;
    public int $points;
    public int $totalSpent;
    public bool $emailVerified;

    public static function fromRow(array $row): self
    {
        $u = new self();
        $u->id            = (int) $row['id'];
        $u->fullName      = $row['full_name'];
        $u->email         = $row['email'];
        $u->phone         = $row['phone'];
        $u->passwordHash  = $row['password_hash'];
        $u->avatarUrl     = $row['avatar_url'];
        $u->role          = $row['role'];
        $u->status        = $row['status'];
        $u->points        = (int) $row['points'];
        $u->totalSpent    = (int) $row['total_spent'];
        $u->emailVerified = $row['email_verified_at'] !== null;
        return $u;
    }

    public static function roleLabelOf(?string $role): string
    {
        return self::ROLE_LABELS[$role] ?? (string) $role;
    }

    /** Trang mở đầu của một vai trò; vai trò lạ thì về trang chủ. */
    public static function homePath(?string $role): string
    {
        return self::HOME_PATHS[$role] ?? '/';
    }

    /**
     * Trang đưa người dùng tới sau khi đăng nhập (UC-1.2 bước 6):
     *  - khách hàng: trang đang định vào ($intended), mặc định trang chủ;
     *  - nhân viên, nhân viên kho, chủ tiệm: trang quản trị; người giao hàng: /giao-hang.
     * Tài khoản nội bộ chỉ quay lại $intended khi trang đó nằm trong khu vực của vai trò mình
     * (ví dụ phiên hết hạn lúc đang mở một đơn trong /admin); còn lại về trang mở đầu của vai trò.
     *
     * @param string $intended đường dẫn nội bộ đã được kiểm tra (bắt đầu bằng "/"), rỗng nếu không có
     */
    public static function landingPath(?string $role, string $intended = ''): string
    {
        $area = $intended === '' ? '' : self::areaOf($intended);
        if (!isset(self::INTERNAL_ROLE_LABELS[$role])) {
            return $area === 'public' ? $intended : '/';
        }
        $allowed = ($area === 'admin' && in_array($role, self::ADMIN_ROLES, true))
            || ($area === 'shipper' && ($role === self::ROLE_SHIPPER || $role === self::ROLE_OWNER));
        return $allowed ? $intended : self::homePath($role);
    }

    /** Khu vực của một đường dẫn: 'admin' (/admin...), 'shipper' (/giao-hang...) hoặc 'public' (trang của khách). */
    private static function areaOf(string $path): string
    {
        $path = (string) parse_url($path, PHP_URL_PATH);
        foreach (['admin' => '/admin', 'shipper' => '/giao-hang'] as $area => $prefix) {
            if ($path === $prefix || strncmp($path, $prefix . '/', strlen($prefix) + 1) === 0) {
                return $area;
            }
        }
        return 'public';
    }

    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }

    /** Tài khoản nội bộ (nhân viên, nhân viên kho, người giao hàng, chủ tiệm). */
    public function isInternal(): bool
    {
        return in_array($this->role, self::INTERNAL_ROLES, true);
    }

    public function roleLabel(): string
    {
        return self::roleLabelOf($this->role);
    }

    public function hasPassword(): bool
    {
        return $this->passwordHash !== null;
    }
}
