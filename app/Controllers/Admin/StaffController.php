<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\StaffMember;
use App\Services\System\AdminStaffService;

/** Quản lý tài khoản nội bộ - nhân viên, nhân viên kho, người giao hàng, chủ tiệm (chỉ chủ tiệm; UC-7.1, UC-7.2). */
class StaffController extends AdminController
{
    private const BASE = '/admin/nhan-vien';

    private AdminStaffService $staff;

    public function __construct()
    {
        $this->staff = new AdminStaffService();
    }

    public function index(): void
    {
        $this->admin('admin/staff/index', [
            'title'     => 'Nhân viên',
            'active'    => 'staff',
            'members'   => $this->staff->all(),
            'roles'     => StaffMember::ROLES,
            'currentId' => Auth::id(),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        try {
            $this->staff->create($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/them', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã tạo tài khoản. Hãy gửi email và mật khẩu ban đầu cho nhân viên.');
    }

    public function edit(string $id): void
    {
        $member = $this->staff->find($this->id($id));
        if ($member === null) {
            $this->notFound();
            return;
        }
        $this->form($member);
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->staff->update($id, $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã lưu thông tin nhân viên.');
    }

    public function lock(string $id): void
    {
        try {
            $member = $this->staff->setLocked($this->id($id), $this->input('locked') === '1');
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, ($member->isLocked() ? 'Đã khoá' : 'Đã mở khoá') . ' tài khoản ' . $member->fullName . '.');
    }

    public function password(string $id): void
    {
        $id   = $this->id($id);
        $back = self::BASE . '/' . $id . '/sua';
        try {
            if ($this->input('password') !== $this->input('password_confirm')) {
                throw new ValidationException('Hai mật khẩu nhập không khớp.');
            }
            $this->staff->resetPassword($id, $this->input('password'));
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã đặt mật khẩu mới. Hãy báo mật khẩu này cho nhân viên.');
    }

    public function destroy(string $id): void
    {
        try {
            $this->staff->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã xoá tài khoản nhân viên.');
    }

    private function form(?StaffMember $member): void
    {
        $this->admin('admin/staff/form', [
            'title'     => $member === null ? 'Thêm nhân viên' : 'Sửa nhân viên',
            'active'    => 'staff',
            'member'    => $member,
            'roles'     => StaffMember::ROLES,
            'currentId' => Auth::id(),
        ]);
    }
}
