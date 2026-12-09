<?php
namespace App\Services\Order;

use App\Core\Events;
use App\Core\ValidationException;
use App\Models\Order;
use App\Repositories\Order\DeliveryRepository;
use App\Repositories\Order\OrderRepository;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * Giao hàng của đơn web giao tận nơi:
 *  - UC-2.17 Phân công người giao: người giao đang làm ca, giới hạn số đơn mỗi người, đổi người trước khi lấy hàng;
 *  - UC-2.18 Nhận và giao đơn: người giao chỉ thấy và thao tác đơn của mình ("Đã lấy hàng", "Giao thành công",
 *    "Giao thất bại" kèm lý do), tiền COD đang giữ và nhắc nộp tiền khi vượt ngưỡng.
 *
 * Lớp này KHÔNG tự đổi trạng thái đơn: mọi bước chuyển đi qua OrderService để luật vòng đời đơn chỉ nằm ở một nơi.
 * Các con số (giới hạn đơn, ngưỡng tiền) là tham số ở config/settings/qt2_giao_hang.php (D-25, D-27).
 */
class DeliveryService
{
    /** Lý do giao thất bại người giao chọn (UC-2.18); "Khác" phải ghi rõ. */
    public const FAIL_REASONS = [
        'unreachable'   => 'Không liên lạc được',
        'refused'       => 'Khách từ chối nhận',
        'wrong_address' => 'Sai địa chỉ',
        'other'         => 'Khác',
    ];
    public const FAIL_REASON_OTHER = 'other';

    /** Câu báo khi người giao mở / thao tác đơn không phải của mình (UC-2.18). */
    public const NOT_FOUND = 'Không tìm thấy đơn.';

    private const NOTE_MAX_LENGTH = 200;

    /** Hãng tài xế ngoài nhân viên chọn khi chuyển đơn (UC-2.17): Grab, ShopeeFood, Be, Khác. */
    public const EXTERNAL_CARRIERS = Order::EXTERNAL_CARRIERS;

    private const DRIVER_NAME_MAX_LENGTH = 100;

    private DeliveryRepository $repo;
    private OrderRepository $orders;
    private OrderService $orderService;

    public function __construct(?DeliveryRepository $repo = null, ?OrderRepository $orders = null, ?OrderService $orderService = null)
    {
        $this->repo         = $repo ?? new DeliveryRepository();
        $this->orders       = $orders ?? new OrderRepository();
        $this->orderService = $orderService ?? new OrderService($this->orders);
    }

    /** Số đơn chưa giao xong tối đa mỗi người giao được cầm (tham số "delivery_max_active_orders", mặc định 3). */
    public static function maxActiveOrders(): int
    {
        return max(1, Settings::int('delivery_max_active_orders'));
    }

    /** Ngưỡng tiền COD đang giữ để nhắc nộp tiền (tham số "delivery_cod_reminder_threshold", mặc định 2.000.000đ). */
    public static function codReminderThreshold(): int
    {
        return max(0, Settings::int('delivery_cod_reminder_threshold'));
    }

    public static function failReasonLabel(?string $reason, ?string $note = null): string
    {
        $label = self::FAIL_REASONS[$reason] ?? (string) $reason;
        return $note !== null && $note !== '' ? $label . ': ' . $note : $label;
    }

    // ------------------------------------------------------------------
    // UC-2.17 Phân công người giao
    // ------------------------------------------------------------------

    /**
     * Người giao đang làm ca kèm số đơn mỗi người đang cầm; 'full' = đã đủ số đơn cho phép.
     *
     * @return array<int, array{id: int, full_name: string, phone: ?string, active_orders: int, shift_started_at: string, full: bool}>
     */
    public function shippersOnShift(): array
    {
        $max  = self::maxActiveOrders();
        $list = [];
        foreach ($this->repo->shippersOnShift() as $shipper) {
            $list[] = $shipper + ['full' => $shipper['active_orders'] >= $max];
        }
        return $list;
    }

    /** @return array[] Sổ phân công của đơn (xem DeliveryRepository::assignmentsOf). */
    public function assignmentsOf(int $orderId): array
    {
        return $this->repo->assignmentsOf($orderId);
    }

