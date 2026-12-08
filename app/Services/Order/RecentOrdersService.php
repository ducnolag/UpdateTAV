<?php
namespace App\Services\Order;

use App\Repositories\Order\OrderRepository;

/**
 * Dữ liệu cho thông báo nhỏ "vừa có khách đặt món..." ở giao diện khách.
 * Chỉ gồm đơn THẬT đã được tiệm xác nhận/hoàn tất trong 24 giờ qua, tối đa 5 đơn, và KHÔNG có dữ liệu cá nhân:
 * thay cho tên khách là "Khách ở <khu vực giao>" hoặc "Khách tại quầy". Đơn sàn không được đưa vào.
 *
 * Kết quả truy vấn được lưu đệm 60 giây trong storage/cache/ để trang được gọi nhiều cũng chỉ chạm CSDL mỗi phút một lần;
 * số phút "cách đây" luôn tính lại theo giờ hiện tại.
 */
class RecentOrdersService
{
    public const LIMIT       = 5;
    public const WINDOW_HOURS = 24;
    public const CACHE_SECONDS = 60;

    private OrderRepository $orders;
    private string $cacheFile;

    public function __construct(?OrderRepository $orders = null, ?string $cacheFile = null)
    {
        $this->orders    = $orders ?? new OrderRepository();
        $this->cacheFile = $cacheFile ?? BASE_PATH . '/storage/cache/recent-orders.json';
    }

    /** @return array<int, array{first_name_initial: string, product_name: string, minutes_ago: int}> */
    public function feed(?int $now = null): array
    {
        $now  = $now ?? time();
        $rows = $this->cachedRows($now);

        $list = [];
        foreach ($rows as $row) {
            $minutes = (int) floor(max(0, $now - $row['ts']) / 60);
            if ($minutes >= self::WINDOW_HOURS * 60) {
                continue;       // bản đệm cũ hơn một chút: bỏ đơn vừa ra khỏi khung 24 giờ
            }
            $list[] = [
                // Tên khoá giữ theo hợp đồng với giao diện; giá trị KHÔNG phải tên khách mà là nhãn khu vực
                'first_name_initial' => $row['who'],
                'product_name'       => $row['product'],
                'minutes_ago'        => $minutes,
            ];
        }
        return $list;
    }

    /** @return array<int, array{ts: int, who: string, product: string}> */
    private function cachedRows(int $now): array
    {
        $cached = @file_get_contents($this->cacheFile);
        if ($cached !== false) {
            $data = json_decode($cached, true);
            if (is_array($data) && isset($data['at'], $data['rows']) && is_array($data['rows'])
                && $now - (int) $data['at'] < self::CACHE_SECONDS && $now >= (int) $data['at']) {
                return $data['rows'];
            }
        }

        $rows = [];
        $since = date('Y-m-d H:i:s', $now - self::WINDOW_HOURS * 3600);
        foreach ($this->orders->recentPublic($since, self::LIMIT) as $row) {
            if ($row['product_name'] === null) {
                continue;
            }
            $rows[] = [
                'ts'      => (int) strtotime($row['created_at']),
                'who'     => $this->label($row),
                'product' => (string) $row['product_name'],
            ];
        }

        $dir = dirname($this->cacheFile);
        if (is_dir($dir) || @mkdir($dir, 0775, true)) {
            // Ghi ra file tạm rồi đổi tên: request khác không bao giờ đọc phải file đang ghi dở
            $tmp = $this->cacheFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (@file_put_contents($tmp, json_encode(['at' => $now, 'rows' => $rows], JSON_UNESCAPED_UNICODE)) !== false) {
                if (!@rename($tmp, $this->cacheFile)) {
                    @unlink($tmp);
                }
            }
        }
        return $rows;
    }

    private function label(array $row): string
    {
        if ($row['channel_code'] === 'web' && $row['fulfillment'] === 'delivery' && $row['zone_name'] !== null && $row['zone_name'] !== '') {
            return 'Khách ở ' . $row['zone_name'];
        }
        return 'Khách tại quầy';
    }
}
