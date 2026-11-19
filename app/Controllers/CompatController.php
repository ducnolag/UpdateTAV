<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Product;

/**
 * Lớp tương thích tạm thời: các trang tĩnh cũ (chưa chuyển sang PHP) vẫn gọi
 * /data/product.json. Trả về đúng cấu trúc cũ nhưng lấy dữ liệu từ CSDL.
 * Xoá controller này khi mọi trang đã được chuyển xong.
 */
class CompatController extends Controller
{
    public function productJson(): void
    {
        $data = [];
        foreach (Product::allWithOptions() as $p) {
            $item = [
                'id'            => (int) $p['id'],
                'title'         => $p['name'],
                'price_current' => (int) $p['price'],
                'price_old'     => (int) ($p['price_old'] ?? $p['price']),
                'image'         => $p['image'],
                'status'        => $p['status'] === 'sold_out' ? 'soldout' : 'available',
                'quantity'      => 100,
                'description'   => $p['description'],
            ];
            if ($p['rating_count'] > 0) {
                $item['rating'] = (float) $p['rating_avg'];
                $item['sold']   = (int) $p['sold_count'];
            }
            if ($p['options']) {
                foreach ($p['options'] as $name => $choices) {
                    $item['options'][] = ['name' => $name, 'choices' => $choices];
                }
            }
            $data[$p['category_slug']][] = $item;
        }
        $this->json($data);
    }
}
