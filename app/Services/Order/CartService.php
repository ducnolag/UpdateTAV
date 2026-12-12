<?php
namespace App\Services\Order;

use App\Core\Auth;
use App\Core\Session;
use App\Core\ValidationException;
use App\Models\CartLine;
use App\Repositories\Order\CartRepository;
use App\Services\Promotion\FlashSaleService;
use App\Services\System\Settings;

/**
 * Nghiệp vụ giỏ hàng (UC-2.2). Giỏ luôn nằm trong CSDL (D-02):
 *  - tài khoản đã đăng nhập: bảng cart_items;
 *  - khách vãng lai: bảng guest_carts / guest_cart_items, trình duyệt giữ cookie GUEST_COOKIE chứa một mã ngẫu nhiên,
 *    CSDL chỉ lưu bản băm SHA-256 của mã. Giỏ khách giữ "cart_guest_days" ngày kể từ lần đổi cuối; đăng nhập thì gộp vào
 *    giỏ của tài khoản (mergeGuestCartIntoUser).
 * Nơi gọi (controller, view) không cần biết giỏ đang lưu ở đâu.
 *
 * Giỏ KHÔNG lưu giá: mỗi lần hiển thị hay tính tổng, giá được lấy lại từ CSDL
 * (giá món + phụ thu của các lựa chọn), nên người dùng không thể tự sửa giá.
 */
class CartService
{
    /** Giá trị mặc định của hai tham số "cart_max_quantity_per_line" / "cart_max_lines"; số đang áp dụng: maxQuantityPerLine() / maxLines(). */
    public const MAX_QUANTITY_PER_LINE = 50;
    public const MAX_LINES             = 50;
    private const MAX_NOTE_LENGTH      = 255;

    /** Cookie giữ mã giỏ của khách vãng lai (64 ký tự hex); JS không đọc được. */
    public const GUEST_COOKIE = 'tav_cart';

    private const SESSION_LEGACY_CART = 'cart';   // giỏ khách kiểu cũ nằm trong session: được chuyển vào CSDL ở lần đọc đầu tiên
    private const SESSION_COUNT = 'cart_count';  // tổng số lượng hiển thị ở header, lưu sẵn để trang thường không phải truy vấn giỏ

    private CartRepository $repo;
    /** @var CartLine[]|null Các dòng đã tính giá trong request này. */
    private ?array $lines = null;
    /** @var array{token: string, id: ?int}|null Giỏ khách đã tra trong request này (dùng chung giữa các đối tượng CartService). */
    private static ?array $guest = null;

    public function __construct(?CartRepository $repo = null)
    {
        $this->repo = $repo ?? new CartRepository();
    }

    /** Số phần tối đa của một dòng (tham số "cart_max_quantity_per_line", mặc định 50). */
    public static function maxQuantityPerLine(): int
    {
        return max(1, Settings::int('cart_max_quantity_per_line'));
    }

    /** Số dòng tối đa của một giỏ (tham số "cart_max_lines", mặc định 50). */
    public static function maxLines(): int
    {
        return max(1, Settings::int('cart_max_lines'));
    }

    // ------------------------------------------------------------------
    // Thay đổi giỏ
    // ------------------------------------------------------------------

