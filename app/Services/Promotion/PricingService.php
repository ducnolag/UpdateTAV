<?php
namespace App\Services\Promotion;

use App\Models\CartLine;
use App\Models\Coupon;
use App\Models\PriceBreakdown;
use App\Models\Promotion;
use App\Repositories\Promotion\PricingRepository;

/**
 * Tính tiền một giỏ hàng. Trang thanh toán (xem trước) và lúc đặt hàng đều gọi quote(),
 * nên con số khách thấy và con số lưu vào đơn luôn theo cùng một cách tính.
 *
 * Thứ tự áp dụng, mỗi khoản không làm tiền âm:
 *   a) chương trình tự động (mỗi dòng món chỉ hưởng chương trình giảm nhiều nhất),
 *   b) ưu đãi hạng thành viên trên tiền hàng còn lại sau (a),
 *   c) một mã giảm giá: giảm tiền hàng còn lại sau (a)+(b), hoặc giảm phí giao hàng.
 * Tiền lẻ khi tính phần trăm được làm tròn xuống đến đồng.
 *
 * Dòng giá flash (UC-6.4, CartLine::isFlash()) đã mang sẵn giá flash: không hưởng (a), (b) và không nằm trong tiền hàng
 * mà mã giảm giá tính lên (D-18); các dòng giá thường trong cùng đơn vẫn hưởng đủ. quoteForCounter() không biết tới flash sale.
 */
class PricingService
{
    /**
     * userId của khách lẻ không có tài khoản (không có hạng thành viên, không có ví mã). Từ D-28 quầy bán giá niêm yết nên
     * quoteForCounter() không còn gọi quote() với giá trị này; các nhánh xét COUNTER_CUSTOMER bên dưới chỉ còn để phòng hờ.
     */
    public const COUNTER_CUSTOMER = 0;

    private PricingRepository $repo;

    public function __construct(?PricingRepository $repo = null)
    {
        $this->repo = $repo ?? new PricingRepository();
    }

    /**
     * @param CartLine[]              $lines       các dòng trong giỏ (dòng không còn bán được không tính tiền)
     * @param string                  $fulfillment 'delivery', 'pickup' hoặc 'dine_in' (chỉ 'delivery' có phí giao)
     * @param int|null                $zoneId      khu vực giao hàng (bỏ qua khi đến lấy / tại quán)
     * @param string|null             $couponCode  mã khách nhập; mã không hợp lệ thì KHÔNG ném lỗi mà ghi vào couponError
     * @param \DateTimeImmutable|null $now         thời điểm tính (mặc định: hiện tại) - truyền vào để kiểm thử khung giờ
     */
    public function quote(
        array $lines,
        int $userId,
        string $fulfillment,
        ?int $zoneId,
        ?string $couponCode = null,
        ?\DateTimeImmutable $now = null
    ): PriceBreakdown {
        $now   = $now ?? new \DateTimeImmutable();
        $quote = new PriceBreakdown();

        $lines = array_values(array_filter($lines, static function (CartLine $line): bool {
            return $line->available;
        }));
        foreach ($lines as $line) {
            $quote->subtotal += $line->lineTotal();
            if ($line->isFlash()) {
                $quote->flashSubtotal += $line->lineTotal();
            }
        }

        $this->applyPromotions($quote, $lines, $now);
        $this->applyTierDiscount($quote, $userId);

        if ($fulfillment === 'delivery' && $zoneId !== null) {
            $quote->zone        = $this->repo->findActiveZone($zoneId);
            $quote->shippingFee = $quote->zone ? $quote->zone->shippingFee : 0;
        }

        $couponCode = strtoupper(trim((string) $couponCode));
        if ($couponCode !== '') {
            $quote->couponCode = $couponCode;
            $this->applyCoupon($quote, $couponCode, $userId, $fulfillment, $now);
        }
        return $quote;
    }

