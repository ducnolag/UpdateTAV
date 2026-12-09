<?php
namespace App\Repositories\Order;

use App\Core\Database;
use App\Models\Payment;

/** Mọi câu lệnh SQL của thanh toán trả trước (chuyển khoản, cổng VNPAY): bảng payments và bank_transactions. */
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

    /** Yêu cầu đã nhận tiền của đơn (mới nhất), null nếu đơn chưa từng được trả qua chuyển khoản / cổng thanh toán. */
    public function paidOfOrder(int $orderId): ?Payment
    {
        $row = Database::run(
            "SELECT * FROM payments WHERE order_id = ? AND status = 'paid' ORDER BY id DESC LIMIT 1",
            [$orderId]
        )->fetch();
        return $row ? Payment::fromRow($row) : null;
    }

    /** @return Payment[] Mọi lần yêu cầu thanh toán của đơn, cũ trước (kèm tên nhân viên đã xác nhận). */
    public function allOfOrder(int $orderId): array
    {
        $rows = Database::run(
            'SELECT p.*, u.full_name AS confirmed_by_name
               FROM payments p LEFT JOIN users u ON u.id = p.confirmed_by
              WHERE p.order_id = ? ORDER BY p.id',
            [$orderId]
        )->fetchAll();
        return array_map([Payment::class, 'fromRow'], $rows);
    }

    /** Số lần yêu cầu thanh toán đã tạo cho đơn (để đặt mã tham chiếu cho lần thử lại). */
    public function countOfOrder(int $orderId): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM payments WHERE order_id = ?', [$orderId])->fetchColumn();
    }

    /** Lần thanh toán thất bại gần nhất của đơn (cổng VNPAY báo không thành công), null nếu chưa có. */
    public function lastFailedOfOrder(int $orderId): ?Payment
    {
        $row = Database::run(
            "SELECT * FROM payments WHERE order_id = ? AND status = 'failed' ORDER BY id DESC LIMIT 1",
            [$orderId]
        )->fetch();
        return $row ? Payment::fromRow($row) : null;
    }

    /**
     * Tổng tiền thực thu đã xác minh của đơn qua các lần thanh toán trả trước (số thực nhận, kể cả phần khách trả dư).
     * Dòng cũ đã bấm "Đã hoàn tiền" (status 'refunded') vẫn là tiền đã thu; khoản hoàn tính riêng ở sổ hoàn tiền.
     */
    public function verifiedTotalOfOrder(int $orderId): int
    {
        return (int) Database::run(
            "SELECT COALESCE(SUM(COALESCE(received_amount, amount)), 0) FROM payments
              WHERE order_id = ? AND status IN ('paid', 'refunded')",
            [$orderId]
        )->fetchColumn();
    }

    /**
     * Tiền đã về tài khoản tiệm cho đơn nhưng KHÔNG được ghi nhận là thanh toán (giao dịch chưa khớp gắn với đơn:
     * tiền về sau hạn, đơn đã huỷ, chuyển thiếu...). Khi nhân viên khớp tay giao dịch vào một yêu cầu thanh toán
     * thì payment_id có giá trị và khoản đó chuyển sang verifiedTotalOfOrder(), không bị tính hai lần.
     */
    public function unmatchedTotalOfOrder(int $orderId): int
    {
        return (int) Database::run(
            'SELECT COALESCE(SUM(amount), 0) FROM bank_transactions
              WHERE order_id = ? AND payment_id IS NULL AND mismatch IS NOT NULL',
            [$orderId]
        )->fetchColumn();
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

    /**
     * Chỉ yêu cầu đang chờ mới chuyển sang đã thanh toán (ghi khoản thu đúng một lần); trả về false nếu trạng thái đã đổi.
     *
     * @param int $receivedAmount số tiền thực nhận đã xác minh (khách chuyển dư thì lớn hơn số phải trả)
     */
    public function markPaid(int $id, string $paidAt, ?int $confirmedBy, int $receivedAmount): bool
    {
        return Database::run(
            "UPDATE payments SET status = 'paid', paid_at = ?, confirmed_by = ?, received_amount = ? WHERE id = ? AND status = 'pending'",
            [$paidAt, $confirmedBy, $receivedAmount, $id]
        )->rowCount() === 1;
    }

    // ------------------------------------------------------------------
    // Cổng VNPAY (UC-2.7)
    // ------------------------------------------------------------------

    /** Ghi một lần chuyển khách sang cổng: tăng số lần tạo yêu cầu (phần đuôi của mã tham chiếu) và thời điểm. */
    public function markGatewayRequested(int $id, string $now): void
    {
        Database::run(
            'UPDATE payments SET gateway_attempts = gateway_attempts + 1, gateway_requested_at = ? WHERE id = ?',
            [$now, $id]
        );
    }

    /** Ghi mã giao dịch và mã kết quả cổng trả về cho một lần thanh toán. */
    public function setGatewayResult(int $id, ?string $txnNo, ?string $code): void
    {
        Database::run('UPDATE payments SET gateway_txn_no = ?, gateway_code = ? WHERE id = ?', [$txnNo, $code, $id]);
    }

    /** Cổng báo không thành công: chỉ yêu cầu đang chờ mới chuyển sang "Thất bại"; trả về false nếu trạng thái đã đổi. */
    public function markFailed(int $id, ?string $code, string $reason): bool
    {
        return Database::run(
            "UPDATE payments SET status = 'failed', gateway_code = ?, failure_reason = ? WHERE id = ? AND status = 'pending'",
            [$code, mb_substr($reason, 0, 255), $id]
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
     * Ghi cho một giao dịch chưa khớp: đơn mà hệ thống nhận ra (nếu có) và lý do không tự khớp
     * ('no_order' | 'underpaid' | 'late' | 'cancelled' | 'not_pending' | 'amount'), để nhân viên đối soát.
     */
    public function setBankTransactionMismatch(int $bankTransactionId, ?int $orderId, string $reason): void
    {
        Database::run('UPDATE bank_transactions SET order_id = ?, mismatch = ? WHERE id = ?', [$orderId, $reason, $bankTransactionId]);
    }

    /**
     * Các giao dịch tiền vào chưa khớp mà hệ thống nhận ra là của đơn này (chuyển thiếu, về sau hạn, về khi đơn đã huỷ...).
     *
     * @return array[] id, provider, amount, content, received_at, mismatch
     */
    public function mismatchedOfOrder(int $orderId): array
    {
        return Database::run(
            'SELECT id, provider, amount, content, received_at, mismatch
               FROM bank_transactions WHERE order_id = ? AND payment_id IS NULL ORDER BY id',
            [$orderId]
        )->fetchAll();
    }

    /**
     * Đơn mà hệ thống nhận ra và lý do chưa khớp của một nhóm giao dịch (trang Giao dịch chưa khớp).
     *
     * @param int[] $bankTransactionIds
     * @return array<int, array{mismatch: ?string, order_id: ?int, order_code: ?string, order_status: ?string}> theo id giao dịch
     */
    public function mismatchInfo(array $bankTransactionIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $bankTransactionIds)));
        if (!$ids) {
            return [];
        }
        $rows = Database::run(
            'SELECT b.id, b.mismatch, b.order_id, o.code AS order_code, o.status AS order_status
               FROM bank_transactions b LEFT JOIN orders o ON o.id = b.order_id
              WHERE b.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
            $ids
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['id']] = [
                'mismatch'     => $row['mismatch'],
                'order_id'     => $row['order_id'] === null ? null : (int) $row['order_id'],
                'order_code'   => $row['order_code'],
                'order_status' => $row['order_status'],
            ];
        }
        return $map;
    }

    /**
     * Đọc và khoá một giao dịch ngân hàng đến hết giao dịch CSDL (hai nhân viên không gắn cùng một giao dịch cho hai đơn).
     *
     * @return array{id: int, amount: int, content: ?string, received_at: string, payment_id: ?int, order_id: ?int, mismatch: ?string}|null
     */
    public function findBankTransactionForUpdate(int $id): ?array
    {
        $row = Database::run(
            'SELECT id, amount, content, received_at, payment_id, order_id, mismatch FROM bank_transactions WHERE id = ? FOR UPDATE',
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
            'order_id'    => $row['order_id'] === null ? null : (int) $row['order_id'],
            'mismatch'    => $row['mismatch'],
        ];
    }

    /** Gắn giao dịch vào yêu cầu thanh toán đã khớp (ghi luôn đơn của yêu cầu, xoá lý do chưa khớp). */
    public function linkBankTransaction(int $bankTransactionId, int $paymentId): void
    {
        Database::run(
            'UPDATE bank_transactions b JOIN payments p ON p.id = ?
                SET b.payment_id = p.id, b.order_id = p.order_id, b.mismatch = NULL
              WHERE b.id = ?',
            [$paymentId, $bankTransactionId]
        );
    }
}