    /**
     * Thêm món vào giỏ; cùng món cùng lựa chọn thì cộng dồn số lượng.
     *
     * @param array $choiceIds id các lựa chọn (product_option_choices) khách đã chọn; một id lặp n lần = gọi n phần
     *                         của lựa chọn đó (topping trong nhóm chọn nhiều, D-104)
     */
    public function add(int $productId, array $choiceIds, int $quantity, ?string $note = null): CartLine
    {
        $this->assertQuantity($quantity);
        $note      = $this->cleanNote($note);
        $choiceIds = $this->normalizeChoiceIds($choiceIds);

        $product = $this->repo->productsByIds([$productId])[$productId] ?? null;
        if (!$product || $product['status'] === 'hidden') {
            throw new ValidationException('Món này không tồn tại hoặc đã ngừng bán.');
        }
        if ($product['status'] !== 'available') {
            throw new ValidationException('Món này đang tạm hết hàng.');
        }
        if ($product['portion_left'] !== null && (int) $product['portion_left'] === 0) {
            // Món có giới hạn số phần và đã bán hết phần (D-14)
            throw new ValidationException('Món này đã hết phần nên hiện không đặt được.');
        }
        $groups = $this->repo->optionGroupsByProductIds([$productId])[$productId] ?? [];
        $error  = $this->choiceError($groups, $choiceIds);
        if ($error !== null) {
            throw new ValidationException($error);
        }

        $choiceKey = implode(',', $choiceIds);       // cột cart_items.choice_ids dài tối đa 255 ký tự
        if (strlen($choiceKey) > 255) {
            throw new ValidationException('Lựa chọn không hợp lệ cho món này.');
        }
        $key       = CartLine::makeKey($productId, $choiceKey);
        $stored    = $this->storedLines();
        $current   = (int) ($stored[$key]['quantity'] ?? 0);
        $maxLines  = self::maxLines();
        $maxQty    = self::maxQuantityPerLine();

        if ($current === 0 && count($stored) >= $maxLines) {
            throw new ValidationException('Giỏ hàng chỉ chứa tối đa ' . $maxLines . ' dòng món. Vui lòng xoá bớt trước khi thêm món mới.');
        }
        if ($current + $quantity > $maxQty) {
            throw new ValidationException(
                'Mỗi món chỉ đặt tối đa ' . $maxQty . ' phần' . ($current > 0 ? ' (trong giỏ đang có ' . $current . ').' : '.')
            );
        }

        // Khách vãng lai chưa có giỏ thì tạo giỏ và cookie ngay lúc này
        $this->repo->increaseLine($this->owner(true), $productId, $choiceKey, $quantity, $note, $maxQty);

        $this->changed();
        return $this->requireLine($key);
    }

    /** Đặt lại số lượng của một dòng đang có trong giỏ. */
    public function updateQuantity(string $lineKey, int $quantity): CartLine
    {
        $this->assertQuantity($quantity);
        $line = $this->requireLine($lineKey);
        if (!$line->available) {
            // Không cho tăng giảm món đã hết hoặc có lựa chọn không còn hợp lệ; khách chỉ có thể xoá
            throw new ValidationException((string) $line->unavailableReason);
        }

        $owner = $this->owner();
        if ($owner !== null) {
            $this->repo->setQuantity($owner, $line->productId, $line->choiceIds, $quantity);
        }

        $this->changed();
        return $this->requireLine($lineKey);
    }

    /** Xoá một dòng; dòng không có trong giỏ thì coi như đã xoá. */
    public function remove(string $lineKey): void
    {
        $parsed = $this->parseKey($lineKey);
        if ($parsed === null) {
            return;
        }
        $this->deleteStored($parsed[0], $parsed[1]);
        $this->changed();
    }

    /**
     * Xoá đúng các dòng có khoá trong $lineKeys (UC-2.4: sau khi đặt hàng chỉ xoá các dòng đã đặt); khoá lạ thì bỏ qua.
     *
     * @param string[] $lineKeys
     */
    public function removeLines(array $lineKeys): void
    {
        foreach ($lineKeys as $lineKey) {
            $parsed = is_string($lineKey) ? $this->parseKey($lineKey) : null;
            if ($parsed !== null) {
                $this->deleteStored($parsed[0], $parsed[1]);
            }
        }
        $this->changed();
    }

    public function clear(): void
    {
        $owner = $this->owner();
        if ($owner !== null) {
            $this->repo->clear($owner);
        }
        $this->changed();
    }

