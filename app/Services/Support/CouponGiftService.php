<?php
namespace App\Services\Support;

use App\Core\ValidationException;
use App\Models\Coupon;
use App\Models\OrderReview;
use App\Repositories\Support\CouponGiftRepository;
use App\Repositories\Support\ReviewRepository;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * Tặng và nâng cấp mã giảm giá cho khách chưa hài lòng (UC-4.8), và phát mã cá nhân cho các nghiệp vụ khác của QT-4
 * (thưởng đánh giá kèm mã, quà đánh giá lại, hoàn tiền sự cố bằng mã).
 *
 * Mỗi mã tặng là MỘT MÃ CÁ NHÂN (dòng coupons riêng, points_cost = 0): chỉ dùng được khi có trong ví của đúng khách đó,
 * dùng một lần, không phụ thuộc số lượt còn lại của mã mẫu. Đơn dùng mã bị huỷ thì mã quay về ví (phần của PricingService).
 *
 * Quà "Chờ đánh giá lại" (D-29): khi tặng / nâng cấp từ một đánh giá 1-2 sao đang xử lý và chủ tiệm chọn cách quà là
 * "mã nhân viên tặng / nâng cấp" (tham số review_rereview_bonus_mode tắt), quà được giữ ở coupon_gifts.status = 'pending',
 * CHƯA vào ví; releaseForReview() đưa vào ví khi khách đánh giá lại đạt, cancelForReview() huỷ trong các trường hợp còn lại.
 */
class CouponGiftService
{
    public const ORIGINS = ['review', 'contact', 'incident', 'customer'];

    public const REASON_MAX = 255;

    private CouponGiftRepository $repo;

    public function __construct(?CouponGiftRepository $repo = null)
    {
        $this->repo = $repo ?? new CouponGiftRepository();
    }

    // ------------------------------------------------------------------
    // Phát mã cá nhân (dùng chung cho các nghiệp vụ QT-4)
    // ------------------------------------------------------------------

    /**
     * Tạo một mã cá nhân và đưa vào ví khách. Gọi trong giao dịch của nghiệp vụ đang chạy.
     *
     * @param array       $spec   type ('fixed' | 'percent' | 'free_shipping'), value, min_order, max_discount, ends_at, description
     * @param string      $source nhãn của dòng ví: 'gift' | 'refund' | 'review'
     * @param string|null $note   lý do khách thấy trong ví
     * @return array{coupon: Coupon, wallet_id: int}
     */
    public function grantPersonal(int $userId, array $spec, string $source, ?string $note, ?int $giftId = null): array
    {
        return $this->repo->transaction(function () use ($userId, $spec, $source, $note, $giftId): array {
            $now      = date('Y-m-d H:i:s');
            $couponId = $this->createPersonal($spec, $now);
            $walletId = $this->repo->addToWallet($userId, $couponId, $source, $giftId, $note, $now);
            return ['coupon' => $this->repo->findCoupon($couponId), 'wallet_id' => $walletId];
        });
    }

