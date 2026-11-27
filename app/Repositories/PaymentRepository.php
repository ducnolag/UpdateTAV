<?php
namespace App\Repositories;

use App\Core\Database;
use App\Models\Payment;

/** Mọi câu lệnh SQL của thanh toán chuyển khoản: bảng payments và bank_transactions. */
class PaymentRepository
{
    public function create(int $orderId, string $method, string $transferContent, int $amount, string $expiresAt, string $now): int
    {
        Database::run(
            'INSERT INTO payments (order_id, method, transfer_content, amount, expires_at, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$orderId, $method, $transferContent, $amount, $expiresAt, $now]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    /** Yêu cầu thanh toán theo mã giao dịch phía website (vnp_TxnRef của VNPAY = transfer_content). */
    public function findByTxnRef(string $method, string $txnRef): ?Payment
    {
        if ($txnRef === '') {
            return null;
        }
        $row = Database::run('SELECT * FROM payments WHERE method = ? AND transfer_content = ?', [$method, $txnRef])->fetch();
        return $row ? Payment::fromRow($row) : null;
    }

    public function transferContentExists(string $transferContent): bool
    {
        return (bool) Database::run('SELECT 1 FROM payments WHERE transfer_content = ?', [$transferContent])->fetchColumn();
    }

    public function findById(int $id): ?Payment
    {
        $row = Database::run('SELECT * FROM payments WHERE id = ?', [$id])->fetch();
        return $row ? Payment::fromRow($row) : null;
    }

    /** Đọc và khoá dòng đến hết giao dịch: webhook, trang đơn và nhân viên có thể cùng lúc chạm vào một yêu cầu. */
    public function findByIdForUpdate(int $id): ?Payment
    {
        $row = Database::run('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$id])->fetch();
        return $row ? Payment::fromRow($row) : null;
    }

    /** Yêu cầu thanh toán mới nhất của đơn. */
    public function latestOfOrder(int $orderId): ?Payment
    {
        $row = Database::run('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$orderId])->fetch();
        return $row ? Payment::fromRow($row) : null;
    }

    /** Yêu cầu còn chờ tiền của đơn (mới nhất), null nếu không có. */
    public function pendingOfOrder(int $orderId): ?Payment
    {
        $row = Database::run(
            "SELECT * FROM payments WHERE order_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1",
            [$orderId]
        )->fetch();
        return $row ? Payment::fromRow($row) : null;
    }

    /** Yêu cầu đã nhận tiền của đơn (mới nhất), null nếu đơn chưa từng được trả qua chuyển khoản. */
    public function paidOfOrder(int $orderId): ?Payment
    {
        $row = Database::run(
            "SELECT * FROM payments WHERE order_id = ? AND status = 'paid' ORDER BY id DESC LIMIT 1",
            [$orderId]
        )->fetch();
        return $row ? Payment::fromRow($row) : null;
    }

    /**
     * Yêu cầu có nội dung chuyển khoản xuất hiện trong $normalizedContent (đã viết hoa, bỏ ký tự ngoài chữ và số).
     * Ưu tiên yêu cầu đang chờ. Không khoá dòng: nơi gọi khoá đơn trước rồi mới khoá yêu cầu,
     * cùng thứ tự với lúc đổi trạng thái đơn, để hai giao dịch không chờ chéo nhau.
     */
    public function findByContent(string $normalizedContent): ?Payment
    {
        $row = Database::run(
            "SELECT * FROM payments
              WHERE method = 'bank_qr' AND INSTR(?, transfer_content) > 0
              ORDER BY (status = 'pending') DESC, id DESC LIMIT 1",
            [$normalizedContent]
        )->fetch();
        return $row ? Payment::fromRow($row) : null;
    }

    /** Chỉ yêu cầu đang chờ mới chuyển sang đã thanh toán; trả về false nếu trạng thái đã đổi. */
    public function markPaid(int $id, string $paidAt, ?int $confirmedBy): bool
    {
        return Database::run(
            "UPDATE payments SET status = 'paid', paid_at = ?, confirmed_by = ? WHERE id = ? AND status = 'pending'",
            [$paidAt, $confirmedBy, $id]
        )->rowCount() === 1;
    }

    /** Ghi nhận đã hoàn tiền cho khách; chỉ yêu cầu đã nhận tiền mới hoàn được. */
    public function markRefunded(int $id, string $refundedAt, ?string $note): bool
    {
        return Database::run(
            "UPDATE payments SET status = 'refunded', refunded_at = ?, refund_note = ? WHERE id = ? AND status = 'paid'",
            [$refundedAt, $note, $id]
        )->rowCount() === 1;
    }

    public function markExpired(int $id): bool
    {
        return Database::run("UPDATE payments SET status = 'expired' WHERE id = ? AND status = 'pending'", [$id])->rowCount() === 1;
    }

    /** Đơn bị huỷ: mọi yêu cầu còn chờ của đơn hết hiệu lực, tiền chuyển muộn sẽ không tự khớp nữa. */
    public function expirePendingOfOrder(int $orderId): void
    {
        Database::run("UPDATE payments SET status = 'expired' WHERE order_id = ? AND status = 'pending'", [$orderId]);
    }

    /** Ghi nhận khách báo đã chuyển khoản (chỉ với yêu cầu còn chờ và chưa báo). */
    public function markCustomerNotified(int $id, string $now): bool
    {
        return Database::run(
            "UPDATE payments SET customer_notified_at = ? WHERE id = ? AND status = 'pending' AND customer_notified_at IS NULL",
            [$now, $id]
        )->rowCount() > 0;
    }

    /** @return int[] id các yêu cầu đang chờ đã quá hạn tại $now; $userId khác null thì chỉ lấy của khách đó. */
    public function overdueIds(string $now, ?int $userId = null, ?int $orderId = null): array
    {
        $sql    = "SELECT p.id FROM payments p JOIN orders o ON o.id = p.order_id
                    WHERE p.status = 'pending' AND p.customer_notified_at IS NULL AND p.expires_at < ?";
        $params = [$now];
        if ($userId !== null) {
            $sql     .= ' AND o.user_id = ?';
            $params[] = $userId;
        }
        if ($orderId !== null) {
            $sql     .= ' AND p.order_id = ?';
            $params[] = $orderId;
        }
        return array_map('intval', Database::run($sql . ' ORDER BY p.id', $params)->fetchAll(\PDO::FETCH_COLUMN));
    }

    // ------------------------------------------------------------------
    // Giao dịch ngân hàng báo về
    // ------------------------------------------------------------------

    /**
     * Ghi một giao dịch tiền vào. Trả về id dòng mới, hoặc null nếu giao dịch này đã được ghi trước đó
     * (khoá duy nhất provider + provider_txn_id) - khi đó nơi gọi không xử lý lại.
     */
    public function insertBankTransaction(string $provider, string $providerTxnId, int $amount, string $content, string $receivedAt, string $rawPayload): ?int
    {
        $stmt = Database::run(
            'INSERT INTO bank_transactions (provider, provider_txn_id, amount, content, received_at, raw_payload)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = id',
            [$provider, $providerTxnId, $amount, $content, $receivedAt, $rawPayload]
        );
        return $stmt->rowCount() === 1 ? (int) Database::pdo()->lastInsertId() : null;
    }

    /**
     * Đọc và khoá một giao dịch ngân hàng đến hết giao dịch CSDL (hai nhân viên không gắn cùng một giao dịch cho hai đơn).
     *
     * @return array{id: int, amount: int, content: ?string, received_at: string, payment_id: ?int}|null
     */
    public function findBankTransactionForUpdate(int $id): ?array
    {
        $row = Database::run(
            'SELECT id, amount, content, received_at, payment_id FROM bank_transactions WHERE id = ? FOR UPDATE',
            [$id]
        )->fetch();
        if (!$row) {
            return null;
        }
        return [
            'id'          => (int) $row['id'],
            'amount'      => (int) $row['amount'],
            'content'     => $row['content'],
            'received_at' => $row['received_at'],
            'payment_id'  => $row['payment_id'] === null ? null : (int) $row['payment_id'],
        ];
    }

    public function linkBankTransaction(int $bankTransactionId, int $paymentId): void
    {
        Database::run('UPDATE bank_transactions SET payment_id = ? WHERE id = ?', [$paymentId, $bankTransactionId]);
    }
}
