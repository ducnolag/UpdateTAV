<?php
namespace App\Services\Catalog;


use App\Services\Shared\ImageStorage;
use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
use App\Core\ValidationException;
use App\Models\Category;
use App\Repositories\Catalog\AdminCategoryRepository;

/** Nghiệp vụ quản lý danh mục sản phẩm ở trang quản trị. */
class AdminCategoryService
{
    private AdminCategoryRepository $repo;
    private ImageStorage $images;

    public function __construct(?AdminCategoryRepository $repo = null, ?ImageStorage $images = null)
    {
        $this->repo   = $repo ?? new AdminCategoryRepository();
        $this->images = $images ?? new ImageStorage();
    }

    /**
     * Mọi danh mục xếp theo cây (cha rồi tới con), kèm độ sâu để thụt đầu dòng khi hiển thị.
     * @return array<int, array{category: Category, depth: int}>
     */
    public function tree(): array
    {
        $byParent = [];
        $all      = [];
        foreach ($this->repo->all() as $category) {
            $all[$category->id] = $category;
        }
        foreach ($all as $category) {
            // Cha không còn tồn tại thì coi như nhóm chính để danh mục không biến mất khỏi danh sách
            $parent = $category->parentId !== null && isset($all[$category->parentId]) ? $category->parentId : 0;
            $byParent[$parent][] = $category;
        }

        $tree = [];
        $visited = [];
        $walk = function (int $parentId, int $depth) use (&$walk, &$tree, &$visited, $byParent): void {
            foreach ($byParent[$parentId] ?? [] as $category) {
                if (isset($visited[$category->id])) {
                    continue;
                }
                $visited[$category->id] = true;
                $tree[] = ['category' => $category, 'depth' => $depth];
                $walk($category->id, $depth + 1);
            }
        };
        $walk(0, 0);
        return $tree;
    }

    public function find(int $id): ?Category
    {
        return $this->repo->find($id);
    }

    /**
     * @param array      $input name, slug, parent_id, sort_order, is_active
     * @param array|null $file  $_FILES['image']
     */
    public function create(array $input, ?array $file): int
    {
        $data = $this->validate($input, null);

        $image = ImageStorage::hasUpload($file) ? $this->images->store($file, 'categories') : null;
        try {
            $id = $this->repo->insert(
                $data['parent_id'], $data['name'], $data['slug'], $image['url'] ?? null, $data['sort_order'], $data['is_active']
            );
        } catch (\Throwable $e) {
            // Không ghi được CSDL thì dọn ảnh vừa lưu để không để lại file mồ côi
            if ($image) {
                $this->images->delete($image['url'], $image['public_id']);
            }
            throw $e;
        }

        ActivityLog::record('category.create', 'category', $id, $data['name']);
        return $id;
    }

    public function update(int $id, array $input, ?array $file): void
    {
        $category = $this->mustFind($id);
        $data     = $this->validate($input, $category);

        $image    = ImageStorage::hasUpload($file) ? $this->images->store($file, 'categories') : null;
        $imageUrl = $category->imageUrl;
        if ($image) {
            $imageUrl = $image['url'];
        } elseif (AdminInput::bool($input['remove_image'] ?? null)) {
            $imageUrl = null;
        }

        try {
            $this->repo->update($id, $data['parent_id'], $data['name'], $data['slug'], $imageUrl, $data['sort_order'], $data['is_active']);
        } catch (\Throwable $e) {
            if ($image) {
                $this->images->delete($image['url'], $image['public_id']);
            }
            throw $e;
        }
        if ($imageUrl !== $category->imageUrl) {
            $this->images->delete($category->imageUrl);
        }

        ActivityLog::record('category.update', 'category', $id, $data['name']);
    }

    /** Xoá danh mục; từ chối khi còn món, còn danh mục con hoặc còn khuyến mãi đang dùng. */
    public function delete(int $id): void
    {
        $category = $this->mustFind($id);
        if ($category->productCount > 0) {
            throw new ValidationException(
                'Không thể xoá danh mục "' . $category->name . '" vì còn ' . $category->productCount
                . ' sản phẩm. Hãy chuyển các sản phẩm sang danh mục khác hoặc tắt danh mục.'
            );
        }
        if ($category->childCount > 0) {
            throw new ValidationException(
                'Không thể xoá danh mục "' . $category->name . '" vì còn ' . $category->childCount . ' danh mục con.'
            );
        }
        if ($this->repo->countPromotions($id) > 0) {
            throw new ValidationException(
                'Không thể xoá danh mục "' . $category->name . '" vì đang được dùng trong chương trình khuyến mãi.'
            );
        }

        $this->repo->delete($id);
        $this->images->delete($category->imageUrl);
        ActivityLog::record('category.delete', 'category', $id, $category->name);
    }

    // ------------------------------------------------------------------

    private function mustFind(int $id): Category
    {
        $category = $this->repo->find($id);
        if ($category === null) {
            throw new ValidationException('Danh mục không tồn tại hoặc đã bị xoá.');
        }
        return $category;
    }

    /** @return array{name: string, slug: string, parent_id: ?int, sort_order: int, is_active: bool} */
    private function validate(array $input, ?Category $current): array
    {
        $name = AdminInput::text($input['name'] ?? null, 'tên danh mục', 2, 100);
        $slug = AdminInput::slug($input['slug'] ?? null, $name, 120);
        if ($this->repo->slugExists($slug, $current === null ? null : $current->id)) {
            throw new ValidationException('Đường dẫn (slug) "' . $slug . '" đã được danh mục khác sử dụng.');
        }

        $parentId = AdminInput::nullableInt($input['parent_id'] ?? null, 'danh mục cha', 1, PHP_INT_MAX);
        if ($parentId !== null) {
            $this->assertValidParent($parentId, $current);
        }

        return [
            'name'       => $name,
            'slug'       => $slug,
            'parent_id'  => $parentId,
            'sort_order' => AdminInput::int($input['sort_order'] ?? '0', 'thứ tự hiển thị', 0, 9999),
            'is_active'  => AdminInput::bool($input['is_active'] ?? null),
        ];
    }

    /** Danh mục cha phải tồn tại và không được là chính nó hay con cháu của nó (tránh vòng tròn). */
    private function assertValidParent(int $parentId, ?Category $current): void
    {
        $parents = [];
        foreach ($this->repo->all() as $category) {
            $parents[$category->id] = $category->parentId;
        }
        if (!array_key_exists($parentId, $parents)) {
            throw new ValidationException('Danh mục cha không tồn tại.');
        }
        // Đi ngược tới gốc, kể cả cây sâu hơn 50 cấp; không nối vào vòng tròn đã có trong dữ liệu cũ.
        $cursor = $parentId;
        $seen = [];
        while ($cursor !== null) {
            if (($current !== null && $cursor === $current->id) || isset($seen[$cursor])) {
                throw new ValidationException('Không thể chọn danh mục cha này.');
            }
            $seen[$cursor] = true;
            $cursor = $parents[$cursor] ?? null;
        }
    }
}
