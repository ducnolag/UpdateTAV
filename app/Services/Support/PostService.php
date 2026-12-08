<?php
namespace App\Services\Support;


use App\Services\Shared\AdminInput;
use App\Core\ValidationException;
use App\Models\Post;
use App\Models\PostComment;
use App\Repositories\Support\PostCommentRepository;
use App\Repositories\Support\PostRepository;

/** Tin tức phía khách: danh sách theo chuyên mục, chi tiết bài, bình luận của khách đã đăng nhập. */
class PostService
{
    public const PER_PAGE = 6;

    public const COMMENT_MIN_LENGTH = 2;
    public const COMMENT_MAX_LENGTH = 1000;
    /** Mỗi tài khoản chỉ được gửi một bình luận trong khoảng này (giây). */
    public const COMMENT_INTERVAL = 30;

    private PostRepository $posts;
    private PostCommentRepository $comments;

    public function __construct(?PostRepository $posts = null, ?PostCommentRepository $comments = null)
    {
        $this->posts    = $posts ?? new PostRepository();
        $this->comments = $comments ?? new PostCommentRepository();
    }

    /**
     * Một trang danh sách bài đã đăng. Chuyên mục lọc bằng dạng không dấu trên URL (?danh-muc=su-kien);
     * chuyên mục không tồn tại thì coi như xem tất cả.
     *
     * @return array{posts: Post[], total: int, page: int, totalPages: int, category: ?string, categorySlug: string, categories: array<string, string>}
     */
    public function page(string $categorySlug, int $page): array
    {
        $now        = $this->now();
        $categories = $this->categories();
        $category   = $categories[$categorySlug] ?? null;

        $total      = $this->posts->countPublished($now, $category);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        return [
            'posts'        => $total === 0 ? [] : $this->posts->published($now, $category, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'        => $total,
            'page'         => $page,
            'totalPages'   => $totalPages,
            'category'     => $category,
            'categorySlug' => $category === null ? '' : $categorySlug,
            'categories'   => $categories,
        ];
    }

    /** @return array<string, string> Chuyên mục đang có bài: dạng không dấu => tên hiển thị. */
    public function categories(): array
    {
        $list = [];
        foreach ($this->posts->publishedCategories($this->now()) as $name) {
            $list[slugify($name)] = $name;
        }
        return $list;
    }

    public function findPublished(string $slug): ?Post
    {
        if ($slug === '' || strlen($slug) > 220) {
            return null;
        }
        return $this->posts->findPublishedBySlug($slug, $this->now());
    }

    /** @return Post[] */
    public function latest(int $limit): array
    {
        return $this->posts->published($this->now(), null, $limit, 0);
    }

    /** @return Post[] Bài cùng chuyên mục để đọc tiếp. */
    public function related(Post $post, int $limit = 3): array
    {
        return $this->posts->related($post->id, $post->category, $this->now(), $limit);
    }

    /** @return PostComment[] */
    public function comments(Post $post): array
    {
        return $this->comments->visibleOfPost($post->id);
    }

    /**
     * Khách đã đăng nhập gửi bình luận. Bình luận hiện ngay; chủ tiệm ẩn/xoá ở trang quản trị nếu cần.
     *
     * @param mixed $content giá trị thô từ form
     * @return Post bài viết vừa bình luận (để quay lại đúng trang)
     */
    public function addComment(string $slug, int $userId, $content): Post
    {
        $post = $this->findPublished($slug);
        if ($post === null) {
            throw new ValidationException('Bài viết không tồn tại hoặc đã bị gỡ.');
        }
        $text = AdminInput::multiline($content, 'nội dung bình luận', self::COMMENT_MAX_LENGTH);
        // Gộp các dòng trống liên tiếp để một bình luận không chiếm cả màn hình
        $text = (string) preg_replace("/\n{3,}/", "\n\n", $text);
        if (mb_strlen($text) < self::COMMENT_MIN_LENGTH) {
            throw new ValidationException('Bình luận phải có ít nhất ' . self::COMMENT_MIN_LENGTH . ' ký tự.');
        }
        if ($this->comments->hasRecentByUser($userId, self::COMMENT_INTERVAL)) {
            throw new ValidationException('Bạn vừa gửi bình luận. Vui lòng đợi ' . self::COMMENT_INTERVAL . ' giây rồi gửi tiếp.');
        }
        $this->comments->insert($post->id, $userId, $text);
        return $post;
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
