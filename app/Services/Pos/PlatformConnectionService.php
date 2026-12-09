<?php
namespace App\Services\Pos;

use App\Core\ValidationException;
use App\Models\SalesChannel;
use App\Repositories\Pos\PlatformRepository;
use App\Services\Pos\Platform\MockPlatformConnector;
use App\Services\Pos\Platform\PlatformConnectors;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;

/**
 * Cấu hình kết nối với từng sàn (điều kiện đầu vào của UC-3.3), bảng ghép mã món trên sàn với món của tiệm,
 * và "sàn giả lập" của bản đồ án (D-06): dựng đơn mẫu đúng định dạng, ký bằng khoá bí mật dùng chung rồi để trình duyệt
 * của chủ tiệm gửi tới địa chỉ nhận đơn như một máy chủ sàn.
 *
 * Mỗi sàn một bộ kết nối (Platform\PlatformConnector); khoá bí mật dùng chung lưu ở channel_connections.secret,
 * chỉ chủ tiệm xem được.
 */
class PlatformConnectionService
{
    private const RECENT_EVENTS = 15;
    private const OPEN_ORDERS   = 20;

    private PlatformRepository $repo;

    public function __construct(?PlatformRepository $repo = null)
    {
        $this->repo = $repo ?? new PlatformRepository();
    }

    /** Địa chỉ nhận đơn của tiệm cho một sàn (khai với sàn). */
    public static function webhookPath(SalesChannel $channel): string
    {
        return '/webhook/san/' . $channel->code;
    }

    // ------------------------------------------------------------------
    // Kết nối từng sàn
    // ------------------------------------------------------------------

    /**
     * Dữ liệu của trang Kết nối sàn.
     *
     * @return array{platforms: array[], connectors: array<string, array{label: string, auth: string}>}
     *         platforms: channel (SalesChannel), connection (array|null), webhook (đường dẫn), url (địa chỉ đầy đủ),
     *                    simulator (bool: bộ kết nối là sàn giả lập và đang bật), events, openOrders
     */
    public function overview(): array
    {
        $connections = $this->repo->connections();
        $platforms   = [];
        foreach ($this->repo->platformChannels() as $channel) {
            $connection = $connections[$channel->id] ?? null;
            $simulator  = $connection !== null && $connection['is_enabled'] && $channel->isActive
                && $connection['connector'] === MockPlatformConnector::CODE;
            $platforms[] = [
                'channel'    => $channel,
                'connection' => $connection,
                'webhook'    => self::webhookPath($channel),
                'url'        => app_url(self::webhookPath($channel)),
                'simulator'  => $simulator,
                'events'     => $connection === null ? [] : $this->repo->recentEvents($channel->id, self::RECENT_EVENTS),
                'openOrders' => $simulator ? $this->repo->openApiOrders($channel->id, self::OPEN_ORDERS) : [],
            ];
        }

        $connectors = [];
        foreach (PlatformConnectors::all() as $code => $connector) {
            $connectors[$code] = ['label' => $connector->label(), 'auth' => $connector->authDescription()];
        }
        return ['platforms' => $platforms, 'connectors' => $connectors];
    }

    /**
     * Lưu kết nối của một sàn: bộ kết nối, bật / tắt, và sinh khoá bí mật mới nếu được yêu cầu (hoặc lần đầu).
     *
     * @param array $input connector, is_enabled ('1' = bật), regenerate ('1' = sinh khoá bí mật mới)
     * @return array{channel: SalesChannel, enabled: bool, regenerated: bool}
     * @throws ValidationException
     */
    public function save(int $channelId, array $input, int $userId): array
    {
        $channel = $channelId < 1 ? null : $this->repo->platformChannelById($channelId);
        if ($channel === null) {
            throw new ValidationException('Không tìm thấy sàn này.');
        }
        $connectorCode = is_string($input['connector'] ?? null) ? $input['connector'] : '';
        $connector     = PlatformConnectors::find($connectorCode);
        if ($connector === null) {
            throw new ValidationException('Vui lòng chọn bộ kết nối.');
        }
        $enabled = ($input['is_enabled'] ?? '') === '1';

        $existing    = $this->repo->connectionOf($channel->id);
        $regenerated = $existing === null || $existing['secret'] === '' || ($input['regenerate'] ?? '') === '1';
        $secret      = $regenerated ? bin2hex(random_bytes(32)) : $existing['secret'];

        $this->repo->saveConnection($channel->id, $connector->code(), $secret, $enabled, $userId, date('Y-m-d H:i:s'));
        // Nhật ký không bao giờ ghi khoá bí mật
        ActivityLog::record(
            'platform.connection', 'channel', $channel->id,
            $channel->name . ': bộ kết nối "' . $connector->label() . '", ' . ($enabled ? 'bật' : 'tắt') . ' nhận đơn tự động'
            . ($regenerated ? ', sinh khoá bí mật mới' : '')
        );
        return ['channel' => $channel, 'enabled' => $enabled, 'regenerated' => $regenerated];
    }

