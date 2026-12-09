<?php
namespace App\Services\Pos;


use App\Services\Order\CartService;
use App\Services\Order\OrderService;
use App\Services\Promotion\PricingService;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Services\System\AdminCustomerService;
use App\Services\System\Settings;
use App\Core\ValidationException;
use App\Models\Order;
use App\Models\SalesChannel;
use App\Repositories\Pos\AdminPosRepository;
use App\Repositories\Pos\PlatformRepository;
use App\Repositories\Order\CartRepository;

/**
 * Bán tại quầy (UC-3.1): nhân viên chọn món cho khách mua trực tiếp, hoặc ghi tay một đơn của sàn kèm mã đơn sàn.
 *
 * Request chỉ mang id món, id lựa chọn, số lượng, ghi chú. Lựa chọn được kiểm tra bằng đúng luật của giỏ hàng
 * (CartService::priceSelection); giá lấy từ CSDL: giá riêng của kênh nếu có, không thì giá website, cộng phụ thu lựa chọn.
 * Quầy bán theo GIÁ NIÊM YẾT (D-28): không áp khuyến mãi, ưu đãi hạng, mã giảm giá hay mã đổi điểm; đơn sàn không giảm giá.
 * Tài khoản khách gắn vào đơn tại quầy chỉ dùng để tích điểm (D-28, D-52).
 * Đơn được tạo qua OrderService::createCounterSale (hoàn tất + đã thanh toán ngay, trừ kho, cộng điểm trong cùng giao dịch).
 * Các giới hạn (50 dòng/đơn, 1-50 phần/dòng, tổng <= 50.000.000đ) là tham số ở config/settings/qt3_quay_san.php (D-27).
 */
class AdminPosService
{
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

    /** Số dòng món tối đa của một đơn (tham số "pos_max_lines", mặc định 50). */
    public static function maxLines(): int
    {
        return max(1, Settings::int('pos_max_lines'));
    }

    /** Số phần tối đa của một dòng món (tham số "pos_max_quantity_per_line", mặc định 50; không vượt trần chung của giỏ hàng). */
    public static function maxQuantity(): int
    {
        return min(CartService::MAX_QUANTITY_PER_LINE, max(1, Settings::int('pos_max_quantity_per_line')));
    }

    /** Tổng tiền tối đa của một đơn (tham số "pos_max_order_total", mặc định 50.000.000đ). */
    public static function maxTotal(): int
    {
        return max(1, Settings::int('pos_max_order_total'));
    }

    /**
     * Dữ liệu của màn hình bán hàng.
     *
     * @return array{channels: SalesChannel[], menu: array[], prices: array<int, array<int, int>>, connected: int[],
     *               limits: array{lines: int, quantity: int, total: int, tabs: int}, pointsRule: string}
     *         menu: mỗi món kèm 'groups' (nhóm lựa chọn) theo dạng CartRepository::optionGroupsByProductIds();
     *         connected: id các sàn đang kết nối API (đơn tự về ở UC-3.3, chỉ ghi tay đơn còn thiếu)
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
            'channels'   => $this->repo->sellableChannels(),
            'menu'       => $items,
            'prices'     => $this->repo->channelPrices(),
            'connected'  => (new PlatformRepository())->connectedChannelIds(),
            'limits'     => [
                'lines'    => self::maxLines(),
                'quantity' => self::maxQuantity(),
                'total'    => self::maxTotal(),
                'tabs'     => max(1, Settings::int('pos_max_open_tabs')),
            ],
            'pointsRule' => CounterPointsService::ruleText(),
        ];
    }

    /**
     * Tính lại tiền của đơn đang soạn ở máy chủ theo giá niêm yết (UC-3.1 bước 6); màn hình gọi sau mỗi thay đổi,
     * cho cả kênh Tại quầy lẫn kênh sàn. Cùng cách tính và cùng các kiểm tra món / giới hạn với lúc lưu đơn.
     *
     * @return array{lines: array<int, array{unit: int, total: int}>, total: int, quantity: int, fee: int, points: int}
     *         fee: phí sàn (0 với kênh của tiệm); points: số điểm đơn tại quầy sẽ được cộng nếu gắn tài khoản
     * @throws ValidationException khi món tạm hết ("Món … đang tạm hết hàng."), lựa chọn sai hoặc vượt giới hạn
     */
    public function preview(array $input): array
    {
        $channel = $this->channel($input['channel_id'] ?? null);
        $lines   = $this->priceLines($channel, $this->items($input['items_json'] ?? null));
        $total   = $this->checkedTotal($lines);

        $rows     = [];
        $quantity = 0;
        foreach ($lines as $line) {
            $rows[]    = ['unit' => $line->unitPrice, 'total' => $line->lineTotal()];
            $quantity += $line->quantity;
        }
        return [
            'lines'    => $rows,
            'total'    => $total,
            'quantity' => $quantity,
            'fee'      => $this->channelFee($channel, $total),
            'points'   => $channel->isPlatform() ? 0 : CounterPointsService::pointsFor($total),
        ];
    }

