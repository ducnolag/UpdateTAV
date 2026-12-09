<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\Support\ReviewService;

/** Quản lý đánh giá (chủ tiệm và nhân viên): xem, lọc, ẩn/hiện. Ẩn/hiện xong điểm của món được tính lại ngay. */
class ReviewController extends AdminController
{
    private const BASE = '/admin/danh-gia';

    public function index(): void
    {
        $data = (new ReviewService())->adminList($_GET, (int) $this->query('trang'));
        $this->admin('admin/reviews/index', $data + ['title' => 'Đánh giá', 'active' => 'reviews']);
    }

    public function toggle(string $id): void
    {
        $back    = $this->backTo(self::BASE);
        $visible = $this->input('visible') === '1';
        try {
            (new ReviewService())->setVisible($this->id($id), $visible);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, $visible ? 'Đã hiện lại đánh giá.' : 'Đã ẩn đánh giá. Điểm của món đã được tính lại.');
    }
}
