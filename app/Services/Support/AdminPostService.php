<?php
namespace App\Services\Support;


use App\Services\Shared\ImageStorage;
use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\Post;
use App\Models\PostComment;
use App\Repositories\Support\PostCommentRepository;
use App\Repositories\Support\PostRepository;

/** Quản lý tin tức và kiểm duyệt bình luận ở trang quản trị (chỉ chủ tiệm). */
class AdminPostService
{
    public const PER_PAGE = 20;
    public const CONTENT_MAX_LENGTH = 60000;

    private PostRepository $posts;
    private PostCommentRepository $comments;
    private ImageStorage $images;

    public function __construct(?PostRepository $posts = null, ?PostCommentRepository $comments = null, ?ImageStorage $images = null)
    {
        $this->posts    = $posts ?? new PostRepository();
        $this->comments = $comments ?? new PostCommentRepository();
        $this->images   = $images ?? new ImageStorage();
    }

    // ------------------------------------------------------------------
    // Bài viết
    // ------------------------------------------------------------------

    /**
     * @param string $status '' (tất cả), 'da-dang' hoặc 'nhap'
     * @return array{posts: Post[], total: int, page: int, totalPages: int, keyword: string, status: string}
     */
    public function list(string $keyword, string $status, int $page): array
    {
        $keyword   = mb_check_encoding($keyword, 'UTF-8') ? mb_substr(trim($keyword), 0, 100) : '';
        $published = $status === 'da-dang' ? true : ($status === 'nhap' ? false : null);
        $status    = $published === null ? '' : $status;

        $total      = $this->posts->count($keyword, $published);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        return [
            'posts'      => $total === 0 ? [] : $this->posts->search($keyword, $published, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'keyword'    => $keyword,
            'status'     => $status,
        ];
    }

    public function find(int $id): ?Post
    {
        return $this->posts->find($id);
    }

    /** @return string[] chuyên mục đã dùng, để gợi ý khi soạn bài */
    public function categories(): array
    {
        return $this->posts->allCategories();
    }

    public function create(array $input, ?array $file): int
    {
        $data = $this->validate($input, null);
        $data['author_id']     = Auth::id();
        $data['thumbnail_url'] = ImageStorage::hasUpload($file) ? $this->images->store($file, 'posts')['url'] : null;

        $id = $this->posts->insert($data);
        ActivityLog::record('post.create', 'post', $id, $data['title'] . ($data['is_published'] ? '' : ' (bản nháp)'));
        return $id;
    }

    public function update(int $id, array $input, ?array $file): void
    {
        $post = $this->mustFind($id);
        $data = $this->validate($input, $post);

        $thumbnail = $post->thumbnailUrl;
        if (ImageStorage::hasUpload($file)) {
            $thumbnail = $this->images->store($file, 'posts')['url'];
        } elseif (AdminInput::bool($input['remove_image'] ?? null)) {
            $thumbnail = null;
        }
        $data['thumbnail_url'] = $thumbnail;

        $this->posts->update($id, $data);
        if ($thumbnail !== $post->thumbnailUrl && $post->thumbnailUrl !== null) {
            $this->images->delete($post->thumbnailUrl);
        }
        ActivityLog::record('post.update', 'post', $id, $data['title']);
    }

    public function setPublished(int $id, bool $published): Post
    {
        $post = $this->mustFind($id);
        if ($post->isPublished !== $published) {
            $this->posts->setPublished($id, $published);
            $post->isPublished = $published;
            ActivityLog::record('post.publish', 'post', $id, $post->title . ($published ? ' -> đăng' : ' -> ẩn'));
        }
        return $post;
    }

    public function delete(int $id): void
    {
        $post = $this->mustFind($id);
        $this->posts->delete($id);
        if ($post->thumbnailUrl !== null) {
            $this->images->delete($post->thumbnailUrl);
        }
        ActivityLog::record('post.delete', 'post', $id, $post->title);
    }

    private function mustFind(int $id): Post
    {
        $post = $this->posts->find($id);
        if ($post === null) {
            throw new ValidationException('Bài viết không tồn tại hoặc đã bị xoá.');
        }
        return $post;
    }

    /** @return array dữ liệu theo tên cột (trừ thumbnail_url, author_id) */
    private function validate(array $input, ?Post $current): array
    {
        $title    = AdminInput::text($input['title'] ?? null, 'tiêu đề', 3, 200);
        $category = AdminInput::text($input['category'] ?? null, 'chuyên mục', 2, 50);
        $excerpt  = AdminInput::text($input['excerpt'] ?? null, 'tóm tắt', 0, 500);
        $content  = AdminInput::multiline($input['content'] ?? null, 'nội dung', self::CONTENT_MAX_LENGTH);
        if (mb_strlen($content) < 10) {
            throw new ValidationException('Nội dung bài viết phải có ít nhất 10 ký tự.');
        }

        // Slug để trống thì tự sinh từ tiêu đề và tự thêm số nếu trùng; nhập tay mà trùng thì báo lỗi
        $typedSlug = is_string($input['slug'] ?? null) ? trim($input['slug']) : '';
        $slug      = AdminInput::slug($typedSlug, $title, 200);
        $exceptId  = $current === null ? null : $current->id;
        if ($this->posts->slugExists($slug, $exceptId)) {
            if ($typedSlug !== '') {
                throw new ValidationException('Đường dẫn "' . $slug . '" đã được bài viết khác dùng.');
            }
            $base = $slug;
            for ($n = 2; $this->posts->slugExists($slug, $exceptId); $n++) {
                $slug = $base . '-' . $n;
            }
        }

        $publishedAt = is_string($input['published_at'] ?? null) && trim($input['published_at']) !== ''
            ? AdminInput::dateTime($input['published_at'], 'thời điểm đăng')
            : ($current === null ? date('Y-m-d H:i:s') : $current->publishedAt);

        return [
            'category'     => $category,
            'title'        => $title,
            'slug'         => $slug,
            'excerpt'      => $excerpt === '' ? null : $excerpt,
            'content'      => $content,
            'is_published' => AdminInput::bool($input['is_published'] ?? null),
            'published_at' => $publishedAt,
        ];
    }

    // ------------------------------------------------------------------
    // Bình luận
    // ------------------------------------------------------------------

    /**
     * @param string $status '' (tất cả), 'dang-hien' hoặc 'da-an'
     * @return array{comments: PostComment[], total: int, page: int, totalPages: int, keyword: string, status: string}
     */
    public function comments(string $keyword, string $status, int $page): array
    {
        $keyword = mb_check_encoding($keyword, 'UTF-8') ? mb_substr(trim($keyword), 0, 100) : '';
        $visible = $status === 'dang-hien' ? true : ($status === 'da-an' ? false : null);
        $status  = $visible === null ? '' : $status;

        $total      = $this->comments->count($visible, $keyword);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        return [
            'comments'   => $total === 0 ? [] : $this->comments->search($visible, $keyword, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'keyword'    => $keyword,
            'status'     => $status,
        ];
    }

    public function setCommentVisible(int $id, bool $visible): PostComment
    {
        $comment = $this->mustFindComment($id);
        if ($comment->isVisible !== $visible) {
            $this->comments->setVisible($id, $visible);
            $comment->isVisible = $visible;
            ActivityLog::record('comment.visibility', 'post_comment', $id,
                $comment->userName . ' / ' . $comment->postTitle . ($visible ? ' -> hiện' : ' -> ẩn'));
        }
        return $comment;
    }

    public function deleteComment(int $id): void
    {
        $comment = $this->mustFindComment($id);
        $this->comments->delete($id);
        ActivityLog::record('comment.delete', 'post_comment', $id,
            $comment->userName . ' / ' . $comment->postTitle . ': ' . mb_substr($comment->content, 0, 100));
    }

    private function mustFindComment(int $id): PostComment
    {
        $comment = $this->comments->find($id);
        if ($comment === null) {
            throw new ValidationException('Bình luận không tồn tại hoặc đã bị xoá.');
        }
        return $comment;
    }
}
