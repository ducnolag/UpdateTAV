<?php
namespace App\Services\Pos;


use App\Services\Order\CartService;
use App\Services\Order\OrderService;
use App\Services\Promotion\PricingService;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Core\ValidationException;
use App\Models\Order;
use App\Models\SalesChannel;
use App\Repositories\Pos\AdminPosRepository;
use App\Repositories\Order\CartRepository;

/**
 * Bán tại quầy (POS): nhân viên chọn món cho khách mua trực tiếp, hoặc ghi lại chi tiết một đơn của sàn.
 *
 * Request chỉ mang id món, id lựa chọn, số lượng, ghi chú. Lựa chọn được kiểm tra bằng đúng luật của giỏ hàng
 * (CartService::priceSelection); giá lấy từ CSDL: giá riêng của kênh nếu có, không thì giá website, cộng phụ thu lựa chọn.
 * Đơn được tạo qua OrderService::createCounterSale (hoàn tất + đã thanh toán ngay).
 */
class AdminPosService
{
    public const MAX_LINES = 50;
    /** Trần tổng tiền một đơn nhập tay, để gõ nhầm số lượng không tạo ra đơn vô lý. */
    private const MAX_TOTAL = 50000000;

    private AdminPosRepository $repo;
    private CartRepository $cartRepo;
    private CartService $cart;
    private OrderService $orders;
    private PricingService $pricing;

    public function __construct(
        ?AdminPosRepository $repo = null,
        ?CartRepository $cartRepo = null,
        ?OrderService $orders = null,
        ?PricingService $pricing = null
    ) {
        $this->repo     = $repo ?? new AdminPosRepository();
        $this->cartRepo = $cartRepo ?? new CartRepository();
        $this->cart     = new CartService($this->cartRepo);
        $this->orders   = $orders ?? new OrderService();
        $this->pricing  = $pricing ?? new PricingService();
    }

    /**
     * Tính thử đơn đang soạn (màn hình gọi mỗi khi đổi món/mã) để nhân viên thấy các dòng giảm giá trước khi thu tiền.
     * Cùng cách tính với lúc lưu đơn: PricingService::quoteForCounter() cho kênh tại quầy; đơn sàn bán đúng giá, không giảm.
     *
     * @return array{rows: array[], total: int, coupon_error: ?string, discount: int}
     * @throws ValidationException khi dữ liệu món không hợp lệ
     */
    public function preview(array $input): array
    {
        $channel = $this->channel($input['channel_id'] ?? null);
        $lines   = $this->priceLines($channel, $this->items($input['items_json'] ?? null));
        if ($channel->isPlatform()) {
            $subtotal = 0;
            foreach ($lines as $line) {
                $subtotal += $line->lineTotal();
            }
            return ['rows' => [['kind' => 'total', 'label' => 'Tổng cộng', 'amount' => $subtotal]], 'total' => $subtotal,
                    'coupon_error' => null, 'discount' => 0];
        }
        $quote = $this->pricing->quoteForCounter($lines, $this->couponCode($input['coupon_code'] ?? null));
        return [
            'rows'         => $quote->rows(false),
            'total'        => $quote->total(),
            'coupon_error' => $quote->couponError,
            'discount'     => $quote->promotionDiscount() + $quote->couponDiscount,
        ];
    }

