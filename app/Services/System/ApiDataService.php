<?php
namespace App\Services\System;

use App\Models\Order;
use App\Repositories\System\ApiDataRepository;

/**
 * Dữ liệu Web API /api/v1 trả cho ứng dụng ngoài (UC-7.9): thực đơn, đơn hàng và thống kê doanh thu.
 * Chỉ đọc. Tham số sai ném ApiException 'invalid_parameter' (400), không có món / đơn ném 'not_found' (404).
 * Dữ liệu đơn không có thông tin cá nhân của khách: không tên, số điện thoại, email, địa chỉ chi tiết, ghi chú (D-69).
 */
class ApiDataService
{
    private const PRODUCT_STATUS_LABELS = ['available' => 'Đang bán', 'sold_out' => 'Tạm hết'];

    private ApiDataRepository $repo;

    public function __construct(?ApiDataRepository $repo = null)
    {
        $this->repo = $repo ?? new ApiDataRepository();
    }

    /**
     * Thực đơn: các món đang bán (kể cả món tạm hết), có phân trang.
     *
     * @param array $query trang, moi-trang, danh-muc
     * @return array{data: array[], pagination: array}
     */
    public function menu(array $query): array
    {
        [$page, $perPage] = $this->paging($query);
        $categoryId = $this->positiveInt($query, 'danh-muc');
        if ($categoryId !== null && !$this->repo->categoryExists($categoryId)) {
            throw new ApiException('invalid_parameter', 'Tham số "danh-muc" không phải mã của một danh mục đang dùng.');
        }

        $total = $this->repo->countProducts($categoryId);
        $rows  = $total === 0 ? [] : $this->repo->products($categoryId, $perPage, ($page - 1) * $perPage);

        return [
            'data'       => array_map([$this, 'productView'], $rows),
            'pagination' => $this->pagination($page, $perPage, $total),
        ];
    }

    /** Chi tiết một món đang bán kèm mô tả và các nhóm lựa chọn. */
    public function product(string $id): array
    {
        if (!ctype_digit($id) || strlen($id) > 10 || (int) $id < 1) {
            throw new ApiException('invalid_parameter', 'Mã món phải là số nguyên dương.');
        }
        $row = $this->repo->findProduct((int) $id);
        if ($row === null) {
            throw new ApiException('not_found', 'Không có món nào mang mã này trong thực đơn.');
        }

        $options = [];
        foreach ($this->repo->optionsOf((int) $row['id']) as $line) {
            $key = (int) $line['option_id'];
            if (!isset($options[$key])) {
                $options[$key] = [
                    'name'       => $line['option_name'],
                    'min_select' => (int) $line['min_select'],
                    'max_select' => (int) $line['max_select'],
                    'choices'    => [],
                ];
            }
            $options[$key]['choices'][] = [
                'name'         => $line['choice_name'],
                'price_delta'  => (int) $line['price_delta'],
                'is_available' => (bool) $line['is_available'],
            ];
        }

        return ['data' => $this->productView($row) + [
            'description' => (string) ($row['description'] ?? ''),
            'options'     => array_values($options),
        ]];
    }

    /**
     * Đơn đặt trong một ngày, lọc được theo trạng thái, có phân trang.
     *
     * @param array $query ngay ('YYYY-MM-DD', mặc định hôm nay), trang-thai, trang, moi-trang
     * @return array{data: array[], pagination: array, filter: array}
     */
    public function orders(array $query): array
    {
        [$page, $perPage] = $this->paging($query);

        $date = $this->stringParam($query, 'ngay');
        if ($date === null) {
            $date = date('Y-m-d');
        } elseif (!$this->isDate($date)) {
            throw new ApiException('invalid_parameter', 'Tham số "ngay" phải là ngày có thật theo dạng YYYY-MM-DD.');
        }
        $status = $this->stringParam($query, 'trang-thai');
        if ($status !== null && !isset(Order::STATUS_LABELS[$status])) {
            throw new ApiException(
                'invalid_parameter',
                'Tham số "trang-thai" phải là một trong: ' . implode(', ', array_keys(Order::STATUS_LABELS)) . '.'
            );
        }

        $total = $this->repo->countOrders($date, $status);
        $rows  = $total === 0 ? [] : $this->repo->orders($date, $status, $perPage, ($page - 1) * $perPage);
        $items = $this->repo->itemsOf(array_map(static function (array $row): int { return (int) $row['id']; }, $rows));

        $data = [];
        foreach ($rows as $row) {
            $data[] = $this->orderView($row, $items[(int) $row['id']] ?? []);
        }
        return [
            'data'       => $data,
            'pagination' => $this->pagination($page, $perPage, $total),
            'filter'     => ['ngay' => $date, 'trang-thai' => $status],
        ];
    }

