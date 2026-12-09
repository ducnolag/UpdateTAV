<?php
namespace App\Repositories\Order;

use App\Core\Database;

/**
 * Mọi câu lệnh SQL của giỏ hàng: đọc món và lựa chọn để tính giá,
 * đọc/ghi bảng cart_items (giỏ của tài khoản) và guest_carts / guest_cart_items (giỏ của khách vãng lai, D-02).
 */
class CartRepository
{
    // ------------------------------------------------------------------
    // Dữ liệu món để kiểm tra và tính giá
    // ------------------------------------------------------------------

    /**
     * @param int[] $ids
     * @return array<int, array> Món theo id (kể cả món đang ẩn - nơi gọi tự quyết định cách xử lý).
     */
    public function productsByIds(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $rows = Database::run(
            // Món thuộc danh mục đã tắt được coi như đã ẩn (không trả về), giống trang sản phẩm
            'SELECT p.id, p.name, p.slug, p.price, p.image_url, p.status, p.portion_left
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE c.is_active = 1 AND p.id IN (' . $this->placeholders($ids) . ')',
            array_values($ids)
        )->fetchAll();

        $products = [];
        foreach ($rows as $row) {
            $products[(int) $row['id']] = $row;
        }
        return $products;
    }

    /**
     * Các nhóm lựa chọn (Độ cay, Size...) của từng món, kèm mọi lựa chọn trong nhóm.
     *
     * @param int[] $productIds
     * @return array<int, array<int, array{name: string, min: int, max: int, choices: array}>>
     *         [id món => [id nhóm => ['name', 'min', 'max', 'choices' => [id lựa chọn => ['name', 'delta', 'available']]]]]
     */
    public function optionGroupsByProductIds(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }
        // LEFT JOIN để nhóm bắt buộc mà chưa có lựa chọn nào vẫn được kiểm tra
        $rows = Database::run(
            'SELECT o.product_id, o.id AS option_id, o.name AS option_name, o.min_select, o.max_select,
                    c.id AS choice_id, c.name AS choice_name, c.price_delta, c.is_available
               FROM product_options o
               LEFT JOIN product_option_choices c ON c.option_id = o.id
              WHERE o.product_id IN (' . $this->placeholders($productIds) . ')
              ORDER BY o.id, c.id',
            array_values($productIds)
        )->fetchAll();

