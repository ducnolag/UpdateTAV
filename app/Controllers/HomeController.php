<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\PricingRepository;
use App\Services\BannerService;
use App\Services\CatalogService;
use App\Services\OfferService;
use App\Services\PostService;

class HomeController extends Controller
{
    public function index(): void
    {
        $catalog = new CatalogService();
        $offers  = new OfferService();

        $this->view('home/index', [
            'title'       => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'bestSellers' => $catalog->bestSellers(8),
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