    /**
     * Dữ liệu của màn hình bán hàng.
     *
     * @return array{channels: SalesChannel[], menu: array[], prices: array<int, array<int, int>>}
     *         menu: mỗi món kèm 'groups' (nhóm lựa chọn) theo dạng CartRepository::optionGroupsByProductIds()
     */
    public function screen(): array
    {
        $menu = $this->repo->menu();
        $ids  = array_map('intval', array_column($menu, 'id'));
        $groups = $this->cartRepo->optionGroupsByProductIds($ids);

        $items = [];
        foreach ($menu as $row) {
            $id = (int) $row['id'];
            $options = [];
            foreach ($groups[$id] ?? [] as $groupId => $group) {
                $choices = [];
                foreach ($group['choices'] as $choiceId => $choice) {
                    $choices[] = ['id' => $choiceId, 'name' => $choice['name'], 'delta' => $choice['delta'], 'available' => $choice['available']];
                }
                $options[] = ['id' => $groupId, 'name' => $group['name'], 'min' => $group['min'], 'max' => $group['max'], 'choices' => $choices];
            }
            $items[] = [
                'id'        => $id,
                'name'      => $row['name'],
                'price'     => (int) $row['price'],
                'image'     => $row['image_url'] ?: '/assets/logo.svg',
                'available' => $row['status'] === 'available',
                'category'  => $row['category_name'],
                'groups'    => $options,
            ];
        }

        return [
            'channels' => $this->repo->sellableChannels(),
            'menu'     => $items,
            'prices'   => $this->repo->channelPrices(),
        ];
    }

    /**
     * Tạo đơn từ form bán hàng.
     *
     * @param array $input channel_id, items_json ([{product_id, choice_ids: int[], quantity, note}]),
     *                     customer_name, customer_phone, note, external_code (chỉ với đơn sàn)
     * @throws ValidationException
     */
    public function createSale(array $input, int $staffId): Order
    {
        $channel = $this->channel($input['channel_id'] ?? null);
        $items   = $this->items($input['items_json'] ?? null);

        $name  = AdminInput::text($input['customer_name'] ?? null, 'tên khách', 0, 100);
        $phone = AdminInput::nullablePhone($input['customer_phone'] ?? null);
        $note  = AdminInput::text($input['note'] ?? null, 'ghi chú đơn', 0, 500);

        $external = null;
        if ($channel->isPlatform()) {
            $external = AdminInput::text($input['external_code'] ?? null, 'mã đơn trên sàn', 0, 50);
            if ($external !== '' && !preg_match('/^[A-Za-z0-9][A-Za-z0-9_\-#\/.]*$/', $external)) {
                throw new ValidationException('Mã đơn trên sàn chỉ gồm chữ không dấu, số và các ký tự - _ # / .');
            }
            $external = $external === '' ? null : $external;
        }

        $lines = $this->priceLines($channel, $items);
        $total = 0;
        foreach ($lines as $line) {
            $total += $line->lineTotal();
        }
        if ($total > self::MAX_TOTAL) {
            throw new ValidationException('Tổng tiền đơn vượt quá ' . money(self::MAX_TOTAL) . '. Vui lòng kiểm tra lại số lượng.');
        }

        // Bán tại quầy: chương trình khuyến mãi tự động + mã giảm giá (nếu nhân viên nhập), tính bằng PricingService.
        // Đơn sàn ghi đúng số tiền sàn bán, không áp khuyến mãi của tiệm.
        $quote = null;
        if (!$channel->isPlatform()) {
            $coupon = $this->couponCode($input['coupon_code'] ?? null);
            $quote  = $this->pricing->quoteForCounter($lines, $coupon);
            if ($coupon !== null && $quote->couponError !== null) {
                throw new ValidationException($quote->couponError . ' Hãy bỏ mã rồi lưu lại.');
            }
        }

        // Phí sàn = tổng tiền x % phí của kênh, làm tròn tới đồng (kênh của tiệm có phí 0)
        $fee = $channel->isPlatform() ? (int) round($total * (float) $channel->commissionRate / 100) : 0;

        $order = $this->orders->createCounterSale(
            [
                'channel_id'     => $channel->id,
                'external_code'  => $external,
                'receiver_name'  => $name === '' ? null : $name,
                'phone'          => $phone,
                'note'           => $note === '' ? null : $note,
                'payment_method' => $channel->isPlatform() ? 'channel' : 'cash',
                'channel_fee'    => $fee,
            ],
            $lines,
            $staffId,
            $channel->isPlatform() ? 'Nhân viên ghi nhận đơn ' . $channel->name : 'Bán tại quầy',
            $quote
        );

        ActivityLog::record(
            'order.pos',
            'order',
            $order->id,
            $order->code . ' - ' . $channel->name . ' - ' . money($order->total) . ($fee > 0 ? ' (phí sàn ' . money($fee) . ')' : '')
            . ($order->discountTotal() > 0 ? ' (giảm ' . money($order->discountTotal()) . ($order->couponId !== null && $quote !== null && $quote->coupon !== null ? ', mã ' . $quote->coupon->code : '') . ')' : '')
        );
        return $order;
    }

