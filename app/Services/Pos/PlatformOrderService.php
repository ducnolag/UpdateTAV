<?php
namespace App\Services\Pos;

use App\Core\Events;
use App\Core\ValidationException;
use App\Models\Order;
use App\Models\SalesChannel;
use App\Repositories\Order\OrderRepository;
use App\Repositories\Pos\PlatformRepository;
use App\Services\Order\OrderService;
use App\Services\Pos\Platform\PlatformConnectors;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * Đơn nhận từ sàn tự động (UC-3.3): tạo đơn từ dữ liệu sàn gửi (đã xác thực ở PlatformWebhookController), đối chiếu món
 * theo mã món trên sàn, các bước của nhân viên (Nhận đơn -> Sẵn sàng -> "Đã giao tài xế"), báo lại trạng thái cho sàn,
 * huỷ đơn khi sàn huỷ và ghép tay món sàn chưa gắn.
 *
 * Lớp này không biết từng sàn xác thực hay định dạng dữ liệu thế nào: việc đó nằm ở bộ kết nối (Platform\PlatformConnector).
 * Đổi trạng thái đơn luôn đi qua OrderService::changeStatus() để luật vòng đời đơn và bước hoàn tất (trừ kho theo định mức,
 * cộng lượt bán) chỉ nằm ở một nơi; đơn sàn không gắn tài khoản khách nên không cộng điểm, không mời đánh giá.
 * Không thêm trạng thái đơn mới (D-82): "Sẵn sàng" chỉ ghi thời điểm vào orders.platform_ready_at, đơn vẫn "Đang chuẩn bị".
 */
class PlatformOrderService
{
    /** Trạng thái tiệm báo về sàn (UC-3.3 bước 9). */
    public const REPORT_LABELS = ['accepted' => 'Đã nhận', 'ready' => 'Đã sẵn sàng'];

    /** Nhãn các dòng trong sổ trao đổi với sàn (platform_order_events). */
    public const EVENT_LABELS = [
        'in' => [
            'created'        => 'Sàn gửi đơn mới',
            'duplicate'      => 'Sàn gửi lặp đơn đã có (bỏ qua)',
            'cancelled'      => 'Sàn báo huỷ đơn',
            'cancel_refused' => 'Sàn báo huỷ khi đơn đã hoàn tất (không huỷ)',
        ],
        'out' => [
            'accepted' => 'Tiệm báo: đã nhận',
            'ready'    => 'Tiệm báo: đã sẵn sàng',
        ],
    ];

    private PlatformRepository $repo;
    private OrderRepository $orders;
    private OrderService $orderService;

    public function __construct(?PlatformRepository $repo = null, ?OrderRepository $orders = null, ?OrderService $orderService = null)
    {
        $this->repo         = $repo ?? new PlatformRepository();
        $this->orders       = $orders ?? new OrderRepository();
        $this->orderService = $orderService ?? new OrderService($this->orders);
    }

    // ------------------------------------------------------------------
    // Sàn gửi tới (đã xác thực)
    // ------------------------------------------------------------------

