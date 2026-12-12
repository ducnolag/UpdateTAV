<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Models\Post;
use App\Services\Support\AdminPostService;

/** Quản lý tin tức (chỉ chủ tiệm). */
class PostController extends AdminController
{
    private const BASE = '/admin/tin-tuc';

    private AdminPostService $posts;

    public function __construct()
    {
        $this->posts = new AdminPostService();
    }

    public function index(): void
    {
        $this->admin('admin/posts/index', $this->posts->list($this->query('q'), $this->query('trang-thai'), (int) $this->query('trang')) + [
            'title'  => 'Tin tức',
            'active' => 'posts',
            'now'    => date('Y-m-d H:i:s'),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        try {
            $this->posts->create($_POST, $_FILES['thumbnail'] ?? null);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/them', $e->getMessage(), $this->oldPostInput());
        }
        $this->done(self::BASE, 'Đã thêm bài viết.');
    }

    public function edit(string $id): void
    {
        $post = $this->posts->find($this->id($id));
        if ($post === null) {
            $this->notFound();
            return;
        }
        $this->form($post);
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->posts->update($id, $_POST, $_FILES['thumbnail'] ?? null);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $e->getMessage(), $this->oldPostInput());
        }
        // TT-MAU: "Đã cập nhật …", nối thêm khách đang thấy bài hay chưa
        $saved = $this->posts->find((int) $id);
        $state = $saved === null ? '' : (!$saved->isPublished ? ' Bài đang là bản nháp, khách chưa thấy.'
            : ($saved->publishedAt > date('Y-m-d H:i:s') ? ' Bài sẽ tự hiện lúc ' . date('H:i d/m/Y', strtotime($saved->publishedAt)) . '.' : ' Khách đang thấy bài này.'));
        $this->done(self::BASE, 'Đã cập nhật bài viết.' . $state);
    }

    /** Đăng / ẩn bài. */
    public function publish(string $id): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $post = $this->posts->setPublished($this->id($id), $this->input('published') === '1');
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $message = !$post->isPublished
            ? 'Đã ẩn bài "' . $post->title . '".'
            : ($post->publishedAt > date('Y-m-d H:i:s')
                ? 'Đã hẹn đăng bài "' . $post->title . '" vào ' . date('H:i d/m/Y', strtotime($post->publishedAt)) . '.'
                : 'Đã đăng bài "' . $post->title . '".');
        $this->done($back, $message);
    }

    public function destroy(string $id): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $this->posts->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã xoá bài viết và các bình luận của bài.');
    }

    private function form(?Post $post): void
    {
        $this->admin('admin/posts/form', [
            'title'      => $post === null ? 'Thêm bài viết' : 'Sửa bài viết',
            'active'     => 'posts',
            'post'       => $post,
            'categories' => $this->posts->categories(),
        ]);
    }

    /** Nội dung bài có thể dài hơn giới hạn 6.000 ký tự của oldInput() dùng chung. */
    private function oldPostInput(): array
    {
        return $this->oldInput([
            'content' => mb_substr($this->input('content'), 0, AdminPostService::CONTENT_MAX_LENGTH),
        ]);
    }
}
