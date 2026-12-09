<?php
namespace App\Services\System;

use App\Repositories\System\NotificationRepository;

/**
 * Thông báo nội bộ cho người dùng khu vực quản trị: chuông ở thanh đầu trang (layouts/admin.php) hiện số chưa đọc và
 * danh sách thông báo mới nhất; bấm một dòng thì đánh dấu đã đọc rồi mở liên kết của thông báo.
 * Dùng chung cho mọi mô-đun, không phụ thuộc mô-đun nào (bảng notifications, migration 606).
 *
 * CÁCH DÙNG (từ Service của mô-đun bất kỳ):
 *
 *   use App\Services\System\Notifier;
 *
 *   Notifier::notify(
 *       $userId,                          // id tài khoản nhận (users.id). Gửi nhiều người: gọi nhiều lần.
 *       'stock.change_decided',           // loại: '<mô-đun>.<việc>', chữ thường, tối đa 60 ký tự
 *       'Phiếu nhập PN-0012 đã được duyệt', // tiêu đề, tối đa 150 ký tự (dài hơn bị cắt)
 *       'Người duyệt: Nguyễn Văn A',      // nội dung ngắn, tối đa 500 ký tự; để '' nếu không cần
 *       '/admin/kho/nhap-hang/12'         // liên kết NỘI BỘ mở khi bấm (bắt đầu bằng một dấu "/"); null: không có
 *   );
 *
 * - Gọi được bên trong giao dịch của mô-đun: thông báo ghi cùng kết nối nên giao dịch huỷ thì thông báo cũng không còn.
 * - Người nhận không tồn tại, tiêu đề rỗng: bỏ qua, không ném lỗi (thông báo là việc phụ, không được làm hỏng nghiệp vụ chính).
 * - Liên kết không phải đường dẫn nội bộ thì không lưu liên kết (không cho chuyển hướng ra ngoài).
 * - Mỗi người nhận chỉ giữ notification_keep_count thông báo mới nhất; chuông hiện notification_bell_limit dòng
 *   (tham số ở Quản trị > Cấu hình, khai báo trong config/settings/qt5_kho.php).
 * - Mô-đun muốn tắt số trên chuông khi người dùng đã xem việc đó ở màn riêng: Notifier::markTypeRead($userId, '<loại>').
 * - Mỗi người chỉ đọc / đánh dấu được thông báo của chính mình: mọi hàm đều nhận id người nhận.
 */
class Notifier
{
    private const MAX_TYPE  = 60;
    private const MAX_TITLE = 150;
    private const MAX_BODY  = 500;
    private const MAX_LINK  = 255;

    /** Ghi một thông báo cho một tài khoản. @return int id thông báo, 0 nếu bị bỏ qua */
    public static function notify(int $userId, string $type, string $title, string $body = '', ?string $link = null): int
    {
        $repo  = new NotificationRepository();
        $type  = mb_substr(trim($type), 0, self::MAX_TYPE);
        $title = mb_substr(self::oneLine($title), 0, self::MAX_TITLE);
        if ($userId < 1 || $type === '' || $title === '' || !$repo->userExists($userId)) {
            return 0;
        }
        $id = $repo->insert(
            $userId, $type, $title,
            mb_substr(self::oneLine($body), 0, self::MAX_BODY),
            self::internalLink($link),
            date('Y-m-d H:i:s')
        );
        $repo->prune($userId, self::keepCount());
        return $id;
    }

    /** Số thông báo chưa đọc của một tài khoản (số trên chuông). */
    public static function unreadCount(int $userId): int
    {
        return $userId > 0 ? (new NotificationRepository())->unreadCount($userId) : 0;
    }

    /**
     * Các thông báo mới nhất của một tài khoản, mới nhất trước.
     *
     * @param int|null $limit null: lấy theo tham số notification_bell_limit
     * @return array[] id, type, title, body, link, read_at, created_at
     */
    public static function latest(int $userId, ?int $limit = null): array
    {
        return $userId > 0 ? (new NotificationRepository())->latest($userId, max(1, $limit ?? self::bellLimit())) : [];
    }

    /**
     * Người nhận bấm vào một thông báo: đánh dấu đã đọc.
     *
     * @return string|null liên kết để mở (null: thông báo không có liên kết, hoặc không phải thông báo của người này)
     */
    public static function open(int $id, int $userId): ?string
    {
        $repo = new NotificationRepository();
        $row  = $id > 0 && $userId > 0 ? $repo->findOf($id, $userId) : null;
        if ($row === null) {
            return null;
        }
        $repo->markRead($id, $userId, date('Y-m-d H:i:s'));
        return self::internalLink($row['link']);
    }

    /** "Đánh dấu đã đọc tất cả". @return int số thông báo vừa được đánh dấu */
    public static function markAllRead(int $userId): int
    {
        return $userId > 0 ? (new NotificationRepository())->markAllRead($userId, date('Y-m-d H:i:s')) : 0;
    }

    /** Đánh dấu đã đọc mọi thông báo thuộc một loại (khi người dùng đã xem việc đó ở màn riêng của mô-đun). */
    public static function markTypeRead(int $userId, string $type): int
    {
        return $userId > 0 ? (new NotificationRepository())->markAllRead($userId, date('Y-m-d H:i:s'), $type) : 0;
    }

    /** Số dòng hiện trong chuông (tham số notification_bell_limit). */
    public static function bellLimit(): int
    {
        return min(30, max(1, Settings::int('notification_bell_limit')));
    }

    /** Số thông báo giữ lại cho mỗi người nhận (tham số notification_keep_count); không nhỏ hơn số dòng của chuông. */
    public static function keepCount(): int
    {
        return max(self::bellLimit(), Settings::int('notification_keep_count'));
    }

    /** Chỉ nhận đường dẫn trong chính website: bắt đầu bằng một dấu "/", không có "//", "\" hay ký tự xuống dòng. */
    private static function internalLink(?string $link): ?string
    {
        $link = trim((string) $link);
        if ($link === '' || $link[0] !== '/' || strlen($link) > self::MAX_LINK
            || strncmp($link, '//', 2) === 0 || strpbrk($link, "\r\n\\") !== false) {
            return null;
        }
        return $link;
    }

    private static function oneLine(string $text): string
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            return '';
        }
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
