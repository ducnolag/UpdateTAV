<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\ProductRepository;

/**
 * Lớp tương thích TẠM THỜI: các trang tĩnh cũ (chưa chuyển sang PHP) vẫn gọi
 * /data/product.json. Trả về đúng cấu trúc cũ nhưng lấy dữ liệu từ CSDL.
 * Xoá controller này và route của nó khi mọi trang đã được chuyển xong.
 */
class CompatController extends Controller
{
    /** Các trang tĩnh cũ nạp header bằng JS; trả về header do PHP sinh để trạng thái đăng nhập luôn đúng. */
    public function header(): void
    {
        \App\Core\View::partial('partials/header');
    }

    public function productJson(): void
    {
        $data = [];
        foreach ((new ProductRepository())->allWithOptionsForLegacyJson() as $p) {
            $item = [
                'id'            => (int) $p['id'],
                'slug'          => $p['slug'],   // để trang tĩnh cũ dẫn được tới /san-pham/{slug}
                'title'         => $p['name'],
                'price_current' => (int) $p['price'],
                'price_old'     => (int) ($p['price_old'] ?? $p['price']),
                'image'         => $p['image_url'],
                'status'        => $p['status'] === 'sold_out' ? 'soldout' : 'available',
                'quantity'      => 100,
                'description'   => $p['description'],
            ];
            if ($p['rating_count'] > 0) {
                $item['rating'] = (float) $p['rating_avg'];
                $item['sold']   = (int) $p['sold_count'];
            }
            foreach ($p['options'] as $name => $choices) {
                $item['options'][] = ['name' => $name, 'choices' => $choices];
            }
            $data[$p['category_slug']][] = $item;
        }
        $this->json($data);
    }
}