    /**
     * Gộp giỏ lúc còn là khách vãng lai vào giỏ của tài khoản; gọi ngay sau khi đăng nhập thành công (UC-2.2 bước 7).
     * Trùng dòng thì cộng số lượng (không quá mức tối đa), sau đó xoá giỏ khách và cookie của nó.
     */
    public function mergeGuestCartIntoUser(int $userId): void
    {
        $cartId = $this->guestCartId();
        $guest  = $cartId === null ? [] : $this->repo->linesOf(['guest', $cartId]);
        // Giỏ khách kiểu cũ còn nằm trong session (trước khi giỏ khách chuyển vào CSDL)
        $legacy = Session::get(self::SESSION_LEGACY_CART, []);
        foreach (is_array($legacy) ? $legacy : [] as $item) {
            if (is_array($item) && isset($item['product_id'], $item['quantity'])) {
                $guest[] = $item;
            }
        }

        if ($guest) {
            // Món đã bị xoá khỏi CSDL thì bỏ qua, nếu không khoá ngoại sẽ làm hỏng cả lần gộp
            $products = $this->repo->productsByIds(array_values(array_unique(array_map('intval', array_column($guest, 'product_id')))));
            $maxLines = self::maxLines();
            $maxQty   = self::maxQuantityPerLine();
            $owner    = ['user', $userId];

            // Giao dịch: hoặc gộp đủ mọi dòng, hoặc không gộp dòng nào
            $this->repo->transaction(function () use ($owner, $guest, $products, $maxLines, $maxQty): void {
                $existing = [];
                foreach ($this->repo->linesOf($owner) as $row) {
                    $existing[CartLine::makeKey((int) $row['product_id'], $row['choice_ids'])] = true;
                }
                foreach ($guest as $item) {
                    $productId = (int) $item['product_id'];
                    $choiceIds = (string) ($item['choice_ids'] ?? '');
                    $key       = CartLine::makeKey($productId, $choiceIds);
                    if (!isset($products[$productId])) {
                        continue;
                    }
                    if (!isset($existing[$key])) {
                        if (count($existing) >= $maxLines) {
                            continue;       // giỏ của tài khoản đã đủ số dòng tối đa
                        }
                        $existing[$key] = true;
                    }
                    $this->repo->increaseLine($owner, $productId, $choiceIds, (int) $item['quantity'], $item['note'] ?? null, $maxQty);
                }
            });
        }
        if ($cartId !== null) {
            $this->repo->deleteGuestCart($cartId);
        }
        $this->forgetGuestCookie();
        Session::forget(self::SESSION_LEGACY_CART);
        $this->changed();
    }

    /**
     * Kiểm tra và tính giá MỘT dòng món theo đúng luật của giỏ hàng (món còn bán, lựa chọn hợp lệ, số lượng, ghi chú)
     * mà không ghi gì vào giỏ. Dùng cho màn hình Bán tại quầy của trang quản trị.
     *
     * @param array    $choiceIds id các lựa chọn (số nguyên)
     * @param int|null $basePrice giá gốc thay cho products.price (giá riêng của kênh bán); null: dùng giá website
     * @throws ValidationException cùng thông báo như khi thêm vào giỏ
     */
    public function priceSelection(int $productId, array $choiceIds, int $quantity, ?string $note = null, ?int $basePrice = null): CartLine
    {
        $this->assertQuantity($quantity);
        $note      = $this->cleanNote($note);
        $choiceIds = $this->normalizeChoiceIds($choiceIds);

        $product = $this->repo->productsByIds([$productId])[$productId] ?? null;
        if (!$product || $product['status'] === 'hidden') {
            throw new ValidationException('Món này không tồn tại hoặc đã ngừng bán.');
        }
        if ($product['status'] !== 'available') {
            throw new ValidationException('Món "' . $product['name'] . '" đang tạm hết hàng.');
        }
        $groups = $this->repo->optionGroupsByProductIds([$productId])[$productId] ?? [];
        $error  = $this->choiceError($groups, $choiceIds);
        if ($error !== null) {
            throw new ValidationException($product['name'] . ': ' . $error);
        }
        $choiceKey = implode(',', $choiceIds);
        if (strlen($choiceKey) > 255) {
            throw new ValidationException('Lựa chọn không hợp lệ cho món này.');
        }
        if ($basePrice !== null) {
            $product['price'] = $basePrice;
        }
        // Quầy bán theo số món nhân viên thấy trước mặt: không xét "số phần còn bán" của website (D-14 chỉ trừ khi đặt online)
        $product['portion_left'] = null;
        return $this->priceLine(
            CartLine::makeKey($productId, $choiceKey),
            ['product_id' => $productId, 'choice_ids' => $choiceKey, 'quantity' => $quantity, 'note' => $note],
            $product,
            $groups
        );
    }

