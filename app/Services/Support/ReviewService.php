<?php
namespace App\Services\Support;

use App\Core\ValidationException;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\Product;
use App\Repositories\Support\CouponGiftRepository;
use App\Repositories\Support\LoyaltyRepository;
use App\Repositories\Support\ReviewRepository;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * Đánh giá đơn đã mua (UC-4.1), khách tự sửa / xoá (UC-4.2) và nhân viên xử lý đánh giá (UC-4.9).
 *
 * - Mỗi đơn ĐẶT TRÊN WEBSITE đã hoàn tất nhận một đánh giá cho cả đơn; đánh giá đang hiện được chiếu xuống từng món còn bán
 *   của đơn (bảng reviews) để trang món và điểm trung bình của món dùng.
 * - Hệ thống tự duyệt, không chờ người duyệt (D-23, D-32): không vướng từ cấm thì hiện ngay; từ 3 sao kèm thưởng; 1-2 sao
 *   không thưởng và vào danh sách cần liên hệ; vướng từ cấm (khách chọn "Vẫn gửi") thì chờ nhân viên xem lại.
 * - Thưởng đánh giá (D-09): chỉ lần gửi ĐẦU TIÊN của đơn, từ 3 sao, được duyệt (tự động hoặc nhân viên cho hiện); mỗi đơn một lần.
 *   Bản sửa / gửi lại (đánh giá lại) không nhận thưởng đánh giá; chỉ nhận QUÀ ĐÁNH GIÁ LẠI khi nhân viên đã ghi
 *   "Khách đồng ý đánh giá lại" và bản mới từ 3 sao, không vướng từ cấm (D-29).
 * - Hạn (D-74): lần đầu trong review_window_days kể từ khi đơn hoàn tất; sửa / xoá / gửi lại (1-2 sao) trong review_edit_days
 *   kể từ LẦN GỬI ĐẦU, sửa hay xoá không đặt lại mốc.
 * - Nhân viên không xoá đánh giá, chỉ cho hiện / giữ ẩn / ẩn kèm lý do (D-39); khách xoá là xoá mềm, dấu vết giữ lại.
 */
class ReviewService
{
    /** Các kết quả liên hệ nhân viên được ghi (UC-4.9 bước 8). */
    public const CONTACT_RESULTS = [
        'agreed'       => 'Khách đồng ý đánh giá lại',
        'declined'     => 'Khách không đồng ý',
        'self_deleted' => 'Khách tự xoá',
        'unreachable'  => 'Không liên lạc được',
    ];

    public const REASON_MIN = 3;
    public const REASON_MAX = 255;
    public const NOTE_MAX   = 500;

    private ReviewRepository $repo;

    public function __construct(?ReviewRepository $repo = null)
    {
        $this->repo = $repo ?? new ReviewRepository();
    }

    public static function maxComment(): int
    {
        return max(1, min(1000, Settings::int('review_comment_max_length')));
    }

    public static function windowDays(): int
    {
        return max(1, Settings::int('review_window_days'));
    }

    public static function editDays(): int
    {
        return max(1, Settings::int('review_edit_days'));
    }

    // ------------------------------------------------------------------
    // Trang món
    // ------------------------------------------------------------------

    /**
     * Trang món không còn form đánh giá riêng từng món: khách đánh giá cả đơn ở trang chi tiết đơn (UC-4.1 bước 1).
     * Hàm này cho trang món biết nên nói gì với khách và chỉ sang đơn nào.
     *
     * @return array{state: string, message: string, orders: array[]}
     *         state: guest | not_bought | not_completed | reviewed | eligible
     *         orders: các đơn còn đánh giá được (id, code), mới nhất trước - chỉ khi eligible
     */
    public function eligibility(Product $product, ?int $userId): array
    {
        if ($userId === null) {
            return ['state' => 'guest', 'message' => 'Đăng nhập để đánh giá đơn bạn đã mua.', 'orders' => []];
        }
        $now       = time();
        $open      = [];
        $completed = false;
        $active    = false;
        foreach ($this->repo->webOrdersWithProduct($userId, $product->id) as $row) {
            if ($row['status'] === 'completed') {
                $completed = true;
                $deadline  = $row['review_id'] === null
                    ? strtotime((string) $row['completed_at']) + self::windowDays() * 86400
                    : ($row['review_deleted_at'] !== null ? strtotime((string) $row['first_submitted_at']) + self::editDays() * 86400 : 0);
                if ($row['completed_at'] !== null && $now <= $deadline) {
                    $open[] = ['id' => (int) $row['id'], 'code' => $row['code']];
                }
            } elseif (!in_array($row['status'], ['cancelled', 'failed'], true)) {
                $active = true;
            }
        }
        if ($open) {
            return ['state' => 'eligible', 'message' => 'Bạn có đơn chứa món này đang chờ đánh giá.', 'orders' => $open];
        }
        if ($completed) {
            return ['state' => 'reviewed', 'message' => 'Bạn đã đánh giá đơn có món này hoặc đơn đã hết hạn đánh giá. Cảm ơn bạn!', 'orders' => []];
        }
        if ($active) {
            return ['state' => 'not_completed', 'message' => 'Đánh giá sau khi nhận món.', 'orders' => []];
        }
        return ['state' => 'not_bought', 'message' => 'Chỉ khách đã đặt món này trên website và nhận món mới đánh giá được.', 'orders' => []];
    }

    // ------------------------------------------------------------------
    // Trang chi tiết đơn của khách
    // ------------------------------------------------------------------