    /**
     * Phân công (hoặc đổi) người giao của quán cho đơn giao tận nơi đang "Đang chuẩn bị".
     * Đã lấy hàng ("Đang giao") thì không đổi được nữa. Mọi lần phân công / đổi người được ghi nhật ký.
     *
     * @throws ValidationException
     */
    public function assign(int $orderId, int $shipperId, int $staffId): Order
    {
        $changed = false;
        $name    = '';
        $order   = $this->orders->transaction(function () use ($orderId, $shipperId, $staffId, &$changed, &$name): Order {
            $order = $this->lockAssignable($orderId);
            if ($order->shipperId === $shipperId) {
                throw new ValidationException('Đơn đang được phân công cho người giao này rồi.');
            }
            // Khoá tài khoản người giao: hai nhân viên cùng phân công cho một người phải chạy lần lượt để đếm đúng số đơn
            $this->repo->lockUser($shipperId);
            $shipper = $shipperId < 1 ? null : $this->repo->findShipper($shipperId);
            if ($shipper === null || $shipper['status'] !== 'active') {
                throw new ValidationException('Không tìm thấy người giao hàng.');
            }
            if ($this->repo->openShiftStart($shipperId) === null) {
                throw new ValidationException('Người giao này hiện không làm ca.');
            }
            if ($this->repo->countActiveOrders($shipperId, $order->id) >= self::maxActiveOrders()) {
                throw new ValidationException('Người này đang giao đủ số đơn cho phép.');
            }
            $changed = $order->hasCourier();
            $name    = $shipper['full_name'];
            $this->writeAssignment($order, $shipperId, false, $staffId);
            return $this->orders->findById($order->id);
        });

        ActivityLog::record(
            $changed ? 'delivery.reassign' : 'delivery.assign',
            'order',
            $order->id,
            $order->code . ': ' . ($changed ? 'đổi người giao sang ' : 'phân công cho ') . $name
        );
        return $order;
    }

    /**
     * Không có người giao nào làm ca: chuyển đơn sang tài xế ngoài (UC-2.17) - nhân viên đặt một tài xế Grab / ShopeeFood / Be
     * rồi nhờ chuyển. Tài xế ngoài không có tài khoản, nên các bước giao của đơn này do nhân viên bấm ở trang quản trị.
     * Phí thuê tài xế là chi phí của tiệm: ghi riêng, KHÔNG cộng vào tổng tiền của khách.
     *
     * @param mixed $carrier     hãng, khoá của EXTERNAL_CARRIERS (bắt buộc)
     * @param mixed $driverName  tên tài xế (không bắt buộc, sửa được sau bằng updateExternalDriver())
     * @param mixed $driverPhone số điện thoại tài xế (không bắt buộc)
     * @param mixed $fee         phí thuê tài xế, đồng, >= 0 (để trống: bổ sung sau, trước khi đơn hoàn tất)
     * @throws ValidationException
     */
    public function assignExternal(int $orderId, int $staffId, $carrier, $driverName = null, $driverPhone = null, $fee = null): Order
    {
        $driver  = $this->validateExternalDriver($carrier, $driverName, $driverPhone, $fee);
        $changed = false;
        $order   = $this->orders->transaction(function () use ($orderId, $staffId, $driver, &$changed): Order {
            $order = $this->lockAssignable($orderId);
            if ($order->externalDriver) {
                throw new ValidationException('Đơn đã được chuyển cho tài xế ngoài rồi. Sửa hãng, tài xế hoặc phí thuê ở phần "Tài xế ngoài".');
            }
            if ($this->repo->shippersOnShift()) {
                throw new ValidationException('Đang có người giao làm ca. Hãy phân công cho người giao của quán.');
            }
            $changed = $order->hasCourier();
            $this->writeAssignment($order, null, true, $staffId, $driver);
            return $this->orders->findById($order->id);
        });

        ActivityLog::record(
            $changed ? 'delivery.reassign' : 'delivery.assign',
            'order',
            $order->id,
            $order->code . ': chuyển cho tài xế ngoài - ' . $this->describeExternalDriver($driver)
        );
        return $order;
    }

