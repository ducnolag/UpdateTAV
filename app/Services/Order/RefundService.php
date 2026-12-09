<?php
namespace App\Services\Order;

use App\Core\Events;
use App\Core\ValidationException;
use App\Models\Order;
use App\Models\Refund;
use App\Repositories\Order\OrderRepository;
use App\Repositories\Order\PaymentRepository;
use App\Repositories\Order\RefundRepository;
use App\Services\System\ActivityLog;

/**
 * Sổ hoàn tiền dùng chung của UC-2.16 (hoàn tiền đơn đã huỷ) và UC-4.10 (xử lý sự cố) - D-86.
 * Hệ thống chỉ GHI SỔ, không tự chuyển tiền.
 *
 *   Số còn được hoàn = số thực trả đã xác minh − đã hoàn − đang giữ (gồm chờ đối soát), tính chung mọi nguồn của một đơn.
 *
 * Vòng đời một khoản hoàn (Refund::STATUS_*):
 *   hold()    kiểm tra và GIỮ khoản dưới khoá theo đơn, cấp mã khoản hoàn TRƯỚC khi chi        -> "Đang giữ, chờ chi"
 *   resolve() xác nhận kết quả theo đúng mã khoản hoàn:
 *             'paid'     đã chi thành công  -> "Đã hoàn": ghi lịch sử đơn, cập nhật tổng đã hoàn và trạng thái tiền của đơn
 *             'unpaid'   xác nhận chưa chi  -> "Đã huỷ khoản giữ": trả lại hạn mức
 *             'unknown'  chưa rõ kết quả    -> "Chờ đối soát": vẫn giữ hạn mức, không chi lại; đối soát xong gọi lại 'paid' / 'unpaid'
 *   Xác nhận lặp (khoản đã có kết quả cuối) không ghi sổ lần hai.
 *
 * Mô-đun khác dùng:
 *   - Sự cố (UC-4.10): hold($orderId, $amount, 'bank', $note, $actorId, Refund::SOURCE_INCIDENT, $ticketId) rồi resolve();
 *     hoàn bằng điểm / mã (ghi thành công cùng lúc cấp điểm / mã): recordDone(..., 'points' | 'coupon', ...).
 *     Nghe sự kiện refund.changed để biết khoản của ticket đã có kết quả.
 *   - Thống kê (UC-7.5, D-89): RefundRepository::refundedOfCompletedOrders($from, $to, $channelId) = tổng ĐÃ hoàn của nhóm
 *     đơn hoàn tất; totalRefunded($orderId) = tổng đã hoàn của một đơn.
 */
class RefundService
{
    public const NOTE_MAX_LENGTH      = 200;
    public const REFERENCE_MAX_LENGTH = 255;

    /** Hình thức chi của UC-2.16 (chi bên ngoài hệ thống rồi xác nhận kết quả). */
    public const PAYOUT_METHODS = ['bank', 'momo', 'cash'];
    /** Hình thức ghi thành công ngay (UC-4.10: hoàn bằng điểm / mã giảm giá). */
    public const INSTANT_METHODS = ['points', 'coupon'];

    public const RESULT_PAID    = 'paid';
    public const RESULT_UNPAID  = 'unpaid';
    public const RESULT_UNKNOWN = 'unknown';

    /** Nhãn nút xác nhận kết quả chi (HĐ-2.16: Đã chi / Chưa chi / Chưa rõ). */
    public const RESULT_LABELS = [
        self::RESULT_PAID    => 'Đã chi',
        self::RESULT_UNPAID  => 'Chưa chi',
        self::RESULT_UNKNOWN => 'Chưa rõ',
    ];

    private RefundRepository $refunds;
    private OrderRepository $orders;
    private PaymentRepository $payments;

    public function __construct(?RefundRepository $refunds = null, ?OrderRepository $orders = null, ?PaymentRepository $payments = null)
    {
        $this->refunds  = $refunds ?? new RefundRepository();
        $this->orders   = $orders ?? new OrderRepository();
        $this->payments = $payments ?? new PaymentRepository();
    }

    // ------------------------------------------------------------------
    // Số liệu của một đơn
    // ------------------------------------------------------------------

    /** Đơn sàn: khách trả tiền cho sàn, hoàn qua sàn, tiệm không chi thêm (UC-2.16). */
    public function isPlatformOrder(Order $order): bool
    {
        return $order->paymentMethod === 'channel';
    }

