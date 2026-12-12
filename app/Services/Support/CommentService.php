<?php
namespace App\Services\Support;

use App\Core\ValidationException;
use App\Models\Post;
use App\Models\PostComment;
use App\Repositories\Support\PostCommentRepository;
use App\Repositories\Support\PostRepository;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * Bình luận dưới bài tin tức: khách gửi, sửa, xoá bình luận của mình (UC-4.5); nhân viên / chủ tiệm duyệt bình luận chờ
 * xem lại, trả lời, ẩn / hiện kèm lý do; chủ tiệm khoá / mở quyền bình luận (UC-4.11).
 *
 * Luật (D-62, mọi con số là tham số cấu hình): 2-1.000 ký tự, không chứa đường link, cách nhau ít nhất 30 giây, tối đa
 * 5 bình luận mỗi bài và 20 mỗi ngày (đã xoá vẫn tính), không nhận bình luận trùng trong 10 phút; từ cấm dùng chung danh
 * sách với đánh giá ("Sửa lại" / "Vẫn gửi"); sửa tối đa 3 lần trong 24 giờ kể từ khi gửi, tiệm đã trả lời thì chỉ xoá được.
 * Bình luận xử lý như đánh giá (D-39, D-56): không ai xoá cứng bình luận của khách; khách xoá là xoá mềm, giữ dấu vết.
 */
class CommentService
{
    public const REASON_MIN = 3;
    public const REASON_MAX = 255;
    public const REPLY_MIN  = 2;
    public const REPLY_MAX  = 1000;

    public const LOCKED_MESSAGE    = 'Bạn tạm thời không thể bình luận.';
    public const EDIT_LOCK_MESSAGE = 'Bình luận này không sửa được nữa. Bạn vẫn có thể xoá.';

    /** Bộ lọc ở trang quản trị: giá trị trên URL => trạng thái. */
    public const ADMIN_FILTERS = [
        'cho-xem-lai' => 'pending',
        'dang-hien'   => 'visible',
        'da-an'       => 'hidden',
        'khach-xoa'   => 'deleted',
        'tat-ca'      => '',
    ];

    private PostCommentRepository $comments;
    private PostRepository $posts;

    public function __construct(?PostCommentRepository $comments = null, ?PostRepository $posts = null)
    {
        $this->comments = $comments ?? new PostCommentRepository();
        $this->posts    = $posts ?? new PostRepository();
    }

    public static function minLength(): int
    {
        return max(1, Settings::int('comment_min_length'));
    }

    public static function maxLength(): int
    {
        return max(self::minLength(), min(1000, Settings::int('comment_max_length')));
    }

    // ------------------------------------------------------------------
    // Phía khách (UC-4.5)
    // ------------------------------------------------------------------

    /**
     * Bình luận của một bài cho người đang xem, kèm quyền sửa / xoá từng bình luận của chính họ.
     *
     * @return array{comments: PostComment[], visibleCount: int, rights: array<int, array{canEdit: bool, canDelete: bool, lockMessage: string}>,
     *               locked: bool}
     */
    public function thread(Post $post, ?int $viewerId): array
    {
        $comments = $this->comments->threadOfPost($post->id, $viewerId);
        $locked   = $viewerId !== null && $this->isLocked($viewerId);
        $rights   = [];
        $visible  = 0;
        $now      = time();
        foreach ($comments as $comment) {
            if ($comment->isVisible) {
                $visible++;
            }
            if ($viewerId !== null && $comment->userId === $viewerId) {
                $block    = $this->editBlock($comment, $now);
                $editable = !$locked && $block === null;
                $rights[$comment->id] = [
                    'canEdit'     => $editable,
                    'canDelete'   => true,
                    'lockMessage' => $editable ? '' : ($locked ? self::LOCKED_MESSAGE : (string) $block),
                    // Cho khách biết còn sửa được mấy lần, đến lúc nào (UX, không đổi luật)
                    'editsLeft'   => max(0, max(0, Settings::int('comment_edit_max')) - $comment->editCount),
                    'editUntil'   => (int) strtotime($comment->createdAt) + max(0, Settings::int('comment_edit_hours')) * 3600,
                ];
            }
        }
        return ['comments' => $comments, 'visibleCount' => $visible, 'rights' => $rights, 'locked' => $locked];
    }

