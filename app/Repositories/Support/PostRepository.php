<?php
namespace App\Repositories\Support;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\Post;

/**
 * SQL của bảng posts. Phía khách chỉ thấy bài "đã đăng": is_published = 1 và published_at đã tới
 * (đặt giờ đăng trong tương lai để hẹn giờ). Thời điểm hiện tại do service truyền vào.
 */
class PostRepository extends AdminRepository
{
    private const COLUMNS = ['category', 'title', 'slug', 'thumbnail_url', 'excerpt', 'content', 'author_id', 'is_published', 'published_at'];

    private const SELECT = 'SELECT p.*, u.full_name AS author_name FROM posts p LEFT JOIN users u ON u.id = p.author_id';

    // ------------------------------------------------------------------
    // Phía khách
    // ------------------------------------------------------------------

    /** @return Post[] Bài đã đăng, mới nhất trước; $category null: mọi chuyên mục. */
    public function published(string $now, ?string $category, int $limit, int $offset): array
    {
        [$where, $params] = $this->publishedFilter($now, $category);
        $rows = Database::run(
            self::SELECT . " WHERE $where ORDER BY p.published_at DESC, p.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();
        return array_map([Post::class, 'fromRow'], $rows);
    }

    public function countPublished(string $now, ?string $category): int
    {
        [$where, $params] = $this->publishedFilter($now, $category);
        return (int) Database::run("SELECT COUNT(*) FROM posts p WHERE $where", $params)->fetchColumn();
    }

    public function findPublishedBySlug(string $slug, string $now): ?Post
    {
        $row = Database::run(
            self::SELECT . ' WHERE p.slug = ? AND p.is_published = 1 AND p.published_at <= ?',
            [$slug, $now]
        )->fetch();
        return $row ? Post::fromRow($row) : null;
    }

    /** @return Post[] Bài đã đăng khác cùng chuyên mục, mới nhất trước. */
    public function related(int $postId, string $category, string $now, int $limit): array
    {
        $rows = Database::run(
            self::SELECT . ' WHERE p.id <> ? AND p.category = ? AND p.is_published = 1 AND p.published_at <= ?
              ORDER BY p.published_at DESC, p.id DESC LIMIT ?',
            [$postId, $category, $now, $limit]
        )->fetchAll();
        return array_map([Post::class, 'fromRow'], $rows);
    }

    /** @return string[] Các chuyên mục đang có bài đã đăng, theo tên. */
    public function publishedCategories(string $now): array
    {
        return Database::run(
            'SELECT DISTINCT category FROM posts WHERE is_published = 1 AND published_at <= ? ORDER BY category',
            [$now]
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function publishedFilter(string $now, ?string $category): array
    {
        $where  = 'p.is_published = 1 AND p.published_at <= ?';
        $params = [$now];
        if ($category !== null) {
            $where   .= ' AND p.category = ?';
            $params[] = $category;
        }
        return [$where, $params];
    }

    // ------------------------------------------------------------------
    // Trang quản trị
    // ------------------------------------------------------------------

    /** @return Post[] Mọi bài (kể cả bản nháp), mới nhất trước, kèm số bình luận. */
    /** @param string $timing '' | 'due' (đã tới giờ đăng) | 'future' (hẹn giờ, chưa tới giờ) */
    public function search(string $keyword, ?bool $published, int $limit, int $offset, string $timing = ''): array
    {
        [$where, $params] = $this->adminFilter($keyword, $published, $timing);
        $rows = Database::run(
            'SELECT p.*, u.full_name AS author_name,
                    (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id) AS comment_count
               FROM posts p LEFT JOIN users u ON u.id = p.author_id
              WHERE ' . $where . ' ORDER BY p.published_at DESC, p.id DESC LIMIT ? OFFSET ?',
            array_merge($params, [$limit, $offset])
        )->fetchAll();
        return array_map([Post::class, 'fromRow'], $rows);
    }

    public function count(string $keyword, ?bool $published, string $timing = ''): int
    {
        [$where, $params] = $this->adminFilter($keyword, $published, $timing);
        return (int) Database::run("SELECT COUNT(*) FROM posts p WHERE $where", $params)->fetchColumn();
    }

    private function adminFilter(string $keyword, ?bool $published, string $timing = ''): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if ($keyword !== '') {
            $like     = $this->likePattern($keyword);
            $where[]  = '(p.title LIKE ? OR p.category LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }
        if ($published !== null) {
            $where[]  = 'p.is_published = ?';
            $params[] = (int) $published;
        }
        if ($timing === 'due' || $timing === 'future') {
            $where[]  = $timing === 'due' ? 'p.published_at <= ?' : 'p.published_at > ?';
            $params[] = date('Y-m-d H:i:s');
        }
        return [implode(' AND ', $where), $params];
    }

    public function find(int $id): ?Post
    {
        $row = Database::run(self::SELECT . ' WHERE p.id = ?', [$id])->fetch();
        return $row ? Post::fromRow($row) : null;
    }

    /** @return string[] Mọi chuyên mục đã dùng (gợi ý khi soạn bài). */
    public function allCategories(): array
    {
        return Database::run('SELECT DISTINCT category FROM posts ORDER BY category')->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM posts WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $exceptId ?? 0]
        )->fetchColumn();
    }

    /** @param array $data các cột trong COLUMNS */
    public function insert(array $data): int
    {
        Database::run(
            'INSERT INTO posts (' . implode(', ', self::COLUMNS) . ') VALUES (' . $this->placeholders(self::COLUMNS) . ')',
            $this->params($data)
        );
        return $this->lastInsertId();
    }

    /** Sửa bài: giữ nguyên người viết ban đầu (author_id không đổi). */
    public function update(int $id, array $data): void
    {
        $columns = array_values(array_diff(self::COLUMNS, ['author_id']));
        $params  = [];
        foreach ($columns as $column) {
            $value    = $data[$column] ?? null;
            $params[] = is_bool($value) ? (int) $value : $value;
        }
        Database::run(
            'UPDATE posts SET ' . implode(' = ?, ', $columns) . ' = ? WHERE id = ?',
            array_merge($params, [$id])
        );
    }

    public function setPublished(int $id, bool $published): void
    {
        Database::run('UPDATE posts SET is_published = ? WHERE id = ?', [(int) $published, $id]);
    }

    /** Xoá bài; bình luận của bài tự xoá theo (khoá ngoại ON DELETE CASCADE). */
    public function delete(int $id): void
    {
        Database::run('DELETE FROM posts WHERE id = ?', [$id]);
    }

    private function params(array $data): array
    {
        $params = [];
        foreach (self::COLUMNS as $column) {
            $value    = $data[$column] ?? null;
            $params[] = is_bool($value) ? (int) $value : $value;
        }
        return $params;
    }
}