    /**
     * Số khách THỰC TRẢ đã xác minh của đơn:
     *  - đơn trả trước (VietQR, mã QR của tiệm, VNPAY): tổng số thực nhận của các lần thanh toán đã ghi "Đã trả";
     *  - đơn COD đã thu / đơn tại quầy trả tiền mặt (không có dòng payments): tiền COD đã thu, không ghi thì tổng đơn;
     *  - đơn ĐÃ HUỶ mà tiền vẫn về tài khoản tiệm (giao dịch chưa khớp gắn với đơn, UC-4.10 "Tiền về cho đơn đã huỷ"):
     *    cộng thêm số tiền đó, vì là tiền thật tiệm đang giữ và phải trả lại khách;
     *  - đơn chưa ghi nhận tiền, đơn sàn: 0.
     */
    public function collected(Order $order): int
    {
        if ($this->isPlatformOrder($order)) {
            return 0;
        }
        $orphan   = $order->status === Order::STATUS_CANCELLED ? $this->payments->unmatchedTotalOfOrder($order->id) : 0;
        $verified = $this->payments->verifiedTotalOfOrder($order->id);
        if ($verified > 0) {
            return $verified + $orphan;
        }
        if ($order->isPrepaidTransfer() || !$order->hasReceivedMoney()) {
            return $orphan;
        }
        return ($order->codCollected ?? $order->total) + $orphan;
    }

    /**
     * Sổ tiền hoàn của một đơn.
     *
     * @return array{collected: int, refunded: int, held: int, remaining: int, platform: bool}
     *         collected: thực trả đã xác minh; refunded: đã hoàn; held: đang giữ (gồm chờ đối soát);
     *         remaining: còn được hoàn = collected − refunded − held
     */
    public function summary(Order $order): array
    {
        $collected = $this->collected($order);
        $totals    = $this->refunds->totalsOfOrder($order->id);
        return [
            'collected' => $collected,
            'refunded'  => $totals['refunded'],
            'held'      => $totals['held'],
            'remaining' => max(0, $collected - $totals['refunded'] - $totals['held']),
            'platform'  => $this->isPlatformOrder($order),
        ];
    }

    /** Tổng tiền ĐÃ hoàn (đã xác nhận chi thành công) của một đơn; không gồm khoản đang giữ / chờ đối soát. */
    public function totalRefunded(int $orderId): int
    {
        return $this->refunds->refundedOfOrder($orderId);
    }

    /** @return Refund[] Các khoản hoàn của đơn, cũ trước. */
    public function ofOrder(int $orderId): array
    {
        return $this->refunds->ofOrder($orderId);
    }

    // ------------------------------------------------------------------
    // Giữ khoản trước khi chi
    // ------------------------------------------------------------------

    /**
     * Kiểm tra và giữ một khoản hoàn dưới khoá theo đơn, cấp mã khoản hoàn trước khi chi (UC-2.16 bước 2).
     *
     * @param mixed       $amount   số tiền cần hoàn (số nguyên dương, không vượt số còn được hoàn)
     * @param string      $method   'bank' | 'momo' | 'cash'
     * @param string|null $note     ghi chú, tối đa 200 ký tự
     * @param string      $source   Refund::SOURCE_ORDER (UC-2.16: đơn phải đã huỷ) | Refund::SOURCE_INCIDENT (UC-4.10)
     * @param int|null    $sourceId id ticket sự cố khi nguồn là sự cố
     * @throws ValidationException không giữ được: đơn chưa huỷ, chưa có khoản thu xác minh, số tiền không dương / vượt số còn được hoàn
     */
    public function hold(int $orderId, $amount, string $method, ?string $note, int $actorId, string $source = Refund::SOURCE_ORDER, ?int $sourceId = null): Refund
    {
        if (!in_array($method, self::PAYOUT_METHODS, true)) {
            throw new ValidationException('Vui lòng chọn hình thức hoàn: chuyển khoản ngân hàng, MoMo hoặc tiền mặt.');
        }
        return $this->create($orderId, $amount, $method, $note, $actorId, $source, $sourceId, Refund::STATUS_HELD);
    }

