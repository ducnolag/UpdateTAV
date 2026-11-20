<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Services\CatalogService;

class HomeController extends Controller
{
    public function index(): void
    {
        $catalog = new CatalogService();

        // Mỗi danh mục kèm món bán chạy nhất của nó để lấy ảnh đại diện (danh mục chưa có món thì bỏ qua)
        // Nhiều món dùng chung một ảnh, nên chọn món đầu tiên có ảnh chưa xuất hiện ở danh mục trước
        $menu = [];
        $usedImages = [];
        foreach ($catalog->categories() as $category) {
            if ($category->productCount === 0) {
                continue;
            }
            $products = $catalog->listProducts($category, '', CatalogService::DEFAULT_SORT, 1)['products'];
            $cover = $products[0] ?? null;
            foreach ($products as $product) {
                if ($product->imageUrl && !isset($usedImages[$product->imageUrl])) {
                    $cover = $product;
                    break;
                }
            }
            if ($cover !== null && $cover->imageUrl) {
                $usedImages[$cover->imageUrl] = true;
            }
            $menu[] = ['category' => $category, 'cover' => $cover];
        }

        $this->view('home/index', [
            'title'       => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
            'bestSellers' => $catalog->bestSellers(8),
            'menu'        => $menu,
            // Banner trình chiếu và tin mới nhất do chủ tiệm quản lý trong trang quản trị
            'slides'      => (new \App\Services\BannerService())->active('slide'),
            'news'        => (new \App\Services\PostService())->latest(3),
        ]);
    }
}