    /**
     * Tạo đơn từ dữ liệu sàn gửi (UC-3.3 bước 4-6): kênh = sàn, mã đơn sàn, giá và phí sàn theo dữ liệu sàn.
     * Mã đơn sàn đã có thì bỏ qua, không tạo đơn thứ hai. Món sàn chưa ghép với món của tiệm vẫn tạo đơn,
     * kèm cờ cảnh báo (orders.unmapped_count) để nhân viên ghép tay.
     *
     * @param array $event sự kiện 'created' theo dạng chung của PlatformConnector::parse()
     * @return array{created: bool, order_id: int, code: string, unmapped: string[]} created = false: đơn lặp
     * @throws ValidationException khi đơn vượt giới hạn số dòng món
     */
    public function receive(SalesChannel $channel, array $event): array
    {
        $maxLines = max(1, Settings::int('platform_max_lines'));
        if (count($event['items']) > $maxLines) {
            throw new ValidationException('Đơn có quá ' . $maxLines . ' dòng món.');
        }
        $externalCode = (string) $event['external_code'];

        return $this->orders->transaction(function () use ($channel, $event, $externalCode): array {
            $now      = date('Y-m-d H:i:s');
            $existing = $this->repo->orderIdByExternal($channel->id, $externalCode);
            if ($existing !== null) {
                return $this->duplicate($existing, $channel, $now);
            }

            // Đối chiếu món theo mã món trên sàn (TT-3.3 bước 10-11)
            $mapped   = $this->repo->mappedProducts($channel->id, array_column($event['items'], 'code'));
            $unmapped = [];
            $total    = 0;
            foreach ($event['items'] as $item) {
                $total += $item['unit_price'] * $item['quantity'];
                if (!isset($mapped[$item['code']])) {
                    $unmapped[$item['code']] = $item['name'];
                }
            }
            // Khoá các món của tiệm (id tăng dần) trước khi ghi dòng món, cùng thứ tự khoá với đơn quầy
            $this->orders->lockProducts(array_column($mapped, 'product_id'));

            // Phí sàn theo dữ liệu sàn gửi; sàn không gửi thì tính theo % phí của kênh
            $fee = $event['fee'] ?? (int) round($total * (float) $channel->commissionRate / 100);

            $orderId = null;
            for ($try = 0; $orderId === null; $try++) {
                if ($try >= 5) {
                    throw new \RuntimeException('Không sinh được mã đơn hàng duy nhất.');
                }
                $orderId = $this->orders->insert([
                    'code'           => OrderService::newCode(),
                    'channel_id'     => $channel->id,
                    'external_code'  => $externalCode,
                    'via_api'        => 1,
                    'unmapped_count' => 0,
                    'fulfillment'    => 'pickup',
                    'receiver_name'  => $event['customer_name'] ?? null,
                    'phone'          => $event['phone'] ?? null,
                    'note'           => $event['note'] ?? null,
                    'subtotal'       => $total,
                    'channel_fee'    => min($fee, $total),
                    'total'          => $total,
                    'payment_method' => 'channel',
                    'payment_status' => 'unpaid',       // sàn thu tiền của khách; ghi "Đã thanh toán" khi đơn hoàn tất
                    'status'         => 'pending',
                    'created_at'     => $now,
                ]);
                if ($orderId === null) {
                    // Trùng khoá duy nhất: hoặc mã TAV trùng (thử mã khác), hoặc sàn vừa gửi lặp ở một request chạy song song
                    $existing = $this->repo->orderIdByExternal($channel->id, $externalCode, true);
                    if ($existing !== null) {
                        return $this->duplicate($existing, $channel, $now);
                    }
                }
            }

            foreach ($event['items'] as $item) {
                $product = $mapped[$item['code']] ?? null;
                $this->repo->insertItem(
                    $orderId, $product['product_id'] ?? null, $item['code'], $item['name'],
                    $item['unit_price'], $item['quantity'], $item['note'] ?? null
                );
            }
            foreach ($unmapped as $code => $name) {
                $this->repo->rememberCode($channel->id, (string) $code, $name, $now);
            }
            $this->repo->recountUnmapped($orderId);     // gắn cờ cảnh báo món chưa ghép (TT-3.3 bước 14)

            $note = 'Đơn ' . $channel->name . ' nhận tự động từ sàn'
                . ($unmapped ? ' - có ' . count($unmapped) . ' món chưa ghép với món của tiệm' : '');
            $this->orders->addHistory($orderId, 'pending', null, $note, $now);
            $this->repo->addEvent($orderId, $channel->id, 'in', 'created', true, null, $now);
            $this->repo->touchConnection($channel->id, $now);

            Events::dispatch('order.placed', ['order_id' => $orderId, 'user_id' => null, 'channel' => 'platform']);

            $order = $this->orders->findById($orderId);
            return ['created' => true, 'order_id' => $orderId, 'code' => $order->code, 'unmapped' => array_map('strval', array_keys($unmapped))];
        });
    }