    /** Số giây người xem còn phải đợi trước khi gửi bình luận tiếp (0 nếu gửi được ngay). Dùng để khoá nút và đếm ngược. */
    public function waitSeconds(?int $userId): int
    {
        $interval = max(0, Settings::int('comment_interval_seconds'));
        if ($userId === null || $interval === 0) {
            return 0;
        }
        $last = $this->comments->latestCommentAt($userId);
        return $last === null ? 0 : max(0, (int) strtotime($last) + $interval - time());
    }

    public function isLocked(int $userId): bool
    {
        $user = $this->comments->userLock($userId);
        return $user !== null && $user['locked_at'] !== null;
    }

    /**
     * Khách gửi bình luận mới.
     *
     * @param bool $allowBanned khách đã chọn "Vẫn gửi": bình luận vướng từ cấm vẫn lưu nhưng chưa hiện
     * @return array{saved: bool, banned: string[], content: string, message: string, post: Post}
     *         saved = false: vướng từ cấm mà khách chưa chọn "Vẫn gửi" (chưa lưu gì)
     * @throws ValidationException
     */
    public function add(string $slug, int $userId, $content, bool $allowBanned): array
    {
        $post = $this->publishedPost($slug);
        if ($this->isLocked($userId)) {
            throw new ValidationException(self::LOCKED_MESSAGE);
        }
        $text = $this->cleanContent($content);

        return $this->comments->transaction(function () use ($post, $userId, $text, $allowBanned): array {
            // Khoá dòng tài khoản: hai lần bấm gửi cùng lúc chạy lần lượt nên các giới hạn bên dưới không bị vượt
            \App\Core\Database::run('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
            // Chủ tiệm có thể vừa khoá quyền trong lúc yêu cầu gửi đang chờ khoá tài khoản.
            if ($this->isLocked($userId)) {
                throw new ValidationException(self::LOCKED_MESSAGE);
            }
            $now      = time();
            $interval = max(0, Settings::int('comment_interval_seconds'));
            $lastComment = $interval > 0 ? $this->comments->latestCommentAt($userId) : null;
            $remaining = $lastComment === null ? 0 : max(0, (int) strtotime($lastComment) + $interval - $now);
            if ($remaining > 0) {
                throw new ValidationException('Bạn vừa gửi bình luận. Vui lòng đợi thêm ' . $remaining . ' giây rồi gửi tiếp.');
            }
            $dupMinutes = max(0, Settings::int('comment_duplicate_minutes'));
            if ($dupMinutes > 0 && $this->comments->hasDuplicateSince($userId, $text, date('Y-m-d H:i:s', $now - $dupMinutes * 60))) {
                throw new ValidationException('Bạn vừa gửi bình luận có cùng nội dung. Vui lòng không gửi trùng trong ' . $dupMinutes . ' phút.');
            }
            $perPost = max(1, Settings::int('comment_max_per_post'));
            if ($this->comments->countOfUserInPost($userId, $post->id) >= $perPost) {
                throw new ValidationException('Bạn đã gửi đủ ' . $perPost . ' bình luận cho bài viết này.');
            }
            $perDay = max(1, Settings::int('comment_max_per_day'));
            if ($this->comments->countOfUserSince($userId, date('Y-m-d 00:00:00', $now)) >= $perDay) {
                throw new ValidationException('Bạn đã gửi đủ ' . $perDay . ' bình luận trong hôm nay. Mời bạn quay lại vào ngày mai.');
            }

            $banned = BannedWords::find($text);
            if ($banned && !$allowBanned) {
                return ['saved' => false, 'banned' => $banned, 'content' => $text, 'message' => '', 'post' => $post];
            }
            $at     = date('Y-m-d H:i:s', $now);
            $status = $banned ? PostComment::STATUS_PENDING : PostComment::STATUS_VISIBLE;
            $id     = $this->comments->insert($post->id, $userId, $text, $status, $banned, $at);
            $this->comments->addHistory($id, 'create', $text, $banned ? 'Vướng từ cấm: ' . implode(', ', $banned) : null, $userId, $at);
            return [
                'saved' => true, 'banned' => $banned, 'content' => $text, 'post' => $post,
                'message' => $banned ? 'Bình luận sẽ hiện sau khi tiệm xem lại.' : 'Đã gửi bình luận. Cảm ơn bạn!',
            ];
        });
    }

    /**
     * Khách sửa bình luận của chính mình; bản sửa được kiểm tra như lúc gửi (độ dài, đường link, từ cấm).
     *
     * @return array{saved: bool, banned: string[], content: string, message: string, slug: string}
     * @throws ValidationException
     */
    public function edit(int $commentId, int $userId, $content, bool $allowBanned): array
    {
        return $this->comments->transaction(function () use ($commentId, $userId, $content, $allowBanned): array {
            $comment = $this->ownComment($commentId, $userId, true);
            if ($this->isLocked($userId)) {
                throw new ValidationException(self::LOCKED_MESSAGE);
            }
            $block = $this->editBlock($comment, time());
            if ($block !== null) {
                throw new ValidationException($block);
            }
            $text = $this->cleanContent($content);
            $slug = (string) $comment->postSlug;
            if ($text === $comment->content) {
                return ['saved' => true, 'banned' => [], 'content' => $text, 'message' => 'Bình luận không có gì thay đổi.', 'slug' => $slug];
            }
            // Bản sửa cũng qua bước chống gửi trùng như lúc gửi (HĐ-4.5 A8), không tính chính bình luận đang sửa
            $dupMinutes = max(0, Settings::int('comment_duplicate_minutes'));
            if ($dupMinutes > 0 && $this->comments->hasDuplicateSince($userId, $text, date('Y-m-d H:i:s', time() - $dupMinutes * 60), $commentId)) {
                throw new ValidationException('Bạn vừa gửi bình luận có cùng nội dung. Vui lòng không gửi trùng trong ' . $dupMinutes . ' phút.');
            }
            $banned = BannedWords::find($text);
            if ($banned && !$allowBanned) {
                return ['saved' => false, 'banned' => $banned, 'content' => $text, 'message' => '', 'slug' => $slug];
            }
            $now        = date('Y-m-d H:i:s');
            // Bình luận tiệm đã ẩn: bản sửa chờ tiệm xem lại, không tự hiện lại (giữ quyết định "Giữ ẩn", D-39, D-56)
            $wasHidden  = $comment->status === PostComment::STATUS_HIDDEN;
            $status     = ($banned || $wasHidden) ? PostComment::STATUS_PENDING : PostComment::STATUS_VISIBLE;
            $this->comments->saveEdit($commentId, $text, $status, $banned, $now);
            $this->comments->addHistory($commentId, 'edit', $text, $banned ? 'Vướng từ cấm: ' . implode(', ', $banned) : null, $userId, $now);
            return [
                'saved' => true, 'banned' => $banned, 'content' => $text, 'slug' => $slug,
                'message' => ($banned || $wasHidden) ? 'Đã lưu bản sửa. Bình luận sẽ hiện sau khi tiệm xem lại.' : 'Đã cập nhật bình luận.',
            ];
        });
    }

    /**
     * Khách xoá bình luận của chính mình (kể cả khi bị khoá quyền bình luận): gỡ bình luận và câu trả lời của tiệm, giữ dấu vết.
     *
     * @return string slug bài viết để quay lại
     * @throws ValidationException
     */
    public function delete(int $commentId, int $userId): string
    {
        return $this->comments->transaction(function () use ($commentId, $userId): string {
            $comment = $this->ownComment($commentId, $userId, true);
            $now     = date('Y-m-d H:i:s');
            $this->comments->markDeleted($commentId, $userId, $now);
            $this->comments->deleteReplies($commentId, $userId, $now);
            $this->comments->addHistory($commentId, 'delete', $comment->content, 'Khách tự xoá bình luận', $userId, $now);
            return (string) $comment->postSlug;
        });
    }

    /** Bình luận của chính người này để mở form sửa; null nếu không có / không phải của họ / đã xoá. */
    public function ownForEdit(int $commentId, int $userId): ?PostComment
    {
        $comment = $commentId > 0 ? $this->comments->find($commentId) : null;
        if ($comment === null || $comment->userId !== $userId || $comment->isDeleted()) {
            return null;
        }
        return $comment;
    }

    // ------------------------------------------------------------------
    // Quản trị (UC-4.11)
    // ------------------------------------------------------------------

    /**
     * @param string $filter khoá của ADMIN_FILTERS; rỗng / sai thì mặc định "Chờ xem lại"
     * @return array{comments: PostComment[], total: int, page: int, totalPages: int, keyword: string, filter: string, pendingCount: int}
     */
    public function adminList(string $keyword, string $filter, int $page): array
    {
        $keyword = mb_check_encoding($keyword, 'UTF-8') ? mb_substr(trim($keyword), 0, 100) : '';
        $filter  = isset(self::ADMIN_FILTERS[$filter]) ? $filter : 'cho-xem-lai';
        $state   = self::ADMIN_FILTERS[$filter];
        $perPage = AdminPostService::PER_PAGE;

        $total      = $this->comments->count($state, $keyword);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);

        return [
            'comments'     => $total === 0 ? [] : $this->comments->search($state, $keyword, $perPage, ($page - 1) * $perPage),
            'total'        => $total,
            'page'         => $page,
            'totalPages'   => $totalPages,
            'keyword'      => $keyword,
            'filter'       => $filter,
            'pendingCount' => $this->comments->pendingCount(),
        ];
    }

