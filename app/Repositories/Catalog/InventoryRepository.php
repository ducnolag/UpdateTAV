<?php
namespace App\Repositories\Catalog;


use App\Repositories\System\AdminRepository;
use App\Core\Database;

/**
 * Mọi câu lệnh SQL của mô-đun Kho: nhà cung cấp, nguyên liệu, định mức món, phiếu nhập, phiếu kiểm kho,
 * sổ kho (stock_movements), trừ kho theo đơn và giá vốn ước tính.
 *
 * Số lượng (DECIMAL(12,3)) đi vào/ra lớp này dưới dạng chuỗi "1.500" để không mất chính xác;
 * InventoryService đổi sang số nguyên phần nghìn để tính.
 *
 * Thứ tự khoá: các thao tác đổi tồn luôn khoá dòng nguyên liệu theo id TĂNG DẦN (lockIngredients, deductions theo
 * ORDER BY ingredient_id), nên phiếu nhập, kiểm kho và trừ kho theo đơn chạy cùng lúc không kẹt chéo nhau.
 * Trừ kho theo đơn chạy sau khi đã khoá dòng đơn; phiếu nhập/kiểm kho không đụng tới đơn nên không tạo vòng chờ.
 */
class InventoryRepository extends AdminRepository
{
    // ------------------------------------------------------------------
    // Nhà cung cấp
    // ------------------------------------------------------------------

    /** @return array[] id, name, phone, address, note, purchase_count (số phiếu nhập + yêu cầu nhập hàng) */
    public function suppliers(): array
    {
        return Database::run(
            'SELECT s.*, (SELECT COUNT(*) FROM purchase_orders p WHERE p.supplier_id = s.id)
                       + (SELECT COUNT(*) FROM stock_requests r WHERE r.supplier_id = s.id) AS purchase_count
               FROM suppliers s ORDER BY s.name, s.id'
        )->fetchAll();
    }

    public function findSupplier(int $id): ?array
    {
        $row = Database::run('SELECT * FROM suppliers WHERE id = ?', [$id])->fetch();
        return $row ?: null;
    }

    public function insertSupplier(string $name, ?string $phone, ?string $address, ?string $note): int
    {
        Database::run('INSERT INTO suppliers (name, phone, address, note) VALUES (?, ?, ?, ?)', [$name, $phone, $address, $note]);
        return $this->lastInsertId();
    }

    public function updateSupplier(int $id, string $name, ?string $phone, ?string $address, ?string $note): void
    {
        Database::run('UPDATE suppliers SET name = ?, phone = ?, address = ?, note = ? WHERE id = ?', [$name, $phone, $address, $note, $id]);
    }