    private function duplicate(int $orderId, SalesChannel $channel, string $now): array
    {
        $order = $this->orders->findById($orderId);
        $this->repo->addEvent($orderId, $channel->id, 'in', 'duplicate', true, null, $now);
        $this->repo->touchConnection($channel->id, $now);
        return ['created' => false, 'order_id' => $orderId, 'code' => $order->code, 'unmapped' => []];
    }

    /**
     * Sàn báo huỷ đơn (UC-3.3 luồng phụ):
     *  - đơn chưa hoàn tất (trước khi tài xế lấy món): huỷ đơn qua OrderService::changeStatus(); đơn chưa trừ kho nên không trả kho.
     *    Món đã chế biến thì kiểm kho thủ công ở UC-5.6, ghi lý do kèm mã đơn sàn (D-82), hệ thống không tự trừ theo định mức;
     *  - đơn đã Hoàn tất: không huỷ, ghi nhật ký để chủ tiệm đối soát ở UC-3.2.
     *
     * @param array $event sự kiện 'cancelled' theo dạng chung của PlatformConnector::parse()
     * @return array{result: string, code: ?string} result: 'cancelled' | 'already_cancelled' | 'completed' | 'not_found'
     */
    public function cancelByPlatform(SalesChannel $channel, array $event): array
    {
        $externalCode = (string) $event['external_code'];
        $reason       = trim((string) ($event['reason'] ?? ''));

        $outcome = $this->orders->transaction(function () use ($channel, $externalCode, $reason): array {
            $orderId = $this->repo->orderIdByExternal($channel->id, $externalCode);
            $order   = $orderId === null ? null : $this->orders->findByIdForUpdate($orderId);
            if ($order === null) {
                return ['result' => 'not_found', 'code' => null, 'order_id' => null, 'started' => false];
            }
            $now = date('Y-m-d H:i:s');
            $this->repo->touchConnection($channel->id, $now);

            if ($order->status === Order::STATUS_CANCELLED) {
                return ['result' => 'already_cancelled', 'code' => $order->code, 'order_id' => $order->id, 'started' => false];
            }
            if ($order->status === Order::STATUS_COMPLETED) {
                $this->repo->markLateCancel($order->id, $now);
                $this->repo->addEvent($order->id, $channel->id, 'in', 'cancel_refused', true, $reason === '' ? null : $reason, $now);
                return ['result' => 'completed', 'code' => $order->code, 'order_id' => $order->id, 'started' => true];
            }

            $started = $order->status !== Order::STATUS_PENDING;        // nhân viên đã nhận đơn, có thể đã làm món
            $this->orderService->changeStatus(
                $order->id, Order::STATUS_CANCELLED, null,
                mb_substr('Sàn huỷ' . ($reason === '' ? '' : ': ' . $reason), 0, 255), 'system'
            );
            $this->repo->addEvent($order->id, $channel->id, 'in', 'cancelled', true, $reason === '' ? null : $reason, $now);
            return ['result' => 'cancelled', 'code' => $order->code, 'order_id' => $order->id, 'started' => $started];
        });

        if ($outcome['result'] === 'cancelled') {
            ActivityLog::record(
                'platform.cancel', 'order', $outcome['order_id'],
                $channel->name . ' huỷ đơn ' . $outcome['code'] . ' (mã sàn ' . $externalCode . ')' . ($reason === '' ? '' : ': ' . $reason)
                . ($outcome['started'] ? ' - đơn đã được nhận làm: món đã chế biến thì kiểm kho, ghi lý do kèm mã đơn sàn' : '')
            );
        } elseif ($outcome['result'] === 'completed') {
            ActivityLog::record(
                'platform.cancel_refused', 'order', $outcome['order_id'],
                $channel->name . ' báo huỷ đơn ' . $outcome['code'] . ' (mã sàn ' . $externalCode . ') khi đơn đã Hoàn tất: không huỷ, cần đối soát ở Tổng kết sàn'
                . ($reason === '' ? '' : ' - ' . $reason)
            );
        }
        return ['result' => $outcome['result'], 'code' => $outcome['code']];
    }

