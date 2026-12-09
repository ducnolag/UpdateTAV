<?php
namespace App\Services\Promotion;


use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
use App\Services\System\Settings;
use App\Core\ValidationException;
use App\Models\Coupon;
use App\Repositories\Promotion\AdminCouponRepository;

/**
 * Nghiệp vụ quản lý mã giảm giá. Bảng coupons là "hợp đồng" với phần tính tiền khi đặt hàng:
 * ở đây chỉ bảo đảm dữ liệu ghi vào đúng nghĩa từng cột, việc áp mã do mô-đun đặt hàng lo.
 */
class AdminCouponService
{
    public const PER_PAGE = 20;

    private AdminCouponRepository $repo;

    public function __construct(?AdminCouponRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminCouponRepository();
    }

    /** @return array{coupons: Coupon[], total: int, page: int, totalPages: int, keyword: string} */
    public function list(string $keyword, int $page): array
    {
        $keyword    = mb_check_encoding($keyword, 'UTF-8') ? mb_substr(trim($keyword), 0, 50) : '';
        $total      = $this->repo->count($keyword);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        return [
            'coupons'    => $total === 0 ? [] : $this->repo->search($keyword, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'keyword'    => $keyword,
        ];
    }

    public function find(int $id): ?Coupon
    {
        return $this->repo->find($id);
    }

    public function create(array $input): int
    {
        $data = $this->validate($input, null);
        $id   = $this->repo->insert($data);
        ActivityLog::record('coupon.create', 'coupon', $id, $data['code']);
        return $id;
    }

    public function update(int $id, array $input): void
    {
        $coupon = $this->mustFind($id);
        $data   = $this->validate($input, $coupon);
        $this->repo->update($id, $data);
        ActivityLog::record('coupon.update', 'coupon', $id, $data['code']);
    }

    public function setActive(int $id, bool $isActive): Coupon
    {
        $coupon = $this->mustFind($id);
        if ($coupon->isActive !== $isActive) {
            $this->repo->setActive($id, $isActive);
            $coupon->isActive = $isActive;
            ActivityLog::record('coupon.toggle', 'coupon', $id, $coupon->code . ($isActive ? ' -> bật' : ' -> tắt'));
        }
        return $coupon;
    }

    /** Xoá mã chưa từng được dùng; mã đã có lượt dùng chỉ được tắt để lịch sử đơn hàng còn nguyên. */
    public function delete(int $id): void
    {
        $coupon = $this->mustFind($id);
        if ($coupon->usedCount > 0 || $this->repo->countReferences($id) > 0) {
            throw new ValidationException(
                'Mã "' . $coupon->code . '" đã có khách sử dụng hoặc đổi bằng điểm nên không thể xoá. Bạn chỉ có thể tắt mã.'
            );
        }
        $this->repo->delete($id);
        ActivityLog::record('coupon.delete', 'coupon', $id, $coupon->code);
    }

    /**
     * Độ dài ngắn nhất và dài nhất của mã, theo tham số vận hành (D-27), mặc định 3-30.
     * Cột coupons.code là VARCHAR(30) nên không bao giờ vượt 30.
     * @return array{0: int, 1: int}
     */
    public static function codeLengths(): array
    {
        $max = min(30, max(1, Settings::int('coupon_code_max_length')));
        $min = min($max, max(1, Settings::int('coupon_code_min_length')));
        return [$min, $max];
    }

    // ------------------------------------------------------------------

    private function mustFind(int $id): Coupon
    {
        $coupon = $this->repo->find($id);
        if ($coupon === null) {
            throw new ValidationException('Mã giảm giá không tồn tại hoặc đã bị xoá.');
        }
        return $coupon;
    }

    /** @return array dữ liệu theo đúng tên cột của bảng coupons */
    private function validate(array $input, ?Coupon $current): array
    {
        // Mã luôn lưu chữ hoa để khách gõ hoa hay thường đều khớp
        $code = strtoupper(trim(is_string($input['code'] ?? null) ? $input['code'] : ''));
        [$minLength, $maxLength] = self::codeLengths();
        if (!preg_match('/^[A-Z0-9]{' . $minLength . ',' . $maxLength . '}$/', $code)) {
            throw new ValidationException(
                'Mã giảm giá gồm ' . $minLength . '-' . $maxLength . ' ký tự, chỉ chữ cái A-Z và chữ số, không dấu, không khoảng trắng.'
            );
        }
        if ($this->repo->codeExists($code, $current === null ? null : $current->id)) {
            throw new ValidationException('Mã "' . $code . '" đã tồn tại.');
        }

        $type = AdminInput::choice($input['type'] ?? null, array_keys(Coupon::TYPES), 'loại mã');
        if ($type === 'percent') {
            $value       = AdminInput::int($input['value'] ?? null, 'phần trăm giảm', 1, 100);
            $maxDiscount = AdminInput::nullableMoney($input['max_discount'] ?? null, 'mức giảm tối đa', 1);
        } elseif ($type === 'fixed') {
            $value       = AdminInput::money($input['value'] ?? null, 'số tiền giảm', 1);
            $maxDiscount = null;      // giảm số tiền cố định thì không cần mức trần
        } else {
            $value       = AdminInput::money($input['value'] ?? null, 'mức phí giao hàng được miễn tối đa', 1);
            $maxDiscount = null;
        }

        $startsAt = AdminInput::dateTime($input['starts_at'] ?? null, 'thời điểm bắt đầu');
        $endsAt   = AdminInput::dateTime($input['ends_at'] ?? null, 'thời điểm kết thúc');
        if ($endsAt <= $startsAt) {
            throw new ValidationException('Thời điểm kết thúc phải sau thời điểm bắt đầu.');
        }

        return [
            'code'              => $code,
            'description'       => AdminInput::text($input['description'] ?? null, 'mô tả', 0, 255),
            'type'              => $type,
            'value'             => $value,
            'min_order'         => AdminInput::money($input['min_order'] ?? '0', 'giá trị đơn tối thiểu', 0),
            'max_discount'      => $maxDiscount,
            // Giới hạn lượt là tham số vận hành (D-27), mặc định 1.000.000 lượt mỗi mã và 1.000 lượt mỗi khách
            'usage_limit'       => AdminInput::nullableInt($input['usage_limit'] ?? null, 'tổng lượt dùng', 1, Settings::int('coupon_usage_limit_max')),
            'per_user_limit'    => AdminInput::int($input['per_user_limit'] ?? '1', 'số lượt mỗi khách', 1, Settings::int('coupon_per_user_limit_max')),
            'new_customer_only' => AdminInput::bool($input['new_customer_only'] ?? null),
            'points_cost'       => AdminInput::nullableInt($input['points_cost'] ?? null, 'số điểm để đổi mã', 1, 1000000),
            'starts_at'         => $startsAt,
            'ends_at'           => $endsAt,
            'is_active'         => AdminInput::bool($input['is_active'] ?? null),
        ];
    }
}