    /**
     * Tính tiền một đơn bán tại quầy hoặc đơn sàn ghi tay (UC-3.1): bán theo GIÁ NIÊM YẾT (D-28). Không áp chương trình
     * khuyến mãi, ưu đãi hạng, mã giảm giá hay mã đổi điểm (kể cả khi đơn có gắn tài khoản khách), không có phí giao hàng:
     * tổng tiền = tổng các dòng món. Khách muốn dùng ưu đãi thì tự đặt trên website với hình thức "Tại quán" (UC-2.3).
     *
     * @param CartLine[] $lines các dòng món đã tính giá từ CSDL
     */
    public function quoteForCounter(array $lines): PriceBreakdown
    {
        $quote = new PriceBreakdown();
        foreach ($lines as $line) {
            $quote->subtotal += $line->lineTotal();
        }
        return $quote;
    }

    // ------------------------------------------------------------------
    // a) Chương trình tự động
    // ------------------------------------------------------------------

    /** @param CartLine[] $lines */
    private function applyPromotions(PriceBreakdown $quote, array $lines, \DateTimeImmutable $now): void
    {
        if (!$lines) {
            return;
        }
        $time       = $now->format('H:i:s');
        $promotions = array_filter(
            $this->repo->promotionsActiveAt($now->format('Y-m-d H:i:s')),
            function (Promotion $p) use ($time): bool {
                return $this->inDailyWindow($p, $time);
            }
        );
        if (!$promotions) {
            return;
        }

        $productIds = array_values(array_unique(array_map(static function (CartLine $line): int {
            return $line->productId;
        }, $lines)));
        $categoriesOf = $this->repo->categoryIdsOfProducts($productIds);

        // Các danh mục đang có mặt trong giỏ - điều kiện "mua kèm" của chương trình mua X giảm Y
        $inCart = [];
        foreach ($lines as $line) {
            foreach ($categoriesOf[$line->productId] ?? [] as $categoryId) {
                $inCart[$categoryId] = true;
            }
        }

        $rows = [];     // nhãn => số tiền giảm
        foreach ($lines as $line) {
            if ($line->isFlash()) {
                continue;       // không cộng khuyến mãi tự động trên dòng giá flash (vẫn tính là món "mua kèm" cho dòng khác)
            }
            $lineCategories = $categoriesOf[$line->productId] ?? [];
            $best           = null;
            foreach ($promotions as $promotion) {
                if (!in_array($promotion->targetCategoryId, $lineCategories, true)) {
                    continue;
                }
                if ($promotion->type === 'buy_x_discount_y'
                    && ($promotion->triggerCategoryId === null || !isset($inCart[$promotion->triggerCategoryId]))) {
                    continue;
                }
                // Nhiều chương trình cùng trúng một dòng: chỉ lấy chương trình giảm nhiều nhất
                if ($best === null || $promotion->discountPercent > $best->discountPercent) {
                    $best = $promotion;
                }
            }
            if ($best === null) {
                continue;
            }
            $percent  = min(100, $best->discountPercent);
            $discount = intdiv($line->lineTotal() * $percent, 100);
            if ($discount <= 0) {
                continue;
            }
            $label        = $best->name . ' (-' . $percent . '% ' . ($best->targetCategoryName ?? 'món áp dụng') . ')';
            $rows[$label] = ($rows[$label] ?? 0) + $discount;
        }

        foreach ($rows as $label => $amount) {
            $quote->promotionRows[]        = ['label' => $label, 'amount' => $amount];
            $quote->autoPromotionDiscount += $amount;
        }
    }

    /**
     * Giờ $time ("HH:MM:SS") có nằm trong khung giờ của chương trình không.
     * Giờ kết thúc nhỏ hơn giờ bắt đầu nghĩa là khung giờ vắt qua nửa đêm (22:30 - 02:30).
     */
    private function inDailyWindow(Promotion $promotion, string $time): bool
    {
        // Một quy tắc dùng chung với trang quản trị (ghi chú "ngoài khung giờ" ở danh sách khuyến mãi)
        return $promotion->isWithinDailyWindow($time);
    }

    // ------------------------------------------------------------------
    // b) Ưu đãi hạng thành viên
    // ------------------------------------------------------------------