    // ------------------------------------------------------------------
    // Nhân viên xử lý đơn sàn nhận tự động
    // ------------------------------------------------------------------

    /**
     * "Nhận đơn" (UC-3.3 bước 8): đơn từ "Chờ xác nhận" sang "Đang chuẩn bị" để làm món; hệ thống báo "đã nhận" cho sàn
     * (listener order.status_changed ở config/listeners/qt3_quay_san.php gọi reportAccepted()).
     *
     * @throws ValidationException khi đơn không phải đơn sàn nhận tự động hoặc không còn chờ nhận
     */
    public function accept(int $orderId, int $staffId): Order
    {
        $order = $this->orders->transaction(function () use ($orderId, $staffId): Order {
            $order = $this->lockApiOrder($orderId);
            if ($order->status !== Order::STATUS_PENDING) {
                throw new ValidationException('Đơn đang ở "' . $order->statusLabel() . '" nên không bấm "Nhận đơn" được nữa.');
            }
            $this->orderService->changeStatus($order->id, Order::STATUS_CONFIRMED, $staffId, 'Nhận đơn ' . $this->channelName($order));
            $result = $this->orderService->changeStatus($order->id, Order::STATUS_PREPARING, $staffId, null);
            $this->orders->setStaffIfEmpty($order->id, $staffId);
            return $result;
        });
        ActivityLog::record('platform.accept', 'order', $order->id, $order->code . ' (mã sàn ' . $order->externalCode . '): nhận đơn, báo sàn "đã nhận"');
        return $order;
    }

    /**
     * "Sẵn sàng" (UC-3.3 bước 9): món đã làm xong, báo "đã sẵn sàng" cho sàn để tài xế đến lấy. Đơn vẫn "Đang chuẩn bị".
     *
     * @throws ValidationException
     */
    public function ready(int $orderId, int $staffId): Order
    {
        $order = $this->orders->transaction(function () use ($orderId, $staffId): Order {
            $order = $this->lockApiOrder($orderId);
            if ($order->status !== Order::STATUS_PREPARING) {
                throw new ValidationException(
                    $order->status === Order::STATUS_PENDING
                        ? 'Hãy bấm "Nhận đơn" trước khi báo sẵn sàng.'
                        : 'Đơn đang ở "' . $order->statusLabel() . '" nên không báo sẵn sàng được.'
                );
            }
            if ($order->platformReadyAt !== null) {
                throw new ValidationException('Đơn này đã báo sẵn sàng cho sàn rồi.');
            }
            $now = date('Y-m-d H:i:s');
            $this->repo->markReady($order->id, $now);
            $this->orders->addHistory($order->id, Order::STATUS_PREPARING, $staffId, 'Món đã sẵn sàng, chờ tài xế sàn đến lấy', $now);
            $this->report($this->repo->orderBrief($order->id), 'ready', $now);
            $this->orders->setStaffIfEmpty($order->id, $staffId);
            return $this->orders->findById($order->id);
        });
        ActivityLog::record('platform.ready', 'order', $order->id, $order->code . ' (mã sàn ' . $order->externalCode . '): báo sàn "đã sẵn sàng"');
        return $order;
    }

