<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Core\View;
use App\Services\Promotion\ContentPageService;
use App\Services\Promotion\OfferService;
use App\Services\System\Settings;

/**
 * Các trang thông tin (giới thiệu, phương thức mua hàng; chính sách, hướng dẫn do chủ tiệm sửa được - UC-6.6),
 * trang Khuyến mãi đọc ưu đãi từ CSDL, và chuyển hướng 301 từ địa chỉ /page/... của bản HTML tĩnh cũ sang địa chỉ mới.
 */
class PageController extends Controller
{
    /** Địa chỉ trang tĩnh cũ => địa chỉ mới (để liên kết cũ, kết quả tìm kiếm cũ vẫn dùng được). */
    private const LEGACY = [
        'about/about.html'                 => '/gioi-thieu',
        'news/news.html'                   => '/tin-tuc',
        'promotion/promotion.html'         => '/khuyen-mai',
        'ptmh/phuongthucmuahang.html'      => '/phuong-thuc-mua-hang',
        'lienhe/lienhe.html'               => '/lien-he',
        'Policy/payment-policy.html'       => '/chinh-sach/thanh-toan',
        'Policy/shipping-policy.html'      => '/chinh-sach/giao-hang',
        'Policy/privacy-policy.html'       => '/chinh-sach/bao-mat',
        'Policy/product-policy.html'       => '/chinh-sach/san-pham',
        'Policy/return-policy.html'        => '/chinh-sach/doi-tra',
        'Guide/order-guide.html'           => '/huong-dan/mua-hang',
        'Guide/cancel-guide.html'          => '/huong-dan/huy-don',
    ];

    /** Bài viết của trang tin tức cũ (news-detail.html?id=...) => slug bài trong CSDL (dữ liệu ban đầu ở phần 3 của database/schema.sql). */
    private const LEGACY_POSTS = [
        '1' => 'mung-tiem-len-3-tuoi',
        '2' => 'doi-tac-uy-tin-tren-shopeefood-grabfood',
        '3' => 'tiem-chinh-thuc-can-moc-10-000-goi-mi-indomie-duoc-ban-ra',
    ];

    public function about(): void
    {
        $this->view('pages/about', [
            'title'  => 'Giới thiệu - Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            // Ảnh món thật của từng danh mục (thay ảnh lấy từ website khác của trang cũ)
            'covers' => (new \App\Services\Catalog\CatalogService())->categoryCovers(),
            'shop'   => shop_info(),
        ]);
    }

    public function buying(): void
    {
        $this->view('pages/buying', ['title' => 'Phương thức mua hàng - Tiệm Ăn Vặt Ngon Nhất Thế Giới']);
    }

    /** GET /chinh-sach/{slug} */
    public function policy(string $slug): void
    {
        $this->contentPage('chinh-sach/' . $slug);
    }

    /** GET /huong-dan/{slug} */
    public function guide(string $slug): void
    {
        $this->contentPage('huong-dan/' . $slug);
    }

    /**
     * Trang Chính sách / Hướng dẫn (UC-6.6): tiêu đề, mô tả, nội dung là bản chủ tiệm sửa ở Quản trị > Trang thông tin,
     * chưa sửa thì dùng mặc định của mã nguồn. Trang không có trong danh mục: 404.
     */
    private function contentPage(string $key): void
    {
        $page = (new ContentPageService())->display($key);
        if ($page === null) {
            $this->notFound();
            return;
        }
        $this->view('pages/doc', [
            'title' => $page['title'] . ' - Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'page'  => $page,
        ]);
    }

    public function promotions(): void
    {
        $offers = new OfferService();
        $this->view('pages/promotions', [
            'title'      => 'Khuyến mãi - Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'coupons'    => $offers->coupons(true),
            'promotions' => $offers->promotions(true),
            'flash'      => $offers->flashSales(),
            'phone'      => Settings::get('store_phone'),
        ]);
    }

    /** GET /page/{section}/{file}: chuyển hẳn (301) sang trang mới tương ứng. */
    public function legacy(string $section, string $file): void
    {
        $target = self::LEGACY[$section . '/' . $file] ?? null;
        if ($target === null) {
            $this->notFound();
            return;
        }
        $this->permanentRedirect($target);
    }

    /** GET /index.htm (trang chủ của bản HTML tĩnh cũ): chuyển hẳn về / */
    public function legacyHome(): void
    {
        $this->permanentRedirect('/');
    }

    /** GET /page/news/new-detail/news-detail.html?id=N */
    public function legacyNewsDetail(): void
    {
        $id   = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
        $slug = self::LEGACY_POSTS[$id] ?? null;
        $this->permanentRedirect($slug === null ? '/tin-tuc' : '/tin-tuc/' . $slug);
    }

    private function permanentRedirect(string $to): void
    {
        http_response_code(301);
        header('Location: ' . $to);
        exit;
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['title' => 'Không tìm thấy trang']);
    }
}
