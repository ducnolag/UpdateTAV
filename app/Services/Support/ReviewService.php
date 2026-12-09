<?php
namespace App\Services\Support;


use App\Services\System\ActivityLog;
use App\Core\ValidationException;
use App\Models\Product;
use App\Repositories\Support\ReviewRepository;

/**
 * Đánh giá sản phẩm. Luật: khách chỉ đánh giá được món nằm trong một đơn ĐÃ HOÀN TẤT của chính mình,
 * mỗi món của mỗi đơn một lần (khoá duy nhất uq_review). Điểm trung bình và số lượt đánh giá của món
 * (products.rating_avg, rating_count) được tính lại từ các đánh giá đang hiển thị ngay trong cùng giao dịch.
 */
class ReviewService
{
    public const MAX_COMMENT = 1000;
    public const ADMIN_PER_PAGE = 20;

    private ReviewRepository $repo;

    public function __construct(?ReviewRepository $repo = null)
    {
        $this->repo = $repo ?? new ReviewRepository();
    }

    // ------------------------------------------------------------------
    // Phía khách
    // ------------------------------------------------------------------

    /**
     * Khách có được viết đánh giá cho món này không, và nếu không thì vì sao.
     *
     * @return array{state: string, message: string, orders: array[]}
     *         state: guest | not_bought | not_completed | reviewed | eligible
     *         orders: các đơn còn đánh giá được (id, code, created_at), mới nhất trước - chỉ khi eligible
     */
    public function eligibility(Product $product, ?int $userId): array
    {
        if ($userId === null) {
            return ['state' => 'guest', 'message' => 'Đăng nhập để đánh giá món bạn đã mua.', 'orders' => []];
        }
        $orders = $this->repo->reviewableOrders($userId, $product->id);
        if ($orders) {
            return ['state' => 'eligible', 'message' => '', 'orders' => $orders];
        }
        $statuses = $this->repo->orderStatusesWithProduct($userId, $product->id);
        if (($statuses['completed'] ?? 0) > 0) {
            return ['state' => 'reviewed', 'message' => 'Bạn đã đánh giá món này. Cảm ơn bạn!', 'orders' => []];
        }
        unset($statuses['cancelled']);
        if ($statuses) {
            return ['state' => 'not_completed', 'message' => 'Đánh giá sau khi nhận món.', 'orders' => []];
        }
        return ['state' => 'not_bought', 'message' => 'Chỉ khách đã mua và nhận món này mới đánh giá được.', 'orders' => []];
    }

    /**
     * Id các món trong đơn mà khách còn đánh giá được (để trang đơn hàng hiện nút "Đánh giá").
     *
     * @return array<int, true> id món => true
     */
    public function reviewableInOrder(int $orderId, int $userId): array
    {
        return array_fill_keys($this->repo->reviewableProductIdsOfOrder($orderId, $userId), true);
    }

    /**
     * Ghi đánh giá của khách.
     *
     * @param mixed $orderId id đơn khách chọn (form); để trống thì lấy đơn hoàn tất gần nhất còn đánh giá được
     * @param mixed $rating  1-5
     * @param mixed $comment tối đa MAX_COMMENT ký tự, không bắt buộc
     * @throws ValidationException
     */
    public function submit(Product $product, int $userId, $orderId, $rating, $comment): void
    {
        $rating = is_string($rating) && ctype_digit($rating) ? (int) $rating : 0;
        if ($rating < 1 || $rating > 5) {
            throw new ValidationException('Vui lòng chọn số sao từ 1 đến 5.');
        }
        $comment = $this->cleanComment($comment);

        $orderId = is_string($orderId) && ctype_digit($orderId) && strlen($orderId) <= 10 ? (int) $orderId : 0;
        if ($orderId === 0) {
            $orders  = $this->repo->reviewableOrders($userId, $product->id);
            $orderId = $orders ? (int) $orders[0]['id'] : 0;
        }
        if ($orderId === 0) {
            $this->failNotEligible($product, $userId);
        }

        $this->repo->transaction(function () use ($product, $userId, $orderId, $rating, $comment): void {
            // Khoá đơn trước rồi mới ghi đánh giá và cập nhật món (cùng thứ tự khoá với lúc đổi trạng thái đơn)
            $order = $this->repo->lockOrder($orderId);
            if ($order === null || $order['user_id'] !== $userId || !$this->repo->orderContainsProduct($orderId, $product->id)) {
                throw new ValidationException('Bạn chỉ đánh giá được món có trong đơn hàng của mình.');
            }
            if ($order['status'] !== 'completed') {
                throw new ValidationException('Đánh giá sau khi nhận món: đơn ' . $order['code'] . ' chưa hoàn tất.');
            }
            $this->repo->lockProduct($product->id);
            $id = $this->repo->insert($product->id, $userId, $orderId, $rating, $comment, date('Y-m-d H:i:s'));
            if ($id === null) {
                throw new ValidationException('Bạn đã đánh giá món này cho đơn ' . $order['code'] . ' rồi.');
            }
            $this->repo->recomputeProductRating($product->id);
        });
    }

