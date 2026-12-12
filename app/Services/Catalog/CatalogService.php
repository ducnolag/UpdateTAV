<?php
namespace App\Services\Catalog;


use App\Services\Order\CartService;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\Review;
use App\Repositories\Catalog\CategoryRepository;
use App\Repositories\Catalog\ProductRepository;
use App\Repositories\Support\ReviewRepository;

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

    /** @return Product[] Món đang hiển thị theo nhãn, dùng cho trang chủ. */
    public function productsByTag(int $tagId, int $limit = 8): array
    {
        return $this->products->search(null, [], self::DEFAULT_SORT, $limit, 0, $tagId);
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
    public function listProducts(?Category $category, string $keyword, string $sort, int $page, string $tagSlug = ''): array
    {
        // UC-5.2: khách lọc theo nhãn (?nhan=<slug>); slug không có thì coi như không lọc
        $tags = new ProductTagService();
        $tag  = $tagSlug === '' ? null : $tags->findBySlug($tagSlug);
        $tagId = $tag === null ? null : (int) $tag['id'];

        $keyword    = $this->normalizeKeyword($keyword);
        $terms      = $keyword === '' ? [] : array_slice(explode(' ', $keyword), 0, self::MAX_SEARCH_TERMS);
        $sort       = isset(self::SORTS[$sort]) ? $sort : self::DEFAULT_SORT;
        $categoryId = $category === null ? null : $category->id;

        $total      = $this->products->countMatching($categoryId, $terms, $tagId);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        $products = $total === 0 ? [] : $this->products->search(
            $categoryId,
            $terms,
            $sort,
            self::PER_PAGE,
            ($page - 1) * self::PER_PAGE,
            $tagId
        );

        return [
            'products'   => $products,
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'sort'       => $sort,
            'keyword'    => $keyword,
            'tag'        => $tag,                  // nhãn đang lọc: id, name, slug; null = không lọc
            'tags'       => $tags->filterable(),   // các nhãn khách lọc được
        ];
    }

    /** Món theo slug để xem chi tiết; null nếu không có hoặc đã bị ẩn. */
    public function findProduct(string $slug): ?Product
    {
        return $this->products->findVisibleBySlug($slug);
    }

    /**
     * Toàn bộ thực đơn chia theo danh mục (trang /san-pham khi không tìm kiếm), mỗi danh mục sắp theo $sort.
     * @return array<int, array{category: Category, products: Product[]}>
     */
    public function fullMenu(string $sort): array
    {
        $sort = isset(self::SORTS[$sort]) ? $sort : self::DEFAULT_SORT;
        $menu = [];
        $activeIds = array_fill_keys(array_map(static fn (Category $c): int => $c->id, $this->categories()), true);
        foreach ($this->categories() as $category) {
            if ($category->parentId !== null && isset($activeIds[$category->parentId])) {
                continue;
            }
            $products = $this->products->search($category->id, [], $sort, 500, 0);
            if ($products) {
                $menu[] = ['category' => $category, 'products' => $products];
            }
        }
        return $menu;
    }

    /**
     * Ảnh đại diện của từng danh mục: món bán chạy nhất có ảnh chưa dùng cho danh mục trước (nhiều món dùng chung ảnh).
     * Danh mục chưa có ảnh riêng (categories.image_url) thì lấy ảnh món. Một truy vấn cho cả thực đơn.
     * @return array<int, array{category: Category, image: ?string}>
     */
    public function categoryCovers(): array
    {
        static $covers = null;
        if ($covers !== null) {
            return $covers;
        }
        $byCategory = [];
        foreach ($this->products->bestSellers(500) as $product) {
            if ($product->imageUrl) {
                $byCategory[$product->categoryId][] = $product->imageUrl;
            }
        }
        $covers = [];
        $used   = [];
        foreach ($this->categories() as $category) {
            if ($category->productCount === 0) {
                continue;
            }
            $image = ($category->imageUrl ?? '') !== '' ? $category->imageUrl : null;   // ảnh chủ tiệm đặt, chưa có thì lấy ảnh món bán chạy
            if ($image === null) {
                foreach ($byCategory[$category->id] ?? [] as $candidate) {
                    $image ??= $candidate;
                    if (!isset($used[$candidate])) {
                        $image = $candidate;
                        break;
                    }
                }
            }
            if ($image !== null) {
                $used[$image] = true;
            }
            $covers[] = ['category' => $category, 'image' => $image];
        }
        return $covers;
    }

    /** @return array<int, true> id các món có nhóm lựa chọn: thẻ món mở bảng chọn thay vì thêm thẳng vào giỏ. */
    public function productIdsWithOptions(): array
    {
        static $ids = null;
        return $ids ??= $this->products->idsWithOptions();
    }

    /**
     * Dữ liệu của bảng "Thêm nhanh": món và các nhóm lựa chọn (GET /api/mon/{id}). Chỉ đọc, không có dữ liệu riêng tư.
     * @return array|null null khi món không tồn tại hoặc đang ẩn
     */
    public function quickView(int $id): ?array
    {
        $product = $this->products->findVisibleById($id);
        if ($product === null) {
            return null;
        }
        $groups = [];
        foreach ($this->optionsOf($product) as $option) {
            $choices = [];
            foreach ($option->choices as $choice) {
                $choices[] = [
                    'id'        => $choice->id,
                    'name'      => $choice->name,
                    'delta'     => $choice->priceDelta,
                    'available' => $choice->isAvailable,
                ];
            }
            $groups[] = [
                'id'      => $option->id,
                'name'    => $option->name,
                'min'     => $option->minSelect,
                'max'     => $option->maxSelect,
                'choices' => $choices,
            ];
        }
        $flash = $product->isSoldOut() ? null : \App\Services\Promotion\FlashSaleService::offer($product->id, $product->price);
        return [
            'id'          => $product->id,
            'name'        => $product->name,
            'url'         => $product->url(),
            'image'       => $product->imageUrl,
            'srcset'      => $product->imageUrl ? img_srcset($product->imageUrl) : '',
            'description' => $product->description,
            // UC-6.4: món đang trong đợt flash sale thì bảng chọn nhanh tính theo giá flash, giá thường thành giá gạch
            'price'       => $flash !== null ? $flash['price'] : $product->price,
            'priceOld'    => $flash !== null ? $product->price : ($product->isOnSale() ? $product->priceOld : null),
            'soldOut'     => $product->isSoldOut(),
            'maxQuantity' => CartService::maxQuantityPerLine(),
            'options'     => $groups,
        ];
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