    /**
     * "Đã giao tài xế" (UC-3.3 bước 10-11, D-05): tài xế sàn đã lấy món, đơn sang Hoàn tất và trừ kho theo định mức
     * bằng đúng bước hoàn tất chung của OrderService (mỗi đơn chỉ trừ kho một lần).
     *
     * @throws ValidationException
     */
    public function handover(int $orderId, int $staffId): Order
    {
        $order = $this->orders->transaction(function () use ($orderId, $staffId): Order {
            $order = $this->lockApiOrder($orderId);
            if ($order->status !== Order::STATUS_PREPARING) {
                throw new ValidationException(
                    $order->status === Order::STATUS_PENDING
                        ? 'Hãy bấm "Nhận đơn" trước.'
                        : 'Đơn đang ở "' . $order->statusLabel() . '" nên không bấm "Đã giao tài xế" được.'
                );
            }
            if ($order->platformReadyAt === null) {
                throw new ValidationException('Hãy bấm "Sẵn sàng" để báo cho sàn trước khi giao món cho tài xế.');
            }
            if ($this->repo->hasUnmappedItems($order->id)) {
                throw new ValidationException('Đơn còn món chưa ghép. Vui lòng ghép đầy đủ món trước khi hoàn tất.');
            }
            $result = $this->orderService->changeStatus($order->id, Order::STATUS_COMPLETED, $staffId, 'Đã giao tài xế ' . $this->channelName($order));
            $this->orders->setStaffIfEmpty($order->id, $staffId);
            return $result;
        });
        ActivityLog::record('platform.handover', 'order', $order->id, $order->code . ' (mã sàn ' . $order->externalCode . '): đã giao tài xế, đơn Hoàn tất');
        return $order;
    }

