<?php
namespace App\Services\System;

use App\Core\ValidationException;
use App\Models\Order;
use App\Repositories\System\ExportRepository;
use App\Services\Catalog\AdminProductService;

/**
 * Xuất dữ liệu ra file CSV (UC-7.10) từ ba trang: Đơn hàng, Sản phẩm, Thống kê. Chỉ chủ tiệm gọi được (route).
 * Mỗi hàm trả về tên file, nội dung CSV (có BOM, đã chống CSV Injection - xem CsvFile) và số dòng dữ liệu;
 * mỗi lần xuất ghi một dòng nhật ký "export.csv". Không cột nào chứa mật khẩu, mã xác thực hay khoá API (D-69).
 */
class CsvExportService
{
    private const FULFILLMENTS = ['delivery' => 'Giao tận nơi', 'pickup' => 'Nhận tại tiệm', 'dine_in' => 'Tại quán'];

    private ExportRepository $repo;

    public function __construct(?ExportRepository $repo = null)
    {
        $this->repo = $repo ?? new ExportRepository();
    }

    /** Thông báo khi khoảng ngày dài quá mức tối đa (mức lấy từ tham số stats_max_days, mặc định 366). */
    public static function rangeMessage(): string
    {
        return 'Chỉ xuất được tối đa ' . AdminStatsService::maxDays() . ' ngày. Hãy chọn lại khoảng ngày.';
    }

    /**
     * Đơn hàng theo đúng bộ lọc của màn hình Đơn hàng (trang-thai, kenh, thanh-toan, tt-thanh-toan, tu, den, q, cho-kiem-tra).
     * Không chọn ngày thì lấy khoảng dài nhất được phép tính đến hôm nay (hoặc đến "đến ngày" đã chọn).
     *
     * @return array{filename: string, content: string, rows: int}
     * @throws ValidationException khoảng ngày dài quá mức tối đa
     */
    public function orders(array $query): array
    {
        $text     = static function ($value): string { return is_string($value) ? trim($value) : ''; };
        $channels = $this->repo->channelNames();
        $status   = $text($query['trang-thai'] ?? '');
        $method   = $text($query['thanh-toan'] ?? '');
        $paid     = $text($query['tt-thanh-toan'] ?? '');
        $channel  = $text($query['kenh'] ?? '');
        $keyword  = $text($query['q'] ?? '');
        [$from, $to] = $this->exportRange($text($query['tu'] ?? ''), $text($query['den'] ?? ''));

        $filter = [
            'status'         => isset(Order::STATUS_LABELS[$status]) ? $status : null,
            'channel_id'     => ctype_digit($channel) && isset($channels[(int) $channel]) ? (int) $channel : null,
            'payment_method' => isset(Order::PAYMENT_METHOD_LABELS[$method]) ? $method : null,
            'payment_status' => isset(Order::PAYMENT_STATUS_LABELS[$paid]) ? $paid : null,
            'from'           => $from,
            'to'             => $to,
            'keyword'        => mb_check_encoding($keyword, 'UTF-8') ? mb_substr($keyword, 0, 100) : '',
            'awaiting'       => $text($query['cho-kiem-tra'] ?? '') === '1',
        ];

        $header = [
            'Mã đơn', 'Mã đơn trên sàn', 'Thời điểm đặt', 'Kênh bán', 'Hình thức nhận', 'Khu vực giao', 'Người nhận', 'Số điện thoại',
            'Địa chỉ', 'Ghi chú', 'Món', 'Tạm tính', 'Giảm khuyến mãi', 'Giảm mã giảm giá', 'Phí giao', 'Giảm phí giao', 'Phí sàn',
            'Tổng tiền', 'Phương thức thanh toán', 'Trạng thái thanh toán', 'Trạng thái đơn', 'Lý do huỷ',
        ];
        $rows = [];
        foreach ($this->repo->orders($filter) as $o) {
            $rows[] = [
                (string) $o['code'],
                (string) ($o['external_code'] ?? ''),
                date('d/m/Y H:i', strtotime($o['created_at'])),
                (string) $o['channel_name'],
                self::FULFILLMENTS[$o['fulfillment']] ?? (string) $o['fulfillment'],
                (string) ($o['zone_name'] ?? ''),
                (string) ($o['receiver_name'] ?? ''),
                (string) ($o['phone'] ?? ''),
                (string) ($o['address'] ?? ''),
                (string) ($o['note'] ?? ''),
                (string) ($o['items'] ?? ''),
                (int) $o['subtotal'],
                (int) $o['promotion_discount'],
                (int) $o['coupon_discount'],
                (int) $o['shipping_fee'],
                (int) $o['shipping_discount'],
                (int) $o['channel_fee'],
                (int) $o['total'],
                Order::PAYMENT_METHOD_LABELS[$o['payment_method']] ?? (string) $o['payment_method'],
                Order::PAYMENT_STATUS_LABELS[$o['payment_status']] ?? (string) $o['payment_status'],
                Order::STATUS_LABELS[$o['status']] ?? (string) $o['status'],
                (string) ($o['cancel_reason'] ?? ''),
            ];
        }

        $parts = ['từ ' . $from . ' đến ' . $to];
        if ($filter['status'] !== null) {
            $parts[] = 'trạng thái ' . Order::STATUS_LABELS[$filter['status']];
        }
        if ($filter['channel_id'] !== null) {
            $parts[] = 'kênh ' . $channels[$filter['channel_id']];
        }
        return $this->finish('don-hang_' . $from . '_' . $to . '.csv', $header, $rows, 'Đơn hàng, ' . implode(', ', $parts));
    }