    // ------------------------------------------------------------------
    // Đọc giỏ
    // ------------------------------------------------------------------

    /**
     * Các dòng trong giỏ, đã tính giá từ CSDL. Món đã ẩn/đã xoá bị loại khỏi giỏ;
     * món tạm hết hoặc có lựa chọn không còn hợp lệ vẫn trả về nhưng available = false.
     *
     * @return CartLine[]
     */
    public function lines(): array
    {
        if ($this->lines !== null) {
            return $this->lines;
        }

        $stored = $this->storedLines();
        $lines  = [];
        if ($stored) {
            $productIds = array_values(array_unique(array_map('intval', array_column($stored, 'product_id'))));
            $products   = $this->repo->productsByIds($productIds);
            $groups     = $this->repo->optionGroupsByProductIds($productIds);

            foreach ($stored as $key => $item) {
                $productId = (int) $item['product_id'];
                $product   = $products[$productId] ?? null;
                if (!$product || $product['status'] === 'hidden') {
                    // Xoá hẳn để dòng không nhìn thấy này không chiếm chỗ trong giới hạn số dòng
                    $this->deleteStored($productId, (string) $item['choice_ids']);
                    continue;
                }
                $lines[] = $this->priceLine((string) $key, $item, $product, $groups[$productId] ?? []);
            }
            // UC-6.4: món đang trong đợt flash sale thì dòng tính giá flash (chỉ giỏ hàng website; quầy không đi qua đây)
            (new FlashSaleService())->applyToLines($lines, Auth::id());
        }

        $this->lines = $lines;
        // Mỗi lần tính lại giỏ thì cập nhật luôn con số ở header
        $count = 0;
        foreach ($lines as $line) {
            $count += $line->quantity;
        }
        Session::set(self::SESSION_COUNT, $count);

        return $lines;
    }

    /** Tạm tính: tổng tiền các dòng còn bán được (chưa gồm phí giao hàng và ưu đãi). */
    public function subtotal(): int
    {
        $sum = 0;
        foreach ($this->lines() as $line) {
            $sum += $line->lineTotal();
        }
        return $sum;
    }

    /** Tổng số lượng món trong giỏ (số trên biểu tượng giỏ hàng). Lấy từ session, chỉ truy vấn khi chưa có. */
    public function count(): int
    {
        $cached = Session::get(self::SESSION_COUNT);
        if (!is_int($cached)) {
            $this->lines();
            $cached = (int) Session::get(self::SESSION_COUNT, 0);
        }
        return $cached;
    }

    /** Có ít nhất một dòng còn bán được thì mới sang bước thanh toán được. */
    public function hasPurchasableLine(): bool
    {
        foreach ($this->lines() as $line) {
            if ($line->available) {
                return true;
            }
        }
        return false;
    }

    // ------------------------------------------------------------------
    // Nơi lưu giỏ: cart_items (tài khoản) hoặc guest_carts / guest_cart_items (khách vãng lai, D-02)
    // ------------------------------------------------------------------