    /**
     * Ghép tay một dòng món sàn chưa gắn với món của tiệm (UC-3.3 "Ghép tay món sàn chưa gắn"). Mã món đó được ghi vào
     * bảng ghép để các đơn sau tự khớp, và mọi dòng cùng mã trong các đơn sàn chưa kết thúc cũng được gắn theo.
     *
     * @throws ValidationException
     */
    public function mapItem(int $orderId, int $itemId, int $productId, int $staffId): Order
    {
        $result = $this->orders->transaction(function () use ($orderId, $itemId, $productId, $staffId): array {
            $order = $this->lockApiOrder($orderId);
            if (in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)) {
                throw new ValidationException('Đơn đã kết thúc nên không ghép món được nữa. Hãy ghép ở trang Ghép món sàn để áp dụng cho các đơn sau.');
            }
            $item = $itemId < 1 ? null : $this->repo->findItem($order->id, $itemId);
            if ($item === null || $item['external_item_code'] === null) {
                throw new ValidationException('Không tìm thấy dòng món cần ghép.');
            }
            if ($item['product_id'] !== null) {
                throw new ValidationException('Dòng món này đã được ghép với món của tiệm.');
            }
            $productName = $productId < 1 ? null : $this->repo->productName($productId);
            if ($productName === null) {
                throw new ValidationException('Vui lòng chọn một món của tiệm để ghép.');
            }
            $now = date('Y-m-d H:i:s');
            $this->repo->saveMap($order->channelId, $item['external_item_code'], null, $productId, $staffId, $now);
            $this->repo->attachProductToOpenItems($order->channelId, $item['external_item_code'], $productId);
            return ['order' => $this->orders->findById($order->id), 'code' => $item['external_item_code'], 'name' => $item['product_name'], 'product' => $productName];
        });
        $order = $result['order'];
        ActivityLog::record(
            'platform.map', 'order', $order->id,
            $order->code . ': ghép món sàn "' . $result['name'] . '" (mã ' . $result['code'] . ') với món "' . $result['product'] . '"'
        );
        return $order;
    }

    // ------------------------------------------------------------------
    // Dữ liệu cho màn hình đơn hàng
    // ------------------------------------------------------------------

    /**
     * Phần "đơn sàn nhận tự động" của trang chi tiết đơn; null nếu đơn không phải đơn nhận qua API.
     *
     * @param \App\Models\OrderItem[] $items
     * @return array|null canAccept, canReady, canHandover, readyAt, unmapped (số dòng chưa ghép), canMap, products (id, name),
     *                    events (sổ trao đổi với sàn), cancelledByPlatform, startedBeforeCancel, lateCancelAt
     */
    public function panel(Order $order, array $items): ?array
    {
        if (!$order->viaApi) {
            return null;
        }
        $open     = !in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true);
        $unmapped = 0;
        foreach ($items as $item) {
            if ($item->productId === null) {
                $unmapped++;
            }
        }
        $events    = $this->repo->eventsOfOrder($order->id);
        $cancelled = false;
        $accepted  = false;
        foreach ($events as $event) {
            $cancelled = $cancelled || ($event['direction'] === 'in' && $event['type'] === 'cancelled');
            $accepted  = $accepted || ($event['direction'] === 'out' && $event['type'] === 'accepted');
        }
        return [
            'canAccept'           => $order->status === Order::STATUS_PENDING,
            'canReady'            => $order->status === Order::STATUS_PREPARING && $order->platformReadyAt === null,
            'canHandover'         => $order->status === Order::STATUS_PREPARING && $order->platformReadyAt !== null && $unmapped === 0,
            'readyAt'             => $order->platformReadyAt,
            'unmapped'            => $unmapped,
            'canMap'              => $open && $unmapped > 0,
            'products'            => $open && $unmapped > 0 ? $this->repo->productsForMapping() : [],
            'events'              => $events,
            'cancelledByPlatform' => $order->status === Order::STATUS_CANCELLED && $cancelled,
            // Sàn huỷ sau khi tiệm đã nhận làm: món có thể đã chế biến -> kiểm kho thủ công, ghi lý do kèm mã đơn sàn (D-82)
            'startedBeforeCancel' => $order->status === Order::STATUS_CANCELLED && $cancelled && $accepted,
            'lateCancelAt'        => $order->platformLateCancelAt,
        ];
    }

    // ------------------------------------------------------------------
    // Báo trạng thái về sàn (gọi từ listener, đang ở trong giao dịch đổi trạng thái)
    // ------------------------------------------------------------------

    /**
     * Đơn sàn nhận tự động vừa được tiệm nhận ("Đã xác nhận" / "Đang chuẩn bị", dù bấm ở nút nào): báo "đã nhận" cho sàn, mỗi đơn một lần.
     */
    public function reportAccepted(int $orderId): void
    {
        $brief = $this->repo->orderBrief($orderId);
        if ($brief === null || !$brief['via_api'] || $this->repo->hasEvent($orderId, 'out', 'accepted')) {
            return;
        }
        $this->report($brief, 'accepted', date('Y-m-d H:i:s'));
    }

    /** Gửi trạng thái qua bộ kết nối của sàn và ghi vào sổ trao đổi (delivered = 0 khi chưa gửi được). */
    private function report(?array $brief, string $status, string $now): void
    {
        if ($brief === null) {
            return;
        }
        $connection = $this->repo->connectionOf($brief['channel_id']);
        $connector  = $connection === null ? null : PlatformConnectors::find($connection['connector']);
        $delivered  = false;
        $note       = null;
        if ($connector === null || !$connection['is_enabled']) {
            $note = 'Kết nối với sàn đang tắt nên chưa gửi được';
        } else {
            try {
                $delivered = $connector->reportStatus($brief, $status, $connection['secret']);
            } catch (\Throwable $e) {
                error_log('[don-san] Không báo được trạng thái "' . $status . '" của đơn ' . $brief['code'] . ' cho sàn: ' . $e->getMessage());
            }
            if (!$delivered) {
                $note = 'Sàn chưa nhận được';
            }
        }
        $this->repo->addEvent($brief['id'], $brief['channel_id'], 'out', $status, $delivered, $note, $now);
    }

    // ------------------------------------------------------------------

    /** Khoá dòng đơn và bảo đảm đây là đơn sàn nhận qua API. Phải gọi bên trong giao dịch. */
    private function lockApiOrder(int $orderId): Order
    {
        $order = $orderId < 1 ? null : $this->orders->findByIdForUpdate($orderId);
        if ($order === null) {
            throw new ValidationException('Không tìm thấy đơn hàng.');
        }
        if (!$order->viaApi) {
            throw new ValidationException('Đây không phải đơn nhận tự động từ sàn.');
        }
        return $order;
    }

    private function channelName(Order $order): string
    {
        $channel = $this->repo->platformChannelById($order->channelId);
        return $channel === null ? 'sàn' : $channel->name;
    }
}
