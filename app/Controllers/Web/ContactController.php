<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Core\ValidationException;
use App\Services\Support\ContactService;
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
        ]);
    }

    public function submit(): void
    {
        try {
            (new ContactService())->submit($_POST, client_ip());
        } catch (ValidationException $e) {
            flash('contact_error', $e->getMessage());
            $old = [];
            foreach (['name', 'email', 'phone', 'message'] as $key) {
                $old[$key] = is_string($_POST[$key] ?? null) ? mb_substr($_POST[$key], 0, 2000) : '';
            }
            flash('_old', $old);
            redirect('/lien-he#lien-he-form');
        }
        flash('contact_success', 'Đã gửi tin nhắn thành công. Tiệm sẽ phản hồi bạn sớm nhất có thể.');
        redirect('/lien-he#lien-he-form');
    }

    /** Bản đồ nhúng chỉ nhận địa chỉ https của Google Maps (khớp với frame-src của Content-Security-Policy). */
    private function mapUrl(string $url): string
    {
        return preg_match('#^https://www\.google\.com/maps[/?]#', $url) ? $url : '';
    }
}