    // ------------------------------------------------------------------
    // Sàn giả lập (D-06)
    // ------------------------------------------------------------------

    /**
     * Dựng một lần gửi của sàn giả lập và ký bằng khoá bí mật dùng chung. Máy chủ chỉ dựng và ký; trình duyệt của chủ tiệm
     * gửi nội dung này tới địa chỉ nhận đơn như một máy chủ sàn, nên đơn đi qua đúng đường xác thực của UC-3.3.
     *
     * @param array $input action: 'order' (đơn mới) | 'cancel' (báo huỷ);
     *                     order_code: mã đơn sàn (đơn mới để trống thì tự sinh; nhập lại mã cũ để thử gửi lặp; bắt buộc khi báo huỷ);
     *                     unmapped ('1': thêm một món chưa ghép); tamper ('1': sửa nội dung sau khi ký để thử xác thực thất bại);
     *                     reason: lý do huỷ
     * @return array{url: string, header: string, signature: string, body: string}
     * @throws ValidationException
     */
    public function simulate(int $channelId, array $input): array
    {
        $channel    = $channelId < 1 ? null : $this->repo->platformChannelById($channelId);
        $connection = $channel === null ? null : $this->repo->connectionOf($channel->id);
        if ($channel === null || $connection === null || $connection['connector'] !== MockPlatformConnector::CODE) {
            throw new ValidationException('Sàn này chưa dùng bộ kết nối "Sàn giả lập".');
        }

        $action = ($input['action'] ?? '') === 'cancel' ? 'cancel' : 'order';
        $code   = AdminInput::text($input['order_code'] ?? null, 'mã đơn sàn', 0, 50);
        if ($code !== '' && !preg_match('/^[A-Za-z0-9][A-Za-z0-9_\-#\/.]*$/', $code)) {
            throw new ValidationException('Mã đơn sàn chỉ gồm chữ không dấu, số và các ký tự - _ # / .');
        }

        if ($action === 'cancel') {
            if ($code === '') {
                throw new ValidationException('Vui lòng chọn hoặc nhập mã đơn sàn cần báo huỷ.');
            }
            $reason  = AdminInput::text($input['reason'] ?? null, 'lý do huỷ', 0, 150);
            $payload = ['event' => 'order.cancelled', 'order_code' => $code, 'reason' => $reason !== '' ? $reason : 'Khách huỷ trên ứng dụng'];
        } else {
            $payload = $this->sampleOrder($channel, $code !== '' ? $code : 'GL-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))), ($input['unmapped'] ?? '') === '1');
        }

        $body      = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $signature = MockPlatformConnector::sign($body, $connection['secret']);
        if (($input['tamper'] ?? '') === '1') {
            // Giả làm kẻ sửa đơn giữa đường: nội dung đổi sau khi ký nên chữ ký không còn khớp
            $payload['note'] = 'Nội dung đã bị sửa sau khi ký';
            $body = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return [
            'url'       => self::webhookPath($channel),
            'header'    => 'X-Signature',
            'signature' => $signature,
            'body'      => $body,
        ];
    }

    /** Đơn mẫu đúng định dạng của sàn giả lập: 1-2 món đang bán của tiệm theo giá của kênh, phí sàn theo % của kênh. */
    private function sampleOrder(SalesChannel $channel, string $code, bool $withUnmapped): array
    {
        $products = $this->repo->sampleProducts($channel->id, 2);
        if (!$products) {
            throw new ValidationException('Tiệm chưa có món nào đang bán để dựng đơn mẫu.');
        }
        $items = [];
        $total = 0;
        foreach ($products as $index => $product) {
            $quantity = $index === 0 ? 2 : 1;
            $items[]  = [
                // Món chưa có mã trên sàn này: sàn gửi một mã riêng, đơn về sẽ có cảnh báo để nhân viên ghép tay
                'code'       => $product['external_code'] ?? 'GL-MON-' . $product['id'],
                'name'       => $product['name'],
                'quantity'   => $quantity,
                'unit_price' => (int) $product['price'],
            ];
            $total += $quantity * (int) $product['price'];
        }
        if ($withUnmapped) {
            $items[] = ['code' => 'GL-LA-' . strtoupper(bin2hex(random_bytes(2))), 'name' => 'Món chỉ có trên sàn (chưa ghép)', 'quantity' => 1, 'unit_price' => 15000];
            $total  += 15000;
        }
        return [
            'event'      => 'order.created',
            'order_code' => $code,
            'customer'   => ['name' => 'Khách ' . $channel->name, 'phone' => '0900000000'],
            'note'       => 'Đơn mẫu của sàn giả lập',
            'items'      => $items,
            'total'      => $total,
            'commission' => (int) round($total * (float) $channel->commissionRate / 100),
        ];
    }

    // ------------------------------------------------------------------
    // Bảng ghép mã món trên sàn với món của tiệm
    // ------------------------------------------------------------------

    /**
     * Dữ liệu của trang Ghép món sàn.
     *
     * @return array{maps: array[], channels: SalesChannel[], products: array[], unmapped: int}
     */
    public function mapScreen(): array
    {
        return [
            'maps'     => $this->repo->maps(),
            'channels' => $this->repo->platformChannels(),
            'products' => $this->repo->productsForMapping(),
            'unmapped' => $this->repo->unmappedCodeCount(),
        ];
    }

    /**
     * Thêm hoặc sửa một dòng ghép: mã món trên sàn -> món của tiệm. Ghép xong, các dòng món cùng mã trong những đơn sàn
     * chưa kết thúc cũng được gắn theo (cờ cảnh báo của các đơn đó được tính lại).
     *
     * @param array $input channel_id, external_code, external_name (không bắt buộc), product_id
     * @return array{channel: SalesChannel, code: string, product: string, orders: int} orders: số đơn đang mở vừa được gắn món
     * @throws ValidationException
     */
    public function saveMap(array $input, int $userId): array
    {
        $channelId = is_string($input['channel_id'] ?? null) && ctype_digit($input['channel_id']) ? (int) $input['channel_id'] : 0;
        $channel   = $channelId < 1 ? null : $this->repo->platformChannelById($channelId);
        if ($channel === null) {
            throw new ValidationException('Vui lòng chọn sàn.');
        }
        $code = AdminInput::text($input['external_code'] ?? null, 'mã món trên sàn', 1, 60);
        $name = AdminInput::text($input['external_name'] ?? null, 'tên món trên sàn', 0, 150);

        $productId   = is_string($input['product_id'] ?? null) && ctype_digit($input['product_id']) ? (int) $input['product_id'] : 0;
        $productName = $productId < 1 ? null : $this->repo->productName($productId);
        if ($productName === null) {
            throw new ValidationException('Vui lòng chọn một món của tiệm để ghép.');
        }

        $orderIds = $this->repo->transaction(function () use ($channel, $code, $name, $productId, $userId): array {
            $this->repo->saveMap($channel->id, $code, $name === '' ? null : $name, $productId, $userId, date('Y-m-d H:i:s'));
            return $this->repo->attachProductToOpenItems($channel->id, $code, $productId);
        });
        ActivityLog::record(
            'platform.map_save', 'channel', $channel->id,
            $channel->name . ': mã món "' . $code . '" ghép với món "' . $productName . '"'
            . ($orderIds ? ' (gắn luôn cho ' . count($orderIds) . ' đơn đang mở)' : '')
        );
        return ['channel' => $channel, 'code' => $code, 'product' => $productName, 'orders' => count($orderIds)];
    }

    /** Xoá một dòng ghép (các đơn đã nhận không đổi; đơn sau mang mã này sẽ lại có cảnh báo chưa ghép). */
    public function deleteMap(int $id): void
    {
        $map = $id < 1 ? null : $this->repo->findMap($id);
        if ($map === null) {
            throw new ValidationException('Dòng ghép này không tồn tại hoặc đã bị xoá.');
        }
        $this->repo->deleteMap($id);
        ActivityLog::record('platform.map_delete', 'channel', (int) $map['channel_id'], 'Xoá dòng ghép mã món "' . $map['external_code'] . '"');
    }
}
