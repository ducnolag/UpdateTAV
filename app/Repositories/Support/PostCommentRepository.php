<?php
namespace App\Repositories\Support;

use App\Core\Database;
use App\Models\PostComment;
use App\Repositories\System\AdminRepository;

/**
 * SQL của bình luận dưới bài viết (post_comments), câu trả lời của tiệm (post_comment_replies), dấu vết sửa / xoá
 * (post_comment_history) và việc khoá quyền bình luận của tài khoản (users.comment_locked_*).
 *
 * Bình luận không bao giờ bị xoá cứng: khách xoá là xoá mềm (deleted_at), nhân viên chỉ ẩn kèm lý do (D-56).
 * Cột is_visible luôn đi cùng status: is_visible = 1 khi và chỉ khi status = 'visible' và chưa bị xoá.
 */
class PostCommentRepository extends AdminRepository
{
    private const SELECT = "SELECT c.*, u.full_name AS user_name, u.email AS user_email, u.comment_locked_at AS user_locked_at,
                    u.comment_locked_reason AS user_locked_reason, p.title AS post_title, p.slug AS post_slug,
                    m.full_name AS moderator_name,
                    r.id AS reply_id, r.content AS reply_content, r.created_at AS reply_created_at, r.updated_at AS reply_updated_at,
                    s.full_name AS reply_staff_name
               FROM post_comments c
               JOIN users u ON u.id = c.user_id
               JOIN posts p ON p.id = c.post_id
               LEFT JOIN users m ON m.id = c.moderated_by
               LEFT JOIN post_comment_replies r ON r.comment_id = c.id AND r.deleted_at IS NULL
               LEFT JOIN users s ON s.id = r.staff_id";

    /**
     * Bình luận của một bài cho trang tin: các bình luận đang hiện, cộng với bình luận CHƯA HIỆN của chính người đang xem
     * (chờ xem lại, bị ẩn) để họ thấy trạng thái và lý do. Cũ trước, mới sau.
     *
     * @return PostComment[]
     */
    public function threadOfPost(int $postId, ?int $viewerId): array
    {
        $rows = Database::run(
            self::SELECT . '
              WHERE c.post_id = ? AND c.deleted_at IS NULL AND (c.is_visible = 1 OR c.user_id = ?)
              ORDER BY c.created_at, c.id',
            [$postId, $viewerId ?? 0]
        )->fetchAll();
        return array_map([PostComment::class, 'fromRow'], $rows);
    }

    public function find(int $id, bool $lock = false): ?PostComment
    {
        if ($lock) {
            Database::run('SELECT id FROM post_comments WHERE id = ? FOR UPDATE', [$id]);
        }
        $row = Database::run(self::SELECT . ' WHERE c.id = ?', [$id])->fetch();
        return $row ? PostComment::fromRow($row) : null;
    }

    public function insert(int $postId, int $userId, string $content, string $status, array $banned, string $now): int
    {
        Database::run(
            'INSERT INTO post_comments (post_id, user_id, content, is_visible, status, banned_words, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$postId, $userId, $content, $status === PostComment::STATUS_VISIBLE ? 1 : 0, $status, $this->bannedText($banned), $now]
        );
        return $this->lastInsertId();
    }

    /** Khách sửa: nội dung mới đi qua tự duyệt lại nên lý do ẩn và người duyệt của bản cũ được xoá. */
    public function saveEdit(int $id, string $content, string $status, array $banned, string $now): void
    {
        Database::run(
            'UPDATE post_comments
                SET content = ?, is_visible = ?, status = ?, banned_words = ?, hidden_reason = NULL, moderated_by = NULL, moderated_at = NULL,
                    edit_count = edit_count + 1, edited_at = ?
              WHERE id = ?',
            [$content, $status === PostComment::STATUS_VISIBLE ? 1 : 0, $status, $this->bannedText($banned), $now, $id]
        );
    }

    public function markDeleted(int $id, int $actorId, string $now): void
    {
        Database::run('UPDATE post_comments SET deleted_at = ?, deleted_by = ?, is_visible = 0 WHERE id = ?', [$now, $actorId, $id]);
    }

    public function setModeration(int $id, string $status, ?string $reason, int $actorId, string $now): void
    {
        Database::run(
            'UPDATE post_comments SET status = ?, is_visible = ?, hidden_reason = ?, moderated_by = ?, moderated_at = ? WHERE id = ?',
            [$status, $status === PostComment::STATUS_VISIBLE ? 1 : 0, $reason, $actorId, $now, $id]
        );
    }

    public function addHistory(int $commentId, string $action, ?string $content, ?string $note, ?int $actorId, string $now): void
    {
        Database::run(
            'INSERT INTO post_comment_history (comment_id, action, content, note, actor_id, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$commentId, $action, $content, $note === null ? null : mb_substr($note, 0, 255), $actorId, $now]
        );
    }

    /** @return array[] dấu vết của một bình luận, cũ trước: action, content, note, created_at, actor_name */
    public function historyOf(int $commentId): array
    {
        return Database::run(
            'SELECT h.action, h.content, h.note, h.created_at, u.full_name AS actor_name
               FROM post_comment_history h LEFT JOIN users u ON u.id = h.actor_id
              WHERE h.comment_id = ? ORDER BY h.id',
            [$commentId]
        )->fetchAll();
    }

    // ------------------------------------------------------------------
    // Chống spam (bình luận đã xoá vẫn tính - D-62)
    // ------------------------------------------------------------------

