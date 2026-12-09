<?php
namespace App\Services\Account;


use App\Services\Shared\AdminInput;
use App\Services\System\Settings;
use App\Core\ValidationException;
use App\Models\Address;
use App\Models\DeliveryZone;
use App\Repositories\Account\AddressRepository;
use App\Repositories\Promotion\PricingRepository;

/**
 * Sổ địa chỉ nhận hàng của khách: thêm, sửa, xoá, đặt mặc định. Mỗi khách tối đa maxAddresses() địa chỉ;
 * khu vực phải là khu vực tiệm đang giao. Địa chỉ mặc định được chọn sẵn ở trang thanh toán.
 * Mọi thao tác ghi khoá dòng người dùng trước để hai lần bấm cùng lúc không vượt giới hạn hay để mất địa chỉ mặc định.
 */
class AddressService
{
    /** Số địa chỉ tối đa của một khách: tham số "address_max_per_user" (config/settings/nen.php), mặc định 10. */
    public static function maxAddresses(): int
    {
        return max(1, Settings::int('address_max_per_user'));
    }

    private AddressRepository $repo;
    private PricingRepository $pricing;

    public function __construct(?AddressRepository $repo = null, ?PricingRepository $pricing = null)
    {
        $this->repo    = $repo ?? new AddressRepository();
        $this->pricing = $pricing ?? new PricingRepository();
    }

    /** @return Address[] mặc định đứng đầu */
    public function listOf(int $userId): array
    {
        return $this->repo->ofUser($userId);
    }

    public function find(int $id, int $userId): ?Address
    {
        return $id > 0 ? $this->repo->findOfUser($id, $userId) : null;
    }

    /** @return DeliveryZone[] */
    public function zones(): array
    {
        return $this->pricing->activeZones();
    }

    /** @throws ValidationException */
    public function create(int $userId, array $input): int
    {
        $data = $this->validate($input);
        return $this->repo->transaction(function () use ($userId, $data, $input): int {
            $this->repo->lockUser($userId);
            $count = $this->repo->countOfUser($userId);
            if ($count >= self::maxAddresses()) {
                throw new ValidationException('Sổ địa chỉ chỉ lưu tối đa ' . self::maxAddresses() . ' địa chỉ. Hãy xoá bớt địa chỉ cũ.');
            }
            $makeDefault = $count === 0 || !empty($input['is_default']);
            $id = $this->repo->create($userId, $data['receiver_name'], $data['phone'], $data['address_line'], $data['zone_id'], false);
            if ($makeDefault) {
                $this->repo->setDefault($id, $userId);
            }
            return $id;
        });
    }

    /** @throws ValidationException */
    public function update(int $id, int $userId, array $input): void
    {
        $data = $this->validate($input);
        $this->repo->transaction(function () use ($id, $userId, $data, $input): void {
            $this->repo->lockUser($userId);
            if ($this->find($id, $userId) === null) {
                throw new ValidationException('Không tìm thấy địa chỉ trong sổ địa chỉ của bạn.');
            }
            $this->repo->update($id, $userId, $data['receiver_name'], $data['phone'], $data['address_line'], $data['zone_id']);
            if (!empty($input['is_default'])) {
                $this->repo->setDefault($id, $userId);
            }
        });
    }

    /** Xoá địa chỉ; xoá địa chỉ mặc định thì địa chỉ mới nhất còn lại thành mặc định. */
    public function delete(int $id, int $userId): void
    {
        $this->repo->transaction(function () use ($id, $userId): void {
            $this->repo->lockUser($userId);
            $address = $this->find($id, $userId);
            if ($address === null) {
                throw new ValidationException('Không tìm thấy địa chỉ trong sổ địa chỉ của bạn.');
            }
            $this->repo->delete($id, $userId);
            if ($address->isDefault) {
                $next = $this->repo->latestIdOfUser($userId);
                if ($next !== null) {
                    $this->repo->setDefault($next, $userId);
                }
            }
        });
    }

    public function setDefault(int $id, int $userId): void
    {
        $this->repo->transaction(function () use ($id, $userId): void {
            $this->repo->lockUser($userId);
            if ($this->find($id, $userId) === null) {
                throw new ValidationException('Không tìm thấy địa chỉ trong sổ địa chỉ của bạn.');
            }
            $this->repo->setDefault($id, $userId);
        });
    }

    /** @return array{receiver_name: string, phone: string, address_line: string, zone_id: int} */
    private function validate(array $input): array
    {
        $name = AdminInput::text($input['receiver_name'] ?? null, 'tên người nhận', 2, 100);
        $phone = is_string($input['phone'] ?? null) ? trim($input['phone']) : '';
        if (!preg_match('/^0\d{9}$/', $phone)) {
            throw new ValidationException('Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.');
        }
        $line = AdminInput::text($input['address_line'] ?? null, 'địa chỉ (số nhà, ngõ, tên đường...)', 5, 255);
        $zone = is_string($input['zone_id'] ?? null) && ctype_digit($input['zone_id']) ? (int) $input['zone_id'] : 0;
        if ($zone < 1 || $this->pricing->findActiveZone($zone) === null) {
            throw new ValidationException('Vui lòng chọn khu vực giao hàng. Tiệm chỉ giao trong các khu vực có trong danh sách.');
        }
        return ['receiver_name' => $name, 'phone' => $phone, 'address_line' => $line, 'zone_id' => $zone];
    }
}