    public function pendingCount(): int
    {
        return $this->comments->pendingCount();
    }

    /** @return array[] dấu vết sửa / xoá / duyệt của một bình luận */
    public function historyOf(int $commentId): array
    {
        return $this->comments->historyOf($commentId);
    }

    /** "Cho hiện" bình luận chờ xem lại (nội dung đúng mực) hoặc hiện lại bình luận đã ẩn. */
    public function approve(int $commentId, int $actorId): string
    {
        $comment = $this->comments->transaction(function () use ($commentId, $actorId): PostComment {
            $comment = $this->staffComment($commentId);
            if ($comment->status === PostComment::STATUS_VISIBLE) {
                throw new ValidationException('Bình luận này đang hiện rồi.');
            }
            $now = date('Y-m-d H:i:s');
            $this->comments->setModeration($commentId, PostComment::STATUS_VISIBLE, null, $actorId, $now);
            $this->comments->addHistory($commentId, 'show', null, 'Cho hiện bình luận', $actorId, $now);
            return $comment;
        });
        ActivityLog::record('comment.visibility', 'post_comment', $commentId, $comment->userName . ' / ' . $comment->postTitle . ' -> hiện');
        return $comment->status === PostComment::STATUS_PENDING ? 'Đã cho hiện bình luận.' : 'Đã hiện lại bình luận.';
    }

