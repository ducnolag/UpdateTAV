<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Models\Promotion;
use App\Services\Catalog\AdminCategoryService;
use App\Services\Promotion\AdminPromotionService;

/** Quản lý chương trình khuyến mãi tự áp dụng (chỉ chủ tiệm). */
class PromotionController extends AdminController
{
    private const BASE = '/admin/khuyen-mai';

    private AdminPromotionService $promotions;

    public function __construct()
    {
        $this->promotions = new AdminPromotionService();
    }

    public function index(): void
    {
        $promotions = $this->promotions->all();
        $this->admin('admin/promotions/index', [
            'title'      => 'Khuyến mãi',
            'active'     => 'promotions',
            'promotions' => $promotions,
            'schedules'  => $this->promotions->schedules($promotions),
            'types'      => Promotion::TYPES,
            'now'        => date('Y-m-d H:i:s'),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        try {
            $this->promotions->create($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/them', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã thêm chương trình khuyến mãi.');
    }

    public function edit(string $id): void
    {
        $promotion = $this->promotions->find($this->id($id));
        if ($promotion === null) {
            $this->notFound();
            return;
        }
        $this->form($promotion);
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->promotions->update($id, $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã cập nhật chương trình khuyến mãi.');
    }

    public function toggle(string $id): void
    {
        try {
            $promotion = $this->promotions->setActive($this->id($id), $this->input('active') === '1');
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã ' . ($promotion->isActive ? 'bật' : 'tắt') . ' chương trình "' . $promotion->name . '".');
    }

    public function destroy(string $id): void
    {
        try {
            $this->promotions->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã xoá chương trình khuyến mãi.');
    }

    private function form(?Promotion $promotion): void
    {
        $this->admin('admin/promotions/form', [
            'title'     => $promotion === null ? 'Thêm khuyến mãi' : 'Sửa khuyến mãi',
            'active'    => 'promotions',
            'promotion' => $promotion,
            'types'     => Promotion::TYPES,
            'tree'      => (new AdminCategoryService())->tree(),
            'schedule'  => $promotion === null ? null : $this->promotions->schedule($promotion->id),
        ]);
    }
}
