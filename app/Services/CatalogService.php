<?php
namespace App\Services;

use App\Models\Product;
use App\Repositories\ProductRepository;

/** Nghiệp vụ xem sản phẩm phía khách hàng. */
class CatalogService
{
    private ProductRepository $products;

    public function __construct(?ProductRepository $products = null)
    {
        $this->products = $products ?? new ProductRepository();
    }

    /** @return Product[] */
    public function bestSellers(int $limit = 8): array
    {
        return $this->products->bestSellers($limit);
    }
}
