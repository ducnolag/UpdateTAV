<?php
namespace App\Services\Catalog;

use App\Core\ValidationException;
use App\Repositories\Catalog\TagRepository;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * UC-5.2 Nhãn (tag) trên sản phẩm. Danh sách nhãn có sẵn do chủ tiệm quản lý; ở form sản phẩm chỉ chọn / bỏ nhãn có sẵn,
 * mỗi món tối đa product_max_tags nhãn (mặc định 3, D-16). Khách thấy nhãn trên thẻ món và lọc thực đơn theo nhãn.
 * Nhãn tự động "Tạm hết", "-X%" không nằm ở đây (thẻ món tự hiện theo trạng thái và giá).
 *
 * Nhãn "Combo" (tags.source = 'combo') là nhãn đi theo ô "Đây là combo" của món (products.is_combo): không gắn tay,
 * không tính vào số nhãn tối đa, không xoá được. Nhờ vậy phía khách chỉ có MỘT mục "Combo" và một nguồn dữ liệu cho nó.
 * Thứ tự nhãn (tags.sort_order) dùng cho thanh lọc thực đơn của khách và thứ tự nhãn trên thẻ món.
 */
class ProductTagService
{
    public const SOURCE_MANUAL = 'manual';
    public const SOURCE_COMBO  = 'combo';

    private const MAX_SORT_ORDER = 9999;

    private TagRepository $repo;

    /** @var array<int, array[]>|null id món => [['name', 'slug'], ...]; nạp một lần cho cả request (thẻ món gọi nhiều lần) */
    private static ?array $byProduct = null;

    public function __construct(?TagRepository $repo = null)
    {
        $this->repo = $repo ?? new TagRepository();
    }

    public static function maxPerProduct(): int
    {
        return max(1, Settings::int('product_max_tags'));
    }

    // ------------------------------------------------------------------
    // Đọc
    // ------------------------------------------------------------------

    /** @return array[] id, name, slug, sort_order, source, product_count - theo thứ tự hiển thị */
    public function all(): array
    {
        return $this->repo->all();
    }

    /** @return array[] các nhãn gắn tay được ở form sản phẩm (không gồm nhãn theo "Đây là combo") */
    public function selectable(): array
    {
        return array_values(array_filter(
            $this->repo->all(),
            static fn (array $tag): bool => $tag['source'] === self::SOURCE_MANUAL
        ));
    }

    public function find(int $id): ?array
    {
        return $id > 0 ? $this->repo->find($id) : null;
    }

    /** Nhãn theo slug trên URL bộ lọc của khách (?nhan=<slug>); null nếu không có. */
    public function findBySlug(string $slug): ?array
    {
        return preg_match('/^[a-z0-9-]{1,60}$/', $slug) ? $this->repo->findBySlug($slug) : null;
    }

    /** @return int[] id các nhãn đang gắn trên món */
    public function idsOfProduct(int $productId): array
    {
        return $this->repo->idsOfProduct($productId);
    }

    /** @return array[] id, name, slug - các nhãn trên thanh lọc thực đơn của khách, theo thứ tự hiển thị (chỉ nhãn đang có món hiện trên thực đơn) */
    public function filterable(): array
    {
        return $this->repo->forMenu();
    }

    public function homeTags(): array
    {
        return $this->repo->forHome();
    }

    public function setHome(int $id, bool $show): void
    {
        $tag = $this->find($id);
        if ($tag === null || $tag['source'] !== self::SOURCE_MANUAL) {
            throw new ValidationException('Nhãn không tồn tại hoặc không hợp lệ.');
        }
        $this->repo->setHome($id, $show);
    }

    public function setHomeSelection($shown, $selected): void
    {
        if (!is_array($shown) || !is_array($selected)) {
            throw new ValidationException('Danh sách nhãn không hợp lệ. Vui lòng tải lại trang.');
        }
        $validate = static function (array $values): array {
            $ids = [];
            foreach ($values as $value) {
                if (!is_string($value) || !ctype_digit($value) || (int) $value < 1 || strlen($value) > 10) {
                    throw new ValidationException('Danh sách nhãn không hợp lệ. Vui lòng tải lại trang.');
                }
                $ids[(int) $value] = (int) $value;
            }
            return array_values($ids);
        };
        $shownIds = $validate($shown);
        $selectedIds = $validate($selected);
        if (array_diff($selectedIds, $shownIds) || count($this->repo->existingIds($shownIds)) !== count($shownIds)) {
            throw new ValidationException('Danh sách nhãn đã thay đổi. Vui lòng tải lại trang.');
        }
        $this->repo->updateHomeSelection($shownIds, $selectedIds);
    }

    /**
     * Các nhãn của một món (gắn tay và "Combo" theo ô "Đây là combo"), cho thẻ món ở trang khách (hiện sau "Tạm hết" và "-X%").
     *
     * @return array[] name, slug
     */
    public static function tagsOf(int $productId): array
    {
        if (self::$byProduct === null) {
            self::$byProduct = [];
            foreach ((new TagRepository())->allProductTags() as $row) {
                self::$byProduct[(int) $row['product_id']][] = ['name' => $row['name'], 'slug' => $row['slug']];
            }
        }
        return self::$byProduct[$productId] ?? [];
    }

    // ------------------------------------------------------------------
    // Danh sách nhãn (chủ tiệm)
    // ------------------------------------------------------------------

    /**
     * @param string $sortOrder thứ tự hiển thị; để trống: đứng sau mọi nhãn đang có
     * @throws ValidationException
     */
    public function create(string $name, string $sortOrder = ''): int
    {
        $name  = $this->validName($name, null);
        $order = $this->validSortOrder($sortOrder) ?? $this->repo->nextSortOrder();
        $id    = $this->repo->insert($name, $this->uniqueSlug($name, null), $order, date('Y-m-d H:i:s'));
        ActivityLog::record('tag.create', 'tag', $id, $name);
        self::$byProduct = null;
        return $id;
    }

