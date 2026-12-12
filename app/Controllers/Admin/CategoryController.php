<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\Catalog\AdminCategoryService;

/** Quản lý danh mục sản phẩm (chỉ chủ tiệm). */
class CategoryController extends AdminController
{
    private const BASE = '/admin/danh-muc';

    private AdminCategoryService $categories;

    public function __construct()
    {
        $this->categories = new AdminCategoryService();
    }

    public function index(): void
    {
        $this->admin('admin/categories/index', [
            'title'  => 'Danh mục',
            'active' => 'categories',
            'tree'   => $this->categories->tree(),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        try {
            $this->categories->create($_POST, $_FILES['image'] ?? null);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/them', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã thêm danh mục.');
    }

    public function edit(string $id): void
    {
        $category = $this->categories->find($this->id($id));
        if ($category === null) {
            $this->notFound();
            return;
        }
        $this->form($category);
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->categories->update($id, $_POST, $_FILES['image'] ?? null);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã cập nhật danh mục.');
    }

    public function destroy(string $id): void
    {
        try {
            $this->categories->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã xoá danh mục.');
    }

    private function form(?\App\Models\Category $category): void
    {
        $this->admin('admin/categories/form', [
            'title'    => $category === null ? 'Thêm danh mục' : 'Sửa danh mục',
            'active'   => 'categories',
            'category' => $category,
            'tree'     => $this->categories->tree(),
        ]);
    }
}