    /**
     * Dữ liệu khối "Đánh giá đơn hàng" ở trang chi tiết đơn; null khi đơn không thuộc diện đánh giá
     * (đơn bán tại quầy, đơn sàn, đơn đã huỷ / giao thất bại).
     *
     * @return array|null state: not_completed | form | expired | reviewed; message; mode (new | resubmit); review (OrderReview|null);
     *                    items (array[] id, name, slug); policy (array); canEdit; lockMessage; deadline; maxComment; pendingGifts
     */
    public function panel(Order $order, int $userId): ?array
    {
        $this->sweepExpired();
        $info = $this->repo->orderInfo($order->id);
        if ($info === null || $info['user_id'] !== $userId || $info['channel_code'] !== 'web') {
            return null;
        }
        if (in_array($info['status'], ['cancelled', 'failed'], true)) {
            return null;
        }
        $base = [
            'state' => 'not_completed', 'message' => 'Đánh giá sau khi nhận món: tiệm mời bạn đánh giá khi đơn hoàn tất.', 'mode' => 'new',
            'review' => null, 'items' => [], 'policy' => null, 'canEdit' => false, 'lockMessage' => '', 'deadline' => null,
            'maxComment' => self::maxComment(), 'pendingGifts' => [], 'history' => [],
        ];
        if ($info['status'] !== 'completed') {
            return $base;
        }
        $now    = date('Y-m-d H:i:s');
        $review = $this->repo->findByOrder($order->id);
        $base['items'] = $this->repo->reviewProductsOfOrder($order->id);

        if ($review === null || $review->isDeleted()) {
            $deadline = $review === null
                ? date('Y-m-d H:i:s', strtotime((string) $info['completed_at']) + self::windowDays() * 86400)
                : $review->editDeadline(self::editDays());
            if ($now > $deadline) {
                return ['state' => 'expired', 'message' => 'Đã hết hạn đánh giá đơn này.'] + $base;
            }
            return [
                'state'    => 'form',
                'message'  => '',
                'mode'     => $review === null ? 'new' : 'resubmit',
                'review'   => $review,
                'policy'   => $this->policy($info, $review === null),
                'deadline' => $deadline,
            ] + $base;
        }

        $deadline = $review->editDeadline(self::editDays());
        $canEdit  = $review->isLowStar() && $now <= $deadline;
        return [
            'state'        => 'reviewed',
            'message'      => 'Bạn đã đánh giá đơn ' . $info['code'] . ' rồi.',
            'mode'         => 'edit',
            'review'       => $review,
            'policy'       => $this->policy($info, false),
            'canEdit'      => $canEdit,
            'lockMessage'  => $canEdit ? '' : ($review->isLowStar()
                ? 'Đã hết hạn sửa đánh giá (' . self::editDays() . ' ngày).'
                : 'Đánh giá từ 3 sao không sửa, xoá được.'),
            'deadline'     => $deadline,
            'pendingGifts' => $canEdit ? (new CouponGiftRepository())->pendingLabelsOfReview($review->id) : [],
        ] + $base;
    }

    /**
     * Kiểm tra trước khi gửi / lưu (UC-4.1 bước 4, UC-4.2 bước 3): đơn còn được đánh giá, dữ liệu hợp lệ, từ cấm.
     * Không ghi gì vào CSDL.
     *
     * @param string $mode 'new' (gửi lần đầu hoặc gửi lại sau khi xoá) | 'edit' (sửa đánh giá đang có)
     * @return array{rating: int, comment: string, banned: string[]} banned: các từ bị vướng (rỗng nếu không có)
     * @throws ValidationException
     */
    public function check(int $orderId, int $userId, string $mode, $rating, $comment): array
    {
        [$rating, $comment] = $this->clean($rating, $comment);
        $info   = $this->repo->orderInfo($orderId);
        $review = $info === null ? null : $this->repo->findByOrder($orderId);
        $this->assertWritable($info, $review, $userId, $mode, date('Y-m-d H:i:s'));
        return ['rating' => $rating, 'comment' => (string) $comment, 'banned' => BannedWords::find($comment)];
    }