    /**
     * Tìm tài khoản KHÁCH HÀNG theo số điện thoại để gắn vào đơn tại quầy (UC-3.1 bước 2-3, D-52).
     * Chỉ tài khoản đang hoạt động mới gắn được; email trả về đã che bớt.
     *
     * @return array{state: string, message: string, accounts: array<int, array{id: int, name: string, email: string, points: int}>}
     *         state: 'one' (đúng một tài khoản), 'many' (nhiều tài khoản trùng số: khách chỉ đúng tài khoản của mình),
     *                'locked' (chỉ có tài khoản bị khoá), 'none' (không tìm thấy)
     * @throws ValidationException khi số điện thoại sai dạng
     */
    public function findCustomers($phone): array
    {
        $phone = AdminInput::nullablePhone($phone);
        if ($phone === null) {
            throw new ValidationException('Vui lòng nhập số điện thoại của khách để tìm tài khoản.');
        }
        $limit    = max(2, Settings::int('pos_customer_lookup_limit'));
        $accounts = [];
        $locked   = 0;
        foreach ($this->repo->customersByPhone($phone, $limit) as $row) {
            if ($row['status'] !== 'active') {
                $locked++;
                continue;
            }
            $accounts[] = [
                'id'     => (int) $row['id'],
                'name'   => $row['full_name'],
                'email'  => self::maskEmail($row['email']),
                'points' => (int) $row['points'],
            ];
        }

        if (count($accounts) === 1) {
            return ['state' => 'one', 'message' => 'Tìm thấy tài khoản. Bấm "Gắn khách" để tích điểm cho đơn này.', 'accounts' => $accounts];
        }
        if ($accounts) {
            return [
                'state'    => 'many',
                'message'  => 'Có ' . count($accounts) . ' tài khoản cùng số điện thoại này. Nhờ khách chỉ đúng tài khoản của mình rồi bấm "Gắn khách".',
                'accounts' => $accounts,
            ];
        }
        if ($locked > 0) {
            return [
                'state'    => 'locked',
                'message'  => 'Tài khoản của số điện thoại này đang bị khoá nên không gắn được. Bán như khách lẻ, không cộng điểm.',
                'accounts' => [],
            ];
        }
        return [
            'state'    => 'none',
            'message'  => 'Không tìm thấy tài khoản khách hàng nào có số điện thoại này (tài khoản chưa nhập số điện thoại cũng không tìm được). Bán như khách lẻ, không cộng điểm; gợi ý khách đăng ký tài khoản để tích điểm lần sau.',
            'accounts' => [],
        ];
    }

    /**
     * Tạo đơn từ form bán hàng (UC-3.1 bước 7-9).
     *
     * @param array $input channel_id, items_json ([{product_id, choice_ids: int[], quantity, note}]),
     *                     customer_name, customer_phone, note, external_code (bắt buộc với đơn sàn ghi tay),
     *                     customer_user_id (tài khoản khách đã gắn, chỉ với kênh Tại quầy; số điện thoại trên đơn phải là số của tài khoản đó)
     * @return array{order: Order, customer: ?array{id: int, name: string, email: string}, points: int}
     * @throws ValidationException
     */
    public function createSale(array $input, int $staffId): array
    {
        $channel = $this->channel($input['channel_id'] ?? null);
        $items   = $this->items($input['items_json'] ?? null);

        $name  = AdminInput::text($input['customer_name'] ?? null, 'tên khách', 0, 100);
        $phone = AdminInput::nullablePhone($input['customer_phone'] ?? null);
        $note  = AdminInput::text($input['note'] ?? null, 'ghi chú đơn', 0, 500);

        // Đơn sàn ghi tay luôn kèm mã đơn sàn (để không ghi trùng và để đối chiếu ở UC-3.2)
        $external = null;
        if ($channel->isPlatform()) {
            $external = AdminInput::text($input['external_code'] ?? null, 'mã đơn trên sàn', 0, 50);
            if ($external === '') {
                throw new ValidationException('Vui lòng nhập mã đơn trên sàn ' . $channel->name . '.');
            }
            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_\-#\/.]*$/', $external)) {
                throw new ValidationException('Mã đơn trên sàn chỉ gồm chữ không dấu, số và các ký tự - _ # / .');
            }
        }

        // Gắn tài khoản khách: chỉ đơn tại quầy (đơn sàn không tích điểm), chỉ tài khoản khách hàng đang hoạt động
        $customer = $channel->isPlatform() ? null : $this->attachedCustomer($input['customer_user_id'] ?? null, $phone);

        $lines = $this->priceLines($channel, $items);
        $total = $this->checkedTotal($lines);
        // Giá niêm yết: tổng tiền của đơn đúng bằng tổng các dòng món (PricingService::quoteForCounter không áp ưu đãi nào)
        $total = $this->pricing->quoteForCounter($lines)->total();
        $fee   = $this->channelFee($channel, $total);

