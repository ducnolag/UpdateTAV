<?php
namespace App\Services\System;


use App\Services\Shared\AdminInput;
use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\StaffMember;
use App\Repositories\System\AdminUserRepository;
use App\Repositories\Account\UserRepository;

/**
 * Nghiệp vụ quản lý tài khoản nhân viên và chủ tiệm.
 * Hai luật tự bảo vệ: chủ tiệm không tự khoá/hạ quyền/xoá chính mình,
 * và hệ thống luôn còn ít nhất một chủ tiệm đang hoạt động.
 */
class AdminStaffService
{
    private const GENERATED_PASSWORD_LENGTH = 14;

    private AdminUserRepository $repo;

    public function __construct(?AdminUserRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminUserRepository();
    }

    /** @return StaffMember[] */
    public function all(): array
    {
        return $this->repo->allStaff();
    }

    public function find(int $id): ?StaffMember
    {
        return $this->repo->findStaff($id);
    }

    /**
     * Tạo tài khoản nhân viên/chủ tiệm. Email coi như đã xác thực vì chính chủ tiệm tạo và bảo lãnh.
     *
     * @param array $input full_name, email, phone, role, position, hourly_wage, hired_at, password
     */
    public function create(array $input): int
    {
        $data = $this->validateProfile($input);
        if ($this->repo->emailExists($data['email'])) {
            throw new ValidationException('Email này đã có tài khoản. Hãy dùng email khác.');
        }
        $password = AdminInput::password($input['password'] ?? null);

        // Tài khoản và hồ sơ nhân viên phải cùng được tạo
        $id = $this->repo->transaction(function () use ($data, $password): int {
            $id = $this->repo->insertStaff(
                $data['full_name'], $data['email'], $data['phone'], password_hash($password, PASSWORD_DEFAULT), $data['role']
            );
            $this->repo->saveProfile($id, $data['position'], $data['hourly_wage'], $data['hired_at']);
            return $id;
        });

        ActivityLog::record('staff.create', 'user', $id, $data['full_name'] . ' <' . $data['email'] . '> - ' . StaffMember::ROLES[$data['role']]);
        return $id;
    }

    public function update(int $id, array $input): void
    {
        $member = $this->mustFind($id);
        $data   = $this->validateProfile($input);
        if ($this->repo->emailExists($data['email'], $id)) {
            throw new ValidationException('Email này đã có tài khoản khác sử dụng.');
        }
        if ($member->isOwner() && $data['role'] !== 'owner') {
            $this->assertNotSelf($id, 'Bạn không thể tự hạ quyền của chính mình.');
            $this->assertNotLastOwner($member);
        }

        $this->repo->transaction(function () use ($id, $data): void {
            $this->repo->updateStaff($id, $data['full_name'], $data['email'], $data['phone'], $data['role']);
            $this->repo->saveProfile($id, $data['position'], $data['hourly_wage'], $data['hired_at']);
        });

        $detail = $data['full_name'] . ' <' . $data['email'] . '>';
        if ($data['role'] !== $member->role) {
            $detail .= ' - ' . StaffMember::ROLES[$member->role] . ' -> ' . StaffMember::ROLES[$data['role']];
        }
        ActivityLog::record('staff.update', 'user', $id, $detail);
    }

    public function setLocked(int $id, bool $locked): StaffMember
    {
        $member = $this->mustFind($id);
        if ($locked) {
            $this->assertNotSelf($id, 'Bạn không thể tự khoá tài khoản của chính mình.');
            $this->assertNotLastOwner($member);
        }
        $status = $locked ? 'locked' : 'active';
        if ($member->status !== $status) {
            $this->repo->setStatus($id, $status);
            $member->status = $status;
            ActivityLog::record($locked ? 'staff.lock' : 'staff.unlock', 'user', $id, $member->fullName . ' <' . $member->email . '>');
        }
        return $member;
    }

    /** Chủ tiệm đặt mật khẩu mới cho nhân viên (ví dụ nhân viên quên mật khẩu). */
    public function resetPassword(int $id, string $password): void
    {
        $member = $this->mustFind($id);
        $this->repo->updatePassword($id, password_hash(AdminInput::password($password), PASSWORD_DEFAULT));
        ActivityLog::record('staff.reset_password', 'user', $id, $member->fullName . ' <' . $member->email . '>');
    }

