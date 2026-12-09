<?php
namespace App\Services\Shared;

use App\Models\Order;
use App\Repositories\Account\UserRepository;
use App\Repositories\Order\OrderRepository;
use App\Repositories\Order\PaymentRepository;
use App\Repositories\System\MailQueueRepository;
use App\Services\Order\InvoiceService;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * Hàng chờ gửi thư (bảng mail_queue; UC-2.8 biên nhận thanh toán, UC-2.12 email đổi trạng thái đơn).
 *
 * Cách dùng từ bất kỳ mô-đun nào, kể cả khi đang ở TRONG giao dịch CSDL (listener của App\Core\Events):
 *
 *   MailQueue::push('payment_receipt', ['payment_id' => 12], $orderId, 'receipt:12');
 *   MailQueue::push('order_status', ['status' => 'shipping'], $orderId, 'status:' . $orderId . ':shipping');
 *   MailQueue::pushRaw('khach@example.com', 'Tiêu đề', '<p>Nội dung HTML</p>', $orderId);
 *
 * - push() chỉ ghi một dòng vào hàng chờ (cùng giao dịch với nơi gọi): giao dịch bị huỷ thì thư cũng không còn, nên không bao giờ
 *   gửi thư cho việc chưa được lưu. Có khoá chống trùng thì mỗi khoá chỉ xếp một lần.
 * - Thư được gửi SAU KHI đã trả phản hồi (defer() ở app/helpers.php), lúc giao dịch đã lưu xong; lệnh
 *   `php bin/send-mail.php` gửi nốt các thư còn chờ (request bị ngắt giữa chừng, máy chủ khởi động lại).
 * - Gửi lỗi: KHÔNG gửi lại, chỉ ghi nhật ký thao tác và error_log; việc đã lưu (thanh toán, trạng thái đơn) không bị ảnh hưởng.
 *
 * Loại thư: 'payment_receipt' ['payment_id' => int] · 'order_status' ['status' => string] ·
 *           'raw' ['to' => string, 'subject' => string, 'html' => string, 'bcc' => string[]].
 */
class MailQueue
{
    /** Số thư tối đa gửi trong một lượt (sau một request hoặc một lần chạy lệnh). */
    private const BATCH = 50;

    /** Đã hẹn gửi sau khi trả phản hồi trong request này chưa (mỗi request chỉ hẹn một lần). */
    private static bool $flushScheduled = false;

    private MailQueueRepository $queue;
    private ?Mailer $mailer;

    public function __construct(?MailQueueRepository $queue = null, ?Mailer $mailer = null)
    {
        $this->queue  = $queue ?? new MailQueueRepository();
        $this->mailer = $mailer;
    }

    // ------------------------------------------------------------------
    // Xếp thư vào hàng chờ
    // ------------------------------------------------------------------