    /** Trạng thái và nội dung một đơn theo mã đơn. */
    public function order(string $code): array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,20}$/', $code)) {
            throw new ApiException('invalid_parameter', 'Mã đơn chỉ gồm chữ cái, chữ số, gạch ngang, tối đa 20 ký tự.');
        }
        $row = $this->repo->findOrderByCode($code);
        if ($row === null) {
            throw new ApiException('not_found', 'Không có đơn nào mang mã này.');
        }
        $items = $this->repo->itemsOf([(int) $row['id']]);
        return ['data' => $this->orderView($row, $items[(int) $row['id']] ?? [])];
    }

    /**
     * Thống kê doanh thu theo khoảng ngày, dùng cùng cách tính với trang quản trị: đơn hoàn tất đã thanh toán.
     * Khoảng ngày mặc định và giới hạn tối đa dùng chung tham số của trang Thống kê.
     *
     * @param array $query tu, den (YYYY-MM-DD, tuỳ chọn)
     */
    public function revenue(array $query): array
    {
        $fromInput = $this->stringParam($query, 'tu');
        $toInput   = $this->stringParam($query, 'den');

        foreach (['tu' => $fromInput, 'den' => $toInput] as $name => $value) {
            if ($value !== null && AdminStatsService::dateOrNull($value) === null) {
                throw new ApiException('invalid_parameter', 'Tham số "' . $name . '" phải là ngày hợp lệ theo dạng YYYY-MM-DD.');
            }
        }

        $report = (new AdminStatsService())->report($fromInput ?? '', $toInput ?? '');
        $days = [];
        foreach ($report['days'] as $date => $day) {
            $byChannel = [];
            foreach ($day['channels'] as $channelId => $values) {
                $byChannel[] = [
                    'id'      => (int) $channelId,
                    'name'    => $report['channels'][$channelId]->name,
                    'orders'  => (int) $values['orders'],
                    'revenue' => (int) $values['revenue'],
                    'fee'     => (int) $values['fee'],
                    'net'     => (int) $values['revenue'] - (int) $values['fee'],
                ];
            }
            $days[] = [
                'date'     => $date,
                'orders'   => (int) $day['orders'],
                'revenue'  => (int) $day['revenue'],
                'fee'      => (int) $day['fee'],
                'net'      => (int) $day['revenue'] - (int) $day['fee'],
                'channels' => $byChannel,
            ];
        }

        return [
            'data' => [
                'from'    => $report['from'],
                'to'      => $report['to'],
                'clamped' => $report['clamped'],
                'total'   => [
                    'orders'  => (int) $report['total']['orders'],
                    'revenue' => (int) $report['revenue']['before'],
                    'fee'     => (int) $report['total']['fee'],
                    'net'     => (int) $report['total']['net'],
                ],
                'refunds' => [
                    'amount'          => (int) $report['revenue']['refunded'],
                    'revenue_after'   => (int) $report['revenue']['after'],
                ],
                'days' => $days,
            ],
        ];
    }

    // ------------------------------------------------------------------

    private function productView(array $row): array
    {
        $image = (string) ($row['image_url'] ?? '');
        return [
            'id'           => (int) $row['id'],
            'sku'          => $row['sku'] ?? null,   // mã món (SKU), ví dụ MC001
            'name'         => $row['name'],
            'slug'         => $row['slug'],
            'category'     => ['id' => (int) $row['category_id'], 'name' => $row['category_name']],
            'price'        => (int) $row['price'],
            'price_old'    => $row['price_old'] === null ? null : (int) $row['price_old'],
            'is_combo'     => (bool) $row['is_combo'],
            'status'       => $row['status'],
            'status_label' => self::PRODUCT_STATUS_LABELS[$row['status']] ?? $row['status'],
            'sold_count'   => (int) $row['sold_count'],
            'rating'       => ['average' => (float) $row['rating_avg'], 'count' => (int) $row['rating_count']],
            'image_url'    => $image === '' ? null : absolute_url($image),
            'url'          => app_url('/san-pham/' . rawurlencode($row['slug'])),
        ];
    }

    /** Một đơn không kèm thông tin cá nhân của khách: chỉ mã đơn, thời điểm, kênh, khu vực giao, món, tiền, trạng thái. */
    private function orderView(array $row, array $items): array
    {
        $lines = [];
        foreach ($items as $item) {
            $lines[] = [
                'name'       => $item['product_name'],
                'options'    => $item['options_text'] === null || $item['options_text'] === '' ? null : $item['options_text'],
                'quantity'   => (int) $item['quantity'],
                'unit_price' => (int) $item['unit_price'],
                'line_total' => (int) $item['line_total'],
            ];
        }
        return [
            'code'              => $row['code'],
            'created_at'        => date('c', strtotime($row['created_at'])),
            'channel'           => ['code' => $row['channel_code'], 'name' => $row['channel_name']],
            'fulfillment'       => $row['fulfillment'],
            'delivery_zone'     => $row['zone_name'],
            'status'            => $row['status'],
            'status_label'      => Order::STATUS_LABELS[$row['status']] ?? $row['status'],
            'payment_method'    => $row['payment_method'],
            'payment_status'    => $row['payment_status'],
            'amounts'           => [
                'subtotal'           => (int) $row['subtotal'],
                'promotion_discount' => (int) $row['promotion_discount'],
                'coupon_discount'    => (int) $row['coupon_discount'],
                'shipping_fee'       => (int) $row['shipping_fee'],
                'shipping_discount'  => (int) $row['shipping_discount'],
                'total'              => (int) $row['total'],
            ],
            'items'             => $lines,
        ];
    }

    /** @return array{0: int, 1: int} [trang, số dòng mỗi trang] */
    private function paging(array $query): array
    {
        $max     = max(1, Settings::int('api_page_size_max'));
        $page    = $this->positiveInt($query, 'trang') ?? 1;
        $perPage = $this->positiveInt($query, 'moi-trang') ?? min($max, max(1, Settings::int('api_page_size')));
        if ($perPage > $max) {
            throw new ApiException('invalid_parameter', 'Tham số "moi-trang" tối đa là ' . $max . '.');
        }
        return [$page, $perPage];
    }

    private function pagination(int $page, int $perPage, int $total): array
    {
        return [
            'page'        => $page,
            'per_page'    => $perPage,
            'total'       => $total,
            'total_pages' => (int) ceil($total / $perPage),
        ];
    }

    /** Tham số dạng chuỗi; không gửi hoặc để trống trả về null; gửi dạng mảng (?a[]=1) là sai. */
    private function stringParam(array $query, string $key): ?string
    {
        if (!array_key_exists($key, $query)) {
            return null;
        }
        if (!is_string($query[$key])) {
            throw new ApiException('invalid_parameter', 'Tham số "' . $key . '" không hợp lệ.');
        }
        $value = trim($query[$key]);
        return $value === '' ? null : $value;
    }

    /** Tham số số nguyên dương (số trang âm, bằng 0 hoặc không phải số là sai). */
    private function positiveInt(array $query, string $key): ?int
    {
        $value = $this->stringParam($query, $key);
        if ($value === null) {
            return null;
        }
        if (!ctype_digit($value) || strlen($value) > 9 || (int) $value < 1) {
            throw new ApiException('invalid_parameter', 'Tham số "' . $key . '" phải là số nguyên dương.');
        }
        return (int) $value;
    }

    private function isDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