    private function applyTierDiscount(PriceBreakdown $quote, int $userId): void
    {
        if ($userId === self::COUNTER_CUSTOMER) {
            return;
        }
        $tier = $this->repo->tierOfUser($userId);
        if ($tier === null || $tier->discountPercent <= 0) {
            return;
        }
        $percent  = min(100, $tier->discountPercent);
        // Ưu đãi hạng không áp lên dòng giá flash (D-18)
        $base     = max(0, $quote->subtotal - $quote->flashSubtotal - $quote->autoPromotionDiscount);
        $discount = intdiv($base * $percent, 100);
        if ($tier->maxDiscount !== null) {
            $discount = min($discount, $tier->maxDiscount);
        }
        if ($discount > 0) {
            $quote->tierDiscount = $discount;
            $quote->tierLabel    = 'Ưu đãi hạng ' . $tier->name . ' (-' . $percent . '%)';
        }
    }

    // ------------------------------------------------------------------
    // c) Mã giảm giá
    // ------------------------------------------------------------------

    private function applyCoupon(PriceBreakdown $quote, string $code, int $userId, string $fulfillment, \DateTimeImmutable $now): void
    {
        // Cùng quy tắc với lúc chủ tiệm tạo mã (UC-6.2): chữ A-Z và số, độ dài theo cấu hình (mặc định 3-30).
        // Mã đã có trong CSDL luôn được tra (kể cả khi cấu hình độ dài đổi sau khi tạo mã); quy tắc chỉ dùng để báo lý do.
        $lengthRule = static function (): string {
            [$minLength, $maxLength] = AdminCouponService::codeLengths();
            return 'Mã giảm giá gồm ' . $minLength . '-' . $maxLength . ' ký tự, chỉ chữ A-Z và số, không dấu, không khoảng trắng.';
        };
        if (!preg_match('/^[A-Z0-9]{1,30}$/', $code)) {
            $quote->couponError = 'Mã giảm giá không hợp lệ. ' . $lengthRule();
            return;
        }
        $coupon = $this->repo->findCouponByCode($code);
        if ($coupon === null) {
            [$minLength, $maxLength] = AdminCouponService::codeLengths();
            $length = strlen($code);
            $quote->couponError = 'Mã giảm giá "' . $code . '" không tồn tại.'
                . ($length < $minLength || $length > $maxLength ? ' ' . $lengthRule() : ' Kiểm tra lại từng ký tự của mã.');
            return;
        }

        // Mã giảm giá chỉ tính trên các dòng giá thường (D-18): cả "đơn tối thiểu" lẫn số tiền được giảm
        $merchandise = $quote->couponBase();
        $error = $this->couponError($coupon, $userId, $merchandise, $now, $quote->flashSubtotal > 0);
        if ($error !== null) {
            $quote->couponError     = $error;
            $quote->couponExhausted = $coupon->isActive && $coupon->usageLimit !== null && $coupon->usedCount >= $coupon->usageLimit
                && $error === 'Mã ' . $coupon->code . ' đã hết lượt sử dụng.';
            return;
        }

        if ($coupon->type === 'free_shipping') {
            if ($fulfillment !== 'delivery') {
                $quote->couponError = 'Mã ' . $coupon->code . ' chỉ giảm phí giao hàng, không áp dụng cho đơn đến lấy tại tiệm hoặc tại quán.';
                return;
            }
            if ($quote->zone === null) {
                $quote->couponError = 'Vui lòng chọn khu vực giao hàng trước khi dùng mã ' . $coupon->code . '.';
                return;
            }
            $discount = min($coupon->value, $quote->shippingFee);
            if ($discount <= 0) {
                // Không giữ lượt dùng mã cho một đơn không được giảm đồng nào
                $quote->couponError = 'Đơn này không có phí giao hàng nên không cần dùng mã ' . $coupon->code . '.';
                return;
            }
            $quote->shippingDiscount = $discount;
        } else {
            $discount = $coupon->type === 'percent'
                ? intdiv($merchandise * min(100, $coupon->value), 100)
                : $coupon->value;
            if ($coupon->maxDiscount !== null) {
                $discount = min($discount, $coupon->maxDiscount);
            }
            $discount = min($discount, $merchandise);
            if ($discount <= 0) {
                $quote->couponError = $quote->flashSubtotal > 0
                    ? 'Mã ' . $coupon->code . ' không áp dụng cho món đang có giá flash sale.'
                    : 'Đơn này không còn khoản nào để mã ' . $coupon->code . ' giảm thêm.';
                return;
            }
            $quote->couponDiscount = $discount;
        }
        $quote->coupon = $coupon;
    }