    /**
     * Phát cho khách một mã cá nhân theo mẫu là mã đang cấu hình (thưởng đánh giá kèm mã, mức thưởng riêng của đánh giá lại).
     * Mã mẫu không tồn tại hoặc không còn chạy thì bỏ qua (trả về null) - thưởng điểm vẫn được trao.
     */
    public function grantByCode(int $userId, string $code, string $source, ?string $note): ?Coupon
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return null;
        }
        $template = $this->repo->findCouponByCode($code);
        if ($template === null || $template->state(date('Y-m-d H:i:s')) !== 'running') {
            error_log('[qt4-gift] Mã mẫu "' . $code . '" không tồn tại hoặc không còn chạy, bỏ qua phần mã kèm theo.');
            return null;
        }
        return $this->grantPersonal($userId, $this->specFromTemplate($template, 'Quà từ tiệm'), $source, $note)['coupon'];
    }

    // ------------------------------------------------------------------
    // Nhân viên tặng / nâng cấp (UC-4.8)
    // ------------------------------------------------------------------

    /**
     * Dữ liệu của form "Tặng mã" / "Nâng cấp mã" cho một khách.
     *
     * @return array{customer: ?array, templates: Coupon[], wallet: array[], history: array[], pendingMode: bool,
     *               review: ?OrderReview, giftedRecently: bool, staffLimit: array{value: int, perMonth: int, used: int}}
     */
    public function form(int $userId, string $origin, int $originId, int $staffId): array
    {
        $now      = date('Y-m-d H:i:s');
        $customer = $userId > 0 ? $this->repo->customer($userId) : null;
        if ($customer !== null && $customer['role'] !== 'customer') {
            $customer = null;
        }
        $review = $origin === 'review' && $originId > 0 ? (new ReviewRepository())->find($originId) : null;
        return [
            'customer'       => $customer,
            'templates'      => $this->repo->templates($now),
            'wallet'         => $customer === null ? [] : $this->repo->upgradableWallet($userId, $now),
            'history'        => $customer === null ? [] : $this->repo->giftsOfCustomer($userId),
            'review'         => $review,
            'pendingMode'    => $review !== null && $review->userId === $userId && $this->holdsForRereview($review, $now),
            'giftedRecently' => $customer !== null && $this->repo->customerGiftedSince($userId, $this->customerWindowStart()),
            'staffLimit'     => [
                'value'    => Settings::int('gift_staff_max_value'),
                'perMonth' => Settings::int('gift_staff_max_per_month'),
                'used'     => $this->repo->staffGiftCountSince($staffId, date('Y-m-01 00:00:00')),
            ],
        ];
    }

    /**
     * Tặng một mã cho khách.
     *
     * @param array $input user_id, mode ('template' | 'quick'), coupon_id, type, value, max_discount, min_order, reason,
     *                     send_email, origin, origin_id
     * @return array{code: string, customer: string, pending: bool, message: string}
     * @throws ValidationException
     */
    public function gift(int $staffId, string $staffRole, array $input): array
    {
        $text   = static function ($v): string { return is_string($v) ? trim($v) : ''; };
        $userId = ctype_digit($text($input['user_id'] ?? '')) ? (int) $input['user_id'] : 0;
        $origin = in_array($text($input['origin'] ?? ''), self::ORIGINS, true) ? $text($input['origin']) : 'customer';
        $originId = ctype_digit($text($input['origin_id'] ?? '')) ? (int) $input['origin_id'] : 0;
        $notify = !empty($input['send_email']);

        $result = $this->repo->transaction(function () use ($staffId, $staffRole, $input, $text, $userId, $origin, $originId, $notify): array {
            $now      = date('Y-m-d H:i:s');
            $customer = $userId > 0 ? $this->repo->customer($userId, true) : null;
            if ($customer === null || $customer['role'] !== 'customer') {
                throw new ValidationException('Khách chưa có tài khoản nên không tặng mã vào ví được. Bạn có thể đọc cho khách một mã công khai qua điện thoại.');
            }
            $reason = $this->reason($input['reason'] ?? null);

            // Bước 4: mã còn hiệu lực -> trong mức cho phép của người tặng -> khách chưa nhận mã tặng trong N ngày
            if ($text($input['mode'] ?? '') === 'quick') {
                $spec = $this->quickSpec($input, $now);
            } else {
                $template = ctype_digit($text($input['coupon_id'] ?? '')) ? $this->repo->findCoupon((int) $input['coupon_id']) : null;
                if ($template === null) {
                    throw new ValidationException('Vui lòng chọn một mẫu mã tặng hoặc tạo nhanh mã mới.');
                }
                if ($template->state($now) !== 'running') {
                    throw new ValidationException('Mã ' . $template->code . ' hiện không còn hiệu lực.');
                }
                $spec = $this->specFromTemplate($template, 'Quà từ tiệm');
            }
            $amount = self::amountOf($spec['type'], (int) $spec['value'], $spec['max_discount']);
            $this->assertWithinStaffLimit($staffId, $staffRole, $amount);

            if ($this->repo->customerGiftedSince($userId, $this->customerWindowStart())) {
                throw new ValidationException(
                    'Khách đã nhận mã tặng trong ' . Settings::int('gift_customer_interval_days') . ' ngày qua. Bạn có thể nâng cấp mã khách đang có.'
                );
            }

            $review  = $origin === 'review' && $originId > 0 ? (new ReviewRepository())->find($originId, true) : null;
            $pending = $review !== null && $review->userId === $userId && $this->holdsForRereview($review, $now);

            $couponId = $this->createPersonal($spec, $now);
            $coupon   = $this->repo->findCoupon($couponId);
            $giftId   = $this->repo->insertGift([
                'user_id' => $userId, 'kind' => 'gift', 'status' => $pending ? 'pending' : 'done', 'coupon_id' => $couponId,
                'amount' => $amount ?? 0, 'reason' => $reason, 'origin' => $origin, 'origin_id' => $originId ?: null,
                'review_id' => $review !== null && $review->userId === $userId ? $review->id : null, 'notify_email' => $notify,
                'staff_id' => $staffId, 'staff_role' => $staffRole, 'created_at' => $now,
            ]);
            if (!$pending) {
                $this->repo->setGiftWallet($giftId, $this->repo->addToWallet($userId, $couponId, 'gift', $giftId, $reason, $now));
            }
            if ($review !== null && $review->userId === $userId) {
                (new ReviewRepository())->addHistory(
                    $review->id, 'gift', null, null,
                    ($pending ? 'Giữ chờ đánh giá lại mã ' : 'Tặng mã ') . $coupon->code . ' (' . $coupon->valueLabel() . '): ' . $reason, $staffId, $now
                );
            }
            return ['customer' => $customer, 'coupon' => $coupon, 'pending' => $pending, 'reason' => $reason, 'gift_id' => $giftId];
        });

        $coupon   = $result['coupon'];
        $customer = $result['customer'];
        ActivityLog::record(
            'gift.coupon', 'user', (int) $customer['id'],
            ($result['pending'] ? 'Giữ chờ đánh giá lại mã ' : 'Tặng mã ') . $coupon->code . ' (' . $coupon->valueLabel() . ') cho '
            . $customer['full_name'] . ': ' . $result['reason']
        );
        if ($notify) {
            // Gửi thư lỗi thì mã vẫn được tặng (UC-4.8 bước 6)
            $this->mailGift($customer, $coupon, $result['pending'], $result['reason'], $staffId, $origin, $originId);
        }
        return [
            'code'     => $coupon->code,
            'customer' => $customer['full_name'],
            'pending'  => $result['pending'],
            'message'  => $result['pending']
                ? 'Đã giữ mã ' . $coupon->code . ' ở trạng thái "Chờ đánh giá lại" cho ' . $customer['full_name']
                    . '. Khách nhận mã khi đánh giá lại đạt từ 3 sao.'
                : 'Đã tặng mã ' . $coupon->code . ' cho ' . $customer['full_name'] . '.',
        ];
    }

    /**
     * Nâng cấp một mã khách đang có trong ví: tăng giá trị hoặc gia hạn.
     *
     * @param array $input user_id, wallet_id, new_value, new_max_discount, new_ends_at (Y-m-d), reason, send_email, origin, origin_id
     * @return array{code: string, customer: string, pending: bool, message: string}
     * @throws ValidationException
     */
    public function upgrade(int $staffId, string $staffRole, array $input): array
    {
        $text     = static function ($v): string { return is_string($v) ? trim($v) : ''; };
        $userId   = ctype_digit($text($input['user_id'] ?? '')) ? (int) $input['user_id'] : 0;
        $walletId = ctype_digit($text($input['wallet_id'] ?? '')) ? (int) $input['wallet_id'] : 0;
        $origin   = in_array($text($input['origin'] ?? ''), self::ORIGINS, true) ? $text($input['origin']) : 'customer';
        $originId = ctype_digit($text($input['origin_id'] ?? '')) ? (int) $input['origin_id'] : 0;
        $notify   = !empty($input['send_email']);

        $result = $this->repo->transaction(function () use ($staffId, $staffRole, $input, $text, $userId, $walletId, $origin, $originId, $notify): array {
            $now      = date('Y-m-d H:i:s');
            $customer = $userId > 0 ? $this->repo->customer($userId, true) : null;
            if ($customer === null || $customer['role'] !== 'customer') {
                throw new ValidationException('Không tìm thấy tài khoản khách.');
            }
            $reason = $this->reason($input['reason'] ?? null);
            $entry  = $walletId > 0 ? $this->repo->walletEntry($walletId, true) : null;
            if ($entry === null || $entry['user_id'] !== $userId) {
                throw new ValidationException('Vui lòng chọn mã trong ví của khách để nâng cấp.');
            }
            $coupon = $entry['coupon'];
            if ($entry['used_order_id'] !== null) {
                throw new ValidationException('Mã ' . $coupon->code . ' khách đã dùng rồi nên không nâng cấp được.');
            }
            if (!$coupon->isActive || $coupon->endsAt < $now) {
                throw new ValidationException('Mã ' . $coupon->code . ' hiện không còn hiệu lực.');
            }

            // Mức mới: giá trị không thấp hơn hiện tại, hạn không sớm hơn hiện tại, và phải có ít nhất một thay đổi
            $value = $text($input['new_value'] ?? '') === '' ? $coupon->value : $this->positiveInt($input['new_value'], 'Giá trị mới');
            if ($coupon->type === 'percent' && $value > 100) {
                throw new ValidationException('Mức giảm theo phần trăm tối đa là 100%.');
            }
            if ($value < $coupon->value) {
                throw new ValidationException('Giá trị mới không được thấp hơn giá trị hiện tại của mã.');
            }
            $maxDiscount = $coupon->maxDiscount;
            if ($coupon->type === 'percent' && $text($input['new_max_discount'] ?? '') !== '') {
                $maxDiscount = $this->positiveInt($input['new_max_discount'], 'Mức giảm tối đa');
                if ($coupon->maxDiscount !== null && $maxDiscount < $coupon->maxDiscount) {
                    throw new ValidationException('Mức giảm tối đa mới không được thấp hơn mức hiện tại của mã.');
                }
            }
            $endsAt = $coupon->endsAt;
            $date   = $text($input['new_ends_at'] ?? '');
            if ($date !== '') {
                $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
                    throw new ValidationException('Ngày hết hạn mới không hợp lệ.');
                }
                $endsAt = $date . ' 23:59:59';
                if ($endsAt < $coupon->endsAt) {
                    throw new ValidationException('Hạn mới không được sớm hơn hạn hiện tại của mã.');
                }
                if ($endsAt > date('Y-m-d H:i:s', strtotime('+1 year'))) {
                    throw new ValidationException('Hạn mới tối đa 1 năm kể từ hôm nay.');
                }
            }
            if ($value === $coupon->value && $maxDiscount === $coupon->maxDiscount && $endsAt === $coupon->endsAt) {
                throw new ValidationException('Vui lòng tăng giá trị hoặc gia hạn mã.');
            }
            $amount = self::amountOf($coupon->type, $value, $maxDiscount);
            $this->assertWithinStaffLimit($staffId, $staffRole, $amount);

            $review  = $origin === 'review' && $originId > 0 ? (new ReviewRepository())->find($originId, true) : null;
            $pending = $review !== null && $review->userId === $userId && $this->holdsForRereview($review, $now);

            $giftId = $this->repo->insertGift([
                'user_id' => $userId, 'kind' => 'upgrade', 'status' => $pending ? 'pending' : 'done', 'coupon_id' => $coupon->id,
                'wallet_id' => $walletId, 'amount' => $amount ?? 0, 'new_value' => $value, 'new_max_discount' => $maxDiscount,
                'new_ends_at' => $endsAt, 'reason' => $reason, 'origin' => $origin, 'origin_id' => $originId ?: null,
                'review_id' => $review !== null && $review->userId === $userId ? $review->id : null, 'notify_email' => $notify,
                'staff_id' => $staffId, 'staff_role' => $staffRole, 'created_at' => $now,
            ]);
            if (!$pending) {
                $coupon = $this->applyUpgrade($entry, $value, $maxDiscount, $endsAt, $now);
            }
            $level = self::levelText($coupon->type, $value, $maxDiscount) . ', hạn ' . date('d/m/Y', strtotime($endsAt));
            if ($review !== null && $review->userId === $userId) {
                (new ReviewRepository())->addHistory(
                    $review->id, 'gift', null, null,
                    ($pending ? 'Giữ chờ đánh giá lại mức nâng cấp mã ' : 'Nâng cấp mã ') . $coupon->code . ' (' . $level . '): ' . $reason, $staffId, $now
                );
            }
            return ['customer' => $customer, 'coupon' => $coupon, 'pending' => $pending, 'reason' => $reason, 'level' => $level, 'gift_id' => $giftId];
        });

        $coupon   = $result['coupon'];
        $customer = $result['customer'];
        ActivityLog::record(
            'gift.upgrade', 'user', (int) $customer['id'],
            ($result['pending'] ? 'Giữ chờ đánh giá lại mức nâng cấp mã ' : 'Nâng cấp mã ') . $coupon->code . ' của '
            . $customer['full_name'] . ' (' . $result['level'] . '): ' . $result['reason']
        );
        // "Báo khách": khách thấy mức mới và dòng "Tiệm đã nâng cấp" trong ví; có email thì gửi thêm thư báo
        if ($notify || !$result['pending']) {
            $this->mailUpgrade($customer, $coupon, $result['level'], $result['pending'], $staffId, $origin, $originId);
        }
        return [
            'code'     => $coupon->code,
            'customer' => $customer['full_name'],
            'pending'  => $result['pending'],
            'message'  => $result['pending']
                ? 'Đã giữ mức nâng cấp mã ' . $coupon->code . ' ở trạng thái "Chờ đánh giá lại". Mức mới có hiệu lực khi khách đánh giá lại đạt từ 3 sao.'
                : 'Đã nâng cấp mã ' . $coupon->code . ' cho ' . $customer['full_name'] . ' (' . $result['level'] . ').',
        ];
    }

    // ------------------------------------------------------------------
    // Quà "Chờ đánh giá lại"
    // ------------------------------------------------------------------

    /**
     * Khách đánh giá lại đạt: đưa mã đang giữ vào ví, áp mức nâng cấp đang giữ. Gọi trong giao dịch của ReviewService.
     *
     * @return string[] mô tả từng món quà để báo cho khách ("mã QUAXXXX (Giảm 20.000đ)")
     */
    public function releaseForReview(int $reviewId): array
    {
        $labels = [];
        $now    = date('Y-m-d H:i:s');
        foreach ($this->repo->pendingOfReview($reviewId) as $gift) {
            $giftId = (int) $gift['id'];
            if ($gift['kind'] === 'gift') {
                $coupon = $gift['coupon_id'] !== null ? $this->repo->findCoupon((int) $gift['coupon_id']) : null;
                if ($coupon === null) {
                    $this->repo->resolveGift($giftId, 'cancelled', 'Mã không còn tồn tại', $now);
                    continue;
                }
                $walletId = $this->repo->addToWallet((int) $gift['user_id'], $coupon->id, 'gift', $giftId, $gift['reason'], $now);
                $this->repo->setGiftWallet($giftId, $walletId);
                $labels[] = 'mã ' . $coupon->code . ' (' . $coupon->valueLabel() . ')';
            } else {
                $entry = $gift['wallet_id'] !== null ? $this->repo->walletEntry((int) $gift['wallet_id'], true) : null;
                if ($entry === null || $entry['used_order_id'] !== null) {
                    $this->repo->resolveGift($giftId, 'cancelled', 'Mã cần nâng cấp đã được dùng hoặc không còn', $now);
                    continue;
                }
                $coupon = $this->applyUpgrade(
                    $entry, (int) $gift['new_value'], $gift['new_max_discount'] === null ? null : (int) $gift['new_max_discount'],
                    (string) $gift['new_ends_at'], $now
                );
                $labels[] = 'mã ' . $coupon->code . ' được nâng cấp (' . $coupon->valueLabel() . ')';
            }
            $this->repo->resolveGift($giftId, 'done', 'Khách đánh giá lại đạt', $now);
        }
        return $labels;
    }

    /** Huỷ quà đang giữ chờ của một đánh giá (khách không đồng ý, bản mới không đạt, khách tự xoá, hết hạn). @return int số quà đã huỷ */
    public function cancelForReview(int $reviewId, string $note): int
    {
        $now   = date('Y-m-d H:i:s');
        $count = 0;
        foreach ($this->repo->pendingOfReview($reviewId) as $gift) {
            if ($gift['kind'] === 'gift' && $gift['coupon_id'] !== null) {
                // Mã cá nhân chưa từng vào ví: tắt hẳn để không ai dùng được
                $this->repo->setCouponActive((int) $gift['coupon_id'], false);
            }
            $this->repo->resolveGift((int) $gift['id'], 'cancelled', $note, $now);
            $count++;
        }
        return $count;
    }

    // ------------------------------------------------------------------

    /** Giá trị quy ra tiền của một mã để so với mức trần của nhân viên; null = không có giới hạn trên (mã % không đặt mức tối đa). */
    public static function amountOf(string $type, int $value, ?int $maxDiscount): ?int
    {
        if ($type === 'percent') {
            return $maxDiscount;
        }
        return $value;
    }

    public static function levelText(string $type, int $value, ?int $maxDiscount): string
    {
        if ($type === 'percent') {
            return 'giảm ' . $value . '%' . ($maxDiscount !== null ? ', tối đa ' . money($maxDiscount) : '');
        }
        return ($type === 'fixed' ? 'giảm ' : 'miễn ship tới ') . money($value);
    }

    /** Đánh giá này có đang ở tình trạng "quà phải giữ chờ đánh giá lại" không. */
    private function holdsForRereview(OrderReview $review, string $now): bool
    {
        return !Settings::bool('review_rereview_bonus_mode')
            && !$review->isDeleted()
            && $review->isLowStar()
            && in_array($review->handleStatus, [OrderReview::HANDLE_OPEN, OrderReview::HANDLE_AGREED], true)
            && $now <= $review->editDeadline(Settings::int('review_edit_days'));
    }

    private function customerWindowStart(): string
    {
        return date('Y-m-d H:i:s', time() - max(1, Settings::int('gift_customer_interval_days')) * 86400);
    }

    /** Nhân viên chỉ tặng / nâng cấp trong mức trần chủ tiệm đặt (giá trị mỗi lần, số lần mỗi tháng); chủ tiệm không giới hạn. */
    private function assertWithinStaffLimit(int $staffId, string $staffRole, ?int $amount): void
    {
        if ($staffRole === 'owner') {
            return;
        }
        if ($amount === null || $amount > Settings::int('gift_staff_max_value')) {
            throw new ValidationException('Giá trị vượt mức cho phép, cần chủ tiệm thực hiện.');
        }
        $perMonth = Settings::int('gift_staff_max_per_month');
        if ($this->repo->staffGiftCountSince($staffId, date('Y-m-01 00:00:00')) >= $perMonth) {
            throw new ValidationException('Bạn đã tặng / nâng cấp mã đủ ' . $perMonth . ' lần trong tháng này, cần chủ tiệm thực hiện.');
        }
    }

    private function reason($value): string
    {
        $reason = is_string($value) ? trim((string) preg_replace('/\s+/u', ' ', $value)) : '';
        if ($reason === '') {
            throw new ValidationException('Vui lòng nhập lý do.');
        }
        if (mb_strlen($reason) > self::REASON_MAX) {
            throw new ValidationException('Lý do tối đa ' . self::REASON_MAX . ' ký tự.');
        }
        return $reason;
    }

    private function positiveInt($value, string $label): int
    {
        $digits = is_string($value) ? preg_replace('/[.\s,]/', '', trim($value)) : '';
        if ($digits === '' || !ctype_digit($digits) || strlen($digits) > 9 || (int) $digits < 1) {
            throw new ValidationException($label . ' phải là số nguyên dương.');
        }
        return (int) $digits;
    }

    /** Mã tạo nhanh: loại, giá trị, đơn tối thiểu; hạn dùng theo tham số gift_coupon_valid_days. */
    private function quickSpec(array $input, string $now): array
    {
        $type = is_string($input['type'] ?? null) ? $input['type'] : '';
        if (!isset(Coupon::TYPES[$type])) {
            throw new ValidationException('Vui lòng chọn loại mã.');
        }
        $value = $this->positiveInt($input['value'] ?? null, 'Giá trị mã');
        if ($type === 'percent' && $value > 100) {
            throw new ValidationException('Mức giảm theo phần trăm tối đa là 100%.');
        }
        $maxDiscount = null;
        if ($type === 'percent' && is_string($input['max_discount'] ?? null) && trim($input['max_discount']) !== '') {
            $maxDiscount = $this->positiveInt($input['max_discount'], 'Mức giảm tối đa');
        }
        $minOrder = 0;
        if (is_string($input['min_order'] ?? null) && trim($input['min_order']) !== '') {
            $digits = preg_replace('/[.\s,]/', '', trim($input['min_order']));
            if (!ctype_digit($digits) || strlen($digits) > 9) {
                throw new ValidationException('Đơn tối thiểu phải là số không âm.');
            }
            $minOrder = (int) $digits;
        }
        return [
            'type' => $type, 'value' => $value, 'min_order' => $minOrder, 'max_discount' => $maxDiscount,
            'description' => 'Quà từ tiệm',
            'ends_at' => date('Y-m-d 23:59:59', strtotime($now) + max(1, Settings::int('gift_coupon_valid_days')) * 86400),
        ];
    }

    private function specFromTemplate(Coupon $template, string $description): array
    {
        return [
            'type' => $template->type, 'value' => $template->value, 'min_order' => $template->minOrder,
            'max_discount' => $template->maxDiscount, 'description' => $description, 'ends_at' => $template->endsAt,
        ];
    }

    private function createPersonal(array $spec, string $now): int
    {
        $spec['starts_at'] = $now;
        for ($try = 0; $try < 10; $try++) {
            $code = self::randomCode();
            if (!$this->repo->codeExists($code)) {
                return $this->repo->createPersonalCoupon($code, $spec);
            }
        }
        throw new \RuntimeException('Không tạo được mã cá nhân (trùng mã liên tiếp).');
    }

    /** Mã cá nhân: "QUA" + 7 ký tự A-Z, 2-9 (bỏ các ký tự dễ nhầm O/0, I/1). */
    private static function randomCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code     = 'QUA';
        for ($i = 0; $i < 7; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $code;
    }

    /**
     * Áp mức mới cho mã trong ví. Mã cá nhân thì sửa ngay trên dòng coupons của nó; mã dùng chung (khách tự đổi điểm)
     * thì tạo một mã cá nhân mang mức mới rồi trỏ dòng ví sang, để mức mới không lan sang khách khác.
     */
    private function applyUpgrade(array $entry, int $value, ?int $maxDiscount, string $endsAt, string $now): Coupon
    {
        $coupon = $entry['coupon'];
        if ($entry['is_personal']) {
            $this->repo->updateCouponLevel($coupon->id, $value, $maxDiscount, $endsAt);
            $couponId = $coupon->id;
        } else {
            $couponId = $this->createPersonal([
                'type' => $coupon->type, 'value' => $value, 'min_order' => $coupon->minOrder, 'max_discount' => $maxDiscount,
                'description' => $coupon->description !== '' ? $coupon->description : 'Mã đã được tiệm nâng cấp', 'ends_at' => $endsAt,
            ], $now);
            $this->repo->repointWallet($entry['id'], $couponId);
        }
        $this->repo->markWalletUpgraded($entry['id'], $now);
        return $this->repo->findCoupon($couponId);
    }

    private function mailGift(array $customer, Coupon $coupon, bool $pending, string $reason, int $staffId, string $origin, int $originId): void
    {
        $subject = 'Tiệm gửi bạn mã ' . $coupon->code;
        $body    = "Chào " . $customer['full_name'] . ",\n\n"
            . ($pending
                ? 'Tiệm đã để dành cho bạn mã ' . $coupon->code . ' (' . $coupon->valueLabel() . '). Mã sẽ vào ví của bạn khi bạn đánh giá lại đơn hàng đạt từ 3 sao.'
                : 'Tiệm gửi bạn mã ' . $coupon->code . ' (' . $coupon->valueLabel() . '). Mã đã nằm trong ví của bạn, dùng đến '
                    . date('H:i d/m/Y', strtotime($coupon->endsAt)) . '; nhập mã ở trang thanh toán để dùng.')
            . "\n\nLý do: " . $reason . "\n\nXem ví mã của bạn: " . app_url('/tai-khoan/diem');
        (new CustomerMailService())->sendSystem($origin, $originId, (int) $customer['id'], (string) $customer['email'], (string) $customer['full_name'], $subject, $body, $staffId);
    }

    private function mailUpgrade(array $customer, Coupon $coupon, string $level, bool $pending, int $staffId, string $origin, int $originId): void
    {
        $subject = 'Tiệm đã nâng cấp mã ' . $coupon->code . ' của bạn';
        $body    = "Chào " . $customer['full_name'] . ",\n\n"
            . ($pending
                ? 'Tiệm sẽ nâng cấp mã ' . $coupon->code . ' của bạn lên mức mới (' . $level . ') khi bạn đánh giá lại đơn hàng đạt từ 3 sao.'
                : 'Tiệm vừa nâng cấp mã ' . $coupon->code . ' trong ví của bạn: ' . $level . '.')
            . "\n\nXem ví mã của bạn: " . app_url('/tai-khoan/diem');
        (new CustomerMailService())->sendSystem($origin, $originId, (int) $customer['id'], (string) $customer['email'], (string) $customer['full_name'], $subject, $body, $staffId);
    }
}
