<?php
namespace App\Services\Support;


use App\Models\Post;
use App\Repositories\Support\PostRepository;
use App\Services\System\Settings;

/** Tin tức phía khách (UC-4.5): danh sách theo chuyên mục, chi tiết bài. Bình luận nằm ở CommentService. */
class PostService
{
    /** Số bài mỗi trang ở /tin-tuc (tham số news_per_page, mặc định 6). */
    public static function perPage(): int
    {
        return max(1, min(60, Settings::int('news_per_page')));
    }

    private PostRepository $posts;

    public function __construct(?PostRepository $posts = null)
    {
        $this->posts = $posts ?? new PostRepository();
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
        $totalPages = max(1, (int) ceil($total / self::perPage()));
        $page       = min(max(1, $page), $totalPages);

        return [
            'posts'        => $total === 0 ? [] : $this->posts->published($now, $category, self::perPage(), ($page - 1) * self::perPage()),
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

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