    /**
     * Ghi một khoản hoàn THÀNH CÔNG NGAY (UC-4.10: hoàn bằng điểm / mã giảm giá, ghi cùng lúc cấp điểm / mã).
     * Gọi bên trong giao dịch cấp điểm / mã; vẫn kiểm tra hạn mức hoàn của đơn dưới khoá.
     *
     * @param string $method 'points' | 'coupon'
     * @throws ValidationException như hold()
     */
    public function recordDone(int $orderId, $amount, string $method, ?string $note, int $actorId, string $source = Refund::SOURCE_INCIDENT, ?int $sourceId = null): Refund
    {
        if (!in_array($method, self::INSTANT_METHODS, true)) {
            throw new ValidationException('Hình thức hoàn không hợp lệ.');
        }
        return $this->create($orderId, $amount, $method, $note, $actorId, $source, $sourceId, Refund::STATUS_REFUNDED);
    }

    private function create(int $orderId, $amount, string $method, ?string $note, int $actorId, string $source, ?int $sourceId, string $status): Refund
    {
        $amount = $this->amount($amount);
        $note   = $this->text($note, 'Ghi chú hoàn tiền', self::NOTE_MAX_LENGTH);
        if (!in_array($source, [Refund::SOURCE_ORDER, Refund::SOURCE_INCIDENT], true)) {
            throw new ValidationException('Nguồn khoản hoàn không hợp lệ.');
        }

        return $this->orders->transaction(function () use ($orderId, $amount, $method, $note, $actorId, $source, $sourceId, $status): Refund {
            // Khoá đơn: hai người cùng lập khoản hoàn cho một đơn không vượt được hạn mức
            $order = $this->orders->findByIdForUpdate($orderId);
            if ($order === null) {
                throw new ValidationException('Không tìm thấy đơn hàng.');
            }
            if ($this->isPlatformOrder($order)) {
                throw new ValidationException('Đơn sàn hoàn tiền qua sàn, tiệm không chi thêm tại tiệm.');
            }
            if ($source === Refund::SOURCE_ORDER && $order->status !== Order::STATUS_CANCELLED) {
                throw new ValidationException('Chỉ ghi nhận hoàn tiền cho đơn đã huỷ.');
            }
            $summary = $this->summary($order);
            if ($summary['collected'] < 1) {
                throw new ValidationException('Đơn này chưa có khoản thu nào đã xác minh nên không có gì để hoàn.');
            }
            if ($amount > $summary['remaining']) {
                throw new ValidationException('Số tiền hoàn vượt số còn được hoàn của đơn (' . money($summary['remaining']) . ').');
            }

            $now = date('Y-m-d H:i:s');
            $id  = null;
            for ($try = 0; $id === null; $try++) {
                if ($try >= 5) {
                    throw new \RuntimeException('Không sinh được mã khoản hoàn duy nhất.');
                }
                $id = $this->refunds->insert(self::newCode(), $order->id, $source, $sourceId, $amount, $method, $status, $note, $actorId, $now);
            }
            $refund = $this->refunds->find($id);

            if ($status === Refund::STATUS_REFUNDED) {
                $this->afterRefunded($order, $refund, $actorId, $now);
            } else {
                $this->orders->addHistory(
                    $order->id,
                    $order->status,
                    $actorId,
                    'Giữ khoản hoàn ' . $refund->code . ': ' . money($amount) . ' (' . $refund->methodLabel() . '), chờ chi' . ($note === null ? '' : ' - ' . $note),
                    $now
                );
                ActivityLog::record('refund.hold', 'order', $order->id, $order->code . ': giữ khoản hoàn ' . $refund->code . ' ' . money($amount) . ' (' . $refund->methodLabel() . ')');
                $this->dispatchChanged($order, $refund, $actorId);
            }
            return $this->refunds->find($id);
        });
    }

    // ------------------------------------------------------------------
    // Xác nhận kết quả chi
    // ------------------------------------------------------------------