    /**
     * Chủ của giỏ hiện tại: ['user', id tài khoản] hoặc ['guest', id giỏ khách].
     * Khách vãng lai chưa có giỏ: trả về null, hoặc tạo giỏ + cookie khi $create = true.
     *
     * @return array{0: string, 1: int}|null
     */
    private function owner(bool $create = false): ?array
    {
        $userId = Auth::id();
        if ($userId !== null) {
            return ['user', $userId];
        }
        $cartId = $this->guestCartId();
        if ($cartId === null && $create) {
            $cartId = $this->createGuestCart();
        }
        return $cartId === null ? null : ['guest', $cartId];
    }

    /** Id giỏ khách ứng với cookie của trình duyệt này; null nếu chưa có cookie, cookie sai dạng hoặc giỏ đã hết hạn. */
    private function guestCartId(): ?int
    {
        $token = $_COOKIE[self::GUEST_COOKIE] ?? null;
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        if (self::$guest === null || self::$guest['token'] !== $token) {
            self::$guest = [
                'token' => $token,
                'id'    => $this->repo->guestCartId(hash('sha256', $token), date('Y-m-d H:i:s', time() - $this->guestLifetime())),
            ];
        }
        return self::$guest['id'];
    }

    /** Tạo giỏ khách mới: mã ngẫu nhiên nằm trong cookie, CSDL chỉ giữ bản băm. Nhân tiện dọn các giỏ khách đã quá hạn. */
    private function createGuestCart(): int
    {
        $now   = time();
        $token = bin2hex(random_bytes(32));
        $this->repo->purgeGuestCarts(date('Y-m-d H:i:s', $now - $this->guestLifetime()));
        $cartId = $this->repo->createGuestCart(hash('sha256', $token), date('Y-m-d H:i:s', $now));
        self::$guest = ['token' => $token, 'id' => $cartId];
        $this->sendGuestCookie($token, $now + $this->guestLifetime());
        return $cartId;
    }

    /** Số giây giữ giỏ của khách vãng lai kể từ lần đổi cuối (tham số "cart_guest_days", mặc định 30 ngày). */
    private function guestLifetime(): int
    {
        return max(1, Settings::int('cart_guest_days')) * 86400;
    }

