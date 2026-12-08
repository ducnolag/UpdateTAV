<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Services\Catalog\CatalogService;
use App\Services\Support\PostService;

/** robots.txt và sitemap.xml sinh từ CSDL, để công cụ tìm kiếm biết các trang cần thu thập. */
class SeoController extends Controller
{
    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        // Chặn các trang riêng tư hoặc không có giá trị tìm kiếm (giỏ, thanh toán, tài khoản, quản trị, API)
        echo "User-agent: *\n"
            . "Disallow: /admin\n"
            . "Disallow: /gio-hang\n"
            . "Disallow: /thanh-toan\n"
            . "Disallow: /tai-khoan\n"
            . "Disallow: /don-hang\n"
            . "Disallow: /api/\n"
            . "Disallow: /webhook/\n"
            . "Disallow: /*?q=\n"
            . "\nSitemap: " . app_url('/sitemap.xml') . "\n";
    }

    public function sitemap(): void
    {
        $catalog = new CatalogService();
        $urls = ['/', '/san-pham', '/khuyen-mai', '/tin-tuc', '/gioi-thieu', '/lien-he', '/phuong-thuc-mua-hang',
                 '/huong-dan/mua-hang', '/huong-dan/huy-don', '/chinh-sach/thanh-toan', '/chinh-sach/giao-hang',
                 '/chinh-sach/bao-mat', '/chinh-sach/san-pham', '/chinh-sach/doi-tra'];

        foreach ($catalog->fullMenu(CatalogService::DEFAULT_SORT) as $group) {
            $urls[] = $group['category']->url();
            foreach ($group['products'] as $product) {
                $urls[] = $product->url();
            }
        }
        foreach ((new PostService())->latest(1000) as $post) {
            $urls[] = $post->url();
        }

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (array_unique($urls) as $path) {
            echo '  <url><loc>' . htmlspecialchars(app_url($path), ENT_XML1, 'UTF-8') . "</loc></url>\n";
        }
        echo "</urlset>\n";
    }
}
