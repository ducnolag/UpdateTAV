<?php
namespace App\Services\Order;

use App\Core\Events;
use App\Core\ValidationException;
use App\Repositories\Order\CodHandoverRepository;
use App\Repositories\Order\OrderRepository;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * UC-2.20 Bàn giao tiền COD: người giao mang tiền các đơn COD đã giao xong về quầy, nhân viên đếm tiền và bấm "Đã nhận".
 * Mỗi đơn chỉ bàn giao một lần (khoá duy nhất cod_handover_orders.order_id); tiền thiếu / thừa phải có lý do.
 * Đơn COD đã tính "Đã thanh toán" từ lúc người giao báo giao thành công; tiền chỉ về quỹ khi quầy ghi phiếu ở đây.
 */
class CodHandoverService
{
    /** Câu báo khi có đơn trong danh sách gửi lên đã được bàn giao (người khác vừa bấm). */
    public const ALREADY_HANDED_OVER = 'Các đơn này đã được bàn giao.';

    private const NOTE_MAX_LENGTH = 200;

    private CodHandoverRepository $repo;
    private OrderRepository $orders;

    public function __construct(?CodHandoverRepository $repo = null, ?OrderRepository $orders = null)
    {
        $this->repo   = $repo ?? new CodHandoverRepository();
        $this->orders = $orders ?? new OrderRepository();
    }

    public static function perPage(): int
    {
        return max(1, Settings::int('cod_handovers_per_page'));
    }

    /**
     * Dữ liệu trang Tiền COD: danh sách người giao kèm tiền đang giữ, đơn chưa bàn giao của người đang chọn,
     * lịch sử bàn giao (lọc theo người đang chọn nếu có) và tiền còn treo.
     *
     * @return array{shippers: array, shipper: ?array, pending: array, expected: int, history: array, total: int,
     *               page: int, totalPages: int, outstanding: array, reasonMin: int}
     */
    public function overview(int $shipperId, int $page): array
    {
        $shippers = $this->repo->shippersWithHeld();
        $shipper  = null;
        foreach ($shippers as $row) {
            if ($row['id'] === $shipperId) {
                $shipper = $row;
            }
        }
        $pending = $shipper === null ? [] : $this->repo->pendingOrders($shipper['id']);

        $filterId   = $shipper === null ? null : $shipper['id'];
        $perPage    = self::perPage();
        $total      = $this->repo->countHistory($filterId);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);