    /** "Giữ ẩn" bình luận chờ xem lại hoặc "Ẩn" bình luận đang hiện mà vi phạm - đều kèm lý do (khách thấy lý do). */
    public function hide(int $commentId, $reason, int $actorId): string
    {
        $reason = $this->reason($reason, 'lý do ẩn bình luận');
        $result = $this->comments->transaction(function () use ($commentId, $reason, $actorId): array {
            $comment = $this->staffComment($commentId);
            if ($comment->status === PostComment::STATUS_HIDDEN) {
                throw new ValidationException('Bình luận này đang ẩn rồi.');
            }
            $now        = date('Y-m-d H:i:s');
            $wasPending = $comment->status === PostComment::STATUS_PENDING;
            $this->comments->setModeration($commentId, PostComment::STATUS_HIDDEN, $reason, $actorId, $now);
            $this->comments->addHistory($commentId, $wasPending ? 'keep_hidden' : 'hide', null, $reason, $actorId, $now);
            return ['comment' => $comment, 'wasPending' => $wasPending];
        });
        $comment = $result['comment'];
        ActivityLog::record(
            'comment.visibility', 'post_comment', $commentId,
            $comment->userName . ' / ' . $comment->postTitle . ($result['wasPending'] ? ' -> giữ ẩn: ' : ' -> ẩn: ') . $reason
        );
        return $result['wasPending'] ? 'Đã giữ ẩn bình luận.' : 'Đã ẩn bình luận.';
    }