    private function sendGuestCookie(string $token, int $expires): void
    {
        if ($token === '') {
            unset($_COOKIE[self::GUEST_COOKIE]);
        } else {
            $_COOKIE[self::GUEST_COOKIE] = $token;      // các lần đọc sau trong cùng request thấy ngay
        }
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        setcookie(self::GUEST_COOKIE, $token, [
            'expires'  => $expires,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function forgetGuestCookie(): void
    {
        if (isset($_COOKIE[self::GUEST_COOKIE])) {
            $this->sendGuestCookie('', time() - 86400);
        }
        self::$guest = null;
    }

    /** Giỏ khách kiểu cũ nằm trong session (trước D-02): chuyển một lần vào giỏ khách trong CSDL. */
    private function adoptLegacySessionCart(): void
    {
        $legacy = Session::get(self::SESSION_LEGACY_CART);
        if ($legacy === null) {
            return;
        }
        Session::forget(self::SESSION_LEGACY_CART);
        if (!is_array($legacy) || !$legacy) {
            return;
        }
        $products = $this->repo->productsByIds(array_values(array_unique(array_map('intval', array_column($legacy, 'product_id')))));
        $owner    = $this->owner(true);
        $maxQty   = self::maxQuantityPerLine();
        foreach (array_slice($legacy, 0, self::maxLines()) as $item) {
            if (is_array($item) && isset($item['product_id'], $item['quantity'], $products[(int) $item['product_id']])) {
                $this->repo->increaseLine(
                    $owner, (int) $item['product_id'], (string) ($item['choice_ids'] ?? ''), max(1, (int) $item['quantity']),
                    isset($item['note']) && is_string($item['note']) ? $item['note'] : null, $maxQty
                );
            }
        }
    }

    /** @return array<string, array{product_id: int, choice_ids: string, quantity: int, note: ?string}> theo khoá dòng */
    private function storedLines(): array
    {
        if (Auth::id() === null) {
            $this->adoptLegacySessionCart();
        }
        $owner = $this->owner();
        if ($owner === null) {
            return [];
        }

        $lines = [];
        foreach ($this->repo->linesOf($owner) as $row) {
            $lines[CartLine::makeKey((int) $row['product_id'], $row['choice_ids'])] = [
                'product_id' => (int) $row['product_id'],
                'choice_ids' => $row['choice_ids'],
                'quantity'   => (int) $row['quantity'],
                'note'       => $row['note'],
            ];
        }
        return $lines;
    }

    private function deleteStored(int $productId, string $choiceIds): void
    {
        $owner = $this->owner();
        if ($owner !== null) {
            $this->repo->deleteLine($owner, $productId, $choiceIds);
        }
    }

    /** Giỏ vừa đổi: bỏ kết quả đã tính và tính lại (kèm con số ở header); giỏ khách thì ghi mốc đổi và gia hạn cookie. */
    private function changed(): void
    {
        if (Auth::id() === null && self::$guest !== null && self::$guest['id'] !== null) {
            $now = time();
            $this->repo->touchGuestCart(self::$guest['id'], date('Y-m-d H:i:s', $now));
            $this->sendGuestCookie(self::$guest['token'], $now + $this->guestLifetime());
        }
        $this->lines = null;
        $this->lines();
    }

    // ------------------------------------------------------------------
    // Tính giá và kiểm tra
    // ------------------------------------------------------------------

    private function priceLine(string $key, array $item, array $product, array $groups): CartLine
    {
        $choiceIds = $item['choice_ids'] === '' ? [] : array_map('intval', explode(',', (string) $item['choice_ids']));

        $line = new CartLine();
        $line->key       = $key;
        $line->productId = (int) $product['id'];
        $line->choiceIds = (string) $item['choice_ids'];
        $line->quantity  = (int) $item['quantity'];
        $line->note      = $item['note'] ?? null;
        $line->name      = $product['name'];
        $line->slug      = $product['slug'];
        $line->imageUrl  = $product['image_url'];

        $unitPrice = (int) $product['price'];
        $counts    = array_count_values($choiceIds);   // id lựa chọn => số phần (id lặp = gọi nhiều phần, D-104)
        foreach ($groups as $group) {
            $names = [];
            foreach ($group['choices'] as $choiceId => $choice) {
                $n = $counts[$choiceId] ?? 0;
                if ($n > 0) {
                    $names[]    = $choice['name'] . ($n > 1 ? ' ×' . $n : '');
                    $unitPrice += $choice['delta'] * $n;
                }
            }
            if ($names) {
                $line->options[] = ['name' => $group['name'], 'value' => implode(', ', $names)];
            }
        }
        $line->unitPrice   = max(0, $unitPrice);
        $line->basePrice   = (int) $product['price'];
        $line->portionLeft = isset($product['portion_left']) ? (int) $product['portion_left'] : null;

        if ($product['status'] !== 'available') {
            $line->available         = false;
            $line->unavailableReason = 'Món này đang tạm hết hàng.';
        } elseif ($line->portionLeft === 0) {
            // Món có giới hạn số phần và đã bán hết (D-14)
            $line->available         = false;
            $line->unavailableReason = 'Món này đã hết phần nên không đặt được.';
        } elseif ($this->choiceError($groups, $choiceIds) !== null) {
            $line->available         = false;
            $line->unavailableReason = 'Tuỳ chọn của món này không còn phục vụ nên không đặt được. Bạn xoá dòng này rồi thêm lại với tuỳ chọn khác nhé.';
        }
        return $line;
    }

    /**
     * Kiểm tra các lựa chọn khách gửi lên so với các nhóm lựa chọn của món.
     *
     * @param array $groups    xem CartRepository::optionGroupsByProductIds()
     * @param int[] $choiceIds
     * @return string|null thông báo lỗi, hoặc null nếu hợp lệ
     */
    private function choiceError(array $groups, array $choiceIds): ?string
    {
        $picked = [];                       // id nhóm => số lựa chọn đã chọn trong nhóm
        foreach ($choiceIds as $choiceId) {
            $found = false;
            foreach ($groups as $optionId => $group) {
                if (!isset($group['choices'][$choiceId])) {
                    continue;
                }
                if (!$group['choices'][$choiceId]['available']) {
                    return 'Lựa chọn "' . $group['choices'][$choiceId]['name'] . '" hiện không còn phục vụ. Vui lòng chọn lại.';
                }
                $picked[$optionId] = ($picked[$optionId] ?? 0) + 1;
                $found = true;
                break;
            }
            if (!$found) {
                // id không thuộc nhóm lựa chọn nào của món này (ví dụ lấy từ món khác)
                return 'Lựa chọn không hợp lệ cho món này.';
            }
        }

        foreach ($groups as $optionId => $group) {
            $n = $picked[$optionId] ?? 0;
            if ($n < $group['min']) {
                return $group['min'] === 1
                    ? 'Vui lòng chọn ' . $group['name'] . '.'
                    : 'Vui lòng chọn ít nhất ' . $group['min'] . ' mục cho "' . $group['name'] . '".';
            }
            if ($n > $group['max']) {
                return 'Chỉ được chọn tối đa ' . $group['max'] . ' mục cho "' . $group['name'] . '".';
            }
        }
        return null;
    }

    private function assertQuantity(int $quantity): void
    {
        $max = self::maxQuantityPerLine();
        if ($quantity > $max) {
            throw new ValidationException('Mỗi món chỉ đặt tối đa ' . $max . ' phần.');
        }
        if ($quantity < 1) {
            throw new ValidationException('Số lượng phải là số nguyên từ 1 đến ' . $max . '.');
        }
    }

    /** @return int[] id lựa chọn, bỏ trùng, sắp tăng dần - để cùng một bộ lựa chọn luôn cho cùng một khoá dòng. */
    /**
     * Ép id lựa chọn về số nguyên dương, sắp tăng dần. Giữ id lặp: mỗi lần lặp là một phần của lựa chọn đó
     * (D-104); nhóm chọn-một mà gửi lặp sẽ bị choiceError() chặn vì vượt số tối đa.
     */
    private function normalizeChoiceIds(array $choiceIds): array
    {
        $ids = [];
        foreach ($choiceIds as $id) {
            if (!is_int($id) || $id < 1) {
                throw new ValidationException('Lựa chọn không hợp lệ cho món này.');
            }
            $ids[] = $id;
        }
        sort($ids);
        return $ids;
    }

    private function cleanNote(?string $note): ?string
    {
        $note = (string) $note;
        if (!mb_check_encoding($note, 'UTF-8')) {
            throw new ValidationException('Ghi chú chứa ký tự không hợp lệ.');
        }
        // Bỏ ký tự điều khiển và khoảng trắng thừa; ghi chú chỉ là một dòng chữ ngắn
        $note = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $note));
        if ($note === '') {
            return null;
        }
        if (mb_strlen($note) > self::MAX_NOTE_LENGTH) {
            throw new ValidationException('Ghi chú tối đa ' . self::MAX_NOTE_LENGTH . ' ký tự.');
        }
        return $note;
    }

    /** @return array{0: int, 1: string}|null [id món, chuỗi id lựa chọn], hoặc null nếu khoá sai dạng */
    private function parseKey(string $lineKey): ?array
    {
        if (!preg_match('/^([1-9]\d{0,9}):((?:[1-9]\d{0,9})(?:,[1-9]\d{0,9})*)?$/', $lineKey, $m)) {
            return null;
        }
        return [(int) $m[1], $m[2] ?? ''];
    }

    private function requireLine(string $lineKey): CartLine
    {
        foreach ($this->lines() as $line) {
            if ($line->key === $lineKey) {
                return $line;
            }
        }
        throw new ValidationException('Món này không còn trong giỏ hàng. Vui lòng tải lại trang.');
    }
}
