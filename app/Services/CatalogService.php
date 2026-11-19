<?php
namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\Review;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReviewRepository;

/** Nghiệp vụ xem sản phẩm phía khách hàng. */
class CatalogService
{
    public const PER_PAGE     = 12;
    public const DEFAULT_SORT = 'ban-chay';

    /** Các kiểu sắp xếp cho phép: mã trên URL => nhãn hiển thị. */
    public const SORTS = [
        'moi-nhat' => 'Mới nhất',
        'ban-chay' => 'Bán chạy',
        'gia-tang' => 'Giá tăng dần',
        'gia-giam' => 'Giá giảm dần',
        'ten'      => 'Tên A-Z',
    ];

    private const MAX_KEYWORD_LENGTH = 100;
    private const MAX_SEARCH_TERMS   = 6;

    /** Header và trang danh sách cùng cần danh mục: nhớ lại để mỗi request chỉ truy vấn một lần. */
    private static ?array $categoryCache = null;

    private ProductRepository $products;
    private CategoryRepository $categories;
    private ReviewRepository $reviews;

    public function __construct(
        ?ProductRepository $products = null,
        ?CategoryRepository $categories = null,
        ?ReviewRepository $reviews = null
    ) {
        $this->products   = $products ?? new ProductRepository();
        $this->categories = $categories ?? new CategoryRepository();
        $this->reviews    = $reviews ?? new ReviewRepository();
    }

    /** @return Product[] */
    public function bestSellers(int $limit = 8): array
    {
        return $this->products->bestSellers($limit);
    }

    /** @return Category[] Danh mục đang bật kèm số món, dùng cho menu và thanh bên. */
    public function categories(): array
    {
        if (self::$categoryCache === null) {
            self::$categoryCache = $this->categories->allActiveWithProductCount();
        }
        return self::$categoryCache;
    }

    public function findCategory(string $slug): ?Category
    {
        foreach ($this->categories() as $category) {
            if ($category->slug === $slug) {
                return $category;
            }
        }
        return null;
    }

    public function categoryOf(Product $product): ?Category
    {
        foreach ($this->categories() as $category) {
            if ($category->id === $product->categoryId) {
                return $category;
            }
        }
        return null;
    }

    /**
     * Một trang danh sách sản phẩm theo danh mục, từ khoá và kiểu sắp xếp.
     * Giá trị không hợp lệ được đưa về mặc định; số trang vượt quá thì lấy trang cuối.
     *
     * @return array{products: Product[], total: int, page: int, totalPages: int, sort: string, keyword: string}
     */
    public function listProducts(?Category $category, string $keyword, string $sort, int $page): array
    {
        $keyword    = $this->normalizeKeyword($keyword);
        $terms      = $keyword === '' ? [] : array_slice(explode(' ', $keyword), 0, self::MAX_SEARCH_TERMS);
        $sort       = isset(self::SORTS[$sort]) ? $sort : self::DEFAULT_SORT;
        $categoryId = $category === null ? null : $category->id;

        $total      = $this->products->countMatching($categoryId, $terms);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        $products = $total === 0 ? [] : $this->products->search(
            $categoryId,
            $terms,
            $sort,
            self::PER_PAGE,
            ($page - 1) * self::PER_PAGE
        );

        return [
            'products'   => $products,
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'sort'       => $sort,
            'keyword'    => $keyword,
        ];
    }

    /** Món theo slug để xem chi tiết; null nếu không có hoặc đã bị ẩn. */
    public function findProduct(string $slug): ?Product
    {
        return $this->products->findVisibleBySlug($slug);
    }

    /** @return ProductOption[] */
    public function optionsOf(Product $product): array
    {
        return $this->products->optionsOf($product->id);
    }

    /** @return Product[] Món bán chạy cùng danh mục để gợi ý ở trang chi tiết. */
    public function relatedTo(Product $product, int $limit = 8): array
    {
        return $this->products->relatedTo($product->categoryId, $product->id, $limit);
    }

    /** @return Review[] */
    public function reviewsOf(Product $product, int $limit = 20): array
    {
        return $this->reviews->visibleOfProduct($product->id, $limit);
    }

    /**
     * Tổng kết đánh giá của một món: số lượt, điểm trung bình và số lượt theo từng mức sao.
     * @return array{total: int, average: float, counts: array<int, int>}
     */
    public function reviewSummary(Product $product): array
    {
        $counts = $this->reviews->ratingCountsOfProduct($product->id);

        $total  = 0;
        $sum    = 0;
        $byStar = [];
        for ($star = 5; $star >= 1; $star--) {
            $byStar[$star] = $counts[$star] ?? 0;
            $total += $byStar[$star];
            $sum   += $star * $byStar[$star];
        }

        return [
            'total'   => $total,
            'average' => $total > 0 ? round($sum / $total, 1) : 0.0,
            'counts'  => $byStar,
        ];
    }

    /** Gọn từ khoá tìm kiếm: bỏ khoảng trắng thừa và giới hạn độ dài. */
    private function normalizeKeyword(string $keyword): string
    {
        if (!mb_check_encoding($keyword, 'UTF-8')) {
            return '';
        }
        $keyword = trim((string) preg_replace('/\s+/u', ' ', $keyword));
        return mb_substr($keyword, 0, self::MAX_KEYWORD_LENGTH);
    }
}