    /** Nhà cung cấp đã có lịch sử (phiếu nhập hoặc yêu cầu nhập hàng, kể cả đang chờ duyệt) thì không xoá được. */
    public function supplierHasPurchases(int $id): bool
    {
        return (bool) Database::run(
            'SELECT (EXISTS (SELECT 1 FROM purchase_orders WHERE supplier_id = ?)
                  OR EXISTS (SELECT 1 FROM stock_requests WHERE supplier_id = ?))',
            [$id, $id]
        )->fetchColumn();
    }

    public function deleteSupplier(int $id): void
    {
        Database::run('DELETE FROM suppliers WHERE id = ?', [$id]);
    }

    // ------------------------------------------------------------------
    // Nguyên liệu
    // ------------------------------------------------------------------

    /** @return array[] id, name, unit, stock_qty, min_qty, avg_cost, recipe_count */
    public function ingredients(): array
    {
        return Database::run(
            'SELECT i.*, (SELECT COUNT(*) FROM product_ingredients pi WHERE pi.ingredient_id = i.id) AS recipe_count
               FROM ingredients i ORDER BY i.name, i.id'
        )->fetchAll();
    }

    public function findIngredient(int $id): ?array
    {
        $row = Database::run('SELECT * FROM ingredients WHERE id = ?', [$id])->fetch();
        return $row ?: null;
    }

    public function ingredientNameExists(string $name, ?int $exceptId = null): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM ingredients WHERE name = ? AND id <> ? LIMIT 1',
            [$name, $exceptId ?? 0]
        )->fetchColumn();
    }

    /** Nguyên liệu mới luôn bắt đầu với tồn 0 và giá vốn 0: tồn chỉ thay đổi qua phiếu nhập, kiểm kho hoặc bán hàng. */
    public function insertIngredient(string $name, string $unit, string $minQty): int
    {
        Database::run('INSERT INTO ingredients (name, unit, stock_qty, min_qty, avg_cost) VALUES (?, ?, 0, ?, 0)', [$name, $unit, $minQty]);
        return $this->lastInsertId();
    }

    public function updateIngredient(int $id, string $name, string $unit, string $minQty): void
    {
        Database::run('UPDATE ingredients SET name = ?, unit = ?, min_qty = ? WHERE id = ?', [$name, $unit, $minQty, $id]);
    }

    /** Nguyên liệu đã có lịch sử kho hoặc đang nằm trong định mức món thì không xoá được (giữ sổ kho). */
    public function ingredientInUse(int $id): bool
    {
        return (bool) Database::run(
            'SELECT (EXISTS (SELECT 1 FROM stock_movements WHERE ingredient_id = ?)
                  OR EXISTS (SELECT 1 FROM product_ingredients WHERE ingredient_id = ?)
                  OR EXISTS (SELECT 1 FROM purchase_order_items WHERE ingredient_id = ?)
                  OR EXISTS (SELECT 1 FROM stock_count_items WHERE ingredient_id = ?)
                  OR EXISTS (SELECT 1 FROM stock_request_items WHERE ingredient_id = ?))',
            [$id, $id, $id, $id, $id]
        )->fetchColumn();
    }

    public function deleteIngredient(int $id): void
    {
        Database::run('DELETE FROM ingredients WHERE id = ?', [$id]);
    }

    /**
     * Đọc và khoá các dòng nguyên liệu theo id tăng dần (thứ tự khoá thống nhất của mô-đun kho).
     *
     * @param int[] $ids
     * @return array<int, array> id => dòng nguyên liệu
     */
    public function lockIngredients(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);
        $rows = Database::run(
            'SELECT * FROM ingredients WHERE id IN (' . $this->placeholders($ids) . ') ORDER BY id FOR UPDATE',
            $ids
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['id']] = $row;
        }
        return $map;
    }

    /** Cộng/trừ tồn (số âm để trừ); tồn được phép âm - giao diện đánh dấu để nhân viên kiểm kho lại. */
    public function changeStock(int $id, string $delta): void
    {
        Database::run('UPDATE ingredients SET stock_qty = stock_qty + ? WHERE id = ?', [$delta, $id]);
    }

    public function setStock(int $id, string $qty): void
    {
        Database::run('UPDATE ingredients SET stock_qty = ? WHERE id = ?', [$qty, $id]);
    }

    public function setAvgCost(int $id, int $avgCost): void
    {
        Database::run('UPDATE ingredients SET avg_cost = ? WHERE id = ?', [$avgCost, $id]);
    }

    /** @return array[] Nguyên liệu sắp hết (tồn <= ngưỡng cảnh báo) hoặc đang âm, thiếu nhiều nhất trước. */
    public function lowStock(int $limit): array
    {
        return Database::run(
            'SELECT id, name, unit, stock_qty, min_qty FROM ingredients
              WHERE stock_qty <= min_qty
              ORDER BY (stock_qty < 0) DESC, (stock_qty - min_qty), name
              LIMIT ?',
            [$limit]
        )->fetchAll();
    }

    public function lowStockCount(): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM ingredients WHERE stock_qty <= min_qty')->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Sổ kho
    // ------------------------------------------------------------------

    /**
     * @param string $type    'in' | 'out' | 'adjust'
     * @param string $refType 'purchase' | 'order' | 'count' | 'manual'
     * @param string $qty     số lượng có dấu ("-0.250" khi giảm tồn)
     */
    public function insertMovement(int $ingredientId, string $type, string $qty, string $refType, ?int $refId, ?string $note, ?int $staffId, string $now): void
    {
        Database::run(
            'INSERT INTO stock_movements (ingredient_id, type, quantity, ref_type, ref_id, note, staff_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$ingredientId, $type, $qty, $refType, $refId, $note === null ? null : mb_substr($note, 0, 255), $staffId, $now]
        );
    }

    /** @return array[] Sổ kho của một nguyên liệu, mới nhất trước, kèm tên nhân viên và mã chứng từ. */
    public function ledger(int $ingredientId, int $limit, int $offset): array
    {
        return Database::run(
            "SELECT m.*, u.full_name AS staff_name,
                    CASE m.ref_type
                      WHEN 'purchase' THEN (SELECT code FROM purchase_orders WHERE id = m.ref_id)
                      WHEN 'count'    THEN (SELECT code FROM stock_counts WHERE id = m.ref_id)
                      WHEN 'order'    THEN (SELECT code FROM orders WHERE id = m.ref_id)
                    END AS ref_code
               FROM stock_movements m LEFT JOIN users u ON u.id = m.staff_id
              WHERE m.ingredient_id = ?
              ORDER BY m.id DESC
              LIMIT ? OFFSET ?",
            [$ingredientId, $limit, $offset]
        )->fetchAll();
    }

    public function ledgerCount(int $ingredientId): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM stock_movements WHERE ingredient_id = ?', [$ingredientId])->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Định mức món
    // ------------------------------------------------------------------

    /** @return array[] Mọi món (trừ món đã ẩn vẫn liệt kê) kèm số nguyên liệu trong định mức: id, name, status, category_name, recipe_count */
    public function productsWithRecipeCount(): array
    {
        return Database::run(
            'SELECT p.id, p.name, p.status, c.name AS category_name,
                    (SELECT COUNT(*) FROM product_ingredients pi WHERE pi.product_id = p.id) AS recipe_count
               FROM products p JOIN categories c ON c.id = p.category_id
              ORDER BY c.sort_order, c.id, p.name, p.id'
        )->fetchAll();
    }

    public function findProduct(int $id): ?array
    {
        $row = Database::run('SELECT id, name, status, price FROM products WHERE id = ?', [$id])->fetch();
        return $row ?: null;
    }

    /** @return array[] ingredient_id, quantity, name, unit, avg_cost */
    public function recipeOf(int $productId): array
    {
        return Database::run(
            'SELECT pi.ingredient_id, pi.quantity, i.name, i.unit, i.avg_cost
               FROM product_ingredients pi JOIN ingredients i ON i.id = pi.ingredient_id
              WHERE pi.product_id = ? ORDER BY i.name',
            [$productId]
        )->fetchAll();
    }

    /** @param array<int, string> $rows id nguyên liệu => số lượng cho 1 phần */
    public function replaceRecipe(int $productId, array $rows): void
    {
        Database::run('DELETE FROM product_ingredients WHERE product_id = ?', [$productId]);
        foreach ($rows as $ingredientId => $qty) {
            Database::run(
                'INSERT INTO product_ingredients (product_id, ingredient_id, quantity) VALUES (?, ?, ?)',
                [$productId, $ingredientId, $qty]
            );
        }
    }

    // ------------------------------------------------------------------
    // Trừ kho theo đơn
    // ------------------------------------------------------------------

    /**
     * Tổng nguyên liệu cần cho một đơn = định mức x số lượng của từng dòng, gộp theo nguyên liệu, id tăng dần.
     *
     * @return array[] ingredient_id, quantity (chuỗi, đã nhân số lượng món)
     */
    public function needsOfOrder(int $orderId): array
    {
        return Database::run(
            'SELECT pi.ingredient_id, SUM(pi.quantity * i.quantity) AS quantity
               FROM order_items i JOIN product_ingredients pi ON pi.product_id = i.product_id
              WHERE i.order_id = ?
              GROUP BY pi.ingredient_id
              ORDER BY pi.ingredient_id',
            [$orderId]
        )->fetchAll();
    }

    public function orderAlreadyDeducted(int $orderId): bool
    {
        return (bool) Database::run(
            "SELECT 1 FROM stock_movements WHERE ref_type = 'order' AND ref_id = ? LIMIT 1",
            [$orderId]
        )->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Phiếu nhập
    // ------------------------------------------------------------------

    /** Trả về id, hoặc null nếu mã phiếu đã tồn tại (nơi gọi sinh mã khác rồi thử lại). */
    public function insertPurchase(string $code, int $supplierId, ?int $staffId, int $total, ?string $note, string $now,
                                   string $status = 'approved', ?int $stockRequestId = null): ?int
    {
        try {
            Database::run(
                'INSERT INTO purchase_orders (code, supplier_id, staff_id, total, note, received_at, status, stock_request_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$code, $supplierId, $staffId, $total, $note, $now, $status, $stockRequestId]
            );
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return null;
            }
            throw $e;
        }
        return $this->lastInsertId();
    }

    public function insertPurchaseItem(int $purchaseId, int $ingredientId, string $qty, int $unitCost): void
    {
        Database::run(
            'INSERT INTO purchase_order_items (purchase_order_id, ingredient_id, quantity, unit_cost) VALUES (?, ?, ?, ?)',
            [$purchaseId, $ingredientId, $qty, $unitCost]
        );
    }

    /** Sửa phiếu bị từ chối để gửi duyệt lại: thay phần đầu phiếu, đưa về "Chờ duyệt", xoá kết quả duyệt cũ. */
    public function resubmitPurchase(int $id, int $supplierId, int $total, ?string $note, ?int $stockRequestId, string $now): void
    {
        Database::run(
            "UPDATE purchase_orders
                SET supplier_id = ?, total = ?, note = ?, stock_request_id = ?, received_at = ?,
                    status = 'pending', decided_by = NULL, decided_at = NULL, reject_reason = NULL
              WHERE id = ?",
            [$supplierId, $total, $note, $stockRequestId, $now, $id]
        );
    }

    public function deletePurchaseItems(int $purchaseId): void
    {
        Database::run('DELETE FROM purchase_order_items WHERE purchase_order_id = ?', [$purchaseId]);
    }

    /** Đọc và khoá dòng phiếu nhập (trong giao dịch duyệt / sửa phiếu). */
    public function lockPurchase(int $id): ?array
    {
        $row = Database::run('SELECT * FROM purchase_orders WHERE id = ? FOR UPDATE', [$id])->fetch();
        return $row ?: null;
    }

    /** @param string $status 'approved' | 'rejected' */
    public function setPurchaseDecision(int $id, string $status, ?int $deciderId, string $now, ?string $reason): void
    {
        Database::run(
            'UPDATE purchase_orders SET status = ?, decided_by = ?, decided_at = ?, reject_reason = ? WHERE id = ?',
            [$status, $deciderId, $now, $reason, $id]
        );
    }

    /** @return array[] id, code, supplier_name, staff_name, total, note, received_at, status, reject_reason, request_code, item_count */
    public function purchases(int $limit, int $offset): array
    {
        return Database::run(
            'SELECT p.*, s.name AS supplier_name, u.full_name AS staff_name, r.code AS request_code,
                    (SELECT COUNT(*) FROM purchase_order_items i WHERE i.purchase_order_id = p.id) AS item_count
               FROM purchase_orders p
               JOIN suppliers s ON s.id = p.supplier_id
               LEFT JOIN stock_requests r ON r.id = p.stock_request_id
               LEFT JOIN users u ON u.id = p.staff_id
              ORDER BY p.id DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        )->fetchAll();
    }

    public function purchaseCount(): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM purchase_orders')->fetchColumn();
    }

    public function findPurchase(int $id): ?array
    {
        $row = Database::run(
            'SELECT p.*, s.name AS supplier_name, s.phone AS supplier_phone, u.full_name AS staff_name,
                    d.full_name AS decider_name, r.code AS request_code
               FROM purchase_orders p
               JOIN suppliers s ON s.id = p.supplier_id
               LEFT JOIN users u ON u.id = p.staff_id
               LEFT JOIN users d ON d.id = p.decided_by
               LEFT JOIN stock_requests r ON r.id = p.stock_request_id
              WHERE p.id = ?',
            [$id]
        )->fetch();
        return $row ?: null;
    }

    /** @return array[] ingredient_id, name, unit, quantity, unit_cost, stock_qty, avg_cost (tồn và giá vốn hiện tại) */
    public function purchaseItems(int $purchaseId): array
    {
        return Database::run(
            'SELECT pi.ingredient_id, i.name, i.unit, pi.quantity, pi.unit_cost, i.stock_qty, i.avg_cost
               FROM purchase_order_items pi JOIN ingredients i ON i.id = pi.ingredient_id
              WHERE pi.purchase_order_id = ? ORDER BY pi.id',
            [$purchaseId]
        )->fetchAll();
    }

    // ------------------------------------------------------------------
    // Phiếu kiểm kho
    // ------------------------------------------------------------------

    public function insertCount(string $code, ?int $staffId, ?string $note, string $now, string $status = 'approved'): ?int
    {
        try {
            Database::run(
                'INSERT INTO stock_counts (code, staff_id, note, created_at, status) VALUES (?, ?, ?, ?, ?)',
                [$code, $staffId, $note, $now, $status]
            );
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return null;
            }
            throw $e;
        }
        return $this->lastInsertId();
    }

    public function insertCountItem(int $countId, int $ingredientId, string $systemQty, string $actualQty, ?string $reason): void
    {
        Database::run(
            'INSERT INTO stock_count_items (stock_count_id, ingredient_id, system_qty, actual_qty, reason) VALUES (?, ?, ?, ?, ?)',
            [$countId, $ingredientId, $systemQty, $actualQty, $reason]
        );
    }

    /** Đọc và khoá dòng phiếu kiểm kho (trong giao dịch duyệt). */
    public function lockCount(int $id): ?array
    {
        $row = Database::run('SELECT * FROM stock_counts WHERE id = ? FOR UPDATE', [$id])->fetch();
        return $row ?: null;
    }

    /** @param string $status 'approved' | 'rejected' */
    public function setCountDecision(int $id, string $status, ?int $deciderId, string $now, ?string $reason): void
    {
        Database::run(
            'UPDATE stock_counts SET status = ?, decided_by = ?, decided_at = ?, reject_reason = ? WHERE id = ?',
            [$status, $deciderId, $now, $reason, $id]
        );
    }

    /** @return array[] id, code, staff_name, note, created_at, status, reject_reason, item_count, diff_count */
    public function counts(int $limit, int $offset): array
    {
        return Database::run(
            'SELECT c.*, u.full_name AS staff_name,
                    (SELECT COUNT(*) FROM stock_count_items i WHERE i.stock_count_id = c.id) AS item_count,
                    (SELECT COUNT(*) FROM stock_count_items i WHERE i.stock_count_id = c.id AND i.actual_qty <> i.system_qty) AS diff_count
               FROM stock_counts c LEFT JOIN users u ON u.id = c.staff_id
              ORDER BY c.id DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        )->fetchAll();
    }

    public function countCount(): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM stock_counts')->fetchColumn();
    }

    public function findCount(int $id): ?array
    {
        $row = Database::run(
            'SELECT c.*, u.full_name AS staff_name, d.full_name AS decider_name
               FROM stock_counts c LEFT JOIN users u ON u.id = c.staff_id LEFT JOIN users d ON d.id = c.decided_by
              WHERE c.id = ?',
            [$id]
        )->fetch();
        return $row ?: null;
    }

    /** @return array[] ingredient_id, name, unit, system_qty, actual_qty, reason, avg_cost, stock_qty (tồn hiện tại) */
    public function countItems(int $countId): array
    {
        return Database::run(
            'SELECT ci.ingredient_id, i.name, i.unit, ci.system_qty, ci.actual_qty, ci.reason, i.avg_cost, i.stock_qty
               FROM stock_count_items ci JOIN ingredients i ON i.id = ci.ingredient_id
              WHERE ci.stock_count_id = ? ORDER BY ci.id',
            [$countId]
        )->fetchAll();
    }

    // ------------------------------------------------------------------
    // Tự chuyển "Tạm hết" / "Đang bán" theo tồn (UC-5.1, D-57, D-79)
    // ------------------------------------------------------------------

    /**
     * @param int[] $ingredientIds
     * @return int[] id các món có định mức dùng ít nhất một nguyên liệu trong danh sách
     */
    public function productIdsUsingIngredients(array $ingredientIds): array
    {
        if (!$ingredientIds) {
            return [];
        }
        $ids = Database::run(
            'SELECT DISTINCT product_id FROM product_ingredients WHERE ingredient_id IN (' . $this->placeholders($ingredientIds) . ')
              ORDER BY product_id',
            array_values($ingredientIds)
        )->fetchAll(\PDO::FETCH_COLUMN);
        return array_map('intval', $ids);
    }

    /**
     * @param int[] $productIds
     * @return array<int, array{name: string, status: string}> id món => tên, trạng thái
     */
    public function productStatuses(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }
        $rows = Database::run(
            'SELECT id, name, status FROM products WHERE id IN (' . $this->placeholders($productIds) . ')',
            array_values($productIds)
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['id']] = ['name' => $row['name'], 'status' => $row['status']];
        }
        return $map;
    }

    /**
     * Đưa trạng thái bán của các món về đúng mức đủ nguyên liệu cho MỘT phần, bằng hai câu UPDATE có điều kiện
     * (luôn xét trên số tồn mới nhất): món "Đang bán" có một nguyên liệu trong định mức tồn < lượng một phần -> "Tạm hết";
     * món "Tạm hết" không còn thiếu nguyên liệu nào -> "Đang bán". Không bao giờ đụng tới món "Đang ẩn".
     * Món chưa có định mức thì không bao giờ khớp điều kiện thiếu nên không tự chuyển "Tạm hết".
     *
     * @param int[] $productIds
     */
    public function syncProductAvailability(array $productIds): void
    {
        if (!$productIds) {
            return;
        }
        $in       = $this->placeholders($productIds);
        $ids      = array_values($productIds);
        $shortage = 'SELECT 1 FROM product_ingredients pi JOIN ingredients i ON i.id = pi.ingredient_id
                      WHERE pi.product_id = p.id AND i.stock_qty < pi.quantity';
        Database::run("UPDATE products p SET p.status = 'sold_out' WHERE p.status = 'available' AND p.id IN ($in) AND EXISTS ($shortage)", $ids);
        Database::run("UPDATE products p SET p.status = 'available' WHERE p.status = 'sold_out' AND p.id IN ($in) AND NOT EXISTS ($shortage)", $ids);
    }

    // ------------------------------------------------------------------
    // Giá vốn ước tính (định mức hiện tại x giá vốn bình quân hiện tại)
    // ------------------------------------------------------------------

    /**
     * Giá vốn ước tính từng dòng món của một đơn (chỉ món có định mức).
     *
     * @return array<int, int> id dòng order_items => giá vốn (đồng, làm tròn)
     */
    public function itemCostsOfOrder(int $orderId): array
    {
        $rows = Database::run(
            'SELECT i.id, ROUND(SUM(i.quantity * pi.quantity * g.avg_cost)) AS cost
               FROM order_items i
               JOIN product_ingredients pi ON pi.product_id = i.product_id
               JOIN ingredients g ON g.id = pi.ingredient_id
              WHERE i.order_id = ?
              GROUP BY i.id',
            [$orderId]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    }

    /**
     * Giá vốn và độ phủ định mức của các đơn hoàn tất được ghi chi tiết trong khoảng ngày (theo ngày đặt, như màn hình Thống kê).
     *
     * @return array{orders: int, item_revenue: int, covered_revenue: int, covered_orders: int, cogs: int, zero_cost_ingredients: int}
     */
    public function costSummary(string $from, string $to): array
    {
        $range = [$from . ' 00:00:00', $to];
        $base  = "FROM order_items i JOIN orders o ON o.id = i.order_id
                  WHERE o.status = 'completed' AND o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)";
        $hasRecipe = 'EXISTS (SELECT 1 FROM product_ingredients pi WHERE pi.product_id = i.product_id)';

        $all = Database::run("SELECT COUNT(DISTINCT o.id) AS orders, COALESCE(SUM(i.line_total), 0) AS revenue $base", $range)->fetch();
        $covered = Database::run(
            "SELECT COUNT(DISTINCT o.id) AS orders, COALESCE(SUM(i.line_total), 0) AS revenue $base AND $hasRecipe",
            $range
        )->fetch();
        $cogs = Database::run(
            "SELECT COALESCE(ROUND(SUM(i.quantity * pi.quantity * g.avg_cost)), 0)
               FROM order_items i
               JOIN orders o ON o.id = i.order_id
               JOIN product_ingredients pi ON pi.product_id = i.product_id
               JOIN ingredients g ON g.id = pi.ingredient_id
              WHERE o.status = 'completed' AND o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)",
            $range
        )->fetchColumn();
        $zero = Database::run(
            'SELECT COUNT(DISTINCT g.id) FROM ingredients g JOIN product_ingredients pi ON pi.ingredient_id = g.id WHERE g.avg_cost = 0'
        )->fetchColumn();

        return [
            'orders'                => (int) $all['orders'],
            'item_revenue'          => (int) $all['revenue'],
            'covered_orders'        => (int) $covered['orders'],
            'covered_revenue'       => (int) $covered['revenue'],
            'cogs'                  => (int) $cogs,
            'zero_cost_ingredients' => (int) $zero,
        ];
    }
}