    /**
     * Xác nhận kết quả chi của một khoản đã giữ, theo đúng mã khoản hoàn (UC-2.16 bước 4-5).
     * Xác nhận lặp cho khoản đã có kết quả cuối ("Đã hoàn" / "Đã huỷ khoản giữ") trả về hiện trạng, không ghi sổ lần hai.
     *
     * @param string      $result    RESULT_PAID | RESULT_UNPAID | RESULT_UNKNOWN
     * @param string|null $reference chứng từ / mã tham chiếu của lần chi (nếu có), tối đa 255 ký tự
     * @param bool        $isOwner   người xác nhận là chủ tiệm (khoản chuyển khoản của sự cố UC-4.10 chỉ chủ tiệm xác nhận)
     * @return array{refund: Refund, changed: bool} changed = false: khoản đã có kết quả từ trước, lần này không ghi gì
     * @throws ValidationException
     */
    public function resolve(int $refundId, string $result, ?string $reference, int $actorId, bool $isOwner): array
    {
        if (!isset(self::RESULT_LABELS[$result])) {
            throw new ValidationException('Kết quả chi không hợp lệ.');
        }
        $reference = $this->text($reference, 'Chứng từ / tham chiếu', self::REFERENCE_MAX_LENGTH);
        $found     = $refundId < 1 ? null : $this->refunds->find($refundId);
        if ($found === null) {
            throw new ValidationException('Không tìm thấy khoản hoàn.');
        }

        return $this->orders->transaction(function () use ($found, $result, $reference, $actorId, $isOwner): array {
            // Khoá đơn trước rồi mới khoá khoản hoàn (cùng thứ tự với lúc giữ khoản)
            $order  = $this->orders->findByIdForUpdate($found->orderId);
            $refund = $this->refunds->findForUpdate($found->id);
            if ($order === null || $refund === null) {
                throw new ValidationException('Không tìm thấy khoản hoàn.');
            }
            if (!$refund->isOpen()) {
                return ['refund' => $this->refunds->find($refund->id), 'changed' => false];      // xác nhận lặp
            }
            if (!$isOwner && $refund->source === Refund::SOURCE_INCIDENT && $refund->method !== 'cash') {
                throw new ValidationException('Khoản hoàn chuyển khoản của sự cố chỉ chủ tiệm chi và xác nhận kết quả.');
            }

            $now = date('Y-m-d H:i:s');
            if ($result === self::RESULT_UNKNOWN) {
                if ($refund->status === Refund::STATUS_RECONCILE) {
                    return ['refund' => $this->refunds->find($refund->id), 'changed' => false];
                }
                $this->refunds->transition($refund->id, [Refund::STATUS_HELD], Refund::STATUS_RECONCILE, $actorId, $now, $reference);
                $this->orders->addHistory($order->id, $order->status, $actorId, 'Khoản hoàn ' . $refund->code . ' (' . money($refund->amount) . ') chưa rõ kết quả chi: chờ đối soát, không chi lại', $now);
                ActivityLog::record('refund.reconcile', 'order', $order->id, $order->code . ': khoản hoàn ' . $refund->code . ' ' . money($refund->amount) . ' chờ đối soát');
            } elseif ($result === self::RESULT_UNPAID) {
                $this->refunds->transition($refund->id, [Refund::STATUS_HELD, Refund::STATUS_RECONCILE], Refund::STATUS_RELEASED, $actorId, $now, $reference);
                $this->orders->addHistory($order->id, $order->status, $actorId, 'Huỷ khoản giữ hoàn tiền ' . $refund->code . ' (' . money($refund->amount) . '): xác nhận chưa chi', $now);
                ActivityLog::record('refund.release', 'order', $order->id, $order->code . ': huỷ khoản giữ ' . $refund->code . ' ' . money($refund->amount) . ' (chưa chi)');
            } else {
                $this->refunds->transition($refund->id, [Refund::STATUS_HELD, Refund::STATUS_RECONCILE], Refund::STATUS_REFUNDED, $actorId, $now, $reference);
                $this->afterRefunded($order, $this->refunds->find($refund->id), $actorId, $now);
                return ['refund' => $this->refunds->find($refund->id), 'changed' => true];
            }
            $current = $this->refunds->find($refund->id);
            $this->dispatchChanged($order, $current, $actorId);
            return ['refund' => $current, 'changed' => true];
        });
    }