    /**
     * Sửa thông tin tài xế ngoài của lần giao hiện tại (hãng, tên, số điện thoại, phí thuê): sau khi đặt xe mới biết tài xế,
     * phí thuê có thể bổ sung cho tới trước khi đơn hoàn tất (đơn "Giao thất bại" chưa xử lý vẫn sửa được).
     *
     * @throws ValidationException
     */
    public function updateExternalDriver(int $orderId, int $staffId, $carrier, $driverName, $driverPhone, $fee): Order
    {
        $driver = $this->validateExternalDriver($carrier, $driverName, $driverPhone, $fee);
        $order  = $this->orders->transaction(function () use ($orderId, $driver): Order {
            $order = $orderId < 1 ? null : $this->orders->findByIdForUpdate($orderId);
            if ($order === null) {
                throw new ValidationException('Không tìm thấy đơn hàng.');
            }
            if (!$order->externalDriver) {
                throw new ValidationException('Đơn này không giao bằng tài xế ngoài.');
            }
            if (!in_array($order->status, [Order::STATUS_PREPARING, Order::STATUS_SHIPPING, Order::STATUS_FAILED], true)) {
                throw new ValidationException('Đơn đã ' . ($order->status === Order::STATUS_COMPLETED ? 'hoàn tất' : 'kết thúc') . ' nên không sửa được thông tin tài xế ngoài nữa.');
            }
            $current = $this->repo->latestExternalAssignment($order->id);
            if ($current === null) {
                throw new ValidationException('Không tìm thấy lượt giao bằng tài xế ngoài của đơn.');
            }
            $this->repo->updateAssignmentDriver($current['id'], $driver['carrier'], $driver['name'], $driver['phone'], $driver['fee']);
            $this->repo->setExternalDriver($order->id, $driver['carrier'], $driver['name'], $driver['phone']);
            $this->repo->refreshExternalDriverFee($order->id);
            return $this->orders->findById($order->id);
        });

        ActivityLog::record('delivery.external_update', 'order', $order->id, $order->code . ': ' . $this->describeExternalDriver($driver));
        return $order;
    }

    /**
     * Thông tin tài xế ngoài của lần giao hiện tại của đơn (để điền sẵn form sửa); null nếu đơn không đi tài xế ngoài.
     *
     * @return array{id: int, carrier: ?string, driver_name: ?string, driver_phone: ?string, driver_fee: ?int}|null
     */
    public function externalDriverOf(Order $order): ?array
    {
        return $order->externalDriver ? $this->repo->latestExternalAssignment($order->id) : null;
    }

    /**
     * @return array{carrier: string, name: ?string, phone: ?string, fee: ?int}
     * @throws ValidationException
     */
    private function validateExternalDriver($carrier, $driverName, $driverPhone, $fee): array
    {
        if (!is_string($carrier) || !isset(self::EXTERNAL_CARRIERS[$carrier])) {
            throw new ValidationException('Vui lòng chọn hãng tài xế ngoài (' . implode(', ', self::EXTERNAL_CARRIERS) . ').');
        }
        $name = AdminInput::text($driverName ?? '', 'tên tài xế', 0, self::DRIVER_NAME_MAX_LENGTH);
        return [
            'carrier' => $carrier,
            'name'    => $name === '' ? null : $name,
            'phone'   => AdminInput::nullablePhone($driverPhone),
            'fee'     => AdminInput::nullableMoney($fee ?? '', 'phí thuê tài xế'),
        ];
    }

    private function describeExternalDriver(array $driver): string
    {
        $parts = [Order::carrierLabel($driver['carrier'])];
        if ($driver['name'] !== null) {
            $parts[] = $driver['name'];
        }
        if ($driver['phone'] !== null) {
            $parts[] = $driver['phone'];
        }
        $parts[] = $driver['fee'] === null ? 'chưa nhập phí thuê' : 'phí thuê ' . money($driver['fee']);
        return implode(', ', $parts);
    }

    /** Khoá đơn và kiểm tra đơn còn phân công / đổi người được. Phải gọi bên trong giao dịch. */
    private function lockAssignable(int $orderId): Order
    {
        $order = $orderId < 1 ? null : $this->orders->findByIdForUpdate($orderId);
        if ($order === null) {
            throw new ValidationException('Không tìm thấy đơn hàng.');
        }
        if (!$order->isDelivery()) {
            throw new ValidationException('Chỉ đơn giao tận nơi mới cần phân công người giao.');
        }
        if ($order->status === Order::STATUS_SHIPPING) {
            throw new ValidationException('Người giao đã lấy hàng nên không đổi được người giao nữa.');
        }
        if ($order->status !== Order::STATUS_PREPARING) {
            throw new ValidationException('Chỉ phân công người giao khi đơn đang ở "Đang chuẩn bị".');
        }
        return $order;
    }

