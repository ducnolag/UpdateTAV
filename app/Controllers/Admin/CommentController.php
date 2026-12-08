<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\Support\AdminPostService;

/** Kiểm duyệt bình luận dưới bài viết: ẩn, hiện lại, xoá (chỉ chủ tiệm). */
class CommentController extends AdminController
{
    private const BASE = '/admin/binh-luan';

    private AdminPostService $posts;

    public function __construct()
    {
        $this->posts = new AdminPostService();
    }

    public function index(): void
    {
        $this->admin('admin/comments/index', $this->posts->comments($this->query('q'), $this->query('trang-thai'), (int) $this->query('trang')) + [
            'title'  => 'Bình luận',
            'active' => 'comments',
        ]);
    }

    public function visibility(string $id): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $comment = $this->posts->setCommentVisible($this->id($id), $this->input('visible') === '1');
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, $comment->isVisible ? 'Đã hiện lại bình luận.' : 'Đã ẩn bình luận.');
    }

    public function destroy(string $id): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $this->posts->deleteComment($this->id($id));
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã xoá bình luận.');
    }
}