        $order = $this->orders->createCounterSale(
            [
                'channel_id'     => $channel->id,
                'external_code'  => $external,
                'user_id'        => $customer === null ? null : $customer['id'],
                'receiver_name'  => $name !== '' ? $name : ($customer === null ? null : mb_substr($customer['name'], 0, 100)),
                'phone'          => $phone,
                'note'           => $note === '' ? null : $note,
                'payment_method' => $channel->isPlatform() ? 'channel' : 'cash',
                'channel_fee'    => $fee,
                'channel_type'   => $channel->isPlatform() ? 'platform' : 'counter',     // cho sự kiện order.placed
            ],
            $lines,
            $staffId,
            $channel->isPlatform() ? 'Nhân viên ghi tay đơn ' . $channel->name : 'Bán tại quầy'
        );

        ActivityLog::record(
            'order.pos',
            'order',
            $order->id,
            $order->code . ' - ' . $channel->name . ' - ' . money($order->total) . ($fee > 0 ? ' (phí sàn ' . money($fee) . ')' : '')
            . ($external !== null ? ' - mã sàn ' . $external : '')
        );
        if ($customer !== null) {
            // Nhật ký: nhân viên nào gắn tài khoản nào vào đơn, để tra soát khi điểm bị gắn nhầm
            ActivityLog::record(
                'order.pos_attach',
                'order',
                $order->id,
                $order->code . ': gắn tài khoản #' . $customer['id'] . ' ' . $customer['name'] . ' (' . $customer['email'] . ', '
                . $phone . ') để tích điểm - cộng ' . $order->pointsEarned . ' điểm'
            );
        }
        return ['order' => $order, 'customer' => $customer, 'points' => $order->pointsEarned];
    }

    /** Che bớt email khi hiện ở quầy ("ng***@gmail.com"): dùng chung cách che của trang Khách hàng (QT-7). */
    public static function maskEmail(string $email): string
    {
        return AdminCustomerService::maskEmail($email);
    }

    // ------------------------------------------------------------------

    /**
     * Tài khoản khách nhân viên đã gắn vào đơn; null nếu không gắn (bán như khách lẻ, không cộng điểm).
     * Số điện thoại trên đơn phải đúng là số của tài khoản: tài khoản chỉ tìm được qua số điện thoại (D-52),
     * không gắn được một id tuỳ ý.
     *
     * @return array{id: int, name: string, email: string}|null email đã che bớt
     */
    private function attachedCustomer($value, ?string $phone): ?array
    {
        if (!is_string($value) || $value === '') {
            return null;
        }
        $user = ctype_digit($value) && strlen($value) <= 10 ? $this->repo->findUser((int) $value) : null;
        if ($user === null || $user['role'] !== 'customer') {
            throw new ValidationException('Không tìm thấy tài khoản khách hàng đã gắn. Hãy bỏ gắn khách rồi tìm lại theo số điện thoại.');
        }
        if ($user['status'] !== 'active') {
            throw new ValidationException('Tài khoản khách đang bị khoá nên không gắn được. Hãy bỏ gắn khách rồi lưu lại (bán như khách lẻ, không cộng điểm).');
        }
        if ($phone === null || $user['phone'] !== $phone) {
            throw new ValidationException('Số điện thoại trên đơn không khớp với tài khoản đã gắn. Hãy bỏ gắn khách rồi tìm lại theo số điện thoại.');
        }
        return ['id' => (int) $user['id'], 'name' => $user['full_name'], 'email' => self::maskEmail($user['email'])];
    }

    /** Tổng tiền các dòng món, đã kiểm tra trần tổng tiền của một đơn. */
    private function checkedTotal(array $lines): int
    {
        $total = 0;
        foreach ($lines as $line) {
            $total += $line->lineTotal();
        }
        if ($total > self::maxTotal()) {
            throw new ValidationException('Tổng tiền đơn vượt quá ' . money(self::maxTotal()) . '. Vui lòng kiểm tra lại số lượng.');
        }
        return $total;
    }

    /** Phí sàn = tổng tiền x % phí của kênh, làm tròn tới đồng (kênh của tiệm có phí 0). */
    private function channelFee(SalesChannel $channel, int $total): int
    {
        return $channel->isPlatform() ? (int) round($total * (float) $channel->commissionRate / 100) : 0;
    }

    /**
     * Tính giá từng dòng từ CSDL. Giá gốc theo kênh: có dòng trong product_channel_prices thì dùng (giá sàn),
     * không thì CartService lấy products.price; lựa chọn được kiểm tra bằng đúng luật của giỏ hàng.
     * Món tạm hết thì CartService báo 'Món "…" đang tạm hết hàng.'.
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
        $rows = is_string($json) && strlen($json) <= 200000 ? json_decode($json, true) : null;
        if (!is_array($rows) || !$rows) {
            throw new ValidationException('Đơn chưa có món nào. Hãy chọn ít nhất một món.');
        }
        if (count($rows) > self::maxLines()) {
            throw new ValidationException('Mỗi đơn tối đa ' . self::maxLines() . ' dòng món.');
        }

        $maxQuantity = self::maxQuantity();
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
            if ($quantity < 1 || $quantity > $maxQuantity) {
                throw new ValidationException('Mỗi dòng món từ 1 đến ' . $maxQuantity . ' phần.');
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
