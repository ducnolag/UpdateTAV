<?php
namespace App\Repositories;

use App\Core\Database;

/**
 * Mọi câu lệnh SQL của giỏ hàng: đọc món và lựa chọn để tính giá,
 * đọc/ghi bảng carts (giỏ) và cart_items (chi tiết giỏ) của cả thành viên lẫn khách vãng lai.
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
            'SELECT p.id, p.name, p.slug, p.price, p.image_url, p.status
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
    // Giỏ hàng (bảng carts) và chi tiết giỏ (bảng cart_items)
    // ------------------------------------------------------------------

    public function cartIdOfUser(int $userId): ?int
    {
        $id = Database::run('SELECT id FROM carts WHERE user_id = ?', [$userId])->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** Giỏ của khách vãng lai theo bản băm của mã trong cookie. */
    public function cartIdByTokenHash(string $tokenHash): ?int
    {
        $id = Database::run('SELECT id FROM carts WHERE token_hash = ? AND user_id IS NULL', [$tokenHash])->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** Giỏ của thành viên; chưa có thì tạo. INSERT IGNORE + đọc lại để hai request đồng thời không tạo hai giỏ. */
    public function ensureUserCart(int $userId): int
    {
        Database::run('INSERT IGNORE INTO carts (user_id) VALUES (?)', [$userId]);
        return (int) $this->cartIdOfUser($userId);
    }

    public function createGuestCart(string $tokenHash): int
    {
        Database::run('INSERT INTO carts (token_hash) VALUES (?)', [$tokenHash]);
        return (int) Database::pdo()->lastInsertId();
    }

    /** @return array[] Chi tiết giỏ theo thứ tự thêm vào: product_id, choice_ids, quantity, note. */
    public function linesOfCart(int $cartId): array
    {
        return Database::run(
            'SELECT product_id, choice_ids, quantity, note FROM cart_items WHERE cart_id = ? ORDER BY id',
            [$cartId]
        )->fetchAll();
    }

    /**
     * Thêm dòng mới, hoặc cộng dồn số lượng nếu dòng (món + lựa chọn) đã có; không vượt quá $maxQuantity.
     * Ghi chú mới (nếu có) thay ghi chú cũ.
     */
    public function increaseLine(int $cartId, int $productId, string $choiceIds, int $quantity, ?string $note, int $maxQuantity): void
    {
        Database::run(
            'INSERT INTO cart_items (cart_id, product_id, choice_ids, quantity, note)
             VALUES (?, ?, ?, LEAST(?, ?), ?)
             ON DUPLICATE KEY UPDATE
                 quantity = LEAST(quantity + VALUES(quantity), ?),
                 note     = COALESCE(VALUES(note), note)',
            [$cartId, $productId, $choiceIds, $quantity, $maxQuantity, $note, $maxQuantity]
        );
        $this->touch($cartId);
    }

    public function setQuantity(int $cartId, int $productId, string $choiceIds, int $quantity): void
    {
        Database::run(
            'UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ? AND choice_ids = ?',
            [$quantity, $cartId, $productId, $choiceIds]
        );
        $this->touch($cartId);
    }

    /** Xoá MỘT chi tiết giỏ (dòng món). */
    public function deleteLine(int $cartId, int $productId, string $choiceIds): void
    {
        Database::run(
            'DELETE FROM cart_items WHERE cart_id = ? AND product_id = ? AND choice_ids = ?',
            [$cartId, $productId, $choiceIds]
        );
    }

    /** Xoá cả giỏ; chi tiết giỏ tự xoá theo (khoá ngoại ON DELETE CASCADE). */
    public function deleteCart(int $cartId): void
    {
        Database::run('DELETE FROM carts WHERE id = ?', [$cartId]);
    }

    /** Dọn giỏ của khách vãng lai bỏ quên quá $days ngày (cookie cũng đã hết hạn). @return int số giỏ đã xoá */
    public function purgeStaleGuestCarts(int $days): int
    {
        return Database::run(
            'DELETE FROM carts WHERE user_id IS NULL AND updated_at < NOW() - INTERVAL ? DAY',
            [$days]
        )->rowCount();
    }

    /** Ghi lại thời điểm giỏ được dùng (để biết giỏ vãng lai nào đã bị bỏ quên). */
    private function touch(int $cartId): void
    {
        Database::run('UPDATE carts SET updated_at = NOW() WHERE id = ?', [$cartId]);
    }

    /** Chạy nhiều câu lệnh trong một giao dịch: lỗi ở bất kỳ câu nào thì huỷ tất cả. */
    public function transaction(callable $work): void
    {
        $pdo = Database::pdo();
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