    /**
     * Ghi người giao vào đơn, đóng dòng phân công cũ (nếu đổi người), mở dòng mới và phát delivery.assigned.
     *
     * @param array{carrier: string, name: ?string, phone: ?string, fee: ?int}|null $driver thông tin tài xế ngoài (khi $external)
     */
    private function writeAssignment(Order $order, ?int $shipperId, bool $external, int $staffId, ?array $driver = null): void
    {
        $now     = date('Y-m-d H:i:s');
        $attempt = $order->redeliveryCount + 1;

        $this->repo->closeAssignment($order->id, 'replaced', $now);
        $this->repo->setCourier($order->id, $shipperId, $external);
        $this->repo->insertAssignment($order->id, $shipperId, $external, $staffId, $attempt, $now, $driver);
        if ($driver !== null) {
            $this->repo->setExternalDriver($order->id, $driver['carrier'], $driver['name'], $driver['phone']);
        }
        // Tổng phí thuê tài xế ngoài của đơn: lượt vừa bị đổi người (chưa lấy hàng) không còn tính phí
        $this->repo->refreshExternalDriverFee($order->id);

        Events::dispatch('delivery.assigned', [
            'order_id'            => $order->id,
            'user_id'             => $order->userId,
            'shipper_id'          => $shipperId,
            'external'            => $external,
            'previous_shipper_id' => $order->shipperId,
            'reassigned'          => $order->hasCourier(),
            'attempt'             => $attempt,
            'assigned_by'         => $staffId,
        ]);
    }

    // ------------------------------------------------------------------
    // Ca làm của người giao
    // ------------------------------------------------------------------

    /** @return string|null thời điểm bắt đầu ca đang mở; null nếu người giao không làm ca */
    public function shiftStart(int $shipperId): ?string
    {
        return $this->repo->openShiftStart($shipperId);
    }

    /** Người giao bắt đầu ca (đã trong ca thì không làm gì). Chỉ tài khoản người giao hàng mới có ca. */
    public function startShift(int $shipperId): void
    {
        $started = $this->orders->transaction(function () use ($shipperId): bool {
            $this->repo->lockUser($shipperId);
            if ($this->repo->findShipper($shipperId) === null) {
                throw new ValidationException('Chỉ tài khoản người giao hàng mới bắt đầu ca giao được.');
            }
            if ($this->repo->openShiftStart($shipperId) !== null) {
                return false;
            }
            $this->repo->startShift($shipperId, date('Y-m-d H:i:s'));
            return true;
        });
        if ($started) {
            ActivityLog::record('delivery.shift_start', 'user', $shipperId, 'Bắt đầu ca giao hàng');
        }
    }

    /** Người giao kết thúc ca: không nhận thêm đơn mới; đơn đang cầm vẫn giao tiếp, tiền COD nộp ở quầy (UC-2.20). */
    public function endShift(int $shipperId): void
    {
        $ended = $this->orders->transaction(function () use ($shipperId): bool {
            $this->repo->lockUser($shipperId);
            if ($this->repo->openShiftStart($shipperId) === null) {
                return false;
            }
            $this->repo->endShift($shipperId, date('Y-m-d H:i:s'));
            return true;
        });
        if ($ended) {
            ActivityLog::record('delivery.shift_end', 'user', $shipperId, 'Kết thúc ca giao hàng');
        }
    }

    // ------------------------------------------------------------------
    // UC-2.18 Nhận và giao đơn
    // ------------------------------------------------------------------

    /**
     * Dữ liệu trang Giao hàng của một người giao: chỉ các đơn đang được phân công cho người này.
     *
     * @return array{orders: Order[], summaries: array, held: int, threshold: int, overThreshold: bool,
     *               shiftStart: ?string, maxOrders: int, failReasons: array<string, string>}
     */
    public function myOrders(int $shipperId): array
    {
        $orders = $this->repo->activeOrdersOf($shipperId);
        $ids    = [];
        foreach ($orders as $order) {
            $ids[] = $order->id;
        }
        return [
            'orders'      => $orders,
            'summaries'   => $this->orders->itemSummaries($ids),
            'shiftStart'  => $this->repo->openShiftStart($shipperId),
            'maxOrders'   => self::maxActiveOrders(),
            'failReasons' => self::FAIL_REASONS,
        ] + $this->codHeld($shipperId);
    }

