<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Support\CommentService;

/**
 * Kiểm duyệt bình luận dưới bài viết (chủ tiệm và nhân viên) - UC-4.11: cho hiện / giữ ẩn bình luận chờ xem lại,
 * ẩn bình luận vi phạm kèm lý do, trả lời bình luận. Không xoá bình luận của khách (D-56).
 * Khoá / mở khoá quyền bình luận của một tài khoản: chỉ chủ tiệm (route và CommentService cùng kiểm).
 */
class CommentController extends AdminController
{
    private const BASE = '/admin/binh-luan';

    private CommentService $comments;

    public function __construct()
    {
        $this->comments = new CommentService();
    }

    public function index(): void
    {
        $this->admin('admin/comments/index', $this->comments->adminList($this->query('q'), $this->query('loc'), (int) $this->query('trang')) + [
            'title'   => 'Bình luận',
            'active'  => 'comments',
            'filters' => CommentService::ADMIN_FILTERS,
            'isOwner' => Auth::role() === 'owner',
        ]);
    }

    public function approve(string $id): void
    {
        $this->run(function () use ($id): string {
            return $this->comments->approve($this->id($id), (int) Auth::id());
        });
    }

    public function hide(string $id): void
    {
        $this->run(function () use ($id): string {
            return $this->comments->hide($this->id($id), $_POST['reason'] ?? null, (int) Auth::id());
        });
    }

    /** Trả lời hoặc sửa câu trả lời đang có của tiệm. */
    public function reply(string $id): void
    {
        $this->run(function () use ($id): string {
            return $this->comments->reply($this->id($id), $_POST['content'] ?? null, (int) Auth::id());
        });
    }

    public function deleteReply(string $id): void
    {
        $this->run(function () use ($id): string {
            return $this->comments->deleteReply($this->id($id), (int) Auth::id());
        });
    }

    /** Chủ tiệm khoá quyền bình luận của tài khoản spam, kèm lý do. */
    public function lock(string $userId): void
    {
        $this->run(function () use ($userId): string {
            return $this->comments->lockUser($this->id($userId), $_POST['reason'] ?? null, (int) Auth::id(), (string) Auth::role());
        });
    }

    public function unlock(string $userId): void
    {
        $this->run(function () use ($userId): string {
            return $this->comments->unlockUser($this->id($userId), (int) Auth::id(), (string) Auth::role());
        });
    }

    private function run(callable $work): void
    {
        $back = $this->backTo(self::BASE);
        // Thao tác từ trang chi tiết khách hàng thì quay lại trang đó
        $from = $this->input('_back');
        if (preg_match('#^/admin/khach-hang/\d{1,10}$#', $from)) {
            $back = $from;
        }
        try {
            $message = $work();
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, $message);
    }
}