    /**
     * Sản phẩm theo bộ lọc của màn hình Sản phẩm (q, danh-muc, trang-thai, sap-xep). Không có khoảng ngày.
     *
     * @return array{filename: string, content: string, rows: int}
     */
    public function products(array $query): array
    {
        $text     = static function ($value): string { return is_string($value) ? trim($value) : ''; };
        $keyword  = $text($query['q'] ?? '');
        $keyword  = mb_check_encoding($keyword, 'UTF-8') ? mb_substr($keyword, 0, 100) : '';
        $category = $text($query['danh-muc'] ?? '');
        $category = ctype_digit($category) && (int) $category > 0 && strlen($category) <= 10 ? (int) $category : null;
        $status   = $text($query['trang-thai'] ?? '');
        $status   = isset(AdminProductService::STATUSES[$status]) ? $status : null;
        $sort     = $text($query['sap-xep'] ?? '');
        $sort     = isset(AdminProductService::SORTS[$sort]) ? $sort : AdminProductService::DEFAULT_SORT;

        $header = ['Mã', 'Tên món', 'Đường dẫn', 'Danh mục', 'Giá bán', 'Giá cũ', 'Loại', 'Trạng thái', 'Đã bán', 'Điểm đánh giá', 'Số đánh giá', 'Ngày tạo', 'Mã món'];
        $rows   = [];
        foreach ($this->repo->products($category, $status, $keyword, $sort) as $p) {
            $rows[] = [
                (int) $p['id'],
                (string) $p['name'],
                (string) $p['slug'],
                (string) $p['category_name'],
                (int) $p['price'],
                $p['price_old'] === null ? null : (int) $p['price_old'],
                (int) $p['is_combo'] === 1 ? 'Combo' : 'Món lẻ',
                AdminProductService::STATUSES[$p['status']] ?? (string) $p['status'],
                (int) $p['sold_count'],
                (float) $p['rating_avg'],
                (int) $p['rating_count'],
                date('d/m/Y', strtotime($p['created_at'])),
                (string) ($p['sku'] ?? ''),   // mã món (SKU): thêm ở cuối để vị trí các cột cũ không đổi
            ];
        }

        $parts = [];
        if ($status !== null) {
            $parts[] = 'trạng thái ' . AdminProductService::STATUSES[$status];
        }
        if ($category !== null) {
            $parts[] = 'danh mục #' . $category;
        }
        if ($keyword !== '') {
            $parts[] = 'từ khoá "' . $keyword . '"';
        }
        return $this->finish('san-pham_' . date('Y-m-d') . '.csv', $header, $rows, 'Sản phẩm' . ($parts ? ', ' . implode(', ', $parts) : ''));
    }