    /**
     * Xếp một thư vào hàng chờ và hẹn gửi sau khi request này trả phản hồi.
     *
     * @param string      $type      'payment_receipt' | 'order_status' | 'raw'
     * @param array       $payload   dữ liệu của thư (xem docblock của lớp)
     * @param int|null    $orderId   đơn hàng liên quan (null: thư không gắn đơn)
     * @param string|null $dedupeKey khoá chống xếp trùng, tối đa 100 ký tự (null: không chống trùng)
     * @return bool false nếu thư có cùng khoá chống trùng đã được xếp trước đó
     */
    public static function push(string $type, array $payload = [], ?int $orderId = null, ?string $dedupeKey = null): bool
    {
        $id = (new MailQueueRepository())->insert(
            $type,
            $dedupeKey,
            $orderId,
            (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            date('Y-m-d H:i:s')
        );
        if ($id !== null) {
            self::flushLater();
        }
        return $id !== null;
    }

    /** Xếp một thư đã dựng sẵn (tiêu đề + nội dung HTML). $bcc: địa chỉ nhận bản sao ẩn. */
    public static function pushRaw(string $to, string $subject, string $html, ?int $orderId = null, ?string $dedupeKey = null, array $bcc = []): bool
    {
        return self::push('raw', ['to' => $to, 'subject' => $subject, 'html' => $html, 'bcc' => array_values($bcc)], $orderId, $dedupeKey);
    }

    /** Các trạng thái đơn có gửi email cho khách (UC-2.12 bước 6): đã xác nhận, đang giao, hoàn tất, bị huỷ, giao thất bại. */
    public const STATUS_MAIL_STATUSES = [
        Order::STATUS_CONFIRMED, Order::STATUS_SHIPPING, Order::STATUS_COMPLETED, Order::STATUS_CANCELLED, Order::STATUS_FAILED,
    ];

    /**
     * Xếp email báo đơn vừa đổi sang trạng thái $status (UC-2.12). Không xếp khi: trạng thái không thuộc nhóm có gửi email,
     * đơn không gắn tài khoản có email (đơn tại quầy, đơn sàn), hoặc khách đã tắt email trạng thái trong hồ sơ
     * (thư huỷ đơn vẫn gửi). Mỗi trạng thái của một đơn chỉ gửi một lần.
     */
    public static function pushOrderStatus(int $orderId, string $status): bool
    {
        if (!in_array($status, self::STATUS_MAIL_STATUSES, true)) {
            return false;
        }
        $recipient = (new MailQueueRepository())->recipientOfOrder($orderId);
        if ($recipient === null || $recipient['email'] === '') {
            return false;
        }
        if (!$recipient['order_status_email'] && $status !== Order::STATUS_CANCELLED) {
            return false;
        }
        return self::push('order_status', ['status' => $status], $orderId, 'status:' . $orderId . ':' . $status);
    }

    /** Khách có đang nhận email báo trạng thái đơn không (thẻ "Thông báo" ở trang Tài khoản). */
    public function statusEmailEnabled(int $userId): bool
    {
        return $this->queue->orderStatusEmailOf($userId);
    }

    /** Khách bật / tắt email báo trạng thái đơn trong hồ sơ (UC-2.12). */
    public function setStatusEmailEnabled(int $userId, bool $enabled): void
    {
        $this->queue->setOrderStatusEmail($userId, $enabled);
    }

    /** Hẹn gửi các thư đang chờ sau khi request trả phản hồi (lúc đó giao dịch của request đã lưu xong hoặc đã huỷ). */
    public static function flushLater(): void
    {
        if (self::$flushScheduled) {
            return;
        }
        self::$flushScheduled = true;
        defer(static function (): void {
            (new self())->process();
        });
    }

    // ------------------------------------------------------------------
    // Gửi thư đang chờ
    // ------------------------------------------------------------------

    /**
     * Gửi các thư đang chờ, cũ trước. Mỗi thư chỉ một tiến trình nhận gửi; gửi lỗi thì ghi nhật ký và không gửi lại.
     *
     * @return array{sent: int, failed: int, skipped: int}
     */
    public function process(int $limit = self::BATCH): array
    {
        $result = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
        foreach ($this->queue->pendingIds($limit) as $id) {
            $row = $this->queue->claim($id);
            if ($row === null) {
                continue;       // tiến trình khác đã nhận thư này
            }
            $orderId = $row['order_id'] === null ? null : (int) $row['order_id'];
            $payload = json_decode((string) $row['payload'], true);
            $payload = is_array($payload) ? $payload : [];
            try {
                $skip = $this->deliver((string) $row['type'], $payload, $orderId);
            } catch (\Throwable $e) {
                $this->queue->finish($id, 'failed', $e->getMessage(), date('Y-m-d H:i:s'));
                $this->logFailure((string) $row['type'], $orderId, $e);
                $result['failed']++;
                continue;
            }
            $this->queue->finish($id, $skip === null ? 'sent' : 'skipped', $skip, date('Y-m-d H:i:s'));
            $result[$skip === null ? 'sent' : 'skipped']++;
        }
        return $result;
    }

    /** Số thư còn chờ gửi. */
    public function pendingCount(): int
    {
        return $this->queue->countByStatus('pending');
    }

    /**
     * Gửi một thư theo loại.
     *
     * @return string|null null: đã gửi; chuỗi: lý do bỏ, không gửi
     * @throws \Throwable khi máy chủ thư báo lỗi
     */
    private function deliver(string $type, array $payload, ?int $orderId): ?string
    {
        if ($type === 'raw') {
            $to = is_string($payload['to'] ?? null) ? trim($payload['to']) : '';
            if ($to === '') {
                return 'Thư không có địa chỉ nhận';
            }
            $this->mailer()->send($to, (string) ($payload['subject'] ?? ''), (string) ($payload['html'] ?? ''), ['bcc' => (array) ($payload['bcc'] ?? [])]);
            return null;
        }

        $orders = new OrderRepository();
        $order  = $orderId === null ? null : $orders->findById($orderId);
        if ($order === null) {
            return 'Không tìm thấy đơn hàng';
        }
        // Đơn không gắn tài khoản (đơn tại quầy, đơn sàn) hoặc tài khoản không có email: không gửi
        $user = $order->userId === null ? null : (new UserRepository())->findById($order->userId);
        $to   = $user === null ? '' : trim($user->email);
        if ($to === '') {
            return 'Đơn không gắn tài khoản có email';
        }

        if ($type === 'payment_receipt') {
            return $this->deliverReceipt($order, $to, (int) ($payload['payment_id'] ?? 0));
        }
        if ($type === 'order_status') {
            $status = (string) ($payload['status'] ?? '');
            if (!isset(Order::STATUS_LABELS[$status])) {
                return 'Trạng thái đơn không hợp lệ';
            }
            $this->mailer()->sendOrderStatus($to, $order, $status);
            return null;
        }
        return 'Loại thư không được hỗ trợ: ' . $type;
    }

    /** UC-2.8: kiểm tra ghi nhận tiền còn hiệu lực, dựng thư kèm hoá đơn, gửi cho khách và bản sao ẩn cho chủ tiệm. */
    private function deliverReceipt(Order $order, string $to, int $paymentId): ?string
    {
        $payment = $paymentId < 1 ? null : (new PaymentRepository())->findById($paymentId);
        if ($payment === null || $payment->orderId !== $order->id || !$payment->isPaid()) {
            return 'Ghi nhận thanh toán không còn hiệu lực';
        }
        // Địa chỉ nhận bản sao lấy theo cấu hình, trống thì dùng email cửa hàng (D-35)
        $copyTo = trim(Settings::get('receipt_copy_email'));
        if ($copyTo === '') {
            $copyTo = trim(Settings::get('store_email'));
        }
        $invoice = (new InvoiceService())->attachmentFor($order, $payment);
        $this->mailer()->sendPaymentReceipt($to, $order, $payment, $copyTo === '' ? null : $copyTo, $invoice);
        return null;
    }

    /** Gửi lỗi: chỉ ghi nhật ký (nhật ký thao tác + error_log); việc đã lưu không bị ảnh hưởng. */
    private function logFailure(string $type, ?int $orderId, \Throwable $e): void
    {
        $code = '';
        try {
            $order = $orderId === null ? null : (new OrderRepository())->findById($orderId);
            $code  = $order === null ? '' : ' đơn ' . $order->code;
        } catch (\Throwable $ignored) {
            // CSDL lỗi thì vẫn ghi được error_log bên dưới
        }
        if ($type === 'payment_receipt') {
            $action  = 'mail.receipt_failed';
            $message = 'Không gửi được thư biên nhận' . $code;
        } elseif ($type === 'order_status') {
            $action  = 'mail.status_failed';
            $message = 'Không gửi được email trạng thái' . $code;
        } else {
            $action  = 'mail.failed';
            $message = 'Không gửi được thư' . $code;
        }
        error_log('[thu] ' . $message . ': ' . $e->getMessage());
        ActivityLog::record($action, $orderId === null ? null : 'order', $orderId, $message . ': ' . $e->getMessage());
    }

    private function mailer(): Mailer
    {
        return $this->mailer ?? ($this->mailer = new Mailer());
    }
}
