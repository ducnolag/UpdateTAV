<?php
namespace App\Services\Pos\Platform;

use App\Core\ValidationException;

/**
 * Sàn giả lập của bản đồ án (D-06): gửi đơn mẫu đúng định dạng và xác thực bằng chữ ký HMAC-SHA256 (D-51).
 * Sàn lấy nguyên văn nội dung gửi đi trộn với khoá bí mật dùng chung để ra chữ ký, gửi kèm trong header X-Signature;
 * tiệm tính lại theo cùng cách và so khớp. Nội dung bị sửa giữa đường thì chữ ký không còn khớp.
 *
 * Nội dung là JSON:
 *   {"event": "order.created", "order_code": "GL-0001", "customer": {"name": "...", "phone": "..."}, "note": "...",
 *    "items": [{"code": "MON-01", "name": "Mì trộn", "quantity": 2, "unit_price": 35000, "note": "..."}],
 *    "total": 70000, "commission": 14000}
 *   {"event": "order.cancelled", "order_code": "GL-0001", "reason": "Khách huỷ trên ứng dụng"}
 */
class MockPlatformConnector implements PlatformConnector
{
    public const CODE             = 'mock';
    public const SIGNATURE_HEADER = 'x-signature';

    private const MAX_MONEY    = 100000000;
    private const MAX_QUANTITY = 1000;

    public function code(): string
    {
        return self::CODE;
    }

    public function label(): string
    {
        return 'Sàn giả lập';
    }

    public function authDescription(): string
    {
        return 'Chữ ký HMAC-SHA256 của nội dung, gửi trong header X-Signature';
    }

    /** Chữ ký của một nội dung: HMAC-SHA256 dạng hex. Sàn giả lập ở trang Kết nối sàn dùng hàm này để ký đơn mẫu. */
    public static function sign(string $rawBody, string $secret): string
    {
        return hash_hmac('sha256', $rawBody, $secret);
    }

    public function authenticate(array $headers, string $rawBody, string $secret): bool
    {
        $given = trim((string) ($headers[self::SIGNATURE_HEADER] ?? ''));
        if (strncasecmp($given, 'sha256=', 7) === 0) {
            $given = substr($given, 7);
        }
        if ($secret === '' || $given === '' || !ctype_xdigit($given)) {
            return false;
        }
        return hash_equals(self::sign($rawBody, $secret), strtolower($given));
    }

    public function parse(string $rawBody): array
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            throw new ValidationException('Nội dung không phải JSON hợp lệ.');
        }
        $event = $data['event'] ?? null;
        $code  = $this->text($data['order_code'] ?? null, 50);
        if ($code === null || !preg_match('/^[A-Za-z0-9][A-Za-z0-9_\-#\/.]*$/', $code)) {
            throw new ValidationException('Thiếu mã đơn sàn (order_code) hoặc mã có ký tự không hợp lệ.');
        }

        if ($event === 'order.cancelled') {
            return ['event' => 'cancelled', 'external_code' => $code, 'reason' => $this->text($data['reason'] ?? null, 150)];
        }
        if ($event !== 'order.created') {
            throw new ValidationException('Loại sự kiện (event) không được hỗ trợ.');
        }

        $rows = $data['items'] ?? null;
        if (!is_array($rows) || !$rows) {
            throw new ValidationException('Đơn không có món nào (items).');
        }
        $items = [];
        $sum   = 0;
        foreach ($rows as $row) {
            $itemCode = is_array($row) ? $this->text($row['code'] ?? null, 60) : null;
            $name     = is_array($row) ? $this->text($row['name'] ?? null, 150) : null;
            $quantity = is_array($row) ? ($row['quantity'] ?? null) : null;
            $price    = is_array($row) ? ($row['unit_price'] ?? null) : null;
            if ($itemCode === null || $name === null || !is_int($quantity) || $quantity < 1 || $quantity > self::MAX_QUANTITY
                || !is_int($price) || $price < 0 || $price > self::MAX_MONEY) {
                throw new ValidationException('Dòng món sai dạng: cần code, name, quantity (số nguyên từ 1) và unit_price (số nguyên từ 0).');
            }
            $items[] = [
                'code'       => $itemCode,
                'name'       => $name,
                'quantity'   => $quantity,
                'unit_price' => $price,
                'note'       => $this->text($row['note'] ?? null, 255),
            ];
            $sum += $quantity * $price;
        }

        $total = $data['total'] ?? null;
        if (!is_int($total) || $total !== $sum || $total > self::MAX_MONEY) {
            throw new ValidationException('Tổng tiền (total) không khớp với các dòng món.');
        }
        $fee = $data['commission'] ?? null;
        if ($fee !== null && (!is_int($fee) || $fee < 0 || $fee > $total)) {
            throw new ValidationException('Phí sàn (commission) phải là số nguyên từ 0 đến tổng tiền của đơn.');
        }

        $customer = is_array($data['customer'] ?? null) ? $data['customer'] : [];
        return [
            'event'         => 'created',
            'external_code' => $code,
            'customer_name' => $this->text($customer['name'] ?? null, 100),
            'phone'         => $this->text($customer['phone'] ?? null, 15),
            'note'          => $this->text($data['note'] ?? null, 500),
            'items'         => $items,
            'total'         => $total,
            'fee'           => $fee,
        ];
    }

    /**
     * Sàn giả lập không có máy chủ riêng: trạng thái tiệm báo về được ghi ở sổ platform_order_events (do PlatformOrderService ghi)
     * và hiện ở mục "Sàn giả lập" của trang Kết nối sàn, nên ở đây coi như sàn đã nhận.
     */
    public function reportStatus(array $order, string $status, string $secret): bool
    {
        return true;
    }

    /** Chuỗi đã bỏ ký tự điều khiển và khoảng trắng thừa, cắt cho vừa cột; rỗng hoặc không phải chuỗi / số thì null. */
    private function text($value, int $max): ?string
    {
        if (is_int($value)) {
            $value = (string) $value;
        }
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return null;
        }
        $value = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value));
        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