    /**
     * Chi tiết một đơn của người giao; null nếu đơn không được phân công cho người này (kể cả đơn của người khác).
     *
     * @return array{order: Order, items: \App\Models\OrderItem[], failReasons: array<string, string>}|null
     */
    public function findMine(int $orderId, int $shipperId): ?array
    {
        $order = $orderId < 1 ? null : $this->repo->findForShipper($orderId, $shipperId);
        if ($order === null) {
            return null;
        }
        return ['order' => $order, 'items' => $this->orders->itemsOf($order->id), 'failReasons' => self::FAIL_REASONS];
    }

    /**
     * Tiền COD người giao đang giữ và có vượt ngưỡng nhắc nộp tiền không (UC-2.18, D-25).
     *
     * @return array{held: int, threshold: int, overThreshold: bool}
     */
    public function codHeld(int $shipperId): array
    {
        $held      = $this->repo->codHeld($shipperId);
        $threshold = self::codReminderThreshold();
        return ['held' => $held, 'threshold' => $threshold, 'overThreshold' => $held > $threshold];
    }

    /**
     * Người giao bấm "Đã lấy hàng": đơn sang "Đang giao". Bấm lần hai thì bỏ qua ('ignored' => true).
     *
     * @return array{order: Order, ignored: bool}
     * @throws ValidationException đơn không phải của người này ("Không tìm thấy đơn.") hoặc không còn chuyển được
     */
    public function pickUp(int $orderId, int $shipperId): array
    {
        $result = $this->orders->transaction(function () use ($orderId, $shipperId): array {
            $order = $this->lockMine($orderId, $shipperId);
            if ($order->status === Order::STATUS_SHIPPING) {
                return ['order' => $order, 'ignored' => true];
            }
            $moved = $this->orderService->changeStatus($order->id, Order::STATUS_SHIPPING, $shipperId, 'Người giao đã lấy hàng');
            return ['order' => $moved, 'ignored' => false];
        });
        if (!$result['ignored']) {
            ActivityLog::record('delivery.pickup', 'order', $orderId, $result['order']->code . ': đã lấy hàng');
        }
        return $result;
    }

    /**
     * Người giao bấm "Giao thành công": đơn sang "Hoàn tất" đúng đường OrderService::changeStatus() (trừ kho, lịch sử,
     * tổng chi tiêu); đơn COD phải xác nhận đã thu đủ và số tiền được ghi vào phần người giao đang giữ.
     * Bấm lần hai (đơn đã "Hoàn tất") thì bỏ qua.
     *
     * @param bool $collectedInFull người giao xác nhận đã thu đủ tiền (chỉ xét với đơn COD chưa thanh toán)
     * @return array{order: Order, ignored: bool, cod: int, held: int, threshold: int, overThreshold: bool}
     * @throws ValidationException
     */
    public function complete(int $orderId, int $shipperId, bool $collectedInFull): array
    {
        $result = $this->orders->transaction(function () use ($orderId, $shipperId, $collectedInFull): array {
            $order = $this->lockMine($orderId, $shipperId);
            if ($order->status === Order::STATUS_COMPLETED) {
                return ['order' => $order, 'ignored' => true, 'cod' => 0];
            }
            $cod = $order->paymentMethod === 'cod' ? $order->amountToCollect() : 0;
            if ($order->status === Order::STATUS_SHIPPING && $cod > 0 && !$collectedInFull) {
                throw new ValidationException('Đơn COD: hãy xác nhận đã thu đủ ' . money($cod) . ' của khách trước khi báo giao thành công.');
            }
            $done = $this->orderService->changeStatus(
                $order->id,
                Order::STATUS_COMPLETED,
                $shipperId,
                $cod > 0 ? 'Giao thành công, người giao đã thu ' . money($cod) . ' tiền COD' : 'Giao thành công'
            );
            if ($cod > 0) {
                $this->repo->setCodCollected($order->id, $cod);
            }
            return ['order' => $done, 'ignored' => false, 'cod' => $cod];
        });
        if (!$result['ignored']) {
            ActivityLog::record(
                'delivery.complete',
                'order',
                $orderId,
                $result['order']->code . ': giao thành công' . ($result['cod'] > 0 ? ', đã thu ' . money($result['cod']) . ' tiền COD' : '')
            );
        }
        return $result + $this->codHeld($shipperId);
    }