    /** Xoá tài khoản chưa từng làm việc gì trên hệ thống; tài khoản đã có lịch sử thì chỉ khoá. */
    public function delete(int $id): void
    {
        $member = $this->mustFind($id);
        $this->assertNotSelf($id, 'Bạn không thể tự xoá tài khoản của chính mình.');
        $this->assertNotLastOwner($member);
        if ($this->repo->countWorkHistory($id) > 0) {
            throw new ValidationException(
                'Tài khoản "' . $member->fullName . '" đã có lịch sử thao tác hoặc đơn hàng nên không thể xoá. Hãy khoá tài khoản thay vì xoá.'
            );
        }
        $this->repo->deleteUser($id);
        ActivityLog::record('staff.delete', 'user', $id, $member->fullName . ' <' . $member->email . '>');
    }

    /**
     * Dùng cho lệnh database/create_owner.php: tạo chủ tiệm mới, hoặc nâng tài khoản đã có email này thành chủ tiệm.
     * Mật khẩu được sinh ngẫu nhiên và chỉ trả về đúng một lần ở đây (CSDL chỉ lưu bản băm).
     *
     * @return array{id: int, password: string, created: bool}
     */
    public function createOrPromoteOwner(string $email, string $fullName): array
    {
        $email    = AdminInput::email($email);
        $fullName = AdminInput::text($fullName, 'họ tên', 2, 100);
        $password = $this->generatePassword();
        $hash     = password_hash($password, PASSWORD_DEFAULT);

        $existing = (new UserRepository())->findByEmail($email);
        $id = $this->repo->transaction(function () use ($existing, $email, $fullName, $hash): int {
            if ($existing !== null) {
                $this->repo->promoteToOwner($existing->id, $fullName, $hash);
                $id = $existing->id;
            } else {
                $id = $this->repo->insertStaff($fullName, $email, null, $hash, 'owner');
            }
            $this->repo->ensureProfile($id, 'Chủ tiệm');
            return $id;
        });

        ActivityLog::record('owner.cli', 'user', $id, $fullName . ' <' . $email . '>' . ($existing !== null ? ' (nâng quyền tài khoản có sẵn)' : ''));
        return ['id' => $id, 'password' => $password, 'created' => $existing === null];
    }

    // ------------------------------------------------------------------

    private function mustFind(int $id): StaffMember
    {
        $member = $this->repo->findStaff($id);
        if ($member === null) {
            throw new ValidationException('Tài khoản nhân viên không tồn tại.');
        }
        return $member;
    }

    private function assertNotSelf(int $id, string $message): void
    {
        if ($id === Auth::id()) {
            throw new ValidationException($message);
        }
    }

    /** Chặn thao tác làm mất chủ tiệm đang hoạt động cuối cùng (khoá, hạ quyền, xoá). */
    private function assertNotLastOwner(StaffMember $member): void
    {
        if ($member->isOwner() && !$member->isLocked() && $this->repo->countActiveOwners($member->id) === 0) {
            throw new ValidationException('Đây là chủ tiệm đang hoạt động duy nhất. Hãy tạo thêm một chủ tiệm khác trước.');
        }
    }

    /** @return array{full_name: string, email: string, phone: ?string, role: string, position: ?string, hourly_wage: int, hired_at: ?string} */
    private function validateProfile(array $input): array
    {
        $position = AdminInput::text($input['position'] ?? null, 'chức vụ', 0, 100);

        return [
            'full_name'   => AdminInput::text($input['full_name'] ?? null, 'họ tên', 2, 100),
            'email'       => AdminInput::email($input['email'] ?? null),
            'phone'       => AdminInput::nullablePhone($input['phone'] ?? null),
            'role'        => AdminInput::choice($input['role'] ?? null, array_keys(StaffMember::ROLES), 'vai trò'),
            'position'    => $position === '' ? null : $position,
            'hourly_wage' => AdminInput::money($input['hourly_wage'] ?? '0', 'lương theo giờ', 0, 10000000),
            'hired_at'    => AdminInput::nullableDate($input['hired_at'] ?? null, 'ngày vào làm'),
        ];
    }

    /** Mật khẩu ngẫu nhiên, luôn có cả chữ và số; bỏ các ký tự dễ nhầm (0/O, 1/l/I). */
    private function generatePassword(): string
    {
        $letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits  = '23456789';
        $all     = $letters . $digits;

        do {
            $password = '';
            for ($i = 0; $i < self::GENERATED_PASSWORD_LENGTH; $i++) {
                $password .= $all[random_int(0, strlen($all) - 1)];
            }
        } while (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password));

        return $password;
    }
}