        $groups = [];
        foreach ($rows as $r) {
            $productId = (int) $r['product_id'];
            $optionId  = (int) $r['option_id'];
            if (!isset($groups[$productId][$optionId])) {
                $groups[$productId][$optionId] = [
                    'name'    => $r['option_name'],
                    'min'     => (int) $r['min_select'],
                    'max'     => (int) $r['max_select'],
                    'choices' => [],
                ];
            }
            if ($r['choice_id'] !== null) {
                $groups[$productId][$optionId]['choices'][(int) $r['choice_id']] = [
                    'name'      => $r['choice_name'],
                    'delta'     => (int) $r['price_delta'],
                    'available' => (bool) $r['is_available'],
                ];
            }
        }
        return $groups;
    }

    // ------------------------------------------------------------------
    // Các dòng của giỏ. $owner = ['user', id tài khoản] (bảng cart_items) hoặc ['guest', id giỏ khách] (bảng guest_cart_items)
    // ------------------------------------------------------------------

    /** @return array[] Các dòng theo thứ tự thêm vào giỏ: product_id, choice_ids, quantity, note. */
    public function linesOf(array $owner): array
    {
        [$table, $column, $id] = $this->scope($owner);
        return Database::run(
            "SELECT product_id, choice_ids, quantity, note FROM $table WHERE $column = ? ORDER BY id",
            [$id]
        )->fetchAll();
    }

    /**
     * Thêm dòng mới, hoặc cộng dồn số lượng nếu dòng (món + lựa chọn) đã có; không vượt quá $maxQuantity.
     * Ghi chú mới (nếu có) thay ghi chú cũ.
     */
    public function increaseLine(array $owner, int $productId, string $choiceIds, int $quantity, ?string $note, int $maxQuantity): void
    {
        [$table, $column, $id] = $this->scope($owner);
        Database::run(
            "INSERT INTO $table ($column, product_id, choice_ids, quantity, note)
             VALUES (?, ?, ?, LEAST(?, ?), ?)
             ON DUPLICATE KEY UPDATE
                 quantity = LEAST(quantity + VALUES(quantity), ?),
                 note     = COALESCE(VALUES(note), note)",
            [$id, $productId, $choiceIds, $quantity, $maxQuantity, $note, $maxQuantity]
        );
    }

    public function setQuantity(array $owner, int $productId, string $choiceIds, int $quantity): void
    {
        [$table, $column, $id] = $this->scope($owner);
        Database::run(
            "UPDATE $table SET quantity = ? WHERE $column = ? AND product_id = ? AND choice_ids = ?",
            [$quantity, $id, $productId, $choiceIds]
        );
    }

    public function deleteLine(array $owner, int $productId, string $choiceIds): void
    {
        [$table, $column, $id] = $this->scope($owner);
        Database::run(
            "DELETE FROM $table WHERE $column = ? AND product_id = ? AND choice_ids = ?",
            [$id, $productId, $choiceIds]
        );
    }

    public function clear(array $owner): void
    {
        [$table, $column, $id] = $this->scope($owner);
        Database::run("DELETE FROM $table WHERE $column = ?", [$id]);
    }

    /** Tên bảng và cột chủ giỏ là hằng trong mã (không lấy từ request). @return array{0: string, 1: string, 2: int} */
    private function scope(array $owner): array
    {
        return $owner[0] === 'guest'
            ? ['guest_cart_items', 'cart_id', (int) $owner[1]]
            : ['cart_items', 'user_id', (int) $owner[1]];
    }

    // ------------------------------------------------------------------
    // Giỏ của khách vãng lai (D-02): cookie giữ mã ngẫu nhiên, bảng guest_carts chỉ lưu bản băm của mã
    // ------------------------------------------------------------------

    /** Id giỏ khách theo bản băm của mã trong cookie; giỏ đổi lần cuối trước $notBefore coi như đã hết hạn (null). */
    public function guestCartId(string $tokenHash, string $notBefore): ?int
    {
        $id = Database::run(
            'SELECT id FROM guest_carts WHERE token_hash = ? AND updated_at >= ?',
            [$tokenHash, $notBefore]
        )->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function createGuestCart(string $tokenHash, string $now): int
    {
        Database::run('INSERT INTO guest_carts (token_hash, created_at, updated_at) VALUES (?, ?, ?)', [$tokenHash, $now, $now]);
        return (int) Database::pdo()->lastInsertId();
    }

    /** Ghi mốc "vừa đổi giỏ" để tính hạn giữ giỏ. */
    public function touchGuestCart(int $cartId, string $now): void
    {
        Database::run('UPDATE guest_carts SET updated_at = ? WHERE id = ?', [$now, $cartId]);
    }

    /** Xoá giỏ khách (các dòng xoá theo khoá ngoại). */
    public function deleteGuestCart(int $cartId): void
    {
        Database::run('DELETE FROM guest_carts WHERE id = ?', [$cartId]);
    }

    /** Dọn các giỏ khách đã quá hạn giữ (mỗi lần tối đa $limit giỏ để request của khách không bị chậm). */
    public function purgeGuestCarts(string $before, int $limit = 200): void
    {
        Database::run('DELETE FROM guest_carts WHERE updated_at < ? ORDER BY id LIMIT ?', [$before, $limit]);
    }

    /**
     * Chạy nhiều câu lệnh trong một giao dịch: lỗi ở bất kỳ câu nào thì huỷ tất cả.
     * Nếu đang ở trong một giao dịch khác thì chạy chung giao dịch đó (không mở lồng).
     */
    public function transaction(callable $work): void
    {
        $pdo = Database::pdo();
        if ($pdo->inTransaction()) {
            $work();
            return;
        }
        $pdo->beginTransaction();
        try {
            $work();
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private function placeholders(array $values): string
    {
        return implode(',', array_fill(0, count($values), '?'));
    }
}
