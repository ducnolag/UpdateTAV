<?php
namespace App\Services\Pos;

use App\Core\ValidationException;
use App\Repositories\Pos\PlatformRepository;
use App\Services\Pos\Platform\PlatformConnectors;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * Điểm nhận đơn do sàn gọi tới (UC-3.3 bước 2-6 và luồng "sàn báo huỷ"). Địa chỉ này công khai trên mạng nên mỗi lần gọi
 * phải kèm bằng chứng do chính sàn gửi; cách xác thực của từng sàn nằm trong bộ kết nối của sàn đó (D-51).
 *
 * Trả lời cho sàn (JSON):
 *  - 404 not_connected: sàn không có, đang tắt hoặc chưa bật kết nối
 *  - 413 too_large:     nội dung vượt tham số "platform_webhook_max_kb"
 *  - 401 unauthorized:  xác thực thất bại (đơn giả mạo hoặc bị sửa): từ chối, ghi nhật ký
 *  - 422 invalid:       nội dung sai định dạng của sàn
 *  - 200 received:      đã nhận đơn (duplicate = true: mã đơn sàn đã có, bỏ qua, không tạo đơn thứ hai)
 *  - 200 cancelled:     đã huỷ đơn theo sàn (already = true: đơn đã huỷ từ trước)
 *  - 409 completed:     sàn báo huỷ khi đơn đã Hoàn tất: không huỷ, đã ghi nhật ký để đối soát
 *  - 404 not_found:     sàn báo huỷ một mã đơn chưa có trong hệ thống
 */
class PlatformWebhookService
{
    private PlatformRepository $repo;
    private PlatformOrderService $orders;

    public function __construct(?PlatformRepository $repo = null, ?PlatformOrderService $orders = null)
    {
        $this->repo   = $repo ?? new PlatformRepository();
        $this->orders = $orders ?? new PlatformOrderService($this->repo);
    }

    /** Dung lượng tối đa của một lần sàn gửi tới, tính bằng byte (tham số "platform_webhook_max_kb", mặc định 64 KB). */
    public static function maxBytes(): int
    {
        return max(1, Settings::int('platform_webhook_max_kb')) * 1024;
    }

    /**
     * @param string               $channelCode mã kênh sàn trên địa chỉ nhận đơn (/webhook/san/{code})
     * @param array<string,string> $headers     tên header viết thường => giá trị
     * @param string               $rawBody     nguyên văn nội dung sàn gửi (chữ ký tính trên đúng chuỗi này)
     * @return array{status: int, body: array}  mã HTTP và nội dung JSON trả cho sàn
     */
    public function handle(string $channelCode, array $headers, string $rawBody): array
    {
        $channel    = preg_match('/^[a-z0-9_\-]{1,30}$/', $channelCode) ? $this->repo->platformChannelByCode($channelCode) : null;
        $connection = $channel === null ? null : $this->repo->connectionOf($channel->id);
        $connector  = $connection === null ? null : PlatformConnectors::find($connection['connector']);
        if ($channel === null || !$channel->isActive || $connector === null || !$connection['is_enabled']) {
            return $this->reply(404, 'not_connected', 'Sàn này chưa kết nối với tiệm.');
        }
        if (strlen($rawBody) > self::maxBytes()) {
            return $this->reply(413, 'too_large', 'Nội dung gửi tới quá lớn.');
        }

        // Xác thực theo cách của sàn (UC-3.3 bước 3). Thất bại: từ chối, ghi nhật ký, báo lỗi cho sàn
        if (!$connector->authenticate($headers, $rawBody, $connection['secret'])) {
            ActivityLog::record(
                'platform.rejected', 'channel', $channel->id,
                'Từ chối một lần gửi tới địa chỉ nhận đơn của ' . $channel->name . ': xác thực thất bại (đơn giả mạo hoặc bị sửa giữa đường)'
            );
            error_log('[don-san] Xác thực thất bại ở địa chỉ nhận đơn của kênh ' . $channel->code . ' từ ' . client_ip());
            return $this->reply(401, 'unauthorized', 'Xác thực thất bại.');
        }

        try {
            $event = $connector->parse($rawBody);
            if ($event['event'] === 'cancelled') {
                return $this->cancelled($this->orders->cancelByPlatform($channel, $event));
            }
            $result = $this->orders->receive($channel, $event);
        } catch (ValidationException $e) {
            return $this->reply(422, 'invalid', $e->getMessage());
        }

        return ['status' => 200, 'body' => [
            'ok'         => true,
            'status'     => 'received',
            'duplicate'  => !$result['created'],
            'order_code' => $result['code'],
            'unmapped'   => $result['unmapped'],
        ]];
    }

    /** @param array{result: string, code: ?string} $outcome kết quả của PlatformOrderService::cancelByPlatform() */
    private function cancelled(array $outcome): array
    {
        switch ($outcome['result']) {
            case 'cancelled':
                return ['status' => 200, 'body' => ['ok' => true, 'status' => 'cancelled', 'already' => false, 'order_code' => $outcome['code']]];
            case 'already_cancelled':
                return ['status' => 200, 'body' => ['ok' => true, 'status' => 'cancelled', 'already' => true, 'order_code' => $outcome['code']]];
            case 'completed':
                return $this->reply(409, 'completed', 'Đơn đã hoàn tất nên tiệm không huỷ.') ;
            default:
                return $this->reply(404, 'not_found', 'Không có đơn nào mang mã đơn sàn này.');
        }
    }

    private function reply(int $status, string $error, string $message): array
    {
        return ['status' => $status, 'body' => ['ok' => false, 'error' => $error, 'message' => $message]];
    }
}
