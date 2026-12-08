<?php
namespace App\Services\System;

use App\Core\Auth;
use App\Repositories\System\ActivityLogRepository;

/**
 * Nhật ký thao tác trong trang quản trị: ai làm gì, với đối tượng nào, lúc nào, từ địa chỉ IP nào.
 * Gọi ActivityLog::record() ngay sau khi một thao tác thêm/sửa/xoá/bật tắt đã thành công.
 */
class ActivityLog
{
    public const PER_PAGE = 30;

    /** Nhãn tiếng Việt của các mã thao tác; mã chưa khai báo thì hiển thị nguyên mã. */
    public const ACTIONS = [
        'category.create'      => 'Thêm danh mục',
        'category.update'      => 'Sửa danh mục',
        'category.delete'      => 'Xoá danh mục',
        'product.create'       => 'Thêm sản phẩm',
        'product.update'       => 'Sửa sản phẩm',
        'product.delete'       => 'Xoá sản phẩm',
        'product.hide'         => 'Ẩn sản phẩm',
        'product.status'       => 'Đổi trạng thái sản phẩm',
        'product.bulk_price'   => 'Cập nhật giá hàng loạt',
        'coupon.create'        => 'Thêm mã giảm giá',
        'coupon.update'        => 'Sửa mã giảm giá',
        'coupon.delete'        => 'Xoá mã giảm giá',
        'coupon.toggle'        => 'Bật/tắt mã giảm giá',
        'promotion.create'     => 'Thêm khuyến mãi',
        'promotion.update'     => 'Sửa khuyến mãi',
        'promotion.delete'     => 'Xoá khuyến mãi',
        'promotion.toggle'     => 'Bật/tắt khuyến mãi',
        'customer.lock'        => 'Khoá khách hàng',
        'customer.unlock'      => 'Mở khoá khách hàng',
        'tier.create'          => 'Thêm hạng thành viên',
        'tier.update'          => 'Sửa hạng thành viên',
        'tier.delete'          => 'Xoá hạng thành viên',
        'staff.create'         => 'Thêm nhân viên',
        'staff.update'         => 'Sửa nhân viên',
        'staff.delete'         => 'Xoá nhân viên',
        'staff.lock'           => 'Khoá nhân viên',
        'staff.unlock'         => 'Mở khoá nhân viên',
        'staff.reset_password' => 'Đặt lại mật khẩu nhân viên',
        'owner.cli'            => 'Tạo chủ tiệm từ dòng lệnh',
        'settings.update'      => 'Sửa cấu hình',
        'zone.create'          => 'Thêm khu vực giao hàng',
        'zone.update'          => 'Sửa khu vực giao hàng',
        'zone.delete'          => 'Xoá khu vực giao hàng',
        'zone.deactivate'      => 'Ngừng khu vực giao hàng',
        'channel.update'       => 'Sửa kênh bán',
        'order.status'         => 'Chuyển trạng thái đơn hàng',
        'order.cancel'         => 'Huỷ đơn hàng',
        'order.payment_confirm' => 'Xác nhận đã nhận tiền',
        'order.refund'         => 'Ghi nhận hoàn tiền',
        'order.pos'            => 'Tạo đơn bán tại quầy',
        'bank.attach'          => 'Gắn giao dịch ngân hàng vào đơn',
        'summary.save'         => 'Nhập tổng kết sàn',
        'summary.delete'       => 'Xoá tổng kết sàn',
        // Nội dung
        'banner.create'        => 'Thêm banner',
        'banner.update'        => 'Sửa banner',
        'banner.delete'        => 'Xoá banner',
        'post.create'          => 'Thêm bài viết',
        'post.update'          => 'Sửa bài viết',
        'post.delete'          => 'Xoá bài viết',
        'post.publish'         => 'Đăng/ẩn bài viết',
        'comment.visibility'   => 'Ẩn/hiện bình luận',
        'comment.delete'       => 'Xoá bình luận',
        'contact.handled'      => 'Đánh dấu đã xử lý liên hệ',
        'contact.delete'       => 'Xoá tin nhắn liên hệ',
        // Thương mại mở rộng: đánh giá, kho
        'review.hide'          => 'Ẩn đánh giá',
        'review.show'          => 'Hiện lại đánh giá',
        'supplier.create'      => 'Thêm nhà cung cấp',
        'supplier.update'      => 'Sửa nhà cung cấp',
        'supplier.delete'      => 'Xoá nhà cung cấp',
        'ingredient.create'    => 'Thêm nguyên liệu',
        'ingredient.update'    => 'Sửa nguyên liệu',
        'ingredient.delete'    => 'Xoá nguyên liệu',
        'recipe.update'        => 'Sửa định mức món',
        'purchase.create'      => 'Tạo phiếu nhập kho',
        'stockcount.create'    => 'Tạo phiếu kiểm kho',
        // Giao diện (ThemeService)
        'theme.update'         => 'Sửa chữ giao diện',
        'theme.image'          => 'Đổi ảnh giao diện',
        'theme.reset'          => 'Khôi phục giao diện mặc định',
        // Vận hành (bin/db-backup.php, bin/db-restore.php)
        'backup.create'        => 'Sao lưu CSDL',
        'backup.restore'       => 'Khôi phục CSDL',
    ];

    /**
     * Ghi một dòng nhật ký với người đang đăng nhập và địa chỉ IP hiện tại.
     * Lỗi khi ghi nhật ký chỉ được ghi vào log, không làm hỏng thao tác chính đã hoàn tất.
     */
    public static function record(string $action, ?string $entity = null, ?int $entityId = null, ?string $detail = null): void
    {
        try {
            (new ActivityLogRepository())->insert(
                Auth::id(),
                mb_substr($action, 0, 50),
                $entity === null ? null : mb_substr($entity, 0, 50),
                $entityId,
                $detail === null ? null : mb_substr($detail, 0, 500),
                PHP_SAPI === 'cli' ? 'cli' : client_ip()
            );
        } catch (\Throwable $e) {
            error_log('Không ghi được nhật ký thao tác: ' . $e);
        }
    }

    /**
     * Một trang nhật ký cho màn hình xem; bộ lọc sai dạng thì bỏ qua.
     *
     * @return array{logs: \App\Models\ActivityLogEntry[], total: int, page: int, totalPages: int,
     *               userId: ?int, from: ?string, to: ?string, actors: array<int, string>}
     */
    public function page(string $userId, string $from, string $to, int $page): array
    {
        $repo   = new ActivityLogRepository();
        $actors = $repo->actors();

        $userId = ctype_digit($userId) && isset($actors[(int) $userId]) ? (int) $userId : null;
        $from   = $this->dateOrNull($from);
        $to     = $this->dateOrNull($to);

        $total      = $repo->count($userId, $from, $to);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        return [
            'logs'       => $total === 0 ? [] : $repo->search($userId, $from, $to, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'userId'     => $userId,
            'from'       => $from,
            'to'         => $to,
            'actors'     => $actors,
        ];
    }

    public static function label(string $action): string
    {
        return self::ACTIONS[$action] ?? $action;
    }

    private function dateOrNull(string $value): ?string
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