    /**
     * Ghi đánh giá: lần đầu, gửi lại sau khi xoá ($mode = 'new') hoặc sửa bản đang có ($mode = 'edit'), rồi tự duyệt.
     *
     * @param bool $allowBanned khách đã chọn "Vẫn gửi" / "Vẫn lưu": nhận xét vướng từ cấm vẫn lưu nhưng chưa hiện
     * @return array{saved: bool, banned: string[], message: string, level: string}
     *         saved = false khi nhận xét vướng từ cấm mà khách chưa chọn "Vẫn gửi" (chưa ghi gì); level: success | info
     * @throws ValidationException
     */
    public function save(int $orderId, int $userId, string $mode, $rating, $comment, bool $allowBanned): array
    {
        [$rating, $comment] = $this->clean($rating, $comment);
        $banned = BannedWords::find($comment);
        if ($banned && !$allowBanned) {
            // Vẫn kiểm tra điều kiện để báo đúng lỗi (đơn hết hạn...) trước khi hỏi "Sửa lại" / "Vẫn gửi"
            $info = $this->repo->orderInfo($orderId);
            $this->assertWritable($info, $info === null ? null : $this->repo->findByOrder($orderId), $userId, $mode, date('Y-m-d H:i:s'));
            return ['saved' => false, 'banned' => $banned, 'message' => '', 'level' => 'info'];
        }

        try {
            return $this->repo->transaction(function () use ($orderId, $userId, $mode, $rating, $comment, $banned): array {
                $now = date('Y-m-d H:i:s');
                // Khoá đơn trước rồi mới ghi đánh giá và cập nhật món (cùng thứ tự khoá với lúc đổi trạng thái đơn)
                $info   = $this->repo->orderInfo($orderId, true);
                $review = $info === null ? null : $this->repo->findByOrder($orderId, true);
                $this->assertWritable($info, $review, $userId, $mode, $now);

                $status = $banned ? OrderReview::STATUS_PENDING : OrderReview::STATUS_VISIBLE;
                $result = ['saved' => true, 'banned' => $banned, 'message' => '', 'level' => 'success'];
                $review === null
                    ? $this->saveFirst($info, $userId, $rating, $comment, $status, $banned, $now, $result)
                    : $this->saveNewVersion($info, $review, $userId, $rating, $comment, $status, $banned, $now, $result);
                return $result;
            });
        } catch (\PDOException $e) {
            if (in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205], true)) {
                throw new ValidationException('Hệ thống đang bận, vui lòng gửi lại đánh giá.');
            }
            throw $e;
        }
    }

    /**
     * Khách xoá đánh giá 1-2 sao của mình (UC-4.2): gỡ khỏi mọi món, tính lại điểm món, ghi ai xoá và lúc nào.
     * Việc tiệm đang liên hệ tự đóng, quà đang giữ chờ bị huỷ; khách đánh giá lại được trong hạn cũ.
     *
     * @return string hạn còn đánh giá lại được ('Y-m-d H:i:s')
     * @throws ValidationException
     */
    public function delete(int $orderId, int $userId): string
    {
        return $this->repo->transaction(function () use ($orderId, $userId): string {
            $now    = date('Y-m-d H:i:s');
            $info   = $this->repo->orderInfo($orderId, true);
            $review = $info === null ? null : $this->repo->findByOrder($orderId, true);
            $this->assertWritable($info, $review, $userId, 'edit', $now);

            $this->unproject($review);
            $this->repo->markDeleted($review->id, $userId, $now);
            $this->repo->addHistory($review->id, 'delete', $review->rating, $review->comment !== '' ? $review->comment : null, 'Khách tự xoá đánh giá', $userId, $now);
            if (in_array($review->handleStatus, [OrderReview::HANDLE_OPEN, OrderReview::HANDLE_AGREED], true)) {
                $this->closeHandle($review, 'self_deleted', 'Khách tự xoá đánh giá', null, $now);
            }
            (new CouponGiftService())->cancelForReview($review->id, 'Khách tự xoá đánh giá');
            return $review->editDeadline(self::editDays());
        });
    }

    // ------------------------------------------------------------------
    // Quản trị (UC-4.9)
    // ------------------------------------------------------------------

    /** Một trang đánh giá cho màn hình quản trị; mặc định mở "Danh sách cần xử lý". Bộ lọc sai dạng thì bỏ qua. */
    public function adminList(array $query, int $page): array
    {
        $this->sweepExpired();
        $text   = static function ($value): string { return is_string($value) ? trim($value) : ''; };
        $rating = $text($query['sao'] ?? '');
        $sort   = $text($query['sap-xep'] ?? '');
        $filter = [
            'view'    => $text($query['xem'] ?? '') === 'tat-ca' ? 'all' : 'queue',
            'reason'  => in_array($text($query['ly-do'] ?? ''), ['banned', 'low'], true) ? $text($query['ly-do']) : '',
            'state'   => in_array($text($query['trang-thai'] ?? ''), ['visible', 'pending', 'hidden', 'deleted'], true) ? $text($query['trang-thai']) : '',
            'keyword' => mb_substr($text($query['q'] ?? ''), 0, 100),
            'rating'  => preg_match('/^[1-5]$/', $rating) ? (int) $rating : null,
            'sort'    => in_array($sort, ['newest', 'oldest', 'low', 'high'], true) ? $sort : 'newest',
        ];
        if ($filter['view'] === 'queue') {
            $filter['state'] = '';
        }
        $perPage    = max(5, min(100, Settings::int('reviews_per_page')));
        $total      = $this->repo->count($filter);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);
        $reviews    = $total === 0 ? [] : $this->repo->search($filter, $perPage, ($page - 1) * $perPage);

        return [
            'reviews'    => $reviews,
            'itemNames'  => $this->repo->itemNamesOfOrders(array_map(static function (OrderReview $r): int { return $r->orderId; }, $reviews)),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'filter'     => $filter,
            'queueCount' => $this->repo->queueCount(),
            'editDays'   => self::editDays(),
        ];
    }

    /**
     * Chi tiết một đánh giá cho màn "Xử lý": đánh giá, đơn, liên hệ của khách, dấu vết.
     *
     * @return array{review: OrderReview, items: string[], history: array[], deadline: string, canRereview: bool,
     *               maxAttempts: int, bonusMode: bool}|null
     */
    public function detail(int $id): ?array
    {
        $this->sweepExpired();
        $review = $id > 0 ? $this->repo->find($id) : null;
        if ($review === null) {
            return null;
        }
        $deadline = $review->editDeadline(self::editDays());
        return [
            'review'      => $review,
            'items'       => $this->repo->itemNamesOfOrders([$review->orderId])[$review->orderId] ?? [],
            'history'     => $this->repo->historyOf($review->id),
            'deadline'    => $deadline,
            'canRereview' => !$review->isDeleted() && $review->isLowStar() && date('Y-m-d H:i:s') <= $deadline,
            'maxAttempts' => max(1, Settings::int('review_contact_max_attempts')),
            'bonusMode'   => Settings::bool('review_rereview_bonus_mode'),
        ];
    }

    public function queueCount(): int
    {
        return $this->repo->queueCount();
    }

    /**
     * "Cho hiện" một đánh giá đang chờ xem lại (vướng từ cấm nhưng nội dung đúng mực) hoặc hiện lại đánh giá đang ẩn:
     * đánh giá hiện ở các món, điểm món được tính lại; lần gửi đầu từ 3 sao chưa nhận thưởng thì trao thưởng (UC-4.9 bước 3-4).
     *
     * @return string thông báo cho nhân viên
     * @throws ValidationException
     */
    public function approve(int $reviewId, int $actorId): string
    {
        $result = $this->repo->transaction(function () use ($reviewId, $actorId): array {
            $now    = date('Y-m-d H:i:s');
            [$review, $info] = $this->lockForStaff($reviewId);
            if ($review->status === OrderReview::STATUS_VISIBLE) {
                throw new ValidationException('Đánh giá này đang hiện rồi.');
            }
            $this->repo->setModeration($reviewId, OrderReview::STATUS_VISIBLE, null, $actorId, $now);
            $review->status = OrderReview::STATUS_VISIBLE;
            $this->project($review, $now);
            $this->repo->addHistory($reviewId, 'show', $review->rating, null, 'Nhân viên cho hiện đánh giá', $actorId, $now);
            $reward = $this->rewardFirst($review, $info, $now);
            return ['review' => $review, 'info' => $info, 'reward' => $reward];
        });
        $code = $result['info']['code'];
        ActivityLog::record('review.show', 'review', $reviewId, 'Cho hiện đánh giá đơn ' . $code);
        if ($result['reward'] !== null) {
            ActivityLog::record('review.reward', 'review', $reviewId, 'Trao thưởng đánh giá đơn ' . $code . ': ' . $result['reward']['text']);
            return 'Đã cho hiện đánh giá đơn ' . $code . '. Khách nhận thưởng: ' . $result['reward']['text'] . '.';
        }
        return 'Đã cho hiện đánh giá đơn ' . $code . '. Điểm của món đã được tính lại.';
    }

    /**
     * "Giữ ẩn" đánh giá đang chờ xem lại (vi phạm thật) hoặc "Ẩn" đánh giá đang hiện bị phát hiện vi phạm - đều kèm lý do
     * (khách thấy lý do). Đánh giá không hiện, không nhận thưởng; thưởng đã trao không thu hồi.
     *
     * @throws ValidationException
     */
    public function hide(int $reviewId, $reason, int $actorId): string
    {
        $reason = is_string($reason) ? trim((string) preg_replace('/\s+/u', ' ', $reason)) : '';
        if (mb_strlen($reason) < self::REASON_MIN) {
            throw new ValidationException('Vui lòng nhập lý do ẩn đánh giá (ít nhất ' . self::REASON_MIN . ' ký tự).');
        }
        if (mb_strlen($reason) > self::REASON_MAX) {
            throw new ValidationException('Lý do tối đa ' . self::REASON_MAX . ' ký tự.');
        }
        $result = $this->repo->transaction(function () use ($reviewId, $reason, $actorId): array {
            $now    = date('Y-m-d H:i:s');
            [$review, $info] = $this->lockForStaff($reviewId);
            if ($review->status === OrderReview::STATUS_HIDDEN) {
                throw new ValidationException('Đánh giá này đang ẩn rồi.');
            }
            $wasPending = $review->status === OrderReview::STATUS_PENDING;
            $this->unproject($review);
            $this->repo->setModeration($reviewId, OrderReview::STATUS_HIDDEN, $reason, $actorId, $now);
            $this->repo->addHistory($reviewId, $wasPending ? 'keep_hidden' : 'hide', $review->rating, null, $reason, $actorId, $now);
            return ['code' => $info['code'], 'wasPending' => $wasPending];
        });
        ActivityLog::record(
            $result['wasPending'] ? 'review.keep_hidden' : 'review.hide', 'review', $reviewId,
            ($result['wasPending'] ? 'Giữ ẩn' : 'Ẩn') . ' đánh giá đơn ' . $result['code'] . ': ' . $reason
        );
        return $result['wasPending']
            ? 'Đã giữ ẩn đánh giá đơn ' . $result['code'] . '. Khách thấy lý do ở trang đơn hàng.'
            : 'Đã ẩn đánh giá đơn ' . $result['code'] . '. Điểm của món đã được tính lại.';
    }

    /**
     * Ghi kết quả liên hệ khách của một đánh giá 1-2 sao (UC-4.9 bước 8).
     *
     * @param string $result khoá của CONTACT_RESULTS
     * @throws ValidationException
     */
    public function recordContact(int $reviewId, string $result, $note, int $actorId, string $actorRole): string
    {
        if (!isset(self::CONTACT_RESULTS[$result])) {
            throw new ValidationException('Vui lòng chọn kết quả liên hệ.');
        }
        $note = is_string($note) ? trim((string) preg_replace('/\s+/u', ' ', $note)) : '';
        if (mb_strlen($note) > self::NOTE_MAX) {
            throw new ValidationException('Ghi chú tối đa ' . self::NOTE_MAX . ' ký tự.');
        }
        $max = max(1, Settings::int('review_contact_max_attempts'));

        $out = $this->repo->transaction(function () use ($reviewId, $result, $note, $actorId, $actorRole, $max): array {
            $now    = date('Y-m-d H:i:s');
            [$review, $info] = $this->lockForStaff($reviewId);
            if (!in_array($review->handleStatus, [OrderReview::HANDLE_OPEN, OrderReview::HANDLE_AGREED], true)) {
                throw new ValidationException('Đánh giá này không còn việc liên hệ đang mở.');
            }
            if ($review->contactAttempts >= $max && $actorRole !== 'owner') {
                throw new ValidationException('Đã thử liên lạc đủ ' . $max . ' lần, cần chủ tiệm quyết định.');
            }
            $label = self::CONTACT_RESULTS[$result] . ($note !== '' ? ': ' . $note : '');
            $this->repo->addHistory($reviewId, 'contact', null, null, $label, $actorId, $now);
            $mail = false;

            if ($result === 'agreed') {
                $deadline = $review->editDeadline(self::editDays());
                if ($now > $deadline) {
                    throw new ValidationException('Đã hết hạn đánh giá lại của đơn này (' . self::editDays() . ' ngày kể từ lần gửi đầu).');
                }
                $this->repo->setHandle($reviewId, [
                    'handle_status' => OrderReview::HANDLE_AGREED, 'handle_result' => 'agreed', 'handle_note' => $note !== '' ? $note : null,
                    'last_contact_at' => $now, 'handled_by' => $actorId,
                ]);
                $mail    = true;
                $message = 'Đã ghi: khách đồng ý đánh giá lại đơn ' . $info['code'] . '. Khách sửa đánh giá đến '
                    . date('H:i d/m/Y', strtotime($deadline)) . '.';
            } elseif ($result === 'unreachable') {
                $attempts = $review->contactAttempts + 1;
                if ($actorRole === 'owner' && $review->contactAttempts >= $max) {
                    // Đã thử đủ số lần: chủ tiệm quyết định đóng việc, đánh giá vẫn hiện như cũ
                    $this->closeHandle($review, 'unreachable', $note !== '' ? $note : 'Không liên lạc được', $actorId, $now);
                    (new CouponGiftService())->cancelForReview($reviewId, 'Không liên lạc được khách');
                    $message = 'Đã đóng việc liên hệ đánh giá đơn ' . $info['code'] . ' (không liên lạc được).';
                } else {
                    $this->repo->setHandle($reviewId, [
                        'contact_attempts' => $attempts, 'last_contact_at' => $now, 'handled_by' => $actorId,
                        'handle_note' => $note !== '' ? $note : null,
                    ]);
                    $message = 'Đã ghi lần liên lạc thứ ' . $attempts . '/' . $max . ' chưa gặp khách.'
                        . ($attempts >= $max ? ' Đã đủ số lần thử, chủ tiệm quyết định bước tiếp theo.' : ' Hãy thử lại sau.');
                }
            } else {
                // Khách không đồng ý / khách tự xoá: đóng việc, huỷ quà đang giữ chờ; đánh giá vẫn hiện như cũ (D-29, D-32)
                $this->closeHandle($review, $result, $note !== '' ? $note : null, $actorId, $now);
                (new CouponGiftService())->cancelForReview($reviewId, self::CONTACT_RESULTS[$result]);
                $message = 'Đã đóng việc liên hệ đánh giá đơn ' . $info['code'] . ': ' . mb_strtolower(self::CONTACT_RESULTS[$result]) . '.';
            }
            return ['message' => $message, 'label' => $label, 'code' => $info['code'], 'mail' => $mail, 'review' => $review];
        });

        ActivityLog::record('review.contact', 'review', $reviewId, 'Đánh giá đơn ' . $out['code'] . ' - ' . $out['label']);
        if ($out['mail']) {
            $this->mailRereviewInvite($out['review'], $out['code'], $actorId);
        }
        return $out['message'];
    }

    /**
     * Hết hạn đánh giá lại mà khách chưa đánh giá lại (D-75): tự đóng việc "khách đồng ý đánh giá lại", huỷ quà đang giữ chờ;
     * đánh giá cũ vẫn hiện. Hệ thống không có tác vụ nền nên việc quét chạy mỗi khi mở danh sách đánh giá (quản trị),
     * trang đơn và trang điểm của khách.
     *
     * @return int số đánh giá vừa được đóng việc / huỷ quà
     */
    public function sweepExpired(): int
    {
        $count = 0;
        try {
            $before = date('Y-m-d H:i:s', time() - self::editDays() * 86400);
            foreach ($this->repo->expiredRereviewIds($before) as $id) {
                $this->repo->transaction(function () use ($id, $before, &$count): void {
                    $now    = date('Y-m-d H:i:s');
                    $review = $this->repo->find($id, true);
                    if ($review === null || $review->firstSubmittedAt >= $before) {
                        return;
                    }
                    $cancelled = (new CouponGiftService())->cancelForReview($id, 'Hết hạn đánh giá lại');
                    if ($review->handleStatus === OrderReview::HANDLE_AGREED) {
                        $this->closeHandle($review, 'expired', 'Hết hạn đánh giá lại, khách chưa đánh giá lại', null, $now);
                        $this->repo->addHistory($id, 'close', null, null, 'Hết hạn đánh giá lại: hệ thống tự đóng việc xử lý'
                            . ($cancelled > 0 ? ', huỷ quà đang giữ chờ' : ''), null, $now);
                        $count++;
                    } elseif ($cancelled > 0) {
                        $this->repo->addHistory($id, 'close', null, null, 'Hết hạn đánh giá lại: huỷ quà đang giữ chờ', null, $now);
                        $count++;
                    }
                });
            }
        } catch (\Throwable $e) {
            error_log('[qt4-review] Không quét được việc đánh giá lại hết hạn: ' . $e->getMessage());
        }
        return $count;
    }

    // ------------------------------------------------------------------
    // Phần trong
    // ------------------------------------------------------------------

    /** Chính sách thưởng hiện cho khách ở khối đánh giá: số điểm dự kiến, mã kèm theo. */
    private function policy(array $info, bool $firstTime): array
    {
        $paid   = max(0, $info['total'] - $this->repo->refundedOfOrder($info['id']));
        $coupon = null;
        $code   = strtoupper(trim(Settings::get('review_reward_coupon_code')));
        if ($code !== '') {
            $found = (new LoyaltyRepository())->findCouponByCode($code);
            if ($found !== null && $found->state(date('Y-m-d H:i:s')) === 'running') {
                $coupon = $found->valueLabel();
            }
        }
        return [
            'rewardable' => $firstTime && $info['points_earned'] === 0,
            'points'     => LoyaltyService::rewardPointsFor($paid),
            'coupon'     => $coupon,
            'rule'       => LoyaltyService::rewardRuleText(),
            'editDays'   => self::editDays(),
        ];
    }

    /** @return array{0: int, 1: ?string} số sao và nhận xét đã làm sạch */
    private function clean($rating, $comment): array
    {
        $rating = is_string($rating) && ctype_digit($rating) && strlen($rating) === 1 ? (int) $rating : (is_int($rating) ? $rating : 0);
        if ($rating < 1 || $rating > 5) {
            throw new ValidationException('Vui lòng chọn số sao từ 1 đến 5.');
        }
        $text = is_string($comment) ? $comment : '';
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new ValidationException('Nhận xét chứa ký tự không hợp lệ.');
        }
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', $text));
        $text = (string) preg_replace("/\n{3,}/", "\n\n", $text);
        if (mb_strlen($text) > self::maxComment()) {
            throw new ValidationException('Nhận xét tối đa ' . self::maxComment() . ' ký tự.');
        }
        return [$rating, $text === '' ? null : $text];
    }

    /**
     * Đơn và đánh giá hiện có cho phép thao tác $mode không; không thì ném đúng câu báo của đặc tả.
     *
     * @throws ValidationException
     */
    private function assertWritable(?array $info, ?OrderReview $review, int $userId, string $mode, string $now): void
    {
        if ($info === null || $info['user_id'] !== $userId) {
            throw new ValidationException('Không tìm thấy đơn hàng.');
        }
        if ($info['channel_code'] !== 'web') {
            throw new ValidationException('Chỉ đơn đặt trên website mới đánh giá được.');
        }
        if ($info['status'] !== 'completed') {
            throw new ValidationException('Đánh giá sau khi nhận món: đơn ' . $info['code'] . ' chưa hoàn tất.');
        }
        if ($mode === 'edit') {
            if ($review === null || $review->isDeleted()) {
                throw new ValidationException('Đơn ' . $info['code'] . ' chưa có đánh giá để sửa, xoá.');
            }
            if (!$review->isLowStar()) {
                throw new ValidationException('Đánh giá từ 3 sao không sửa, xoá được.');
            }
            if ($now > $review->editDeadline(self::editDays())) {
                throw new ValidationException('Đã hết hạn sửa đánh giá (' . self::editDays() . ' ngày).');
            }
            return;
        }
        if ($review !== null && !$review->isDeleted()) {
            throw new ValidationException('Bạn đã đánh giá đơn ' . $info['code'] . ' rồi.');
        }
        $deadline = $review === null
            ? date('Y-m-d H:i:s', strtotime((string) $info['completed_at']) + self::windowDays() * 86400)
            : $review->editDeadline(self::editDays());
        if ($now > $deadline) {
            throw new ValidationException('Đã hết hạn đánh giá đơn này.');
        }
    }

    /** Lần gửi đầu tiên của đơn (UC-4.1 bước 7-9). */
    private function saveFirst(array $info, int $userId, int $rating, ?string $comment, string $status, array $banned, string $now, array &$result): void
    {
        $handle = $rating <= 2 ? OrderReview::HANDLE_OPEN : OrderReview::HANDLE_NONE;
        $id     = $this->repo->insert($info['id'], $userId, $rating, $comment, $status, $banned, $handle, $now);
        if ($id === null) {
            throw new ValidationException('Bạn đã đánh giá đơn ' . $info['code'] . ' rồi.');
        }
        $review = $this->repo->find($id, true);
        $this->repo->addHistory($id, 'submit', $rating, $comment, $banned ? 'Vướng từ cấm: ' . implode(', ', $banned) : null, $userId, $now);

        if ($status === OrderReview::STATUS_PENDING) {
            $result['message'] = 'Đánh giá của bạn sẽ được tiệm xem lại trước khi hiện.';
            $result['level']   = 'info';
            return;
        }
        $this->project($review, $now);
        if ($rating <= 2) {
            $result['message'] = 'Cảm ơn bạn đã góp ý. Tiệm sẽ liên hệ để hỗ trợ.';
            return;
        }
        $reward = $this->rewardFirst($review, $info, $now);
        $result['message'] = $reward === null ? 'Cảm ơn bạn đã đánh giá!' : 'Cảm ơn bạn! Bạn nhận được ' . $reward['text'] . '.';
    }

    /** Bản mới của đánh giá: khách sửa (UC-4.2) hoặc gửi lại sau khi đã xoá (UC-4.1, mốc hạn giữ nguyên). */
    private function saveNewVersion(array $info, OrderReview $review, int $userId, int $rating, ?string $comment, string $status,
        array $banned, string $now, array &$result): void
    {
        $wasDeleted = $review->isDeleted();
        $prevHandle = $review->handleStatus;

        // Gỡ bản cũ khỏi trang món, lưu bản mới, tự duyệt lại, tính lại điểm món
        $touched = $this->repo->projectedProductIds($review->id);
        $this->repo->deleteProjections($review->id);
        $this->repo->saveNewVersion($review->id, $rating, $comment, $status, $banned, $now);
        $this->repo->addHistory(
            $review->id, $wasDeleted ? 'resubmit' : 'edit', $rating, $comment,
            $banned ? 'Vướng từ cấm: ' . implode(', ', $banned) : null, $userId, $now
        );
        $review->rating  = $rating;
        $review->comment = (string) $comment;
        $review->status  = $status;
        $review->deletedAt = null;
        if ($status === OrderReview::STATUS_VISIBLE) {
            $touched = array_merge($touched, $this->project($review, $now, false));
        }
        $this->recompute($touched);

        $pendingNote = ' Đánh giá của bạn sẽ được tiệm xem lại trước khi hiện.';
        $gifts       = new CouponGiftService();

        if ($wasDeleted) {
            // Gửi lại sau khi xoá: tự duyệt như UC-4.1 nhưng không còn thưởng đánh giá (chỉ lần gửi đầu mới có)
            if ($rating <= 2) {
                $this->repo->setHandle($review->id, [
                    'handle_status' => OrderReview::HANDLE_OPEN, 'handle_result' => null, 'handle_note' => null, 'handle_closed_at' => null,
                ]);
            }
            if ($status === OrderReview::STATUS_PENDING) {
                $result['message'] = trim($pendingNote);
                $result['level']   = 'info';
            } else {
                $result['message'] = $rating <= 2 ? 'Cảm ơn bạn đã góp ý. Tiệm sẽ liên hệ để hỗ trợ.' : 'Cảm ơn bạn đã đánh giá lại đơn ' . $info['code'] . '.';
            }
            return;
        }

        $result['message'] = 'Đã cập nhật đánh giá.' . ($status === OrderReview::STATUS_PENDING ? $pendingNote : '');
        if ($prevHandle === OrderReview::HANDLE_AGREED) {
            if ($status === OrderReview::STATUS_VISIBLE && $rating >= 3) {
                // Nhân viên đã ghi "Khách đồng ý đánh giá lại", bản mới đạt: trao quà đánh giá lại, đóng việc xử lý
                $labels = $gifts->releaseForReview($review->id);
                if (Settings::bool('review_rereview_bonus_mode')) {
                    $labels = array_merge($this->rereviewBonus($review, $info, $now), $labels);
                }
                $this->closeHandle($review, 'rereviewed', 'Khách đánh giá lại ' . $rating . ' sao' . ($labels ? ', nhận ' . implode(', ', $labels) : ''), null, $now);
                if ($labels) {
                    $this->repo->addHistory($review->id, 'reward', $rating, null, 'Quà đánh giá lại: ' . implode(', ', $labels), null, $now);
                    $result['message'] = 'Cảm ơn bạn! Bạn nhận được ' . implode(' và ', $labels) . '.';
                }
            } else {
                // Bản mới vẫn 1-2 sao hoặc vướng từ cấm: không quà, đóng việc; vướng từ cấm thì chờ nhân viên xem lại
                $gifts->cancelForReview($review->id, 'Bản đánh giá lại không đạt từ 3 sao hoặc vướng từ cấm');
                $this->closeHandle($review, 'rereviewed', 'Khách đánh giá lại ' . $rating . ' sao, không đạt điều kiện nhận quà', null, $now);
            }
        } elseif ($prevHandle === OrderReview::HANDLE_OPEN) {
            // Khách tự sửa khi tiệm chưa xử lý xong: việc đang liên hệ tự chuyển "xong", không có quà đánh giá lại
            $gifts->cancelForReview($review->id, 'Khách tự sửa đánh giá khi tiệm chưa xử lý xong');
            $this->closeHandle($review, 'edited', 'Khách tự sửa đánh giá thành ' . $rating . ' sao', null, $now);
        }
    }

    /**
     * Trao thưởng đánh giá cho LẦN GỬI ĐẦU từ 3 sao vừa được duyệt, nếu đơn chưa nhận thưởng (D-09: mỗi đơn một lần).
     *
     * @return array{points: int, coupon: ?string, text: string}|null null: không thuộc diện nhận thưởng
     */
    private function rewardFirst(OrderReview $review, array $info, string $now): ?array
    {
        if ($review->isRereview || $review->rating < 3 || $review->rewardedAt !== null
            || $info['channel_code'] !== 'web' || $info['points_earned'] > 0) {
            return null;
        }
        $paid   = max(0, $info['total'] - $this->repo->refundedOfOrder($info['id']));
        $points = LoyaltyService::rewardPointsFor($paid);
        $reason = 'Thưởng đánh giá đơn ' . $info['code'];
        if ($points > 0) {
            (new LoyaltyService())->award($review->userId, $points, $reason, $info['id']);
            (new LoyaltyRepository())->setOrderPointsEarned($info['id'], $points);
        }
        $coupon = (new CouponGiftService())->grantByCode($review->userId, Settings::get('review_reward_coupon_code'), 'review', $reason);
        $this->repo->markRewarded($review->id, $points, $now);
        $review->rewardedAt     = $now;
        $review->rewardedPoints = $points;

        $parts = [];
        if ($points > 0 || $coupon === null) {
            $parts[] = number_format($points, 0, ',', '.') . ' điểm';
        }
        if ($coupon !== null) {
            $parts[] = 'mã ' . $coupon->code . ' (' . $coupon->valueLabel() . ')';
        }
        $text = implode(' và ', $parts);
        $this->repo->addHistory($review->id, 'reward', $review->rating, null, 'Thưởng đánh giá: ' . $text, null, $now);
        if ($points === 0 && $coupon === null) {
            return null;
        }
        return ['points' => $points, 'coupon' => $coupon === null ? null : $coupon->code, 'text' => $text];
    }

    /** Mức thưởng riêng cho đánh giá lại (cách 2 của D-29): điểm và mã kèm tuỳ chọn. @return string[] mô tả quà */
    private function rereviewBonus(OrderReview $review, array $info, string $now): array
    {
        $labels = [];
        $reason = 'Quà đánh giá lại đơn ' . $info['code'];
        $points = max(0, Settings::int('review_rereview_points'));
        if ($points > 0) {
            (new LoyaltyService())->award($review->userId, $points, $reason, $info['id']);
            $labels[] = number_format($points, 0, ',', '.') . ' điểm';
        }
        $coupon = (new CouponGiftService())->grantByCode($review->userId, Settings::get('review_rereview_coupon_code'), 'review', $reason);
        if ($coupon !== null) {
            $labels[] = 'mã ' . $coupon->code . ' (' . $coupon->valueLabel() . ')';
        }
        return $labels;
    }

    /**
     * Chiếu đánh giá đang hiện xuống các món còn bán của đơn và tính lại điểm các món đó.
     *
     * @return int[] id các món vừa nhận bản chiếu
     */
    private function project(OrderReview $review, string $now, bool $recompute = true): array
    {
        $ids = array_map(static function (array $p): int { return (int) $p['id']; }, $this->repo->reviewProductsOfOrder($review->orderId));
        $this->repo->lockProducts($ids);
        foreach ($ids as $productId) {
            $this->repo->insertProjection(
                $review->id, $productId, $review->userId, $review->orderId, $review->rating,
                $review->comment !== '' ? $review->comment : null, $now
            );
        }
        if ($recompute) {
            $this->recompute($ids);
        }
        return $ids;
    }

    /** Gỡ đánh giá khỏi mọi món và tính lại điểm các món đó. */
    private function unproject(OrderReview $review): void
    {
        $ids = $this->repo->projectedProductIds($review->id);
        $this->repo->lockProducts($ids);
        $this->repo->deleteProjections($review->id);
        $this->recompute($ids);
    }

    private function recompute(array $productIds): void
    {
        foreach (array_unique(array_map('intval', $productIds)) as $productId) {
            $this->repo->recomputeProductRating($productId);
        }
    }

    private function closeHandle(OrderReview $review, string $result, ?string $note, ?int $actorId, string $now): void
    {
        $fields = ['handle_status' => OrderReview::HANDLE_CLOSED, 'handle_result' => $result, 'handle_closed_at' => $now];
        if ($note !== null) {
            $fields['handle_note'] = mb_substr($note, 0, self::NOTE_MAX);
        }
        if ($actorId !== null) {
            $fields['handled_by'] = $actorId;
        }
        $this->repo->setHandle($review->id, $fields);
        $review->handleStatus = OrderReview::HANDLE_CLOSED;
        $review->handleResult = $result;
    }

    /**
     * Đọc và khoá một đánh giá cho thao tác của nhân viên: khoá đơn trước rồi mới khoá đánh giá (cùng thứ tự với lúc khách gửi).
     * Đánh giá khách đã xoá thì không thao tác được.
     *
     * @return array{0: OrderReview, 1: array} đánh giá và thông tin đơn
     */
    private function lockForStaff(int $reviewId): array
    {
        $peek = $reviewId > 0 ? $this->repo->find($reviewId) : null;
        if ($peek === null) {
            throw new ValidationException('Không tìm thấy đánh giá.');
        }
        $info   = $this->repo->orderInfo($peek->orderId, true);
        $review = $this->repo->find($reviewId, true);
        if ($info === null || $review === null) {
            throw new ValidationException('Không tìm thấy đánh giá.');
        }
        if ($review->isDeleted()) {
            throw new ValidationException('Khách đã tự xoá đánh giá này.');
        }
        return [$review, $info];
    }

    /** "Hệ thống báo khách đánh giá lại" (UC-4.9 bước 9): thư mời kèm đường dẫn về đơn và hạn đánh giá lại. */
    private function mailRereviewInvite(OrderReview $review, string $orderCode, int $staffId): void
    {
        try {
            $detail = $this->repo->find($review->id);
            if ($detail === null || (string) $detail->userEmail === '') {
                return;
            }
            $deadline = date('H:i d/m/Y', strtotime($review->editDeadline(self::editDays())));
            $body = 'Chào ' . $detail->userName . ",\n\n"
                . 'Cảm ơn bạn đã trao đổi với tiệm về đơn ' . $orderCode . '. Tiệm mời bạn đánh giá lại đơn hàng sau khi vấn đề đã được giải quyết.'
                . "\n\nBạn sửa đánh giá tại: " . app_url('/don-hang/' . rawurlencode($orderCode) . '#danh-gia')
                . "\nHạn đánh giá lại: " . $deadline . '.'
                . "\n\nĐánh giá lại đạt từ 3 sao, bạn sẽ nhận quà tiệm đã để dành.";
            (new CustomerMailService())->sendSystem(
                'review', $review->id, $review->userId, (string) $detail->userEmail, (string) $detail->userName,
                'Mời bạn đánh giá lại đơn ' . $orderCode, $body, $staffId, $review->orderId
            );
        } catch (\Throwable $e) {
            error_log('[qt4-review] Không gửi được thư mời đánh giá lại: ' . $e->getMessage());
        }
    }
}