    /**
     * Đổi tên và / hoặc thứ tự hiển thị của nhãn. Đổi tên thì đường dẫn lọc (slug) đổi theo.
     *
     * @param string $sortOrder để trống: giữ thứ tự cũ
     * @throws ValidationException
     */
    public function rename(int $id, string $name, string $sortOrder = ''): void
    {
        $tag = $this->find($id);
        if ($tag === null) {
            throw new ValidationException('Nhãn không tồn tại hoặc đã bị xoá.');
        }
        $name  = $this->validName($name, $id);
        $order = $this->validSortOrder($sortOrder) ?? (int) $tag['sort_order'];
        if ($name !== $tag['name'] || $order !== (int) $tag['sort_order']) {
            $slug = $name !== $tag['name'] ? $this->uniqueSlug($name, $id) : $tag['slug'];
            $this->repo->update($id, $name, $slug, $order);
            ActivityLog::record(
                'tag.update', 'tag', $id,
                $name !== $tag['name'] ? $tag['name'] . ' -> ' . $name : $name . ' - thứ tự ' . $tag['sort_order'] . ' -> ' . $order
            );
            self::$byProduct = null;
        }
    }

    /** Xoá nhãn khỏi danh sách; nhãn cũng được gỡ khỏi mọi món đang gắn. @throws ValidationException */
    public function delete(int $id): void
    {
        $tag = $this->find($id);
        if ($tag === null) {
            throw new ValidationException('Nhãn không tồn tại hoặc đã bị xoá.');
        }
        if ($tag['source'] === self::SOURCE_COMBO) {
            throw new ValidationException('Nhãn "' . $tag['name'] . '" đi theo ô "Đây là combo" của món nên không xoá được. Bạn vẫn đổi được tên và thứ tự.');
        }
        $this->repo->delete($id);
        ActivityLog::record('tag.delete', 'tag', $id, $tag['name']);
        self::$byProduct = null;
    }

    // ------------------------------------------------------------------
    // Gắn / bỏ nhãn cho món (gọi từ AdminProductService khi lưu món)
    // ------------------------------------------------------------------

    /**
     * Kiểm tra các nhãn chọn ở form sản phẩm (tags[]): phải là nhãn gắn tay có sẵn, không quá số nhãn tối đa mỗi món.
     *
     * @param mixed $raw tags[] từ form
     * @return int[] id nhãn hợp lệ, không trùng
     * @throws ValidationException
     */
    public function validateSelection($raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        $invalid = 'Nhãn không hợp lệ. Vui lòng tải lại trang.';
        if (!is_array($raw)) {
            throw new ValidationException($invalid);
        }
        $ids = [];
        foreach ($raw as $value) {
            if (!is_string($value) || !ctype_digit($value) || strlen($value) > 10 || (int) $value < 1) {
                throw new ValidationException($invalid);
            }
            $ids[(int) $value] = (int) $value;
        }
        $ids = array_values($ids);
        if (count($this->repo->existingIds($ids)) !== count($ids)) {
            throw new ValidationException($invalid);
        }
        $max = self::maxPerProduct();
        if (count($ids) > $max) {
            throw new ValidationException('Mỗi món gắn tối đa ' . $max . ' nhãn.');
        }
        sort($ids);
        return $ids;
    }

    /** Ghi các nhãn của món; gọi bên trong giao dịch lưu món để nhãn lưu cùng thông tin món. @param int[] $tagIds */
    public function sync(int $productId, array $tagIds): void
    {
        if ($tagIds && count($this->repo->existingIds($tagIds)) !== count($tagIds)) {
            // Nhãn vừa bị xoá ở nơi khác giữa lúc kiểm tra và lúc lưu
            throw new ValidationException('Nhãn không hợp lệ. Vui lòng tải lại trang.');
        }
        $this->repo->replaceProductTags($productId, $tagIds);
        self::$byProduct = null;
    }

    // ------------------------------------------------------------------

    /** Ô "Thứ tự": để trống trả về null; còn lại phải là số nguyên từ 0 đến 9999. */
    private function validSortOrder(string $value): ?int
    {
        return trim($value) === '' ? null : AdminInput::int($value, 'thứ tự hiển thị', 0, self::MAX_SORT_ORDER);
    }

    private function validName(string $name, ?int $exceptId): string
    {
        $min  = max(1, Settings::int('tag_name_min_length'));
        $max  = min(50, max($min, Settings::int('tag_name_max_length')));
        $name = AdminInput::text($name, 'tên nhãn', $min, $max);
        if ($this->repo->nameExists($name, $exceptId)) {
            throw new ValidationException('Tag "' . $name . '" đã tồn tại.');
        }
        return $name;
    }

    private function uniqueSlug(string $name, ?int $exceptId): string
    {
        try {
            $slug = AdminInput::slug(null, $name, 50);
        } catch (ValidationException $e) {
            $slug = 'nhan'; // tên không có chữ / số nào chuyển được thành đường dẫn (ví dụ toàn ký hiệu)
        }
        if (!$this->repo->slugExists($slug, $exceptId)) {
            return $slug;
        }
        for ($n = 2; $n <= 200; $n++) {
            if (!$this->repo->slugExists($slug . '-' . $n, $exceptId)) {
                return $slug . '-' . $n;
            }
        }
        throw new ValidationException('Không tạo được đường dẫn cho nhãn này. Vui lòng chọn tên khác.');
    }
}