    /**
     * Một khoản vừa thành "Đã hoàn": ghi lịch sử đơn, tính lại trạng thái tiền của đơn theo tổng đã hoàn
     * (chỉ "Đã hoàn toàn bộ" khi tổng hoàn đủ số thực trả), ghi nhật ký và phát refund.changed.
     */
    private function afterRefunded(Order $order, Refund $refund, int $actorId, string $now): void
    {
        $collected = $this->collected($order);
        $refunded  = $this->refunds->refundedOfOrder($order->id);
        if ($order->hasReceivedMoney() && $refunded > 0) {
            $this->orders->setPaymentStatus($order->id, $collected > 0 && $refunded >= $collected ? 'refunded' : 'partial_refund');
        }
        $this->orders->addHistory(
            $order->id,
            $order->status,
            $actorId,
            'Đã hoàn ' . money($refund->amount) . ' cho khách (' . $refund->methodLabel() . ', mã ' . $refund->code . ')'
                . ($refund->reference === null ? '' : ', chứng từ: ' . $refund->reference)
                . '. Tổng đã hoàn ' . money($refunded) . ' / ' . money($collected),
            $now
        );
        ActivityLog::record('order.refund', 'order', $order->id, $order->code . ': đã hoàn ' . money($refund->amount) . ' (' . $refund->methodLabel() . ', mã ' . $refund->code . ')');
        $this->dispatchChanged($order, $refund, $actorId, $refunded, $collected);
    }

    private function dispatchChanged(Order $order, Refund $refund, int $actorId, ?int $refunded = null, ?int $collected = null): void
    {
        $refunded  = $refunded ?? $this->refunds->refundedOfOrder($order->id);
        $collected = $collected ?? $this->collected($order);
        Events::dispatch('refund.changed', [
            'refund_id'      => $refund->id,
            'code'           => $refund->code,
            'order_id'       => $order->id,
            'source'         => $refund->source,
            'source_id'      => $refund->sourceId,
            'amount'         => $refund->amount,
            'method'         => $refund->method,
            'status'         => $refund->status,
            'total_refunded' => $refunded,
            'fully_refunded' => $collected > 0 && $refunded >= $collected,
            'actor_id'       => $actorId,
        ]);
    }

    // ------------------------------------------------------------------
    // Sổ hoàn tiền (trang quản trị)
    // ------------------------------------------------------------------

    /**
     * Một trang của sổ hoàn tiền.
     *
     * @param string $status '' (tất cả) | 'open' (đang giữ + chờ đối soát) | một trạng thái của Refund::STATUS_LABELS
     * @return array{refunds: Refund[], status: string, total: int, page: int, totalPages: int, openCount: int}
     */
    public function ledger(string $status, int $page, int $perPage): array
    {
        $filter     = $status === 'open' || isset(Refund::STATUS_LABELS[$status]) ? $status : null;
        $total      = $this->refunds->count($filter);
        $totalPages = max(1, (int) ceil($total / max(1, $perPage)));
        $page       = min(max(1, $page), $totalPages);
        return [
            'refunds'    => $total === 0 ? [] : $this->refunds->search($filter, $perPage, ($page - 1) * $perPage),
            'status'     => $filter ?? '',
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'openCount'  => $this->refunds->openCount(),
        ];
    }

    /** Số khoản hoàn đang giữ hoặc chờ đối soát (huy hiệu ở menu). */
    public function openCount(): int
    {
        return $this->refunds->openCount();
    }

    // ------------------------------------------------------------------

    /** Mã khoản hoàn: "HT" + 8 chữ / số dễ đọc (bỏ 0, O, 1, I). */
    private static function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code     = 'HT';
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $code;
    }

    /** @param mixed $value */
    private function amount($value): int
    {
        if (is_string($value)) {
            $value = str_replace(['.', ',', ' ', '₫', 'đ'], '', trim($value));
        }
        if (is_int($value) || (is_string($value) && ctype_digit($value) && strlen($value) <= 10)) {
            $amount = (int) $value;
            if ($amount > 0) {
                return $amount;
            }
        }
        throw new ValidationException('Số tiền hoàn phải là số nguyên lớn hơn 0.');
    }

    /** Bỏ ký tự điều khiển, khoảng trắng thừa; chuỗi rỗng thành null; quá dài thì báo lỗi. */
    private function text(?string $text, string $label, int $max): ?string
    {
        $text = (string) $text;
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new ValidationException($label . ' chứa ký tự không hợp lệ.');
        }
        $text = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text));
        if (mb_strlen($text) > $max) {
            throw new ValidationException($label . ' tối đa ' . $max . ' ký tự.');
        }
        return $text === '' ? null : $text;
    }
}
