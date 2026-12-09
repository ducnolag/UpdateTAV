<?php
namespace App\Repositories\Catalog;

use App\Core\Database;
use App\Repositories\System\AdminRepository;

/** SQL của yêu cầu nhập hàng (stock_requests, stock_request_items; UC-5.8). Số lượng là chuỗi DECIMAL như InventoryRepository. */
class StockRequestRepository extends AdminRepository
{
    /** Trả về id, hoặc null nếu mã đã tồn tại (nơi gọi sinh mã khác rồi thử lại). */
    public function insert(string $code, int $supplierId, ?string $note, int $total, string $status, ?int $createdBy, string $now, ?int $decidedBy): ?int
    {
        try {
            Database::run(
                'INSERT INTO stock_requests (code, supplier_id, note, total, status, created_by, created_at, decided_by, decided_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$code, $supplierId, $note, $total, $status, $createdBy, $now, $decidedBy, $decidedBy === null ? null : $now]
            );
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return null;
            }
            throw $e;
        }
        return $this->lastInsertId();
    }

    public function insertItem(int $requestId, int $ingredientId, string $qty, int $unitCost): void
    {
        Database::run(
            'INSERT INTO stock_request_items (stock_request_id, ingredient_id, quantity, unit_cost) VALUES (?, ?, ?, ?)',
            [$requestId, $ingredientId, $qty, $unitCost]
        );
    }

    public function deleteItems(int $requestId): void
    {
        Database::run('DELETE FROM stock_request_items WHERE stock_request_id = ?', [$requestId]);
    }

    /** Sửa yêu cầu bị từ chối để gửi duyệt lại: đưa về "Chờ duyệt" và xoá kết quả duyệt cũ. */
    public function resubmit(int $id, int $supplierId, ?string $note, int $total, string $now): void
    {
        Database::run(
            "UPDATE stock_requests
                SET supplier_id = ?, note = ?, total = ?, created_at = ?, status = 'pending',
                    decided_by = NULL, decided_at = NULL, reject_reason = NULL
              WHERE id = ?",
            [$supplierId, $note, $total, $now, $id]
        );
    }

    public function find(int $id): ?array
    {
        $row = Database::run($this->select() . ' WHERE r.id = ?', [$id])->fetch();
        return $row ?: null;
    }

    /** Đọc và khoá dòng yêu cầu (trong giao dịch duyệt, sửa, hoặc áp phiếu nhập liên kết - D-87). */
    public function lock(int $id): ?array
    {
        $row = Database::run('SELECT * FROM stock_requests WHERE id = ? FOR UPDATE', [$id])->fetch();
        return $row ?: null;
    }

    /** @return array[] ingredient_id, name, unit, quantity, unit_cost, stock_qty, min_qty, avg_cost */
    public function items(int $requestId): array
    {
        return Database::run(
            'SELECT ri.ingredient_id, i.name, i.unit, ri.quantity, ri.unit_cost, i.stock_qty, i.min_qty, i.avg_cost
               FROM stock_request_items ri JOIN ingredients i ON i.id = ri.ingredient_id
              WHERE ri.stock_request_id = ? ORDER BY ri.id',
            [$requestId]
        )->fetchAll();
    }

    /** @return array[] Một trang yêu cầu, mới nhất trước, kèm số dòng và mã phiếu nhập đã áp. */
    public function page(int $limit, int $offset): array
    {
        return Database::run($this->select() . ' ORDER BY r.id DESC LIMIT ? OFFSET ?', [$limit, $offset])->fetchAll();
    }

    public function count(): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM stock_requests')->fetchColumn();
    }

    /** @return array[] Các yêu cầu "Đã duyệt" chưa nhập hàng: căn cứ để lập phiếu nhập (UC-5.5). */
    public function approved(): array
    {
        return Database::run($this->select() . " WHERE r.status = 'approved' ORDER BY r.id DESC")->fetchAll();
    }

    /** @param string $status 'approved' | 'rejected' */
    public function decide(int $id, string $status, int $deciderId, string $now, ?string $reason): void
    {
        Database::run(
            'UPDATE stock_requests SET status = ?, decided_by = ?, decided_at = ?, reject_reason = ? WHERE id = ?',
            [$status, $deciderId, $now, $reason, $id]
        );
    }

    /** Đóng yêu cầu thành "Đã nhập hàng" khi phiếu nhập liên kết được áp (cùng giao dịch cộng tồn, D-87). */
    public function markReceived(int $id, int $purchaseId, string $now): void
    {
        Database::run(
            "UPDATE stock_requests SET status = 'received', purchase_order_id = ?, received_at = ? WHERE id = ?",
            [$purchaseId, $now, $id]
        );
    }

    private function select(): string
    {
        return 'SELECT r.*, s.name AS supplier_name, u.full_name AS creator_name, d.full_name AS decider_name,
                       p.code AS purchase_code,
                       (SELECT COUNT(*) FROM stock_request_items i WHERE i.stock_request_id = r.id) AS item_count
                  FROM stock_requests r
                  JOIN suppliers s ON s.id = r.supplier_id
                  LEFT JOIN users u ON u.id = r.created_by
                  LEFT JOIN users d ON d.id = r.decided_by
                  LEFT JOIN purchase_orders p ON p.id = r.purchase_order_id';
    }
}
