<?php
namespace App\Services\Support;

use App\Services\Shared\MailQueue;

/**
 * Dựng thư của cụm sau bán (QT-4): thư xác nhận đã nhận liên hệ (UC-4.4), thư CSKH (UC-4.7), thư báo tặng / nâng cấp mã (UC-4.8).
 * Mọi thư có chung khung và chữ ký: tên tiệm, số điện thoại.
 */
class SupportMail
{
    /** Khung HTML của một thư: tiêu đề, nội dung (đã là HTML an toàn) và chữ ký tiệm. */
    public static function html(string $title, string $contentHtml): string
    {
        $shop = shop_info();
        $name = $shop['name'] !== '' ? $shop['name'] : 'Tiệm';
        return '<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;color:#2d3748;line-height:1.55;">'
            . '<h2 style="margin:0 0 12px;">' . e($name) . '</h2>'
            . '<h3 style="margin:0 0 12px;">' . e($title) . '</h3>'
            . $contentHtml
            . '<hr style="border:none;border-top:1px solid #eee;margin:24px 0;">'
            . '<p style="font-size:13px;color:#555;margin:0;">' . e($name)
            . ($shop['phone'] !== '' ? ' · Điện thoại: ' . e($shop['phone']) : '')
            . ($shop['address'] !== '' ? '<br>' . e($shop['address']) : '') . '</p></div>';
    }

    /** Văn bản thuần của nhân viên / khách -> các đoạn HTML đã escape (giữ xuống dòng). */
    public static function paragraphs(string $text): string
    {
        $html = '';
        foreach (preg_split("/\n{2,}/", trim(str_replace(["\r\n", "\r"], "\n", $text))) ?: [] as $block) {
            if (trim($block) !== '') {
                $html .= '<p style="margin:0 0 12px;">' . nl2br(e(trim($block))) . '</p>';
            }
        }
        return $html;
    }

    /**
     * Xếp một thư tự động vào hàng chờ (gửi sau khi trả phản hồi). Thư lỗi không làm hỏng nghiệp vụ chính:
     * mọi lỗi chỉ ghi error_log. Trả về false khi địa chỉ không hợp lệ hoặc không xếp được.
     */
    public static function queue(?string $to, string $subject, string $title, string $contentHtml, ?int $orderId = null, ?string $dedupeKey = null): bool
    {
        $to = trim((string) $to);
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        try {
            return MailQueue::pushRaw($to, $subject, self::html($title, $contentHtml), $orderId, $dedupeKey);
        } catch (\Throwable $e) {
            error_log('[qt4-mail] Không xếp được thư "' . $subject . '": ' . $e->getMessage());
            return false;
        }
    }
}