    /**
     * Thống kê doanh thu theo ngày và kênh của khoảng đang xem ở màn hình Thống kê (UC-7.5): mỗi dòng là một ngày
     * của một kênh có số liệu.
     *
     * @return array{filename: string, content: string, rows: int}
     * @throws ValidationException khoảng ngày dài quá mức tối đa
     */
    public function stats(array $query): array
    {
        $text = static function ($value): string { return is_string($value) ? trim($value) : ''; };
        $fromInput = AdminStatsService::dateOrNull($text($query['tu'] ?? ''));
        $toInput   = AdminStatsService::dateOrNull($text($query['den'] ?? ''));
        if ($fromInput !== null) {
            // Thiếu "đến ngày" thì tính đến hôm nay, như màn hình Thống kê
            $end = $toInput ?? date('Y-m-d');
            $this->assertSpan(min($fromInput, $end), max($fromInput, $end));
        }
        $report = (new AdminStatsService())->report((string) $fromInput, (string) $toInput);

        $header = ['Ngày', 'Kênh bán', 'Số đơn hoàn tất', 'Doanh thu', 'Phí sàn và khấu trừ', 'Thực nhận', 'Nguồn số liệu'];
        $rows   = [];
        foreach ($report['days'] as $day => $row) {
            foreach ($row['channels'] as $channelId => $part) {
                $rows[] = [
                    date('d/m/Y', strtotime($day)),
                    $report['channels'][$channelId]->name,
                    (int) $part['orders'],
                    (int) $part['revenue'],
                    (int) $part['fee'],
                    (int) $part['revenue'] - (int) $part['fee'],
                    $part['source'] === 'summary' ? 'Tổng kết ngày' : 'Đơn hoàn tất',
                ];
            }
        }
        return $this->finish(
            'thong-ke_' . $report['from'] . '_' . $report['to'] . '.csv',
            $header,
            $rows,
            'Thống kê, từ ' . $report['from'] . ' đến ' . $report['to']
        );
    }

    // ------------------------------------------------------------------

    /**
     * Khoảng ngày của một lần xuất đơn hàng.
     *
     * @return array{0: string, 1: string} [from, to] dạng 'Y-m-d'
     * @throws ValidationException
     */
    private function exportRange(string $fromInput, string $toInput): array
    {
        $from = AdminStatsService::dateOrNull($fromInput);
        $to   = AdminStatsService::dateOrNull($toInput);
        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        $to   = $to ?? date('Y-m-d');
        $from = $from ?? date('Y-m-d', strtotime($to . ' -' . (AdminStatsService::maxDays() - 1) . ' days'));
        if ($from > $to) {
            // Chỉ chọn "từ ngày" ở tương lai: không có đơn nào, xuất khoảng một ngày
            $to = $from;
        }
        $this->assertSpan($from, $to);
        return [$from, $to];
    }

    /** @throws ValidationException khi [from, to] dài hơn số ngày tối đa */
    private function assertSpan(string $from, string $to): void
    {
        $days = (int) ((strtotime($to) - strtotime($from)) / 86400) + 1;
        if ($days > AdminStatsService::maxDays()) {
            throw new ValidationException(self::rangeMessage());
        }
    }

    /** Dựng file, ghi nhật ký lần xuất. */
    private function finish(string $filename, array $header, array $rows, string $what): array
    {
        $count = count($rows);
        ActivityLog::record('export.csv', null, null, $what . ': ' . $count . ' dòng');
        return ['filename' => $filename, 'content' => CsvFile::build($header, $rows), 'rows' => $count];
    }
}
