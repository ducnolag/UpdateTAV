<?php
namespace App\Services\Order;

use App\Core\Auth;
use App\Core\Session;
use App\Core\ValidationException;
use App\Models\CartLine;
use App\Repositories\Order\CartRepository;

/**
 * Nghiệp vụ giỏ hàng. Khách chưa đăng nhập: giỏ nằm trong session; thành viên: bảng cart_items.
 * Nơi gọi (controller, view) không cần biết giỏ đang lưu ở đâu.
 *
 * Giỏ KHÔNG lưu giá: mỗi lần hiển thị hay tính tổng, giá được lấy lại từ CSDL
 * (giá món + phụ thu của các lựa chọn), nên người dùng không thể tự sửa giá.
 */
class CartService
{
    public const MAX_QUANTITY_PER_LINE = 50;
    public const MAX_LINES             = 50;
    private const MAX_NOTE_LENGTH      = 255;

    private const SESSION_CART  = 'cart';        // giỏ của khách: [khoá dòng => product_id, choice_ids, quantity, note]
    private const SESSION_COUNT = 'cart_count';  // tổng số lượng hiển thị ở header, lưu sẵn để trang thường không phải truy vấn giỏ

    private CartRepository $repo;
    /** @var CartLine[]|null Các dòng đã tính giá trong request này. */
    private ?array $lines = null;

    public function __construct(?CartRepository $repo = null)
    {
        $this->repo = $repo ?? new CartRepository();
    }

    // ------------------------------------------------------------------
    // Thay đổi giỏ
    // ------------------------------------------------------------------