    /**
     * Người giao bấm "Giao thất bại" kèm lý do: đơn sang "Giao thất bại", chờ nhân viên xử lý ở UC-2.19.
     * Bấm lần hai (đơn đã "Giao thất bại") thì bỏ qua.
     *
     * @param mixed $reason khoá của FAIL_REASONS
     * @param mixed $note   ghi rõ thêm; bắt buộc khi lý do là "Khác"
     * @return array{order: Order, ignored: bool}
     * @throws ValidationException
     */
    public function fail(int $orderId, int $shipperId, $reason, $note): array
    {
        [$reason, $note] = $this->validateFailure($reason, $note);

        $result = $this->orders->transaction(function () use ($orderId, $shipperId, $reason, $note): array {
            $order = $this->lockMine($orderId, $shipperId);
            if ($order->status === Order::STATUS_FAILED) {
                return ['order' => $order, 'ignored' => true];
            }
            return ['order' => $this->writeFailure($order, $shipperId, $reason, $note), 'ignored' => false];
        });
        if (!$result['ignored']) {
            ActivityLog::record('delivery.fail', 'order', $orderId, $result['order']->code . ': ' . self::failReasonLabel($reason, $note));
        }
        return $result;
    }

    /**
     * Nhân viên ghi "Giao thất bại" thay cho tài xế ngoài (đơn giao bằng tài xế ngoài không có ai bấm ở trang Giao hàng).
     * Đơn do người giao của quán cầm thì chỉ người giao đó báo kết quả (UC-2.14: "Người giao báo kết quả giao ở UC-2.18").
     *
     * @throws ValidationException
     */
    public function failByStaff(int $orderId, int $staffId, $reason, $note): Order
    {
        [$reason, $note] = $this->validateFailure($reason, $note);

        $order = $this->orders->transaction(function () use ($orderId, $staffId, $reason, $note): Order {
            $order = $orderId < 1 ? null : $this->orders->findByIdForUpdate($orderId);
            if ($order === null) {
                throw new ValidationException('Không tìm thấy đơn hàng.');
            }
            if (!$order->externalDriver) {
                throw new ValidationException('Đơn do người giao của quán cầm: người giao báo kết quả ở trang Giao hàng.');
            }
            return $this->writeFailure($order, $staffId, $reason, $note);
        });
        ActivityLog::record('delivery.fail', 'order', $orderId, $order->code . ' (tài xế ngoài): ' . self::failReasonLabel($reason, $note));
        return $order;
    }

    /**
     * Nhân viên bấm "Hoàn tất" thay cho tài xế ngoài. Đơn COD chưa thanh toán: tài xế thu hộ rồi đưa tiền cho quầy, nên nhân viên
     * phải xác nhận "Đã nhận đủ ... từ tài xế" mới hoàn tất được; số tiền, người nhận và thời điểm nhận được ghi lên đơn.
     * Tiền về quầy trực tiếp: đơn không vào trang Tiền COD và không tính vào tiền còn treo của người giao nào.
     * Đơn đã thanh toán trước: hoàn tất như thường, không hỏi gì thêm.
     *
     * @param bool $codReceived nhân viên xác nhận đã nhận đủ tiền COD từ tài xế (chỉ xét với đơn COD chưa thanh toán)
     * @return array{order: Order, cod: int} cod: tiền COD quầy vừa nhận từ tài xế (0: đơn không thu tiền)
     * @throws ValidationException
     */
    public function completeExternal(int $orderId, int $staffId, bool $codReceived): array
    {
        $result = $this->orders->transaction(function () use ($orderId, $staffId, $codReceived): array {
            $order = $orderId < 1 ? null : $this->orders->findByIdForUpdate($orderId);
            if ($order === null) {
                throw new ValidationException('Không tìm thấy đơn hàng.');
            }
            if (!$order->externalDriver) {
                throw new ValidationException('Đơn do người giao của quán cầm: người giao báo kết quả ở trang Giao hàng.');
            }
            $cod = $order->paymentMethod === 'cod' ? $order->amountToCollect() : 0;
            if ($order->status === Order::STATUS_SHIPPING && $cod > 0 && !$codReceived) {
                throw new ValidationException(
                    'Đơn COD đi tài xế ngoài: hãy xác nhận đã nhận đủ ' . money($cod) . ' từ tài xế trước khi bấm "Hoàn tất".'
                );
            }
            $carrier = mb_strtolower(mb_substr($order->externalCarrierLabel(), 0, 1)) . mb_substr($order->externalCarrierLabel(), 1);
            $done    = $this->orderService->changeStatus(
                $order->id,
                Order::STATUS_COMPLETED,
                $staffId,
                $cod > 0 ? 'Giao thành công; quầy đã nhận ' . money($cod) . ' tiền COD từ ' . $carrier : null
            );
            if ($cod > 0) {
                $this->repo->setCodReceived($order->id, $cod, $staffId, date('Y-m-d H:i:s'));
                $done = $this->orders->findById($order->id);
            }
            return ['order' => $done, 'cod' => $cod, 'carrier' => $carrier];
        });
        if ($result['cod'] > 0) {
            ActivityLog::record(
                'cod.external_received',
                'order',
                $orderId,
                $result['order']->code . ': nhận ' . money($result['cod']) . ' tiền COD từ ' . $result['carrier']
            );
        }
        return ['order' => $result['order'], 'cod' => $result['cod']];
    }

