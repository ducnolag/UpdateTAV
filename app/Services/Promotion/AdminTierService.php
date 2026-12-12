<?php
namespace App\Services\Promotion;


use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
use App\Services\System\Settings;
use App\Core\ValidationException;
use App\Models\MembershipTier;
use App\Repositories\Promotion\AdminTierRepository;

/**
 * Nghiệp vụ quản lý hạng thành viên. Luôn phải có đúng một hạng nền (mức chi tiêu 0)
 * vì khách mới đăng ký được xếp vào hạng thấp nhất.
 */
class AdminTierService
{
    private AdminTierRepository $repo;

    /** Số khách được đổi hạng ở lần thêm / sửa / xoá gần nhất (để báo cho chủ tiệm). */
    private int $lastReassigned = 0;

    public function __construct(?AdminTierRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminTierRepository();
    }

    /** @return MembershipTier[] */
    public function all(): array
    {
        return $this->repo->all();
    }

    public function find(int $id): ?MembershipTier
    {
        return $this->repo->find($id);
    }

    /** Số khách được đổi hạng ở lần thêm / sửa / xoá vừa rồi. */
    public function lastReassigned(): int
    {
        return $this->lastReassigned;
    }

    /** Số tài khoản khách hàng sẽ được xếp lại hạng khi lưu. */
    public function customerCount(): int
    {
        return $this->repo->countCustomers();
    }

    /** Đã có hạng nền (mức chi tiêu 0đ) chưa. */
    public function hasBase(): bool
    {
        return $this->repo->minSpentExists(0);
    }

    public function create(array $input): int
    {
        $data = $this->validate($input, null);
        // Thêm hạng xong phải xếp lại hạng cho khách; hai việc đi cùng nhau trong một giao dịch
        $id = $this->write(function () use ($data): int {
            $this->assertMinSpentFree($data['min_spent'], null);
            $id = $this->repo->insert($data['name'], $data['min_spent'], $data['discount_percent'], $data['max_discount']);
            $this->lastReassigned = $this->repo->reassignCustomers();
            return $id;
        }, $data['min_spent']);
        ActivityLog::record('tier.create', 'membership_tier', $id, $data['name'] . ' - từ ' . money($data['min_spent']));
        return $id;
    }

    public function update(int $id, array $input): void
    {
        $tier = $this->mustFind($id);
        $data = $this->validate($input, $tier);
        $this->write(function () use ($id, $data): void {
            $this->assertMinSpentFree($data['min_spent'], $id);
            $this->repo->update($id, $data['name'], $data['min_spent'], $data['discount_percent'], $data['max_discount']);
            $this->lastReassigned = $this->repo->reassignCustomers();
        }, $data['min_spent']);
        ActivityLog::record('tier.update', 'membership_tier', $id, $data['name'] . ' - từ ' . money($data['min_spent']));
    }

    public function delete(int $id): void
    {
        $tier = $this->mustFind($id);
        if ($tier->isBase()) {
            throw new ValidationException('Không thể xoá hạng nền "' . $tier->name . '" (mức chi tiêu 0đ) vì mọi khách mới đều thuộc hạng này.');
        }
        $this->repo->transaction(function () use ($id): void {
            $this->repo->delete($id);
            $this->lastReassigned = $this->repo->reassignCustomers();     // khách của hạng vừa xoá về hạng thấp hơn gần nhất
        });
        ActivityLog::record('tier.delete', 'membership_tier', $id, $tier->name);
    }

    // ------------------------------------------------------------------

    private function mustFind(int $id): MembershipTier
    {
        $tier = $this->repo->find($id);
        if ($tier === null) {
            throw new ValidationException('Hạng thành viên không tồn tại hoặc đã bị xoá.');
        }
        return $tier;
    }

    /** @return array{name: string, min_spent: int, discount_percent: int, max_discount: ?int} */
    private function validate(array $input, ?MembershipTier $current): array
    {
        $name     = AdminInput::text($input['name'] ?? null, 'tên hạng', 2, 50);
        // Mức chi tiêu lớn nhất là tham số vận hành (D-27), mặc định 2 tỷ
        $minSpent = AdminInput::money($input['min_spent'] ?? null, 'mức chi tiêu tối thiểu', 0, Settings::int('tier_min_spent_max'));

        if ($current !== null && $current->isBase() && $minSpent !== 0) {
            throw new ValidationException('Hạng nền phải giữ mức chi tiêu tối thiểu là 0đ.');
        }
        // Luôn có hạng nền mức 0đ (điều kiện đầu vào UC-6.3): chưa có thì hạng thêm mới phải là hạng nền
        if ($current === null && $minSpent !== 0 && !$this->repo->minSpentExists(0)) {
            throw new ValidationException(
                'Chưa có hạng nền (mức chi tiêu 0đ). Hạng thêm mới cần mức chi tiêu tối thiểu là 0đ để mọi khách, kể cả khách mới đăng ký, đều có hạng.'
            );
        }
        $this->assertMinSpentFree($minSpent, $current === null ? null : $current->id);

        return [
            'name'             => $name,
            'min_spent'        => $minSpent,
            'discount_percent' => AdminInput::int($input['discount_percent'] ?? null, 'phần trăm chiết khấu', 0, 100),
            'max_discount'     => AdminInput::nullableMoney($input['max_discount'] ?? null, 'mức chiết khấu tối đa', 1),
        ];
    }

    /** Mức chi tiêu của các hạng không được trùng nhau: hai hạng cùng mức thì không biết xếp khách vào hạng nào. */
    private function assertMinSpentFree(int $minSpent, ?int $exceptId): void
    {
        if ($this->repo->minSpentExists($minSpent, $exceptId)) {
            throw new ValidationException(self::duplicateMessage($minSpent));
        }
    }

    private static function duplicateMessage(int $minSpent): string
    {
        return $minSpent === 0
            ? 'Đã có hạng nền (mức chi tiêu 0đ). Hạng mới cần mức chi tiêu tối thiểu lớn hơn 0.'
            : 'Đã có hạng khác dùng mức chi tiêu tối thiểu ' . money($minSpent) . '.';
    }

    /**
     * Ghi hạng và xếp lại hạng khách trong một giao dịch. Khoá bảng hạng rồi mới kiểm tra trùng mức chi tiêu lần nữa,
     * nên hai người lưu cùng lúc không tạo được hai hạng cùng mức; chỉ mục duy nhất trên min_spent là lớp chặn cuối.
     */
    private function write(callable $work, int $minSpent)
    {
        try {
            return $this->repo->transaction(function () use ($work) {
                $this->repo->lockAll();
                return $work();
            });
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {      // trùng khoá duy nhất uq_membership_tiers_min_spent
                throw new ValidationException(self::duplicateMessage($minSpent));
            }
            throw $e;
        }
    }
}
