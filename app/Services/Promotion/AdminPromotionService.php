<?php
namespace App\Services\Promotion;


use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
use App\Core\ValidationException;
use App\Models\Promotion;
use App\Repositories\Promotion\AdminPromotionRepository;

/**
 * Nghiệp vụ quản lý chương trình khuyến mãi tự áp dụng (giảm theo danh mục/khung giờ, mua X giảm Y).
 * Bảng promotions là "hợp đồng" với phần tính tiền khi đặt hàng; ở đây chỉ bảo đảm dữ liệu đúng nghĩa từng cột.
 */
class AdminPromotionService
{
    private AdminPromotionRepository $repo;
    private ?RecurringPromotionService $recurring;

    public function __construct(?AdminPromotionRepository $repo = null, ?RecurringPromotionService $recurring = null)
    {
        $this->repo      = $repo ?? new AdminPromotionRepository();
        $this->recurring = $recurring;
    }

    private function recurring(): RecurringPromotionService
    {
        return $this->recurring ??= new RecurringPromotionService();
    }

    /** Lịch lặp của các chương trình (xem RecurringPromotionService::present()), theo id. @param Promotion[] $promotions */
    public function schedules(array $promotions): array
    {
        return $this->recurring()->forTargets('promotion', array_map(static fn (Promotion $p): int => $p->id, $promotions));
    }

    public function schedule(int $id): ?array
    {
        return $this->recurring()->forTarget('promotion', $id);
    }

    /** @return Promotion[] */
    public function all(): array
    {
        return $this->repo->all();
    }

    public function find(int $id): ?Promotion
    {
        return $this->repo->find($id);
    }

    public function create(array $input): int
    {
        $data   = $this->validate($input);
        $repeat = RecurringPromotionService::parse($input, $data['starts_at'], $data['ends_at']);
        $id     = $this->repo->transaction(function () use ($data, $repeat): int {
            $id = $this->repo->insert($data);
            $this->recurring()->save('promotion', $id, $repeat, $data['starts_at'], $data['ends_at']);
            return $id;
        });
        ActivityLog::record('promotion.create', 'promotion', $id, $data['name'] . ($repeat ? ' (' . RecurringPromotionService::describe($repeat) . ')' : ''));
        return $id;
    }

    public function update(int $id, array $input): void
    {
        $this->mustFind($id);
        $data   = $this->validate($input);
        $repeat = RecurringPromotionService::parse($input, $data['starts_at'], $data['ends_at']);
        $this->repo->transaction(function () use ($id, $data, $repeat): void {
            $this->repo->update($id, $data);
            $this->recurring()->save('promotion', $id, $repeat, $data['starts_at'], $data['ends_at']);
        });
        ActivityLog::record('promotion.update', 'promotion', $id, $data['name'] . ($repeat ? ' (' . RecurringPromotionService::describe($repeat) . ')' : ''));
    }

    public function setActive(int $id, bool $isActive): Promotion
    {
        $promotion = $this->mustFind($id);
        if ($promotion->isActive !== $isActive) {
            $this->repo->setActive($id, $isActive);
            $promotion->isActive = $isActive;
            ActivityLog::record('promotion.toggle', 'promotion', $id, $promotion->name . ($isActive ? ' -> bật' : ' -> tắt'));
        }
        return $promotion;
    }

    /** Đơn hàng chỉ lưu số tiền đã giảm, không trỏ tới chương trình, nên xoá không ảnh hưởng đơn cũ. */
    public function delete(int $id): void
    {
        $promotion = $this->mustFind($id);
        $this->repo->transaction(function () use ($id): void {
            $this->repo->delete($id);
            $this->recurring()->delete('promotion', $id);
        });
        ActivityLog::record('promotion.delete', 'promotion', $id, $promotion->name);
    }

    // ------------------------------------------------------------------

    private function mustFind(int $id): Promotion
    {
        $promotion = $this->repo->find($id);
        if ($promotion === null) {
            throw new ValidationException('Chương trình khuyến mãi không tồn tại hoặc đã bị xoá.');
        }
        return $promotion;
    }

    /** @return array dữ liệu theo đúng tên cột của bảng promotions */
    private function validate(array $input): array
    {
        $name = AdminInput::text($input['name'] ?? null, 'tên chương trình', 2, 150);
        $type = AdminInput::choice($input['type'] ?? null, array_keys(Promotion::TYPES), 'loại chương trình');

        $targetId = AdminInput::int($input['target_category_id'] ?? null, 'danh mục được giảm', 1, PHP_INT_MAX);
        if (!$this->repo->categoryExists($targetId)) {
            throw new ValidationException('Danh mục được giảm không tồn tại.');
        }

        // Danh mục phải mua kèm chỉ có nghĩa với "mua X giảm Y"; loại còn lại luôn lưu NULL
        $triggerId = null;
        if ($type === 'buy_x_discount_y') {
            $triggerId = AdminInput::nullableInt($input['trigger_category_id'] ?? null, 'danh mục phải mua kèm', 1, PHP_INT_MAX);
            if ($triggerId === null) {
                throw new ValidationException('Chương trình "mua X giảm Y" cần chọn danh mục phải mua kèm (X).');
            }
            if (!$this->repo->categoryExists($triggerId)) {
                throw new ValidationException('Danh mục phải mua kèm không tồn tại.');
            }
        }

        // Khung giờ trong ngày: bỏ trống cả hai (cả ngày) hoặc nhập đủ cả hai; giờ kết thúc nhỏ hơn giờ bắt đầu = qua nửa đêm
        $dailyStart = AdminInput::nullableTime($input['daily_start'] ?? null, 'giờ bắt đầu trong ngày');
        $dailyEnd   = AdminInput::nullableTime($input['daily_end'] ?? null, 'giờ kết thúc trong ngày');
        if (($dailyStart === null) !== ($dailyEnd === null)) {
            throw new ValidationException('Khung giờ trong ngày phải nhập đủ giờ bắt đầu và giờ kết thúc, hoặc để trống cả hai.');
        }
        if ($dailyStart !== null && $dailyStart === $dailyEnd) {
            throw new ValidationException('Giờ bắt đầu và giờ kết thúc trong ngày không được trùng nhau.');
        }

        $startsAt = AdminInput::dateTime($input['starts_at'] ?? null, 'ngày bắt đầu');
        $endsAt   = AdminInput::dateTime($input['ends_at'] ?? null, 'ngày kết thúc');
        if ($endsAt <= $startsAt) {
            throw new ValidationException('Ngày kết thúc phải sau ngày bắt đầu.');
        }

        return [
            'name'                => $name,
            'type'                => $type,
            'discount_percent'    => AdminInput::int($input['discount_percent'] ?? null, 'phần trăm giảm', 1, 100),
            'target_category_id'  => $targetId,
            'trigger_category_id' => $triggerId,
            'daily_start'         => $dailyStart === null ? null : $dailyStart . ':00',
            'daily_end'           => $dailyEnd === null ? null : $dailyEnd . ':00',
            'starts_at'           => $startsAt,
            'ends_at'             => $endsAt,
            'is_active'           => AdminInput::bool($input['is_active'] ?? null),
        ];
    }
}