    /** Tên nhân viên đã nhận tiền COD từ tài xế ngoài của đơn; null nếu đơn không có khoản này hoặc tài khoản đã bị xoá. */
    public function codReceiverName(Order $order): ?string
    {
        return $order->codReceivedBy === null ? null : $this->repo->userName($order->codReceivedBy);
    }

    // ------------------------------------------------------------------

    /**
     * Khoá đơn và bảo đảm đơn đang được phân công cho đúng người giao này; đơn của người khác coi như không tồn tại.
     * Phải gọi bên trong giao dịch.
     */
    private function lockMine(int $orderId, int $shipperId): Order
    {
        $order = $orderId < 1 ? null : $this->orders->findByIdForUpdate($orderId);
        if ($order === null || $order->shipperId !== $shipperId) {
            throw new ValidationException(self::NOT_FOUND);
        }
        return $order;
    }

    /** @return array{0: string, 1: ?string} mã lý do và phần ghi rõ đã kiểm tra */
    private function validateFailure($reason, $note): array
    {
        if (!is_string($reason) || !isset(self::FAIL_REASONS[$reason])) {
            throw new ValidationException('Vui lòng chọn lý do giao thất bại.');
        }
        $note = AdminInput::text($note, 'phần ghi rõ lý do', 0, self::NOTE_MAX_LENGTH);
        if ($reason === self::FAIL_REASON_OTHER && $note === '') {
            throw new ValidationException('Lý do "Khác": vui lòng ghi rõ lý do giao thất bại.');
        }
        return [$reason, $note === '' ? null : $note];
    }

    /**
     * Ghi giao thất bại cho đơn đã khoá: đổi trạng thái (OrderService), lý do trên đơn, sổ phân công, và phát
     * delivery.failed để mô-đun sự cố mở sự cố "Giao thất bại" (UC-4.10, D-44). Phải gọi bên trong giao dịch.
     */
    private function writeFailure(Order $order, int $actorId, string $reason, ?string $note): Order
    {
        $failed = $this->orderService->markDeliveryFailed($order->id, $actorId, 'Giao thất bại: ' . self::failReasonLabel($reason, $note));
        $this->repo->setFailure($order->id, $reason, $note);
        $this->repo->closeAssignment($order->id, 'failed', date('Y-m-d H:i:s'), $reason, $note);

        Events::dispatch('delivery.failed', [
            'order_id'         => $order->id,
            'user_id'          => $order->userId,
            'shipper_id'       => $order->shipperId,
            'external'         => $order->externalDriver,
            'reason'           => $reason,
            'reason_label'     => self::FAIL_REASONS[$reason],
            'note'             => $note,
            'attempt'          => $order->redeliveryCount + 1,
            'redelivery_count' => $order->redeliveryCount,
            'actor_id'         => $actorId,
        ]);
        return $this->orders->findById($order->id);
    }
}