        return [
            'shippers'    => $shippers,
            'shipper'     => $shipper,
            'pending'     => $pending,
            'expected'    => array_sum(array_column($pending, 'amount')),
            'history'     => $total === 0 ? [] : $this->repo->history($filterId, $perPage, ($page - 1) * $perPage),
            'total'       => $total,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'outstanding' => $this->repo->outstanding(),
            'reasonMin'   => max(1, Settings::int('order_reason_min_length')),
        ];
    }

    /**
     * Các đơn COD người giao đã giao xong mà chưa bàn giao, kèm tổng tiền phải nộp.
     *
     * @return array{orders: array, total: int}
     */
    public function pending(int $shipperId): array
    {
        $orders = $this->repo->pendingOrders($shipperId);
        return ['orders' => $orders, 'total' => array_sum(array_column($orders, 'amount'))];
    }

    /** Tổng tiền COD một người giao đang giữ (chưa bàn giao). */
    public function heldBy(int $shipperId): int
    {
        return $this->repo->heldBy($shipperId);
    }

    /**
     * Lịch sử bàn giao và tiền còn treo, cho trang Thống kê của chủ tiệm (UC-7.5).
     *
     * @return array{held: int, shortage: int, surplus: int}
     */
    public function outstanding(): array
    {
        return $this->repo->outstanding();
    }

    /**
     * Người giao còn giữ tiền COD thì chưa khoá được tài khoản (UC-2.20). Gọi trước khi khoá một tài khoản nội bộ.
     *
     * @throws ValidationException
     */
    public function assertNothingHeld(int $userId): void
    {
        $held = $this->repo->heldBy($userId);
        if ($held > 0) {
            throw new ValidationException(
                'Người giao này còn giữ ' . money($held) . ' tiền COD chưa bàn giao. Hãy nhận tiền ở trang Tiền COD trước khi khoá tài khoản.'
            );
        }
    }

    /**
     * Ghi phiếu bàn giao: quầy đã nhận $amount cho các đơn $orderIds của người giao.
     * Có đơn nào đã nằm trong phiếu khác (người khác vừa bấm) thì không ghi gì và báo "Các đơn này đã được bàn giao.".
     *
     * @param mixed $orderIds mảng id đơn gửi từ form
     * @param mixed $amount   số tiền thực nhận
     * @param mixed $note     lý do; bắt buộc khi thực nhận khác tổng phải nộp
     * @return array{id: int, expected: int, received: int, difference: int, orders: int}
     * @throws ValidationException
     */
    public function handover(int $shipperId, $orderIds, $amount, $note, int $staffId): array
    {
        $ids = [];
        foreach (is_array($orderIds) ? $orderIds : [] as $value) {
            if (is_string($value) && ctype_digit($value) && strlen($value) <= 10) {
                $ids[(int) $value] = (int) $value;
            } elseif (is_int($value) && $value > 0) {
                $ids[$value] = $value;
            }
        }
        if (!$ids) {
            throw new ValidationException('Không có đơn COD nào để bàn giao.');
        }
        $received = AdminInput::money($amount, 'số tiền thực nhận');
        $rawNote  = AdminInput::text($note, 'lý do chênh lệch', 0, self::NOTE_MAX_LENGTH);

        $slip = $this->orders->transaction(function () use ($shipperId, $ids, $received, $rawNote, $staffId): array {
            $this->repo->lockUser($shipperId);
            $shipper = $shipperId < 1 ? null : $this->repo->findUser($shipperId);
            if ($shipper === null) {
                throw new ValidationException('Không tìm thấy người giao hàng.');
            }
            // Khoá và kiểm tra từng đơn còn chưa có trong phiếu nào
            $pending  = $this->repo->pendingOrders($shipperId, true);
            $expected = 0;
            foreach ($ids as $id) {
                if (!isset($pending[$id])) {
                    throw new ValidationException(self::ALREADY_HANDED_OVER);
                }
                $expected += $pending[$id]['amount'];
            }

            $difference = $received - $expected;
            $min        = max(1, Settings::int('order_reason_min_length'));
            if ($difference !== 0 && mb_strlen($rawNote) < $min) {
                throw new ValidationException(
                    'Tiền thực nhận ' . ($difference < 0 ? 'thiếu ' : 'thừa ') . money(abs($difference))
                    . ' so với ' . money($expected) . ' phải nộp: vui lòng ghi lý do chênh lệch (từ ' . $min . ' đến ' . self::NOTE_MAX_LENGTH . ' ký tự).'
                );
            }

            $now        = date('Y-m-d H:i:s');
            $handoverId = $this->repo->insertHandover($shipperId, $staffId, $expected, $received, $difference, $rawNote === '' ? null : $rawNote, $now);
            foreach ($ids as $id) {
                if (!$this->repo->insertHandoverOrder($handoverId, $id, $pending[$id]['amount'])) {
                    throw new ValidationException(self::ALREADY_HANDED_OVER);
                }
            }

            Events::dispatch('cod.handed_over', [
                'handover_id' => $handoverId,
                'shipper_id'  => $shipperId,
                'received_by' => $staffId,
                'order_ids'   => array_values($ids),
                'expected'    => $expected,
                'received'    => $received,
                'difference'  => $difference,
                'note'        => $rawNote === '' ? null : $rawNote,
            ]);
            return [
                'id' => $handoverId, 'expected' => $expected, 'received' => $received, 'difference' => $difference,
                'orders' => count($ids), 'shipper_name' => $shipper['full_name'],
            ];
        });

        ActivityLog::record(
            'cod.handover',
            'cod_handover',
            $slip['id'],
            $slip['shipper_name'] . ': nhận ' . money($slip['received']) . ' / ' . money($slip['expected']) . ' của ' . $slip['orders'] . ' đơn'
            . ($slip['difference'] === 0 ? '' : ($slip['difference'] < 0 ? ', thiếu ' : ', thừa ') . money(abs($slip['difference'])))
        );
        return $slip;
    }

    /**
     * Một phiếu bàn giao kèm các đơn của phiếu (để in); null nếu không có.
     *
     * @return array{handover: array, orders: array[]}|null
     */
    public function slip(int $id): ?array
    {
        $handover = $id < 1 ? null : $this->repo->find($id);
        if ($handover === null) {
            return null;
        }
        return [
            'handover' => $handover,
            'orders'   => $this->repo->ordersOf($id),
            // Tên tiệm và số điện thoại in đầu phiếu, dùng chung với hoá đơn
            'shopTitle'  => Settings::get('receipt_title'),
            'shopPhones' => Settings::get('receipt_phones'),
        ];
    }
}
