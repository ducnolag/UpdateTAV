<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ValidationException;
use App\Services\Account\AuthService;
use App\Services\Support\ContactService;
use App\Services\Support\FieldValidationException;
use App\Services\System\Settings;

/** Trang Liên hệ: thông tin cửa hàng, bản đồ và form gửi tin nhắn cho tiệm. */
class ContactController extends Controller
{
    public function show(): void
    {
        $this->view('contact/index', [
            'title' => 'Liên hệ - Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'shop'  => shop_info(),
            'info'  => [
                'phone2'    => Settings::get('store_phone_2'),
                'map'       => $this->mapUrl(Settings::get('store_map_embed_url')),
                'facebook'  => Settings::get('social_facebook'),
                'instagram' => Settings::get('social_instagram'),
                'tiktok'    => Settings::get('social_tiktok'),
            ],
            'honeypot' => ContactService::HONEYPOT_FIELD,
            'limits'   => ['min' => ContactService::messageMin(), 'max' => ContactService::messageMax()],
            // Khách đã đăng nhập: điền sẵn họ tên, email, số điện thoại của tài khoản
            'account'  => Auth::check() ? (new AuthService())->currentUser() : null,
        ]);
    }

    public function submit(): void
    {
        $old = [];
        foreach (['name', 'email', 'phone', 'order_code', 'message'] as $key) {
            $old[$key] = is_string($_POST[$key] ?? null) ? mb_substr($_POST[$key], 0, 2000) : '';
        }
        try {
            // Đã đăng nhập thì tin gắn với tài khoản để quán nối với đơn (UC-4.4)
            (new ContactService())->submit($_POST, client_ip(), Auth::id());
        } catch (FieldValidationException $e) {
            // Sai dữ liệu: báo lỗi từng ô, giữ nội dung đã nhập
            flash('contact_errors', $e->fields());
            flash('_old', $old);
            redirect('/lien-he#lien-he-form');
        } catch (ValidationException $e) {
            flash('contact_error', $e->getMessage());
            flash('_old', $old);
            redirect('/lien-he#lien-he-form');
        }
        // Báo luôn số tin còn gửi được để khách không gửi lặp (D-113)
        $q = (new ContactService())->quota((string) ($_POST['email'] ?? ''), client_ip());
        $left = $q['email_left'] > 0
            ? 'còn gửi được ' . $q['email_left'] . ' tin' . ($q['ip_left'] < $q['email_left'] ? ' (máy này còn ' . $q['ip_left'] . ' tin trong ' . $q['window_minutes'] . ' phút tới)' : '')
            : 'đã hết lượt, vui lòng chờ sang ngày mai hoặc gọi điện nếu cần gấp';
        flash('contact_success', 'Đã gửi tin nhắn thành công. Tiệm sẽ phản hồi bạn sớm nhất có thể. '
            . 'Email này đã gửi ' . $q['email_sent'] . '/' . $q['email_max'] . ' tin trong 24 giờ, ' . $left . '.');
        redirect('/lien-he#lien-he-form');
    }

    /** Bản đồ nhúng chỉ nhận địa chỉ https của Google Maps (khớp với frame-src của Content-Security-Policy). */
    private function mapUrl(string $url): string
    {
        return preg_match('#^https://www\.google\.com/maps[/?]#', $url) ? $url : '';
    }
}
