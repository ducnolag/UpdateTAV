<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Repositories\Promotion\PricingRepository;
use App\Services\Promotion\BannerService;
use App\Services\Catalog\CatalogService;
use App\Services\Catalog\ProductTagService;
use App\Services\Promotion\OfferService;
use App\Services\Support\PostService;

class HomeController extends Controller
{
    public function index(): void
    {
        $catalog = new CatalogService();
        $offers  = new OfferService();
        $homeTags = (new ProductTagService())->homeTags();
        foreach ($homeTags as &$homeTag) {
            $homeTag['products'] = $catalog->productsByTag((int) $homeTag['id']);
        }
        unset($homeTag);

        $this->view('home/index', [
            'title'       => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'homeTags'    => $homeTags,
            'withOptions' => $catalog->productIdsWithOptions(),
            // Danh mục kèm ảnh món đại diện (món bán chạy nhất có ảnh chưa dùng cho danh mục khác)
            'menu'        => $catalog->categoryCovers(),
            // Banner trình chiếu và tin mới nhất do chủ tiệm quản lý trong trang quản trị
            'slides'      => (new BannerService())->active('slide'),
            'news'        => (new PostService())->latest(3),
            'coupons'     => $offers->coupons(),
            'promotions'  => $offers->promotions(),
            'zones'       => (new PricingRepository())->activeZones(),
            'shop'        => shop_info(),
        ]);
    }
}