    // ------------------------------------------------------------------

    /**
     * Tính giá từng dòng từ CSDL. Giá gốc theo kênh: có dòng trong product_channel_prices thì dùng,
     * không thì CartService lấy products.price; lựa chọn được kiểm tra bằng đúng luật của giỏ hàng.
     *
     * @return \App\Models\CartLine[]
     */
    private function priceLines(SalesChannel $channel, array $items): array
    {
        $productIds    = array_values(array_unique(array_column($items, 'product_id')));
        $channelPrices = $this->repo->channelPricesOf($channel->id, $productIds);

        $lines = [];
        foreach ($items as $item) {
            $lines[] = $this->cart->priceSelection(
                $item['product_id'],
                $item['choice_ids'],
                $item['quantity'],
                $item['note'],
                $channelPrices[$item['product_id']] ?? null
            );
        }
        return $lines;
    }

    /** Mã giảm giá nhân viên nhập (viết hoa, bỏ khoảng trắng); để trống trả về null. */
    private function couponCode($value): ?string
    {
        $code = is_string($value) ? strtoupper(trim($value)) : '';
        return $code === '' ? null : mb_substr($code, 0, 40);
    }

    /** Kênh được chọn phải là một kênh đang bật trong danh sách bán được (không nhận kênh web hay kênh đã tắt). */
    private function channel($value): SalesChannel
    {
        $id = is_string($value) && ctype_digit($value) ? (int) $value : 0;
        foreach ($this->repo->sellableChannels() as $channel) {
            if ($channel->id === $id) {
                return $channel;
            }
        }
        throw new ValidationException('Kênh bán không hợp lệ hoặc đã bị tắt. Vui lòng tải lại trang và chọn lại.');
    }

    /**
     * Đọc danh sách món từ JSON của form; mọi phần tử sai dạng đều bị từ chối.
     *
     * @return array<int, array{product_id: int, choice_ids: int[], quantity: int, note: ?string}>
     */
    private function items($json): array
    {
        $rows = is_string($json) && strlen($json) <= 60000 ? json_decode($json, true) : null;
        if (!is_array($rows) || !$rows) {
            throw new ValidationException('Đơn chưa có món nào. Hãy chọn ít nhất một món.');
        }
        if (count($rows) > self::MAX_LINES) {
            throw new ValidationException('Mỗi đơn tối đa ' . self::MAX_LINES . ' dòng món.');
        }

        $items = [];
        foreach ($rows as $row) {
            $productId = is_array($row) ? ($row['product_id'] ?? null) : null;
            $quantity  = is_array($row) ? ($row['quantity'] ?? null) : null;
            $choices   = is_array($row) ? ($row['choice_ids'] ?? []) : null;
            $note      = is_array($row) ? ($row['note'] ?? null) : null;
            if (!is_int($productId) || $productId < 1 || !is_int($quantity) || !is_array($choices)
                || ($note !== null && !is_string($note))) {
                throw new ValidationException('Dữ liệu món không hợp lệ. Vui lòng tải lại trang và chọn lại món.');
            }
            $items[] = [
                'product_id' => $productId,
                'choice_ids' => array_values($choices),
                'quantity'   => $quantity,
                'note'       => $note,
            ];
        }
        return $items;
    }
}