    /**
     * Lý do khách này chưa dùng được mã cho đơn có tiền hàng $merchandise; null nếu đủ điều kiện.
     * $hasFlash: đơn có dòng giá flash (không được tính vào $merchandise) - chỉ để câu báo nói rõ.
     */
    private function couponError(Coupon $coupon, int $userId, int $merchandise, \DateTimeImmutable $now, bool $hasFlash = false): ?string
    {
        $code = $coupon->code;
        $at   = $now->format('Y-m-d H:i:s');

        if (!$coupon->isActive) {
            return 'Mã ' . $code . ' hiện không còn được áp dụng.';
        }
        if ($at < $coupon->startsAt) {
            return 'Mã ' . $code . ' chưa đến thời gian áp dụng (bắt đầu từ ' . date('H:i d/m/Y', strtotime($coupon->startsAt)) . ').';
        }
        if ($at > $coupon->endsAt) {
            return 'Mã ' . $code . ' đã hết hạn (hết hạn lúc ' . date('H:i d/m/Y', strtotime($coupon->endsAt)) . ').';
        }
        if ($userId === self::COUNTER_CUSTOMER && ($coupon->pointsCost !== null || $coupon->newCustomerOnly)) {
            return 'Mã ' . $code . ' gắn với tài khoản khách (mã đổi điểm hoặc mã khách mới) nên chỉ dùng được khi đặt trên website.';
        }
        if ($coupon->pointsCost !== null && !$this->repo->userOwnsUnusedCoupon($userId, $coupon->id)) {
            return $this->walletCouponError($coupon, $userId);
        }
        if ($coupon->newCustomerOnly && $this->repo->userHasActiveOrder($userId)) {
            return 'Mã ' . $code . ' chỉ dành cho đơn hàng đầu tiên.';
        }
        if ($coupon->usageLimit !== null && $coupon->usedCount >= $coupon->usageLimit) {
            return 'Mã ' . $code . ' đã hết lượt sử dụng.';
        }
        if ($userId !== self::COUNTER_CUSTOMER && $this->repo->couponUsageCountOfUser($coupon->id, $userId) >= $coupon->perUserLimit) {
            return 'Bạn đã dùng mã ' . $code . ' đủ ' . $coupon->perUserLimit . ' lần cho phép.';
        }
        if ($merchandise < $coupon->minOrder) {
            return 'Mã ' . $code . ' áp dụng cho đơn có tiền hàng từ ' . money($coupon->minOrder)
                . ' (tiền hàng sau khuyến mãi của bạn là ' . money($merchandise) . ($hasFlash ? ', không tính món giá flash' : '') . ').'
                . ' Mua thêm ' . money($coupon->minOrder - $merchandise) . ' để dùng mã.';
        }
        return null;
    }

    /**
     * Lý do mã chỉ dùng khi có trong ví (mã đổi điểm, mã cá nhân) không dùng được: khách chưa có mã trong ví,
     * hay đã có nhưng dùng hết rồi. Mã đổi điểm thì chỉ chỗ đổi và số điểm cần.
     */
    private function walletCouponError(Coupon $coupon, int $userId): string
    {
        $code     = $coupon->code;
        $usedUp   = $this->repo->userUsedWalletCoupon($userId, $coupon->id);
        $byPoints = $coupon->pointsCost !== null && $coupon->pointsCost > 0;
        $howTo    = $byPoints
            ? ' Đổi ' . number_format($coupon->pointsCost, 0, ',', '.') . ' điểm lấy mã ở trang Điểm & ưu đãi (/tai-khoan/diem).'
            : '';
        if ($usedUp) {
            return 'Bạn đã dùng mã ' . $code . ' trong ví cho đơn trước' . ($byPoints ? '; muốn dùng tiếp cần đổi thêm.' . $howTo : '.');
        }
        return $byPoints
            ? 'Mã ' . $code . ' là mã đổi bằng điểm, bạn chưa có mã này trong ví.' . $howTo
            : 'Mã ' . $code . ' là mã riêng trong ví của khách được tặng, tài khoản của bạn không có mã này.';
    }
}