    /** Trả lời bình luận của khách (hoặc sửa câu trả lời đang có): 2-1.000 ký tự, hiện ngay dưới bình luận, ghi tên tiệm. */
    public function reply(int $commentId, $content, int $actorId): string
    {
        $text = is_string($content) && mb_check_encoding($content, 'UTF-8') ? $content : '';
        $text = trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', str_replace(["\r\n", "\r"], "\n", $text)));
        $text = (string) preg_replace("/\n{3,}/", "\n\n", $text);
        if (mb_strlen($text) < self::REPLY_MIN || mb_strlen($text) > self::REPLY_MAX) {
            throw new ValidationException('Câu trả lời phải từ ' . self::REPLY_MIN . ' đến ' . number_format(self::REPLY_MAX, 0, ',', '.') . ' ký tự.');
        }
        $result = $this->comments->transaction(function () use ($commentId, $text, $actorId): array {
            $comment = $this->staffComment($commentId);
            if ($comment->status !== PostComment::STATUS_VISIBLE) {
                throw new ValidationException('Chỉ trả lời được bình luận đang hiện.');
            }
            $now   = date('Y-m-d H:i:s');
            $reply = $this->comments->activeReply($commentId);
            if ($reply === null) {
                $this->comments->insertReply($commentId, $actorId, $text, $now);
                $this->comments->addHistory($commentId, 'reply', $text, 'Tiệm trả lời', $actorId, $now);
            } else {
                $this->comments->updateReply($reply['id'], $actorId, $text, $now);
                $this->comments->addHistory($commentId, 'reply_edit', $text, 'Tiệm sửa câu trả lời', $actorId, $now);
            }
            return ['comment' => $comment, 'edited' => $reply !== null];
        });
        $comment = $result['comment'];
        ActivityLog::record(
            $result['edited'] ? 'comment.reply_edit' : 'comment.reply', 'post_comment', $commentId,
            'Trả lời ' . $comment->userName . ' / ' . $comment->postTitle . ': ' . mb_substr($text, 0, 100)
        );
        return $result['edited'] ? 'Đã sửa câu trả lời.' : 'Đã trả lời bình luận.';
    }

    public function deleteReply(int $commentId, int $actorId): string
    {
        $comment = $this->comments->transaction(function () use ($commentId, $actorId): PostComment {
            $comment = $this->staffComment($commentId);
            $now     = date('Y-m-d H:i:s');
            if ($this->comments->deleteReplies($commentId, $actorId, $now) === 0) {
                throw new ValidationException('Bình luận này chưa có câu trả lời.');
            }
            $this->comments->addHistory($commentId, 'reply_delete', null, 'Tiệm xoá câu trả lời', $actorId, $now);
            return $comment;
        });
        ActivityLog::record('comment.reply_delete', 'post_comment', $commentId, 'Xoá câu trả lời cho ' . $comment->userName . ' / ' . $comment->postTitle);
        return 'Đã xoá câu trả lời.';
    }

    /** Chủ tiệm khoá quyền bình luận của một tài khoản spam, kèm lý do; khách vẫn xoá được bình luận của mình và vẫn mua hàng. */
    public function lockUser(int $userId, $reason, int $actorId, string $actorRole): string
    {
        $this->assertOwner($actorRole);
        $reason = $this->reason($reason, 'lý do khoá bình luận');
        $user   = $this->comments->userLock($userId);
        if ($user === null || $user['role'] !== 'customer') {
            throw new ValidationException('Không tìm thấy tài khoản khách.');
        }
        if ($user['locked_at'] !== null) {
            throw new ValidationException('Tài khoản này đang bị khoá bình luận rồi.');
        }
        $this->comments->setUserLock($userId, date('Y-m-d H:i:s'), $reason, $actorId);
        ActivityLog::record('comment.lock', 'user', $userId, 'Khoá bình luận của ' . $user['full_name'] . ': ' . $reason);
        return 'Đã khoá quyền bình luận của ' . $user['full_name'] . '.';
    }

    public function unlockUser(int $userId, int $actorId, string $actorRole): string
    {
        $this->assertOwner($actorRole);
        $user = $this->comments->userLock($userId);
        if ($user === null) {
            throw new ValidationException('Không tìm thấy tài khoản khách.');
        }
        if ($user['locked_at'] === null) {
            throw new ValidationException('Tài khoản này không bị khoá bình luận.');
        }
        $this->comments->setUserLock($userId, null, null, null);
        ActivityLog::record('comment.unlock', 'user', $userId, 'Mở khoá bình luận của ' . $user['full_name']);
        return 'Đã mở khoá quyền bình luận của ' . $user['full_name'] . '.';
    }

    // ------------------------------------------------------------------

