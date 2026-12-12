<?php
namespace App\Repositories\Catalog;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionChoice;
use App\Models\SalesChannel;

/**
 * SQL quản lý sản phẩm ở trang quản trị: danh sách có lọc, thêm/sửa/xoá,
 * nhóm lựa chọn, giá theo kênh bán và cập nhật giá hàng loạt.
 */
class AdminProductRepository extends AdminRepository
{
    /** Mã sắp xếp trên URL -> mệnh đề ORDER BY (thêm id để thứ tự ổn định giữa các trang). */
    private const SORTS = [
        'moi-nhat' => 'p.id DESC',
        'ten'      => 'TRIM(p.name) ASC, p.id',
        'gia-tang' => 'p.price ASC, p.id',
        'gia-giam' => 'p.price DESC, p.id',
        'ban-chay' => 'p.sold_count DESC, p.id',
    ];

    // ------------------------------------------------------------------
    // Danh sách
    // ------------------------------------------------------------------

    /** @return Product[] Một trang sản phẩm (mọi trạng thái) kèm tên danh mục. */
    public function search(?int $categoryId, ?string $status, string $keyword, string $sort, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($categoryId, $status, $keyword);
        // ORDER BY không dùng tham số được nên chỉ lấy từ bảng cố định ở trên
        $orderBy = self::SORTS[$sort] ?? self::SORTS['moi-nhat'];

        $rows = Database::run(
            "SELECT p.*, c.name AS category_name
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE $where
              ORDER BY $orderBy
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();

        return array_map([Product::class, 'fromRow'], $rows);
    }

    public function count(?int $categoryId, ?string $status, string $keyword): int
    {
        [$where, $params] = $this->filter($categoryId, $status, $keyword);
        return (int) Database::run("SELECT COUNT(*) FROM products p WHERE $where", $params)->fetchColumn();
    }

    private function filter(?int $categoryId, ?string $status, string $keyword): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if ($categoryId !== null) {
            $where[]  = 'p.category_id = ?';
            $params[] = $categoryId;
        }
        if ($status !== null) {
            $where[]  = 'p.status = ?';
            $params[] = $status;
        }
        if ($keyword !== '') {
            $where[]  = '(p.name LIKE ? OR p.slug LIKE ? OR p.sku LIKE ?)';   // tên món, đường dẫn hoặc mã món
            $params[] = $this->likePattern($keyword);
            $params[] = $this->likePattern($keyword);
            $params[] = $this->likePattern($keyword);
        }
        return [implode(' AND ', $where), $params];
    }

    // ------------------------------------------------------------------
    // Một sản phẩm
    // ------------------------------------------------------------------

