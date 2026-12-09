<?php
namespace App\Services\Pos\Platform;

use App\Core\ValidationException;

/**
 * Bộ kết nối của một sàn giao đồ ăn (UC-3.3). Mỗi sàn là một lớp riêng cài giao diện này: cách xác thực, định dạng dữ liệu
 * và cách báo trạng thái nằm trọn trong bộ kết nối, nên thêm sàn không phải sửa phần xử lý đơn (PlatformOrderService).
 * Đăng ký bộ kết nối mới ở PlatformConnectors::all().
 */
interface PlatformConnector
{
    /** Mã bộ kết nối, lưu ở channel_connections.connector (chữ thường, tối đa 30 ký tự). */
    public function code(): string;

    /** Tên hiển thị ở trang Kết nối sàn. */
    public function label(): string;

    /** Mô tả ngắn cách sàn chứng minh dữ liệu là do chính sàn gửi (hiện ở trang Kết nối sàn). */
    public function authDescription(): string;

    /**
     * Xác thực đơn từ sàn (D-51): dữ liệu gửi tới địa chỉ nhận đơn có đúng do sàn gửi và không bị sửa giữa đường không.
     *
     * @param array<string, string> $headers tên header viết thường => giá trị
     * @param string                $rawBody nội dung nguyên văn sàn gửi
     * @param string                $secret  khoá bí mật của kết nối (channel_connections.secret)
     */
    public function authenticate(array $headers, string $rawBody, string $secret): bool;

    /**
     * Đọc dữ liệu sàn gửi thành sự kiện theo dạng chung:
     *   ['event' => 'created', 'external_code' => string, 'customer_name' => ?string, 'phone' => ?string, 'note' => ?string,
     *    'items' => [['code' => string, 'name' => string, 'quantity' => int, 'unit_price' => int, 'note' => ?string], ...],
     *    'total' => int, 'fee' => ?int]      // fee null: sàn không gửi phí, hệ thống tính theo % phí của kênh
     *   ['event' => 'cancelled', 'external_code' => string, 'reason' => ?string]
     *
     * @throws ValidationException khi dữ liệu không đọc được hoặc sai dạng (thông báo được trả lại cho sàn)
     */
    public function parse(string $rawBody): array;

    /**
     * Báo lại trạng thái của đơn cho sàn (UC-3.3 bước 9).
     *
     * @param array  $order  id, code, external_code, channel_id
     * @param string $status 'accepted' (đã nhận) | 'ready' (đã sẵn sàng)
     * @return bool sàn đã nhận được hay chưa (ghi vào platform_order_events.delivered)
     */
    public function reportStatus(array $order, string $status, string $secret): bool;
}