    /**
     * Thêm món vào giỏ; cùng món cùng lựa chọn thì cộng dồn số lượng.
     *
     * @param array $choiceIds id các lựa chọn (product_option_choices) khách đã chọn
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

        if ($current === 0 && count($stored) >= self::MAX_LINES) {
            throw new ValidationException('Giỏ hàng chỉ chứa tối đa ' . self::MAX_LINES . ' dòng món. Vui lòng xoá bớt trước khi thêm món mới.');
        }
        if ($current + $quantity > self::MAX_QUANTITY_PER_LINE) {
            throw new ValidationException(
                'Mỗi món chỉ đặt tối đa ' . self::MAX_QUANTITY_PER_LINE . ' phần (trong giỏ đang có ' . $current . ').'
            );
        }

        $userId = Auth::id();
        if ($userId === null) {
            $stored[$key] = [
                'product_id' => $productId,
                'choice_ids' => $choiceKey,
                'quantity'   => $current + $quantity,
                'note'       => $note ?? ($stored[$key]['note'] ?? null),
            ];
            Session::set(self::SESSION_CART, $stored);
        } else {
            $this->repo->increaseLine($userId, $productId, $choiceKey, $quantity, $note, self::MAX_QUANTITY_PER_LINE);
        }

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

        $userId = Auth::id();
        if ($userId === null) {
            $stored = $this->storedLines();
            $stored[$lineKey]['quantity'] = $quantity;
            Session::set(self::SESSION_CART, $stored);
        } else {
            $this->repo->setQuantity($userId, $line->productId, $line->choiceIds, $quantity);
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
        $this->deleteStored($lineKey, $parsed[0], $parsed[1]);
        $this->changed();
    }

    public function clear(): void
    {
        $userId = Auth::id();
        if ($userId === null) {
            Session::forget(self::SESSION_CART);
        } else {
            $this->repo->clear($userId);
        }
        $this->changed();
    }

    /**
     * Gộp giỏ lúc còn là khách vào giỏ của thành viên; gọi ngay sau khi đăng nhập thành công.
     * Trùng dòng thì cộng số lượng (không quá mức tối đa), sau đó xoá giỏ trong session.
     */
    public function mergeGuestCartIntoUser(int $userId): void
    {
        $guest = Session::get(self::SESSION_CART, []);
        if (is_array($guest) && $guest) {
            // Món đã bị xoá khỏi CSDL thì bỏ qua, nếu không khoá ngoại sẽ làm hỏng cả lần gộp
            $products = $this->repo->productsByIds(array_values(array_unique(array_map('intval', array_column($guest, 'product_id')))));

            // Giao dịch: hoặc gộp đủ mọi dòng, hoặc không gộp dòng nào
            $this->repo->transaction(function () use ($userId, $guest, $products): void {
                $existing = [];
                foreach ($this->repo->linesOfUser($userId) as $row) {
                    $existing[CartLine::makeKey((int) $row['product_id'], $row['choice_ids'])] = true;
                }
                foreach ($guest as $item) {
                    $productId = (int) $item['product_id'];
                    $choiceIds = (string) $item['choice_ids'];
                    $key       = CartLine::makeKey($productId, $choiceIds);
                    if (!isset($products[$productId])) {
                        continue;
                    }
                    if (!isset($existing[$key])) {
                        if (count($existing) >= self::MAX_LINES) {
                            continue;       // giỏ của thành viên đã đủ số dòng tối đa
                        }
                        $existing[$key] = true;
                    }
                    $this->repo->increaseLine(
                        $userId, $productId, $choiceIds, (int) $item['quantity'], $item['note'] ?? null, self::MAX_QUANTITY_PER_LINE
                    );
                }
            });
        }
        Session::forget(self::SESSION_CART);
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
                    $this->deleteStored((string) $key, $productId, (string) $item['choice_ids']);
                    continue;
                }
                $lines[] = $this->priceLine((string) $key, $item, $product, $groups[$productId] ?? []);
            }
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
    // Nơi lưu giỏ: session (khách) hoặc CSDL (thành viên)
    // ------------------------------------------------------------------

    /** @return array<string, array{product_id: int, choice_ids: string, quantity: int, note: ?string}> theo khoá dòng */
    private function storedLines(): array
    {
        $userId = Auth::id();
        if ($userId === null) {
            $cart = Session::get(self::SESSION_CART, []);
            return is_array($cart) ? $cart : [];
        }

        $lines = [];
        foreach ($this->repo->linesOfUser($userId) as $row) {
            $lines[CartLine::makeKey((int) $row['product_id'], $row['choice_ids'])] = [
                'product_id' => (int) $row['product_id'],
                'choice_ids' => $row['choice_ids'],
                'quantity'   => (int) $row['quantity'],
                'note'       => $row['note'],
            ];
        }
        return $lines;
    }

    private function deleteStored(string $key, int $productId, string $choiceIds): void
    {
        $userId = Auth::id();
        if ($userId === null) {
            $cart = Session::get(self::SESSION_CART, []);
            if (is_array($cart)) {
                unset($cart[$key]);
                Session::set(self::SESSION_CART, $cart);
            }
        } else {
            $this->repo->deleteLine($userId, $productId, $choiceIds);
        }
    }

    /** Giỏ vừa đổi: bỏ kết quả đã tính và tính lại (kèm con số ở header). */
    private function changed(): void
    {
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
        foreach ($groups as $group) {
            $names = [];
            foreach ($group['choices'] as $choiceId => $choice) {
                if (in_array($choiceId, $choiceIds, true)) {
                    $names[]    = $choice['name'];
                    $unitPrice += $choice['delta'];
                }
            }
            if ($names) {
                $line->options[] = ['name' => $group['name'], 'value' => implode(', ', $names)];
            }
        }
        $line->unitPrice = max(0, $unitPrice);

        if ($product['status'] !== 'available') {
            $line->available         = false;
            $line->unavailableReason = 'Món này đang tạm hết hàng.';
        } elseif ($this->choiceError($groups, $choiceIds) !== null) {
            $line->available         = false;
            $line->unavailableReason = 'Lựa chọn của món này đã thay đổi. Vui lòng xoá và thêm lại món.';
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
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY_PER_LINE) {
            throw new ValidationException('Số lượng phải là số nguyên từ 1 đến ' . self::MAX_QUANTITY_PER_LINE . '.');
        }
    }

    /** @return int[] id lựa chọn, bỏ trùng, sắp tăng dần - để cùng một bộ lựa chọn luôn cho cùng một khoá dòng. */
    private function normalizeChoiceIds(array $choiceIds): array
    {
        $ids = [];
        foreach ($choiceIds as $id) {
            if (!is_int($id) || $id < 1) {
                throw new ValidationException('Lựa chọn không hợp lệ cho món này.');
            }
            $ids[$id] = $id;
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