    public function find(int $id): ?Product
    {
        $row = Database::run(
            'SELECT p.*, c.name AS category_name
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.id = ?',
            [$id]
        )->fetch();

        return $row ? Product::fromRow($row) : null;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM products WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $exceptId ?? 0]
        )->fetchColumn();
    }

    public function categoryExists(int $categoryId): bool
    {
        return (bool) Database::run('SELECT 1 FROM categories WHERE id = ?', [$categoryId])->fetchColumn();
    }

    public function categoryIsCombo(int $categoryId): bool
    {
        return (bool) Database::run("SELECT 1 FROM categories WHERE id = ? AND slug = 'combo'", [$categoryId])->fetchColumn();
    }

    // ----- Mã món (SKU), xem ProductSkuService -----

    public function skuExists(string $sku, ?int $exceptId = null): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM products WHERE sku = ? AND id <> ? LIMIT 1',
            [$sku, $exceptId ?? 0]
        )->fetchColumn();
    }

    /** Khoá dòng danh mục (trong giao dịch lưu món) và trả về tên danh mục; null nếu danh mục không còn. */
    public function lockCategoryName(int $categoryId): ?string
    {
        $name = Database::run('SELECT name FROM categories WHERE id = ? FOR UPDATE', [$categoryId])->fetchColumn();
        return $name === false ? null : (string) $name;
    }

    /** Số thứ tự lớn nhất đang dùng trong các mã dạng <tiền tố><chữ số> (0 nếu chưa có mã nào). $prefix chỉ gồm chữ A-Z. */
    public function maxSkuNumber(string $prefix): int
    {
        return (int) Database::run(
            "SELECT COALESCE(MAX(CAST(SUBSTRING(sku, ?) AS UNSIGNED)), 0)
               FROM products
              WHERE sku REGEXP CONCAT('^', ?, '[0-9]{1,9}$')",
            [strlen($prefix) + 1, $prefix]
        )->fetchColumn();
    }

    /** @return array[] id, category_name - các món chưa có mã, theo id */
    public function productsWithoutSku(): array
    {
        return Database::run(
            'SELECT p.id, c.name AS category_name
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.sku IS NULL
              ORDER BY p.id'
        )->fetchAll();
    }

    public function setSku(int $id, string $sku): void
    {
        Database::run('UPDATE products SET sku = ? WHERE id = ?', [$sku, $id]);
    }

    /**
     * @param array{sku: string, category_id: int, name: string, slug: string, description: string, price: int,
     *              price_old: ?int, image_url: ?string, image_public_id: ?string, is_combo: bool, status: string} $data
     */
    public function insert(array $data): int
    {
        Database::run(
            'INSERT INTO products (sku, category_id, name, slug, description, price, price_old, image_url, image_public_id, is_combo, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            $this->productParams($data)
        );
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        Database::run(
            'UPDATE products
                SET sku = ?, category_id = ?, name = ?, slug = ?, description = ?, price = ?, price_old = ?,
                    image_url = ?, image_public_id = ?, is_combo = ?, status = ?
              WHERE id = ?',
            array_merge($this->productParams($data), [$id])
        );
    }

    private function productParams(array $data): array
    {
        return [
            $data['sku'], $data['category_id'], $data['name'], $data['slug'], $data['description'], $data['price'], $data['price_old'],
            $data['image_url'], $data['image_public_id'], (int) $data['is_combo'], $data['status'],
        ];
    }

    public function setStatus(int $id, string $status): void
    {
        Database::run('UPDATE products SET status = ? WHERE id = ?', [$status, $id]);
    }

    /** Xoá hẳn sản phẩm; lựa chọn, giá theo kênh, dòng giỏ hàng, đánh giá bị xoá theo nhờ ON DELETE CASCADE. */
    public function delete(int $id): void
    {
        Database::run('DELETE FROM products WHERE id = ?', [$id]);
    }

    /** Số dòng đơn hàng đã từng bán món này - có thì không được xoá hẳn. */
    public function countOrderItems(int $id): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM order_items WHERE product_id = ?', [$id])->fetchColumn();
    }

    /** Số đợt flash sale có món này - có thì không xoá hẳn (xoá sẽ kéo theo suất flash sale của đợt). */
    public function countFlashSaleItems(int $id): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM flash_sale_items WHERE product_id = ?', [$id])->fetchColumn();
    }

    /** Số món trên sàn đang ghép với món này - có thì không xoá hẳn (xoá sẽ làm món sàn mất ghép). */
    public function countChannelMaps(int $id): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM channel_product_maps WHERE product_id = ?', [$id])->fetchColumn();
    }

    /** @return array<string, int> trạng thái => số món */
    public function statusCounts(): array
    {
        $rows = Database::run('SELECT status, COUNT(*) FROM products GROUP BY status')->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    }

    // ------------------------------------------------------------------
    // Nhóm lựa chọn
    // ------------------------------------------------------------------

    /** @return ProductOption[] Các nhóm lựa chọn của món kèm lựa chọn (kể cả nhóm chưa có lựa chọn nào). */
    public function optionsOf(int $productId): array
    {
        $rows = Database::run(
            'SELECT o.id, o.name, o.min_select, o.max_select,
                    ch.id AS choice_id, ch.name AS choice_name, ch.price_delta, ch.is_available
               FROM product_options o LEFT JOIN product_option_choices ch ON ch.option_id = o.id
              WHERE o.product_id = ?
              ORDER BY o.id, ch.id',
            [$productId]
        )->fetchAll();

        $options = [];
        foreach ($rows as $r) {
            if (!isset($options[$r['id']])) {
                $options[$r['id']] = ProductOption::fromRow($r);
            }
            if ($r['choice_id'] !== null) {
                $options[$r['id']]->choices[] = ProductOptionChoice::fromRow([
                    'id'           => $r['choice_id'],
                    'name'         => $r['choice_name'],
                    'price_delta'  => $r['price_delta'],
                    'is_available' => $r['is_available'],
                ]);
            }
        }
        return array_values($options);
    }

    public function insertOption(int $productId, string $name, int $minSelect, int $maxSelect): int
    {
        Database::run(
            'INSERT INTO product_options (product_id, name, min_select, max_select) VALUES (?, ?, ?, ?)',
            [$productId, $name, $minSelect, $maxSelect]
        );
        return $this->lastInsertId();
    }

    public function updateOption(int $optionId, string $name, int $minSelect, int $maxSelect): void
    {
        Database::run(
            'UPDATE product_options SET name = ?, min_select = ?, max_select = ? WHERE id = ?',
            [$name, $minSelect, $maxSelect, $optionId]
        );
    }

    /** @param int[] $optionIds Xoá nhóm; các lựa chọn bên trong bị xoá theo. */
    public function deleteOptions(array $optionIds): void
    {
        if ($optionIds) {
            Database::run(
                'DELETE FROM product_options WHERE id IN (' . $this->placeholders($optionIds) . ')',
                array_values($optionIds)
            );
        }
    }

    public function insertChoice(int $optionId, string $name, int $priceDelta, bool $isAvailable): int
    {
        Database::run(
            'INSERT INTO product_option_choices (option_id, name, price_delta, is_available) VALUES (?, ?, ?, ?)',
            [$optionId, $name, $priceDelta, (int) $isAvailable]
        );
        return $this->lastInsertId();
    }

    public function updateChoice(int $choiceId, string $name, int $priceDelta, bool $isAvailable): void
    {
        Database::run(
            'UPDATE product_option_choices SET name = ?, price_delta = ?, is_available = ? WHERE id = ?',
            [$name, $priceDelta, (int) $isAvailable, $choiceId]
        );
    }

    /** @param int[] $choiceIds */
    public function deleteChoices(array $choiceIds): void
    {
        if ($choiceIds) {
            Database::run(
                'DELETE FROM product_option_choices WHERE id IN (' . $this->placeholders($choiceIds) . ')',
                array_values($choiceIds)
            );
        }
    }

    // ------------------------------------------------------------------
    // Giá riêng theo kênh bán
    // ------------------------------------------------------------------

    /** @return SalesChannel[] Các sàn (kênh loại platform) - nơi có thể đặt giá riêng. */
    public function platformChannels(): array
    {
        $rows = Database::run("SELECT * FROM sales_channels WHERE type = 'platform' ORDER BY id")->fetchAll();
        return array_map([SalesChannel::class, 'fromRow'], $rows);
    }

    /** @return array<int, int> id kênh => giá riêng của món trên kênh đó */
    public function channelPrices(int $productId): array
    {
        $rows = Database::run(
            'SELECT channel_id, price FROM product_channel_prices WHERE product_id = ?',
            [$productId]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    }

    public function setChannelPrice(int $productId, int $channelId, int $price): void
    {
        Database::run(
            'INSERT INTO product_channel_prices (product_id, channel_id, price) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE price = VALUES(price)',
            [$productId, $channelId, $price]
        );
    }

    public function deleteChannelPrice(int $productId, int $channelId): void
    {
        Database::run('DELETE FROM product_channel_prices WHERE product_id = ? AND channel_id = ?', [$productId, $channelId]);
    }

    // ------------------------------------------------------------------
    // Cập nhật giá hàng loạt
    // ------------------------------------------------------------------

    /**
     * Giá hiện tại của các món trong một danh mục (null: mọi danh mục).
     * $lock = true: khoá các dòng (FOR UPDATE) - chỉ dùng bên trong giao dịch áp dụng giá mới.
     *
     * @return array[] id, sku, name, price, price_old, category_name
     */
    public function pricesInCategory(?int $categoryId, bool $lock): array
    {
        $sql = 'SELECT p.id, p.sku, p.name, p.price, p.price_old, c.name AS category_name
                  FROM products p JOIN categories c ON c.id = p.category_id';
        $params = [];
        if ($categoryId !== null) {
            $sql     .= ' WHERE p.category_id = ?';
            $params[] = $categoryId;
        }
        $sql .= ' ORDER BY c.sort_order, c.id, p.id' . ($lock ? ' FOR UPDATE' : '');

        return Database::run($sql, $params)->fetchAll();
    }

    public function updatePrice(int $id, int $price, ?int $priceOld): void
    {
        Database::run('UPDATE products SET price = ?, price_old = ? WHERE id = ?', [$price, $priceOld, $id]);
    }
}
