<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Support\CustomerMailService;
use App\Services\Support\ReviewService;

/**
 * Quản lý đánh giá (chủ tiệm và nhân viên) - UC-4.9: danh sách cần xử lý (vướng từ cấm, 1-2 sao), cho hiện / giữ ẩn / ẩn,
 * ghi kết quả liên hệ khách. Cho hiện / ẩn xong điểm của món được tính lại ngay.
 */
class ReviewController extends AdminController
{
    private const BASE = '/admin/danh-gia';

    public function index(): void
    {
        $data = (new ReviewService())->adminList($_GET, (int) $this->query('trang'));
        $this->admin('admin/reviews/index', $data + ['title' => 'Đánh giá', 'active' => 'reviews']);
    }

    /** Màn "Xử lý" một đánh giá: đánh giá, đơn, liên hệ của khách, dấu vết, các nút xử lý. */
    public function show(string $id): void
    {
        $detail = (new ReviewService())->detail($this->id($id));
        if ($detail === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/reviews/show', $detail + [
            'title'   => 'Xử lý đánh giá',
            'active'  => 'reviews',
            'mails'   => (new CustomerMailService())->history('order', $detail['review']->orderId),
            'results' => ReviewService::CONTACT_RESULTS,
        ]);
    }

    /** "Cho hiện": nhận xét đúng mực / hiện lại đánh giá đã ẩn; đánh giá từ 3 sao chưa thưởng thì trao thưởng. */
    public function approve(string $id): void
    {
        $back = $this->back($id);
        try {
            $message = (new ReviewService())->approve($this->id($id), (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, $message);
    }

    /** "Giữ ẩn" (đánh giá chờ xem lại) hoặc "Ẩn" (đánh giá đang hiện mà vi phạm), kèm lý do. */
    public function hide(string $id): void
    {
        $back = $this->back($id);
        try {
            $message = (new ReviewService())->hide($this->id($id), $_POST['reason'] ?? null, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage(), $this->oldInput());
        }
        $this->done($back, $message);
    }

    /** Ghi kết quả liên hệ khách của đánh giá 1-2 sao. */
    public function contact(string $id): void
    {
        $back = self::BASE . '/' . $this->id($id);
        try {
            $message = (new ReviewService())->recordContact(
                $this->id($id), $this->input('result'), $_POST['note'] ?? null, (int) Auth::id(), (string) Auth::role()
            );
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage(), $this->oldInput());
        }
        $this->done($back, $message);
    }

    /** Quay về trang chi tiết nếu thao tác từ đó, không thì về danh sách (giữ bộ lọc). */
    private function back(string $id): string
    {
        return $this->input('_from') === 'detail' ? self::BASE . '/' . $this->id($id) : $this->backTo(self::BASE);
    }
}