    private function publishedPost(string $slug): Post
    {
        $post = $slug === '' || strlen($slug) > 220 ? null : $this->posts->findPublishedBySlug($slug, date('Y-m-d H:i:s'));
        if ($post === null) {
            throw new ValidationException('Bài viết không tồn tại hoặc đã bị gỡ.');
        }
        return $post;
    }

    /** Chuẩn hoá và kiểm tra nội dung: độ dài, không chứa đường link. */
    private function cleanContent($content): string
    {
        $text = is_string($content) && mb_check_encoding($content, 'UTF-8') ? $content : '';
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', $text));
        // Gộp các dòng trống liên tiếp để một bình luận không chiếm cả màn hình
        $text = (string) preg_replace("/\n{3,}/", "\n\n", $text);
        $min  = self::minLength();
        $max  = self::maxLength();
        if (mb_strlen($text) < $min || mb_strlen($text) > $max) {
            throw new ValidationException('Bình luận phải từ ' . $min . ' đến ' . number_format($max, 0, ',', '.') . ' ký tự.');
        }
        if (self::hasLink($text)) {
            throw new ValidationException('Bình luận không được chứa đường link.');
        }
        return $text;
    }

    /** Có đường link không: http(s)://, www., hoặc tên miền có đuôi phổ biến (abc.com, abc.vn/...). */
    public static function hasLink(string $text): bool
    {
        return (bool) preg_match(
            '~(?:https?://|ftp://|www\.)\S|(?<![\p{L}\p{N}@])[a-z0-9][a-z0-9-]{0,62}\.(?:com|vn|net|org|info|biz|io|me|co|xyz|top|shop|site|online|app|cc|tv|ly|gl|link|click|page|store|club|vip|pro|asia)(?![\p{L}\p{N}])~iu',
            $text
        );
    }

    /** Lý do bình luận không còn sửa được; null nếu còn sửa được. */
    private function editBlock(PostComment $comment, int $now): ?string
    {
        $maxEdits = max(0, Settings::int('comment_edit_max'));
        $hours    = max(0, Settings::int('comment_edit_hours'));
        // Giữ câu chuẩn, nối thêm lý do cụ thể (HĐ-4.5 A12)
        if ($comment->reply !== null) {
            return self::EDIT_LOCK_MESSAGE . ' Lý do: tiệm đã trả lời bình luận này.';
        }
        if ($comment->editCount >= $maxEdits) {
            return self::EDIT_LOCK_MESSAGE . ' Lý do: bạn đã sửa đủ ' . $maxEdits . ' lần.';
        }
        if ($now > strtotime($comment->createdAt) + $hours * 3600) {
            return self::EDIT_LOCK_MESSAGE . ' Lý do: đã quá ' . $hours . ' giờ kể từ lúc gửi.';
        }
        return null;
    }

    private function ownComment(int $commentId, int $userId, bool $lock): PostComment
    {
        $comment = $commentId > 0 ? $this->comments->find($commentId, $lock) : null;
        if ($comment === null || $comment->isDeleted()) {
            throw new ValidationException('Bình luận không tồn tại hoặc đã bị xoá.');
        }
        if ($comment->userId !== $userId) {
            throw new ValidationException('Bạn chỉ sửa, xoá được bình luận của chính mình.');
        }
        return $comment;
    }

    private function staffComment(int $commentId): PostComment
    {
        $comment = $commentId > 0 ? $this->comments->find($commentId, true) : null;
        if ($comment === null) {
            throw new ValidationException('Bình luận không tồn tại.');
        }
        if ($comment->isDeleted()) {
            throw new ValidationException('Khách đã tự xoá bình luận này.');
        }
        return $comment;
    }

    private function reason($value, string $label): string
    {
        $reason = is_string($value) ? trim((string) preg_replace('/\s+/u', ' ', $value)) : '';
        if (mb_strlen($reason) < self::REASON_MIN) {
            throw new ValidationException('Vui lòng nhập ' . $label . ' (ít nhất ' . self::REASON_MIN . ' ký tự).');
        }
        if (mb_strlen($reason) > self::REASON_MAX) {
            throw new ValidationException('Lý do tối đa ' . self::REASON_MAX . ' ký tự.');
        }
        return $reason;
    }

    private function assertOwner(string $role): void
    {
        if ($role !== 'owner') {
            throw new ValidationException('Chỉ chủ tiệm mới khoá, mở quyền bình luận.');
        }
    }
}
