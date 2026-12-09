<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\ValidationException;
use App\Services\Order\OrderService;
use App\Services\Support\ReviewService;

/**
 * Khách đánh giá ĐƠN đã mua ở trang chi tiết đơn (UC-4.1) và tự sửa / xoá đánh giá 1-2 sao (UC-4.2).
 *
 * Các bước hỏi lại ("Xác nhận gửi" / "Quay lại", "Sửa lại" / "Vẫn gửi") do máy chủ dẫn: bản nháp nằm trong phiên làm việc,
 * trang đơn đọc nháp để hiện đúng hộp hỏi. Không cần JavaScript.
 */
class ReviewController extends Controller
{
    /** Khoá phiên giữ bản nháp đánh giá: [id đơn => ['rating', 'comment', 'mode', 'stage', 'banned']]. */
    public const DRAFT_KEY = 'qt4_review_draft';

    /**
     * POST /don-hang/{code}/danh-gia
     * step: '' (bấm "Gửi đánh giá" / "Lưu") | confirm ("Xác nhận gửi") | force ("Vẫn gửi" / "Vẫn lưu") | back ("Quay lại" / "Sửa lại")
     */
    public function store(string $code): void
    {
        $userId = (int) Auth::id();
        $order  = (new OrderService())->findForUser($code, $userId);
        if ($order === null) {
            $this->notFound();
            return;
        }
        $to     = '/don-hang/' . $order->code . '#danh-gia';
        $step   = is_string($_POST['step'] ?? null) ? $_POST['step'] : '';
        $drafts = Session::get(self::DRAFT_KEY, []);
        $drafts = is_array($drafts) ? $drafts : [];
        $draft  = $drafts[$order->id] ?? null;
        $mode   = ($_POST['mode'] ?? '') === 'edit' ? 'edit' : 'new';
        $service = new ReviewService();

        if ($step === 'back') {
            // "Quay lại" / "Sửa lại": giữ nội dung, chưa gửi
            if ($draft !== null) {
                $draft['stage'] = 'edit';
                $drafts[$order->id] = $draft;
                Session::set(self::DRAFT_KEY, $drafts);
            }
            redirect($to);
        }

        if ($step === 'confirm' || $step === 'force') {
            if ($draft === null) {
                flash('review_error', 'Phiên gửi đánh giá đã hết. Vui lòng nhập lại đánh giá.');
                redirect($to);
            }
            try {
                $result = $service->save($order->id, $userId, $draft['mode'], $draft['rating'], $draft['comment'], $step === 'force');
            } catch (ValidationException $e) {
                $draft['stage'] = 'edit';
                $drafts[$order->id] = $draft;
                Session::set(self::DRAFT_KEY, $drafts);
                flash('review_error', $e->getMessage());
                redirect($to);
            }
            if (!$result['saved']) {
                // Nhận xét vướng từ cấm (danh sách từ cấm vừa đổi sau bước kiểm tra): hỏi lại "Sửa lại" / "Vẫn gửi"
                $draft['stage']  = 'banned';
                $draft['banned'] = $result['banned'];
                $drafts[$order->id] = $draft;
                Session::set(self::DRAFT_KEY, $drafts);
                redirect($to);
            }
            unset($drafts[$order->id]);
            Session::set(self::DRAFT_KEY, $drafts);
            flash($result['level'] === 'success' ? 'review_success' : 'review_info', $result['message']);
            redirect($to);
        }

        // Bước đầu: kiểm tra, chưa ghi gì
        $rating  = $_POST['rating'] ?? null;
        $comment = is_string($_POST['comment'] ?? null) ? $_POST['comment'] : '';
        $draft   = ['rating' => is_string($rating) ? $rating : '', 'comment' => mb_substr($comment, 0, 2000), 'mode' => $mode, 'stage' => 'edit', 'banned' => []];
        try {
            $checked = $service->check($order->id, $userId, $mode, $rating, $comment);
        } catch (ValidationException $e) {
            $drafts[$order->id] = $draft;
            Session::set(self::DRAFT_KEY, $drafts);
            flash('review_error', $e->getMessage());
            redirect($to);
        }
        $draft['rating']  = (string) $checked['rating'];
        $draft['comment'] = $checked['comment'];
        if ($checked['banned']) {
            $draft['stage']  = 'banned';
            $draft['banned'] = $checked['banned'];
        } elseif ($mode === 'edit') {
            // UC-4.2: sửa đánh giá không hỏi lại chính sách thưởng, lưu luôn
            try {
                $result = $service->save($order->id, $userId, 'edit', $checked['rating'], $checked['comment'], false);
            } catch (ValidationException $e) {
                $drafts[$order->id] = $draft;
                Session::set(self::DRAFT_KEY, $drafts);
                flash('review_error', $e->getMessage());
                redirect($to);
            }
            if ($result['saved']) {
                unset($drafts[$order->id]);
                Session::set(self::DRAFT_KEY, $drafts);
                flash($result['level'] === 'success' ? 'review_success' : 'review_info', $result['message']);
                redirect($to);
            }
            $draft['stage']  = 'banned';
            $draft['banned'] = $result['banned'];
        } else {
            $draft['stage'] = 'confirm';
        }
        $drafts = [$order->id => $draft] + array_slice($drafts, 0, 4, true);
        Session::set(self::DRAFT_KEY, $drafts);
        redirect($to);
    }

    /** POST /don-hang/{code}/danh-gia/xoa: khách xoá đánh giá 1-2 sao của mình (UC-4.2). */
    public function destroy(string $code): void
    {
        $userId = (int) Auth::id();
        $order  = (new OrderService())->findForUser($code, $userId);
        if ($order === null) {
            $this->notFound();
            return;
        }
        $to = '/don-hang/' . $order->code . '#danh-gia';
        try {
            $deadline = (new ReviewService())->delete($order->id, $userId);
        } catch (ValidationException $e) {
            flash('review_error', $e->getMessage());
            redirect($to);
        }
        $drafts = Session::get(self::DRAFT_KEY, []);
        if (is_array($drafts)) {
            unset($drafts[$order->id]);
            Session::set(self::DRAFT_KEY, $drafts);
        }
        flash('review_success', 'Đã xoá đánh giá. Bạn có thể đánh giá lại đơn này đến ' . date('H:i d/m/Y', strtotime($deadline)) . '.');
        redirect($to);
    }

    /** Bản nháp đánh giá của một đơn trong phiên (trang đơn dùng để điền lại và hiện hộp hỏi). */
    public static function draftOf(int $orderId, bool $discard = false): ?array
    {
        $drafts = Session::get(self::DRAFT_KEY, []);
        $draft  = is_array($drafts) ? ($drafts[$orderId] ?? null) : null;
        if ($discard && $draft !== null) {
            // Khách bấm "Thôi" khi đang sửa: bỏ bản nháp
            unset($drafts[$orderId]);
            Session::set(self::DRAFT_KEY, $drafts);
            return null;
        }
        return is_array($draft) ? $draft : null;
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->view('errors/404', ['title' => 'Không tìm thấy trang']);
    }
}
