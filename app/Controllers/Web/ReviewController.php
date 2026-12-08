<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ValidationException;
use App\Services\Catalog\CatalogService;
use App\Services\Support\ReviewService;

/** Khách gửi đánh giá cho một món (từ trang món hoặc từ trang đơn hàng). */
class ReviewController extends Controller
{
    public function store(string $slug): void
    {
        $product = (new CatalogService())->findProduct($slug);
        if ($product === null) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy trang']);
            return;
        }

        // Gửi từ trang đơn hàng thì quay lại đúng đơn đó (mã đơn chỉ gồm chữ hoa và số)
        $back = is_string($_POST['back'] ?? null) && preg_match('/^[A-Z0-9]{6,20}$/', $_POST['back']) ? $_POST['back'] : null;
        $to   = $back !== null ? '/don-hang/' . $back . '#mon-' . $product->id : $product->url() . '#review-section';
        [$okKey, $errKey] = $back !== null ? ['success', 'error'] : ['review_success', 'review_error'];

        try {
            (new ReviewService())->submit($product, (int) Auth::id(), $_POST['order_id'] ?? null, $_POST['rating'] ?? null, $_POST['comment'] ?? null);
            flash($okKey, 'Cảm ơn bạn đã đánh giá món ' . $product->name . '!');
        } catch (ValidationException $e) {
            flash($errKey, $e->getMessage());
        }
        redirect($to);
    }
}
