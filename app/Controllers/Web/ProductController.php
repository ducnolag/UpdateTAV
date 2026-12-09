<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Category;
use App\Services\Order\CartService;
use App\Services\Catalog\CatalogService;
use App\Services\Support\ReviewService;

/** Trang danh sách và trang chi tiết sản phẩm. */
class ProductController extends Controller
{
    public function index(): void
    {
        // QT-2 (UC-2.3 bước 4): khách vào từ mã QR gọi món tại quán (/san-pham?nhan=tai-quan) thì nhớ trong phiên
        // để trang thanh toán chọn sẵn "Tại quán"
        \App\Services\Order\CheckoutService::rememberDineInEntry($_GET);
        $this->listing(null);
    }

    public function category(string $slug): void
    {
        $category = (new CatalogService())->findCategory($slug);
        if ($category === null) {
            $this->notFound();
            return;
        }
        $this->listing($category);
    }

    public function show(string $slug): void
    {
        $catalog = new CatalogService();
        $product = $catalog->findProduct($slug);
        if ($product === null) {
            $this->notFound();
            return;
        }

        $this->view('products/show', [
            'title'         => $product->name . ' - Tiệm Ăn Vặt',
            'product'       => $product,
            'category'      => $catalog->categoryOf($product),
            'options'       => $catalog->optionsOf($product),
            'related'       => $catalog->relatedTo($product, 8),
            'withOptions'   => $catalog->productIdsWithOptions(),
            'reviews'       => $catalog->reviewsOf($product),
            'reviewSummary' => $catalog->reviewSummary($product),
            'maxQuantity'   => CartService::maxQuantityPerLine(),
            'reviewForm'    => (new ReviewService())->eligibility($product, Auth::id()),
            'reviewOrder'   => $this->query('don') !== '' ? strtoupper($this->query('don')) : null,
        ]);
    }

    /** GET /api/mon/{id}: món và nhóm lựa chọn cho bảng "Thêm nhanh" (JSON, chỉ đọc). */
    public function quick(string $id): void
    {
        $data = ctype_digit($id) ? (new CatalogService())->quickView((int) $id) : null;
        header_remove('Pragma');
        header_remove('Expires');
        header('Cache-Control: private, max-age=60');
        if ($data === null) {
            $this->json(['ok' => false, 'message' => 'Món này không còn trên thực đơn.'], 404);
            return;
        }
        $this->json(['ok' => true, 'product' => $data]);
    }

    private function listing(?Category $category): void
    {
        $catalog = new CatalogService();
        $result  = $catalog->listProducts(
            $category,
            $this->query('q'),
            $this->query('sap-xep'),
            (int) $this->query('trang'),
            $this->query('nhan')
        );

        if ($result['keyword'] !== '') {
            $title = 'Tìm kiếm: ' . $result['keyword'];
        } elseif ($result['tag'] !== null) {
            $title = $result['tag']['name'];
        } else {
            $title = $category === null ? 'Tất cả sản phẩm' : $category->name;
        }

        // /san-pham không tìm kiếm, không phân trang: cả thực đơn chia theo danh mục (thanh danh mục cuộn theo trang)
        $fullMenu = $category === null && $result['keyword'] === '' && $result['tag'] === null && $this->query('trang') === ''
            ? $catalog->fullMenu($result['sort'])
            : null;

        $this->view('products/index', $result + [
            'title'       => $title . ' - Tiệm Ăn Vặt',
            'category'    => $category,
            'categories'  => $catalog->categories(),
            'sorts'       => CatalogService::SORTS,
            'fullMenu'    => $fullMenu,
            'withOptions' => $catalog->productIdsWithOptions(),
        ]);
    }

    /** Tham số trên URL dạng chuỗi; bỏ qua nếu bị gửi dạng mảng (?q[]=...). */
    private function query(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->view('errors/404', ['title' => 'Không tìm thấy trang']);
    }
}
