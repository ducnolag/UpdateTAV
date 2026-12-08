<?php
namespace App\Repositories\Support;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\PostComment;

/** SQL của bảng post_comments (bình luận dưới bài viết). */
class PostCommentRepository extends AdminRepository
{
    /** @return PostComment[] Bình luận đang hiện của một bài, cũ trước mới sau. */
    public function visibleOfPost(int $postId): array
    {
        $rows = Database::run(
            'SELECT c.*, u.full_name AS user_name
               FROM post_comments c JOIN users u ON u.id = c.user_id
              WHERE c.post_id = ? AND c.is_visible = 1
              ORDER BY c.created_at, c.id',
            [$postId]
        )->fetchAll();
        return array_map([PostComment::class, 'fromRow'], $rows);
    }

    public function insert(int $postId, int $userId, string $content): int
    {
        Database::run('INSERT INTO post_comments (post_id, user_id, content) VALUES (?, ?, ?)', [$postId, $userId, $content]);
        return $this->lastInsertId();
    }

    /** Có bình luận nào của người này trong $seconds giây gần nhất không (chống gửi dồn dập). */
    public function hasRecentByUser(int $userId, int $seconds): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM post_comments WHERE user_id = ? AND created_at > NOW() - INTERVAL ? SECOND LIMIT 1',
            [$userId, $seconds]
        )->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Kiểm duyệt (trang quản trị)
    // ------------------------------------------------------------------

    /** @return PostComment[] mới nhất trước */
    public function search(?bool $visible, string $keyword, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($visible, $keyword);
        $rows = Database::run(
            "SELECT c.*, u.full_name AS user_name, u.email AS user_email, p.title AS post_title, p.slug AS post_slug
               FROM post_comments c
               JOIN users u ON u.id = c.user_id
               JOIN posts p ON p.id = c.post_id
              WHERE $where
              ORDER BY c.created_at DESC, c.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();
        return array_map([PostComment::class, 'fromRow'], $rows);
    }

    public function count(?bool $visible, string $keyword): int
    {
        [$where, $params] = $this->filter($visible, $keyword);
        return (int) Database::run(
            "SELECT COUNT(*) FROM post_comments c JOIN users u ON u.id = c.user_id JOIN posts p ON p.id = c.post_id WHERE $where",
            $params
        )->fetchColumn();
    }

    private function filter(?bool $visible, string $keyword): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if ($visible !== null) {
            $where[]  = 'c.is_visible = ?';
            $params[] = (int) $visible;
        }
        if ($keyword !== '') {
            $like     = $this->likePattern($keyword);
            $where[]  = '(c.content LIKE ? OR u.full_name LIKE ? OR p.title LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        return [implode(' AND ', $where), $params];
    }

    public function find(int $id): ?PostComment
    {
        $row = Database::run(
            'SELECT c.*, u.full_name AS user_name, p.title AS post_title, p.slug AS post_slug
               FROM post_comments c JOIN users u ON u.id = c.user_id JOIN posts p ON p.id = c.post_id
              WHERE c.id = ?',
            [$id]
        )->fetch();
        return $row ? PostComment::fromRow($row) : null;
    }

    public function setVisible(int $id, bool $visible): void
    {
        Database::run('UPDATE post_comments SET is_visible = ? WHERE id = ?', [(int) $visible, $id]);
    }

    public function delete(int $id): void
    {
        Database::run('DELETE FROM post_comments WHERE id = ?', [$id]);
    }
}
