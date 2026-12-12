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
    private ?RecurringPromotionService $recurring;

    public function __construct(?AdminCouponRepository $repo = null, ?RecurringPromotionService $recurring = null)
    {
        $this->repo      = $repo ?? new AdminCouponRepository();
        $this->recurring = $recurring;
    }

    private function recurring(): RecurringPromotionService
    {
        return $this->recurring ??= new RecurringPromotionService();
    }

    /** Lịch lặp của các mã (xem RecurringPromotionService::present()), theo id mã. @param Coupon[] $coupons */
    public function schedules(array $coupons): array
    {
        return $this->recurring()->forTargets('coupon', array_map(static fn (Coupon $c): int => $c->id, $coupons));
    }

    public function schedule(int $id): ?array
    {
        return $this->recurring()->forTarget('coupon', $id);
    }

    /**
     * @return array{coupons: Coupon[], usedIds: array<int, true>, total: int, page: int, totalPages: int, keyword: string}
     *         usedIds: mã đã có người dùng hoặc đổi vào ví (chỉ tắt được, không xoá được)
     */
    public function list(string $keyword, int $page): array
    {
        $keyword    = mb_check_encoding($keyword, 'UTF-8') ? mb_substr(trim($keyword), 0, 50) : '';
        $total      = $this->repo->count($keyword);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        $coupons = $total === 0 ? [] : $this->repo->search($keyword, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $usedIds = $this->repo->referencedIds(array_map(static function (Coupon $c): int {
            return $c->id;
        }, $coupons));
        foreach ($coupons as $coupon) {
            if ($coupon->usedCount > 0) {
                $usedIds[$coupon->id] = true;
            }
        }

        return [
            'coupons'    => $coupons,
            'usedIds'    => $usedIds,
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

    /** Mã đã có người dùng hoặc đã nằm trong ví khách: không xoá được, không đổi được chữ mã. */
    public function isUsed(Coupon $coupon): bool
    {
        return $coupon->usedCount > 0 || $this->repo->countReferences($coupon->id) > 0;
    }

    /** Số bản mã đang nằm trong ví khách mà chưa dùng (hiện ở trang sửa mã). */
    public function unusedWalletCopies(int $id): int
    {
        return $this->repo->unusedWalletCopies($id);
    }

    public function create(array $input): int
    {
        $data   = $this->validate($input, null);
        $repeat = $this->repeatOf($input, $data);
        $id     = $this->repo->transaction(function () use ($data, $repeat): int {
            $id = $this->repo->insert($data);
            $this->recurring()->save('coupon', $id, $repeat, $data['starts_at'], $data['ends_at']);
            return $id;
        });
        ActivityLog::record('coupon.create', 'coupon', $id, $data['code'] . ($repeat ? ' (' . RecurringPromotionService::describe($repeat) . ')' : ''));
        return $id;
    }

    public function update(int $id, array $input): void
    {
        $coupon = $this->mustFind($id);
        $data   = $this->validate($input, $coupon);
        $repeat = $this->repeatOf($input, $data);
        $this->repo->transaction(function () use ($id, $data, $repeat): void {
            $this->repo->update($id, $data);
            $this->recurring()->save('coupon', $id, $repeat, $data['starts_at'], $data['ends_at']);
        });
        ActivityLog::record('coupon.update', 'coupon', $id, $data['code'] . ($repeat ? ' (' . RecurringPromotionService::describe($repeat) . ')' : ''));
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

    /**
     * Xoá mã chưa từng được dùng. Mã đã có người dùng (hoặc đã đổi vào ví) thì chỉ tắt để lịch sử đơn hàng và ví khách
     * còn nguyên (UC-6.2, HĐ-MAU A9: "chỉ ẩn, báo lý do").
     *
     * @return bool true: đã xoá; false: mã đã có người dùng nên chỉ tắt
     */
    public function delete(int $id): bool
    {
        $coupon = $this->mustFind($id);
        if ($this->isUsed($coupon)) {
            if ($coupon->isActive) {
                $this->repo->setActive($id, false);
            }
            $this->recurring()->delete('coupon', $id);      // yêu cầu xoá: dừng luôn lịch lặp, mã không tự bật lại đợt sau
            ActivityLog::record('coupon.toggle', 'coupon', $id, $coupon->code . ' -> tắt (yêu cầu xoá, mã đã có người dùng nên chỉ tắt)');
            return false;
        }
        $this->repo->transaction(function () use ($id): void {
            $this->repo->delete($id);
            $this->recurring()->delete('coupon', $id);
        });
        ActivityLog::record('coupon.delete', 'coupon', $id, $coupon->code);
        return true;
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

    /**
     * Lịch lặp trong form (null: không lặp). Mã đổi bằng điểm không lặp được: mã nằm trong ví khách theo từng lần đổi,
     * không có "đợt" để làm mới lượt.
     */
    private function repeatOf(array $input, array $data): ?array
    {
        $repeat = RecurringPromotionService::parse($input, $data['starts_at'], $data['ends_at']);
        if ($repeat !== null && $data['points_cost'] !== null) {
            throw new ValidationException('Mã đổi bằng điểm không đặt lịch lặp được. Hãy bỏ số điểm để đổi mã, hoặc chọn "Không lặp".');
        }
        return $repeat;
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
        // Đơn cũ và ví khách giữ đúng chữ mã: mã đã có người dùng thì không đổi chữ mã được
        if ($current !== null && $code !== $current->code && $this->isUsed($current)) {
            throw new ValidationException(
                'Mã "' . $current->code . '" đã có người dùng hoặc đã nằm trong ví khách nên không đổi được chữ mã. '
                . 'Muốn dùng chữ mã mới, hãy tạo mã mới và tắt mã này.'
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
