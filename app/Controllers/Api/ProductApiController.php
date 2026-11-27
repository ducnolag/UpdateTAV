<?php
namespace App\Controllers\Api;

use App\Models\Product;
use App\Services\CatalogService;

/** Thực đơn công khai (không cần token). */
class ProductApiController extends ApiController
{
    /** GET /api/v1/san-pham?q=&danh-muc=&sap-xep=&trang= */
    public function index(): void
    {
        $catalog  = new CatalogService();
        $category = null;
        $slug     = is_string($_GET['danh-muc'] ?? null) ? $_GET['danh-muc'] : '';
        if ($slug !== '') {
            $category = $catalog->findCategory($slug);
            if ($category === null) {
                $this->error('not_found', 'Không có danh mục "' . $slug . '".', 404);
                return;
            }
        }
        $result = $catalog->listProducts(
            $category,
            is_string($_GET['q'] ?? null) ? $_GET['q'] : '',
            is_string($_GET['sap-xep'] ?? null) ? $_GET['sap-xep'] : '',
            $this->queryInt('trang')
        );
        $this->ok(
            array_map([$this, 'product'], $result['products']),
            ['page' => $result['page'], 'total_pages' => $result['totalPages'], 'total' => $result['total']]
        );
    }

    /** GET /api/v1/san-pham/{slug} */
    public function show(string $slug): void
    {
        $catalog = new CatalogService();
        $product = $catalog->findProduct($slug);
        if ($product === null) {
            $this->error('not_found', 'Không tìm thấy sản phẩm.', 404);
            return;
        }
        $options = [];
        foreach ($catalog->optionsOf($product) as $option) {
            $options[] = json_decode(json_encode($option, JSON_UNESCAPED_UNICODE), true);
        }
        $this->ok($this->product($product) + [
            'description' => $product->description,
            'options'     => $options,
        ]);
    }

    private function product(Product $p): array
    {
        return [
            'id'           => $p->id,
            'slug'         => $p->slug,
            'name'         => $p->name,
            'price'        => $p->price,
            'price_old'    => $p->priceOld,
            'image_url'    => $p->imageUrl ? ($p->imageUrl[0] === '/' ? app_url($p->imageUrl) : $p->imageUrl) : null,
            'available'    => $p->status === 'available',
            'rating'       => round($p->ratingAvg, 1),
            'rating_count' => $p->ratingCount,
            'sold'         => $p->soldCount,
            'url'          => app_url('/san-pham/' . rawurlencode($p->slug)),
        ];
    }
}
