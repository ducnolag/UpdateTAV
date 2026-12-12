<?php
namespace App\Repositories\Catalog;

use App\Core\Database;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionChoice;

/** Mọi câu lệnh SQL liên quan đến sản phẩm nằm ở đây. */
class ProductRepository
{
    /** Mã sắp xếp trên URL -> mệnh đề ORDER BY (thêm id để thứ tự ổn định giữa các trang). */
    private const SORTS = [
        'moi-nhat' => 'p.created_at DESC, p.id DESC',
        'ban-chay' => 'p.sold_count DESC, p.id',
        'gia-tang' => 'p.price ASC, p.id',
        'gia-giam' => 'p.price DESC, p.id',
        'ten'      => 'TRIM(p.name) ASC, p.id',   // TRIM: vài tên món trong CSDL có khoảng trắng đầu
    ];

    /** @return Product[] Các món bán chạy nhất đang hiển thị. */
    public function bestSellers(int $limit): array
    {
        $rows = Database::run(
            "SELECT p.*
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.status <> 'hidden' AND c.is_active = 1
              ORDER BY p.sold_count DESC, p.id
              LIMIT ?",
            [$limit]
        )->fetchAll();

        return array_map([Product::class, 'fromRow'], $rows);
    }

    /**
     * Một trang danh sách món đang hiển thị, lọc theo danh mục và từ khoá.
     * @param string[] $terms Các từ cần tìm; món phải chứa đủ mọi từ trong tên hoặc mô tả.
     * @param int|null $tagId Chỉ lấy món đang gắn nhãn này (UC-5.2: khách lọc theo nhãn)
     * @return Product[]
     */
    public function search(?int $categoryId, array $terms, string $sort, int $limit, int $offset, ?int $tagId = null): array
    {
        [$where, $params] = $this->listingFilter($categoryId, $terms, $tagId);
        // ORDER BY không dùng tham số được nên chỉ lấy từ bảng cố định ở trên
        $orderBy = self::SORTS[$sort] ?? self::SORTS['moi-nhat'];

        if ($terms) {
            // Khi tìm kiếm, món có tên chứa nguyên cụm từ đứng trước món chỉ khớp ở phần mô tả
            $orderBy  = '(p.name LIKE ?) DESC, ' . $orderBy;
            $params[] = $this->likePattern(implode(' ', $terms));
        }

        $rows = Database::run(
            "SELECT p.*
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE $where
              ORDER BY $orderBy
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();

        return array_map([Product::class, 'fromRow'], $rows);
    }

    /** Tổng số món khớp bộ lọc, dùng để tính số trang. */
    public function countMatching(?int $categoryId, array $terms, ?int $tagId = null): int
    {
        [$where, $params] = $this->listingFilter($categoryId, $terms, $tagId);

        return (int) Database::run(
            "SELECT COUNT(*)
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE $where",
            $params
        )->fetchColumn();
    }

    /** Món đang hiển thị theo slug (kể cả món tạm hết), null nếu không có hoặc đã ẩn. */
    public function findVisibleBySlug(string $slug): ?Product
    {
        $row = Database::run(
            "SELECT p.*
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.slug = ? AND p.status <> 'hidden' AND c.is_active = 1",
            [$slug]
        )->fetch();

        return $row ? Product::fromRow($row) : null;
    }

    /** Món đang hiển thị theo id (kể cả món tạm hết), null nếu không có hoặc đã ẩn. */
    public function findVisibleById(int $id): ?Product
    {
        $row = Database::run(
            "SELECT p.*
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.id = ? AND p.status <> 'hidden' AND c.is_active = 1",
            [$id]
        )->fetch();

        return $row ? Product::fromRow($row) : null;
    }

    /** @return array<int, true> id các món có nhóm lựa chọn (thêm vào giỏ phải chọn trước). */
    public function idsWithOptions(): array
    {
        $ids = Database::run('SELECT DISTINCT product_id FROM product_options')->fetchAll(\PDO::FETCH_COLUMN);
        return array_fill_keys(array_map('intval', $ids), true);
    }

    /** @return Product[] Các món bán chạy nhất cùng danh mục, trừ món đang xem. */
    public function relatedTo(int $categoryId, int $excludeId, int $limit): array
    {
        $rows = Database::run(
            "SELECT * FROM products
              WHERE category_id = ? AND id <> ? AND status <> 'hidden'
              ORDER BY sold_count DESC, id
              LIMIT ?",
            [$categoryId, $excludeId, $limit]
        )->fetchAll();

        return array_map([Product::class, 'fromRow'], $rows);
    }

    /** @return ProductOption[] Các nhóm lựa chọn của món, mỗi nhóm kèm sẵn các lựa chọn. */
    public function optionsOf(int $productId): array
    {
        $rows = Database::run(
            "SELECT o.id, o.name, o.min_select, o.max_select,
                    ch.id AS choice_id, ch.name AS choice_name, ch.price_delta, ch.is_available
               FROM product_options o JOIN product_option_choices ch ON ch.option_id = o.id
              WHERE o.product_id = ?
              ORDER BY o.id, ch.id",
            [$productId]
        )->fetchAll();

        $options = [];
        foreach ($rows as $r) {
            if (!isset($options[$r['id']])) {
                $options[$r['id']] = ProductOption::fromRow($r);
            }
            $options[$r['id']]->choices[] = ProductOptionChoice::fromRow([
                'id'           => $r['choice_id'],
                'name'         => $r['choice_name'],
                'price_delta'  => $r['price_delta'],
                'is_available' => $r['is_available'],
            ]);
        }
        return array_values($options);
    }

    /** Điều kiện WHERE dùng chung cho danh sách và câu đếm: [chuỗi điều kiện, tham số]. */
    private function listingFilter(?int $categoryId, array $terms, ?int $tagId = null): array
    {
        $where  = ["p.status <> 'hidden'", 'c.is_active = 1'];
        $params = [];

        if ($tagId !== null) {
            // Nhãn gắn tay: theo product_tags. Nhãn "Combo" (tags.source = 'combo'): theo ô "Đây là combo" của món (products.is_combo)
            $where[]  = "(EXISTS (SELECT 1 FROM product_tags pt WHERE pt.product_id = p.id AND pt.tag_id = ?)
                          OR (p.is_combo = 1 AND EXISTS (SELECT 1 FROM tags t WHERE t.id = ? AND t.source = 'combo')))";
            $params[] = $tagId;
            $params[] = $tagId;
        }

        if ($categoryId !== null) {
            // Duyệt cây danh mục đang bật, kể cả các cấp sâu hơn một cấp.
            $children = [];
            foreach (Database::run('SELECT id, parent_id FROM categories WHERE is_active = 1')->fetchAll() as $row) {
                $children[(int) $row['parent_id']][] = (int) $row['id'];
            }
            $ids = [$categoryId => true];
            $queue = [$categoryId];
            while ($queue) {
                foreach ($children[array_pop($queue)] ?? [] as $id) {
                    if (!isset($ids[$id])) {
                        $ids[$id] = true;
                        $queue[] = $id;
                    }
                }
            }
            $where[] = 'p.category_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            array_push($params, ...array_keys($ids));
        }
        foreach ($terms as $term) {
            $like     = $this->likePattern($term);
            $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }
        return [implode(' AND ', $where), $params];
    }

    /** Mẫu LIKE "chứa chuỗi này"; escape % và _ để người dùng không tự chèn được ký tự đại diện. */
    private function likePattern(string $text): string
    {
        return '%' . addcslashes($text, '\\%_') . '%';
    }
}
