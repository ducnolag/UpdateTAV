<?php
namespace App\Services\Pos;

use App\Core\ValidationException;
use App\Repositories\Pos\AdminPosRepository;
use App\Services\System\Settings;

/**
 * Cộng điểm cho đơn TẠI QUẦY có gắn tài khoản khách (UC-3.1 bước 9, D-28). Đây là phần cộng điểm RIÊNG của QT-3:
 * không dùng đoạn cộng điểm chung của OrderService::onCompleted() (đơn website, sẽ bỏ theo D-09), nên việc bỏ / sửa đoạn đó
 * không ảnh hưởng tới đơn quầy. Đơn sàn không tích điểm.
 *
 * Cách tính do chủ tiệm chọn ở Cấu hình (UC-7.4):
 *  - theo giá trị đơn (mặc định): cứ mỗi "loyalty_spend_per_point" đồng của tổng tiền đơn được 1 điểm (0 = tắt);
 *  - cố định ("loyalty_fixed_mode" bật): mỗi đơn được "loyalty_fixed_points" điểm.
 * Tài khoản ở quầy chỉ dùng để tích điểm: không cộng chi tiêu, không xét hạng, không áp ưu đãi.
 */
class CounterPointsService
{
    private AdminPosRepository $repo;

    public function __construct(?AdminPosRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminPosRepository();
    }

    /** Số điểm một đơn tại quầy có tổng tiền $orderTotal được cộng theo cách tính đang cấu hình. */
    public static function pointsFor(int $orderTotal): int
    {
        if (Settings::bool('loyalty_fixed_mode')) {
            return max(0, Settings::int('loyalty_fixed_points'));
        }
        $spendPerPoint = Settings::int('loyalty_spend_per_point');
        return $spendPerPoint > 0 ? intdiv(max(0, $orderTotal), $spendPerPoint) : 0;
    }

    /** Câu mô tả cách tính điểm đang dùng (hiện ở màn hình Bán hàng). */
    public static function ruleText(): string
    {
        if (Settings::bool('loyalty_fixed_mode')) {
            return 'mỗi đơn ' . max(0, Settings::int('loyalty_fixed_points')) . ' điểm';
        }
        $spendPerPoint = Settings::int('loyalty_spend_per_point');
        return $spendPerPoint > 0 ? 'cứ ' . money($spendPerPoint) . ' được 1 điểm' : 'đang tắt tích điểm';
    }

    /**
     * Cộng điểm và ghi sổ điểm cho một đơn tại quầy đã hoàn tất có gắn tài khoản; mỗi đơn chỉ cộng MỘT lần
     * (đơn đã có dòng sổ điểm hoặc đã ghi points_earned thì bỏ qua). Đơn không phải đơn quầy, không gắn tài khoản thì không làm gì.
     * Gọi từ listener order.completed (config/listeners/qt3_quay_san.php), bên trong giao dịch lưu đơn của
     * OrderService::createCounterSale(), nên ném lỗi ở đây là huỷ cả đơn.
     *
     * @return int số điểm vừa cộng (0: không cộng)
     * @throws ValidationException khi tài khoản gắn vào đã bị khoá hoặc không phải tài khoản khách hàng (không gắn được, D-52)
     */
    public function awardForOrder(int $orderId): int
    {
        $order = $this->repo->counterOrderForPoints($orderId);
        if ($order === null || $order['user_id'] === null || $order['status'] !== 'completed'
            || $order['points_earned'] > 0 || $this->repo->orderHasPointTransaction($orderId)) {
            return 0;
        }
        if (!$this->repo->lockActiveCustomer($order['user_id'])) {
            throw new ValidationException('Tài khoản khách vừa bị khoá hoặc không còn là tài khoản khách hàng nên không gắn được. Hãy bỏ gắn khách rồi lưu lại (bán như khách lẻ, không cộng điểm).');
        }
        $points = self::pointsFor($order['total']);
        if ($points < 1) {
            return 0;
        }
        $this->repo->addCounterPoints($order['user_id'], $orderId, $points, 'Tích điểm đơn tại quầy ' . $order['code'], date('Y-m-d H:i:s'));
        return $points;
    }
}