    // ------------------------------------------------------------------
    // Quản trị
    // ------------------------------------------------------------------

    /** Một trang đánh giá cho màn hình quản trị; bộ lọc sai dạng thì bỏ qua. */
    public function adminList(array $query, int $page): array
    {
        $text   = static function ($value): string { return is_string($value) ? trim($value) : ''; };
        $rating = $text($query['sao'] ?? '');
        $shown  = $text($query['hien-thi'] ?? '');
        $sort   = $text($query['sap-xep'] ?? '');
        $filter = [
            'keyword' => mb_substr($text($query['q'] ?? ''), 0, 100),
            'rating'  => preg_match('/^[1-5]$/', $rating) ? (int) $rating : null,
            'visible' => in_array($shown, ['0', '1'], true) ? $shown : '',
            'sort'    => in_array($sort, ['newest', 'oldest', 'low', 'high'], true) ? $sort : 'newest',
        ];
        $total      = $this->repo->count($filter);
        $totalPages = max(1, (int) ceil($total / self::ADMIN_PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        return [
            'reviews'    => $total === 0 ? [] : $this->repo->search($filter, self::ADMIN_PER_PAGE, ($page - 1) * self::ADMIN_PER_PAGE),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'filter'     => $filter,
        ];
    }

    /**
     * Ẩn hoặc hiện lại một đánh giá rồi tính lại điểm của món trong cùng giao dịch.
     *
     * @throws ValidationException
     */
    public function setVisible(int $reviewId, bool $visible): void
    {
        $result = $this->repo->transaction(function () use ($reviewId, $visible): ?array {
            $review = $reviewId > 0 ? $this->repo->findForUpdate($reviewId) : null;
            if ($review === null) {
                throw new ValidationException('Không tìm thấy đánh giá.');
            }
            if ($review['is_visible'] === $visible) {
                return null;
            }
            $this->repo->setVisible($reviewId, $visible);
            $this->repo->recomputeProductRating($review['product_id']);
            return $review;
        });
        if ($result !== null) {
            ActivityLog::record($visible ? 'review.show' : 'review.hide', 'review', $reviewId, 'Đánh giá món ' . $result['product_name']);
        }
    }

    // ------------------------------------------------------------------

    /** @return never */
    private function failNotEligible(Product $product, int $userId): void
    {
        $info = $this->eligibility($product, $userId);
        throw new ValidationException($info['message'] !== '' ? $info['message'] : 'Bạn chưa thể đánh giá món này.');
    }

    private function cleanComment($value): ?string
    {
        $text = is_string($value) ? $value : '';
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new ValidationException('Nội dung đánh giá chứa ký tự không hợp lệ.');
        }
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', $text));
        $text = (string) preg_replace("/\n{3,}/", "\n\n", $text);
        if (mb_strlen($text) > self::MAX_COMMENT) {
            throw new ValidationException('Nội dung đánh giá tối đa ' . self::MAX_COMMENT . ' ký tự.');
        }
        return $text === '' ? null : $text;
    }
}
