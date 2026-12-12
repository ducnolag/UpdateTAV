<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Models\MembershipTier;
use App\Services\Promotion\AdminTierService;

/** Quản lý hạng thành viên (chỉ chủ tiệm). */
class TierController extends AdminController
{
    private const BASE = '/admin/hang-thanh-vien';

    private AdminTierService $tiers;

    public function __construct()
    {
        $this->tiers = new AdminTierService();
    }

    public function index(): void
    {
        $this->admin('admin/tiers/index', [
            'title'  => 'Hạng thành viên',
            'active' => 'tiers',
            'tiers'  => $this->tiers->all(),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        try {
            $this->tiers->create($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/them', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã thêm hạng thành viên.' . $this->reassignedNote());
    }

    public function edit(string $id): void
    {
        $tier = $this->tiers->find($this->id($id));
        if ($tier === null) {
            $this->notFound();
            return;
        }
        $this->form($tier);
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->tiers->update($id, $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã cập nhật hạng thành viên.' . $this->reassignedNote());
    }

    public function destroy(string $id): void
    {
        try {
            $this->tiers->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã xoá hạng thành viên.' . $this->reassignedNote());
    }

    /** Câu báo thêm sau khi lưu / xoá: bao nhiêu khách vừa được đổi hạng. */
    private function reassignedNote(): string
    {
        $n = $this->tiers->lastReassigned();
        return $n === 0
            ? ' Đã xếp lại hạng, không khách nào đổi hạng.'
            : ' Đã xếp lại hạng: ' . number_format($n, 0, ',', '.') . ' khách được đổi hạng.';
    }

    private function form(?MembershipTier $tier): void
    {
        $this->admin('admin/tiers/form', [
            'title'         => $tier === null ? 'Thêm hạng thành viên' : 'Sửa hạng thành viên',
            'active'        => 'tiers',
            'tier'          => $tier,
            'customerCount' => $this->tiers->customerCount(),
            'hasBase'       => $this->tiers->hasBase(),
        ]);
    }
}