    /** Có bình luận nào của người này kể từ mốc $since không (chống gửi dồn dập). */
    public function hasCommentSince(int $userId, string $since): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM post_comments WHERE user_id = ? AND created_at > ? LIMIT 1',
            [$userId, $since]
        )->fetchColumn();
    }

    /** Thời điểm bình luận gần nhất, kể cả bình luận đã xoá, để báo thời gian chờ còn lại. */
    public function latestCommentAt(int $userId): ?string
    {
        $value = Database::run(
            'SELECT MAX(created_at) FROM post_comments WHERE user_id = ?',
            [$userId]
        )->fetchColumn();
        return is_string($value) ? $value : null;
    }

    /** Người này đã gửi bình luận có đúng nội dung này kể từ mốc $since chưa. */
    /** @param int $exceptId bỏ qua bình luận này (khi kiểm bản sửa của chính nó); 0 = không bỏ qua */
    public function hasDuplicateSince(int $userId, string $content, string $since, int $exceptId = 0): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM post_comments WHERE user_id = ? AND created_at > ? AND content = ? AND id <> ? LIMIT 1',
            [$userId, $since, $content, $exceptId]
        )->fetchColumn();
    }

    public function countOfUserInPost(int $userId, int $postId): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM post_comments WHERE user_id = ? AND post_id = ?', [$userId, $postId])->fetchColumn();
    }

    public function countOfUserSince(int $userId, string $since): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM post_comments WHERE user_id = ? AND created_at >= ?', [$userId, $since])->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Câu trả lời của tiệm
    // ------------------------------------------------------------------

    /** @return array{id: int, comment_id: int, content: string}|null câu trả lời đang có của một bình luận */
    public function activeReply(int $commentId): ?array
    {
        $row = Database::run(
            'SELECT id, comment_id, content FROM post_comment_replies WHERE comment_id = ? AND deleted_at IS NULL ORDER BY id DESC LIMIT 1',
            [$commentId]
        )->fetch();
        return $row ? ['id' => (int) $row['id'], 'comment_id' => (int) $row['comment_id'], 'content' => $row['content']] : null;
    }

    public function insertReply(int $commentId, int $staffId, string $content, string $now): int
    {
        Database::run(
            'INSERT INTO post_comment_replies (comment_id, staff_id, content, created_at) VALUES (?, ?, ?, ?)',
            [$commentId, $staffId, $content, $now]
        );
        return $this->lastInsertId();
    }

    public function updateReply(int $replyId, int $staffId, string $content, string $now): void
    {
        Database::run('UPDATE post_comment_replies SET content = ?, staff_id = ?, updated_at = ? WHERE id = ?', [$content, $staffId, $now, $replyId]);
    }

    /** Xoá mềm các câu trả lời đang có của một bình luận (nhân viên xoá câu trả lời, hoặc khách xoá bình luận). */
    public function deleteReplies(int $commentId, ?int $actorId, string $now): int
    {
        return Database::run(
            'UPDATE post_comment_replies SET deleted_at = ?, deleted_by = ? WHERE comment_id = ? AND deleted_at IS NULL',
            [$now, $actorId, $commentId]
        )->rowCount();
    }

    // ------------------------------------------------------------------
    // Khoá quyền bình luận
    // ------------------------------------------------------------------

    /** @return array{id: int, full_name: string, role: string, locked_at: ?string, locked_reason: ?string}|null */
    public function userLock(int $userId): ?array
    {
        $row = Database::run(
            'SELECT id, full_name, role, comment_locked_at, comment_locked_reason FROM users WHERE id = ?',
            [$userId]
        )->fetch();
        if (!$row) {
            return null;
        }
        return [
            'id' => (int) $row['id'], 'full_name' => $row['full_name'], 'role' => $row['role'],
            'locked_at' => $row['comment_locked_at'], 'locked_reason' => $row['comment_locked_reason'],
        ];
    }

    public function setUserLock(int $userId, ?string $lockedAt, ?string $reason, ?int $actorId): void
    {
        Database::run(
            'UPDATE users SET comment_locked_at = ?, comment_locked_reason = ?, comment_locked_by = ? WHERE id = ?',
            [$lockedAt, $reason, $actorId, $userId]
        );
    }

    // ------------------------------------------------------------------
    // Kiểm duyệt (trang quản trị)
    // ------------------------------------------------------------------

    /**
     * @param string $state 'pending' | 'visible' | 'hidden' | 'deleted' | '' (tất cả)
     * @return PostComment[] mới nhất trước
     */
    public function search(string $state, string $keyword, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($state, $keyword);
        $rows = Database::run(
            self::SELECT . " WHERE $where ORDER BY c.created_at DESC, c.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();
        return array_map([PostComment::class, 'fromRow'], $rows);
    }

    public function count(string $state, string $keyword): int
    {
        [$where, $params] = $this->filter($state, $keyword);
        return (int) Database::run(
            "SELECT COUNT(*) FROM post_comments c JOIN users u ON u.id = c.user_id JOIN posts p ON p.id = c.post_id WHERE $where",
            $params
        )->fetchColumn();
    }

    public function pendingCount(): int
    {
        return (int) Database::run("SELECT COUNT(*) FROM post_comments WHERE status = 'pending' AND deleted_at IS NULL")->fetchColumn();
    }

    private function filter(string $state, string $keyword): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if ($state === 'deleted') {
            $where[] = 'c.deleted_at IS NOT NULL';
        } elseif ($state !== '') {
            $where[]  = 'c.deleted_at IS NULL AND c.status = ?';
            $params[] = $state;
        }
        if ($keyword !== '') {
            $like     = $this->likePattern($keyword);
            $where[]  = '(c.content LIKE ? OR u.full_name LIKE ? OR p.title LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        return [implode(' AND ', $where), $params];
    }

    private function bannedText(array $banned): ?string
    {
        return $banned ? mb_substr(implode(', ', $banned), 0, 255) : null;
    }
}
