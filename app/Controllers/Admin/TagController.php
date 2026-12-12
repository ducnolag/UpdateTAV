<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\Catalog\ProductTagService;
use App\Services\System\Settings;

/**
 * UC-5.2 Danh sách nhãn món (chỉ chủ tiệm): thêm, đổi tên, đổi thứ tự hiển thị, xoá nhãn có sẵn.
 * Gắn / bỏ nhãn cho từng món nằm ở form sửa sản phẩm (ProductController).
 */
class TagController extends AdminController
{
    private const BASE = '/admin/nhan';

    private ProductTagService $tags;

    public function __construct()
    {
        $this->tags = new ProductTagService();
    }

    public function index(): void
    {
        $this->page(null);
    }

    public function edit(string $id): void
    {
        $tag = $this->tags->find($this->id($id));
        if ($tag === null) {
            $this->notFound();
            return;
        }
        $this->page($tag);
    }

    public function store(): void
    {
        try {
            $this->tags->create($this->input('name'), $this->input('sort_order'));
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã thêm nhãn.');
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->tags->rename($id, $this->input('name'), $this->input('sort_order'));
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã cập nhật nhãn.');
    }

    public function destroy(string $id): void
    {
        try {
            $this->tags->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã xoá nhãn.');
    }

    private function page(?array $editing): void
    {
        $this->admin('admin/tags/index', [
            'title'   => $editing === null ? 'Nhãn món' : 'Sửa nhãn',
            'active'  => 'tags',
            'tags'    => $this->tags->all(),
            'editing' => $editing,
            'nameMin' => max(1, Settings::int('tag_name_min_length')),
            'nameMax' => min(50, max(1, Settings::int('tag_name_max_length'))),
            'maxTags' => ProductTagService::maxPerProduct(),
        ]);
    }
}
