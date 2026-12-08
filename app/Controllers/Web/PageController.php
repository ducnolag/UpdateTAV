<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Core\View;
use App\Repositories\Promotion\PricingRepository;
use App\Services\Promotion\OfferService;
use App\Services\System\Settings;

/**
 * Các trang nội dung tĩnh (giới thiệu, phương thức mua hàng, chính sách, hướng dẫn), trang Khuyến mãi
 * đọc ưu đãi từ CSDL, và chuyển hướng 301 từ địa chỉ /page/... của bản HTML tĩnh cũ sang địa chỉ mới.
 */
class PageController extends Controller
{
    /** Trang chính sách: slug trên URL => [view, tiêu đề]. */
    public const POLICIES = [
        'thanh-toan' => ['pages/policies/payment',  'Chính sách thanh toán'],
        'giao-hang'  => ['pages/policies/shipping', 'Chính sách giao hàng'],
        'bao-mat'    => ['pages/policies/privacy',  'Chính sách bảo mật'],
        'san-pham'   => ['pages/policies/product',  'Chính sách về sản phẩm'],
        'doi-tra'    => ['pages/policies/return',   'Chính sách đổi trả'],
    ];

    /** Trang hướng dẫn: slug trên URL => [view, tiêu đề]. */
    public const GUIDES = [
        'mua-hang' => ['pages/guides/order',  'Hướng dẫn mua hàng'],
        'huy-don'  => ['pages/guides/cancel', 'Hướng dẫn hủy đơn'],
    ];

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

    /** Bài viết của trang tin tức cũ (news-detail.html?id=...) => slug bài trong CSDL (xem database/seed_content.php). */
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

    public function policy(string $slug): void
    {
        if (!isset(self::POLICIES[$slug])) {
            $this->notFound();
            return;
        }
        [$view, $heading] = self::POLICIES[$slug];
        $this->view($view, [
            'title'   => $heading . ' - Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'heading' => $heading,
            'shop'    => shop_info(),
            // Chỉ trang chính sách giao hàng dùng: biểu phí lấy từ khu vực giao hàng đang bật
            'zones'   => $slug === 'giao-hang' ? (new PricingRepository())->activeZones() : [],
        ]);
    }

    public function guide(string $slug): void
    {
        if (!isset(self::GUIDES[$slug])) {
            $this->notFound();
            return;
        }
        [$view, $heading] = self::GUIDES[$slug];
        $this->view($view, [
            'title'   => $heading . ' - Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'heading' => $heading,
            'shop'    => shop_info(),
            // Hướng dẫn mua hàng nêu các quận đang giao
            'zones'   => $slug === 'mua-hang' ? (new PricingRepository())->activeZones() : [],
        ]);
    }

    public function promotions(): void
    {
        $offers = new OfferService();
        $this->view('pages/promotions', [
            'title'      => 'Khuyến mãi - Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'coupons'    => $offers->coupons(),
            'promotions' => $offers->promotions(),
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
