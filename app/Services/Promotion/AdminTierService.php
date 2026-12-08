<?php
namespace App\Services\Promotion;


use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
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

    public function create(array $input): int
    {
        $data = $this->validate($input, null);
        // Thêm hạng xong phải xếp lại hạng cho khách; hai việc đi cùng nhau trong một giao dịch
        $id = $this->repo->transaction(function () use ($data): int {
            $id = $this->repo->insert($data['name'], $data['min_spent'], $data['discount_percent'], $data['max_discount']);
            $this->repo->reassignAllUsers();
            return $id;
        });
        ActivityLog::record('tier.create', 'membership_tier', $id, $data['name'] . ' - từ ' . money($data['min_spent']));
        return $id;
    }

    public function update(int $id, array $input): void
    {
        $tier = $this->mustFind($id);
        $data = $this->validate($input, $tier);
        $this->repo->transaction(function () use ($id, $data): void {
            $this->repo->update($id, $data['name'], $data['min_spent'], $data['discount_percent'], $data['max_discount']);
            $this->repo->reassignAllUsers();
        });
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
            $this->repo->reassignAllUsers();     // khách của hạng vừa xoá về hạng thấp hơn gần nhất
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
        $minSpent = AdminInput::money($input['min_spent'] ?? null, 'mức chi tiêu tối thiểu', 0, 2000000000);

        if ($current !== null && $current->isBase() && $minSpent !== 0) {
            throw new ValidationException('Hạng nền phải giữ mức chi tiêu tối thiểu là 0đ.');
        }
        if ($this->repo->minSpentExists($minSpent, $current === null ? null : $current->id)) {
            throw new ValidationException(
                $minSpent === 0
                    ? 'Đã có hạng nền (mức chi tiêu 0đ). Hạng mới cần mức chi tiêu tối thiểu lớn hơn 0.'
                    : 'Đã có hạng khác dùng mức chi tiêu tối thiểu ' . money($minSpent) . '.'
            );
        }

        return [
            'name'             => $name,
            'min_spent'        => $minSpent,
            'discount_percent' => AdminInput::int($input['discount_percent'] ?? null, 'phần trăm chiết khấu', 0, 100),
            'max_discount'     => AdminInput::nullableMoney($input['max_discount'] ?? null, 'mức chiết khấu tối đa', 1),
        ];
    }
}
