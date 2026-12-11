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
    /** Số dòng mỗi trang khi chưa đọc được tham số activity_logs_per_page. */
    public const PER_PAGE = 30;

    /** Số dòng mỗi trang của màn hình Nhật ký (tham số activity_logs_per_page, mặc định 30; D-27). */
    public static function perPage(): int
    {
        return max(1, Settings::int('activity_logs_per_page'));
    }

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
        'flash_sale.create'    => 'Tạo đợt flash sale',
        'flash_sale.update'    => 'Sửa đợt flash sale',
        'flash_sale.delete'    => 'Xoá đợt flash sale',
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
        'admin.login'          => 'Đăng nhập trang quản trị',
        'settings.update'      => 'Sửa cấu hình',
        'zone.create'          => 'Thêm khu vực giao hàng',
        'zone.update'          => 'Sửa khu vực giao hàng',
        'zone.delete'          => 'Xoá khu vực giao hàng',
        'zone.deactivate'      => 'Ngừng khu vực giao hàng',
        'channel.update'       => 'Sửa kênh bán',
        'order.status'         => 'Chuyển trạng thái đơn hàng',
        'order.cancel'         => 'Huỷ đơn hàng',
        'order.payment_confirm' => 'Xác nhận đã nhận tiền',
        'order.refund'         => 'Ghi nhận đã hoàn tiền',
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
        // Giao hàng QT-2 (UC-2.17 - UC-2.20)
        'delivery.assign'      => 'Phân công người giao',
        'delivery.reassign'    => 'Đổi người giao',
        'delivery.shift_start' => 'Bắt đầu ca giao hàng',
        'delivery.shift_end'   => 'Kết thúc ca giao hàng',
        'delivery.pickup'      => 'Người giao lấy hàng',
        'delivery.complete'    => 'Báo giao thành công',
        'delivery.fail'        => 'Báo giao thất bại',
        'delivery.redeliver'   => 'Giao lại đơn giao thất bại',
        'delivery.end'         => 'Kết thúc đơn giao thất bại',
        'delivery.external_update' => 'Sửa thông tin tài xế ngoài',
        'customer.no_show'     => 'Ghi bom hàng cho khách',
        'cod.handover'         => 'Nhận tiền COD từ người giao',
        'cod.external_received' => 'Nhận tiền COD từ tài xế ngoài',
        // Kho và sản phẩm QT-5 (UC-5.1 - UC-5.9)
        'stockrequest.create'   => 'Tạo yêu cầu nhập hàng',
        'stockrequest.resubmit' => 'Sửa và gửi lại yêu cầu nhập hàng',
        'purchase.resubmit'     => 'Sửa và gửi lại phiếu nhập',
        'stockchange.submit'    => 'Gửi duyệt thay đổi kho',
        'stockchange.approve'   => 'Duyệt yêu cầu thay đổi kho',
        'stockchange.reject'    => 'Từ chối yêu cầu thay đổi kho',
        'product.auto_status'   => 'Tự chuyển Tạm hết / Đang bán theo tồn',
        'product.price_import'  => 'Đổi giá từ file CSV',
        'tag.create'            => 'Thêm nhãn món',
        'tag.update'            => 'Sửa nhãn món',
        'tag.delete'            => 'Xoá nhãn món',
        // Quản trị hệ thống QT-7 (UC-7.8 khoá API, UC-7.10 xuất CSV)
        'api_key.create'        => 'Tạo khoá API',
        'api_key.revoke'        => 'Thu hồi khoá API',
        'export.csv'            => 'Xuất CSV',
        // Khuyến mãi và nội dung QT-6 (UC-6.6 trang thông tin)
        'page.update'           => 'Sửa trang thông tin',
        'page.reset'            => 'Khôi phục trang thông tin mặc định',
        // Thanh toán, hoàn tiền, email QT-2 (UC-2.7, UC-2.8, UC-2.12, UC-2.16)
        'payment.vnpay_rejected' => 'Từ chối kết quả VNPAY sai chữ ký',
        'refund.hold'            => 'Giữ khoản hoàn tiền',
        'refund.reconcile'       => 'Khoản hoàn chờ đối soát',
        'refund.release'         => 'Huỷ khoản giữ hoàn tiền',
        'mail.receipt_failed'    => 'Không gửi được thư biên nhận',
        'mail.status_failed'     => 'Không gửi được email trạng thái đơn',
        'mail.failed'            => 'Không gửi được thư',
        // Quầy và kênh sàn QT-3 (UC-3.1 gắn khách, UC-3.3 đơn sàn tự động)
        'order.pos_attach'        => 'Gắn tài khoản khách vào đơn tại quầy',
        'platform.connection'     => 'Sửa kết nối sàn',
        'platform.rejected'       => 'Từ chối đơn sàn sai xác thực',
        'platform.accept'         => 'Nhận đơn sàn',
        'platform.ready'          => 'Báo sàn món đã sẵn sàng',
        'platform.handover'       => 'Giao đơn sàn cho tài xế',
        'platform.cancel'         => 'Sàn huỷ đơn',
        'platform.cancel_refused' => 'Sàn báo huỷ đơn đã hoàn tất',
        'platform.map'            => 'Ghép tay món sàn trên đơn',
        'platform.map_save'       => 'Ghép mã món sàn',
        'platform.map_delete'     => 'Xoá dòng ghép mã món sàn',
        // Sau bán và chăm sóc khách hàng QT-4 (UC-4.6 -> UC-4.11)
        'review.keep_hidden'   => 'Giữ ẩn đánh giá vi phạm',
        'review.contact'       => 'Ghi kết quả liên hệ khách đánh giá thấp',
        'review.reward'        => 'Trao thưởng đánh giá',
        'gift.coupon'          => 'Tặng mã giảm giá cho khách',
        'gift.upgrade'         => 'Nâng cấp mã giảm giá của khách',
        'cskh.mail_sent'       => 'Gửi email chăm sóc khách hàng',
        'cskh.mail_failed'     => 'Không gửi được email chăm sóc khách hàng',
        'contact.mail_failed'  => 'Không gửi được thư xác nhận liên hệ',
        'comment.reply'        => 'Trả lời bình luận',
        'comment.reply_edit'   => 'Sửa câu trả lời bình luận',
        'comment.reply_delete' => 'Xoá câu trả lời bình luận',
        'comment.lock'         => 'Khoá quyền bình luận',
        'comment.unlock'       => 'Mở khoá quyền bình luận',
        'incident.create'      => 'Tạo ticket sự cố',
        'incident.note'        => 'Bổ sung thông tin ticket sự cố',
        'incident.verify'      => 'Xác nhận sự cố đúng',
        'incident.reject'      => 'Từ chối sự cố',
        'incident.action'      => 'Giao lại / giao bù của sự cố',
        'incident.refund'      => 'Hoàn tiền sự cố',
        'incident.close'       => 'Đóng ticket sự cố',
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
        $perPage    = self::perPage();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);

        return [
            'logs'       => $total === 0 ? [] : $repo->search($userId, $from, $to, $perPage, ($page - 1) * $perPage),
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
