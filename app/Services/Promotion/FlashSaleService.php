<?php
namespace App\Services\Promotion;

use App\Core\ValidationException;
use App\Models\CartLine;
use App\Repositories\Promotion\FlashSaleRepository;

/**
 * Flash sale phía khách và phía đơn hàng (UC-6.4, D-18, D-88):
 *  - giá flash hiển thị ở thực đơn, trang món, giỏ hàng, trang thanh toán (offer(), applyToLines());
 *  - giữ suất trong giao dịch tạo đơn (hold(), markHeld());
 *  - trả suất khi đơn huỷ, chuyển suất thành "đã dùng" khi đơn Hoàn tất (releaseOfOrder(), consumeOfOrder()),
 *    gọi từ listener ở config/listeners/qt6_flash_sale.php.
 *
 * Giá flash chỉ áp cho đơn đặt trên website; bán tại quầy và đơn sàn bán theo giá niêm yết (D-28) nên không đi qua lớp này.
 * Một món có giá flash khi: đợt đang trong khung giờ, còn suất, và giá flash thấp hơn giá bán hiện tại của món.
 * Giá flash thay cho giá gốc của món; phụ thu của các lựa chọn (size, topping...) vẫn cộng thêm như thường.
 */
class FlashSaleService
{
    /** @var array<int, array>|null Món của các đợt đang chạy, theo id món; đọc một lần cho mỗi request. */
    private static ?array $running = null;

    /** Ghi chú dòng giỏ: đợt vẫn chạy nhưng món đã hết suất nên dòng tính giá thường. */
    public const SOLD_OUT_NOTE = 'Món này vừa hết suất giá flash nên dòng này tính giá thường.';
    /** Ghi chú dòng giỏ: đợt của món vừa kết thúc nên dòng tính giá thường. */
    public const ENDED_NOTE = 'Đợt flash sale của món này vừa kết thúc nên dòng này tính giá thường.';
    /** Đầu câu ghi chú "đã mua đủ giới hạn": dòng này được phép đặt giá thường (assertStillFlash() bỏ qua). */
    private const LIMIT_REACHED_PREFIX = 'Bạn đã mua đủ ';
    /** Đợt kết thúc trong khoảng này (giây) vẫn được coi là "vừa kết thúc" để giải thích trong giỏ. */
    private const JUST_ENDED_WINDOW = 2 * 3600;

    private FlashSaleRepository $repo;

    public function __construct(?FlashSaleRepository $repo = null)
    {
        $this->repo = $repo ?? new FlashSaleRepository();
    }

    /** Bỏ kết quả đã đọc (sau khi số suất vừa đổi trong request này, hoặc trong kịch bản kiểm thử). */
    public static function resetCache(): void
    {
        self::$running = null;
    }

    /** @return array<int, array> món của các đợt đang chạy lúc này, theo id món (xem FlashSaleRepository::runningItems()) */
    public function running(): array
    {
        if (self::$running === null) {
            self::$running = $this->repo->runningItems(date('Y-m-d H:i:s'));
        }
        return self::$running;
    }

    // ------------------------------------------------------------------
    // Hiển thị cho khách (UC-6.4 bước 3)
    // ------------------------------------------------------------------

    /**
     * Món của các đợt chưa bắt đầu (đợt sớm nhất trước), kèm tên, đường dẫn, giá thường của món: cho trang Khuyến mãi.
     *
     * @return array<int, array> xem FlashSaleRepository::upcomingItems()
     */
    public function upcoming(): array
    {
        return $this->repo->upcomingItems(date('Y-m-d H:i:s'));
    }

    /**
     * Món của các đợt đang chạy kèm tên, đường dẫn, giá thường của món: cho trang Khuyến mãi (UC-6.6 bước 3).
     *
     * @return array<int, array> xem FlashSaleRepository::runningItemsWithProduct()
     */
    public function runningList(): array
    {
        return $this->repo->runningItemsWithProduct(date('Y-m-d H:i:s'));
    }

    /** Chữ đếm ngược tới giờ bắt đầu: "bắt đầu sau 01:20:00" (cùng dạng với /js/flash-sale.js). */
    public static function startCountdownText(int $secondsLeft): string
    {
        if ($secondsLeft <= 0) {
            return 'đã bắt đầu';
        }
        return 'bắt đầu sau ' . self::duration($secondsLeft);
    }

    /** "2 ngày 03:12:10" hoặc "03:12:10". */
    public static function duration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $days    = intdiv($seconds, 86400);
        return ($days > 0 ? $days . ' ngày ' : '')
            . sprintf('%02d:%02d:%02d', intdiv($seconds % 86400, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    /**
     * Giá flash đang áp cho một món để hiện ở thẻ món / trang món; null nếu lúc này món bán giá thường
     * (ngoài khung giờ, đã hết suất, hoặc giá flash không thấp hơn giá bán hiện tại).
     *
     * @param int $regularPrice giá bán thường hiện tại của món (products.price)
     * @return array{item_id: int, price: int, regular_price: int, remaining: int, limit: ?int, ends_at: string,
     *               ends_ts: int, sale_name: string, percent: int}|null
     */
    public static function offer(int $productId, int $regularPrice): ?array
    {
        try {
            $item = (new self())->running()[$productId] ?? null;
        } catch (\Throwable $e) {
            // Trang thực đơn không được hỏng vì phần flash sale; lúc đặt hàng CheckoutService tính lại từ đầu
            error_log('[flash-sale] Không đọc được đợt đang chạy: ' . $e->getMessage());
            return null;
        }
        if ($item === null || $item['remaining'] <= 0 || $item['flash_price'] <= 0 || $item['flash_price'] >= $regularPrice) {
            return null;
        }
        return [
            'item_id'       => $item['id'],
            'price'         => $item['flash_price'],
            'regular_price' => $regularPrice,
            'remaining'     => $item['remaining'],
            'limit'         => $item['per_customer_limit'],
            'ends_at'       => $item['ends_at'],
            'ends_ts'       => (int) strtotime($item['ends_at']),
            'sale_name'     => $item['sale_name'],
            'percent'       => (int) floor(($regularPrice - $item['flash_price']) * 100 / $regularPrice),
        ];
    }

    /** Đăng ký file JS đếm ngược với layout, một lần mỗi request (gọi từ partial hiển thị giá flash). */
    public static function registerAssets(): void
    {
        static $done = false;
        if (!$done) {
            $done = true;
            page_meta(['js' => ['/js/flash-sale.js']]);
        }
    }

    /** Chữ đếm ngược lúc dựng trang: "kết thúc sau 2 ngày 03:12:10" (cùng dạng với /js/flash-sale.js). */
    public static function countdownText(int $secondsLeft): string
    {
        if ($secondsLeft <= 0) {
            return 'đã kết thúc';
        }
        return 'kết thúc sau ' . self::duration($secondsLeft);
    }

    /**
     * Áp giá flash vào các dòng giỏ đã tính giá thường (gọi từ CartService::lines(), không gọi cho đơn tại quầy).
     * Dòng được giá flash: unitPrice đổi sang giá flash (+ phụ thu lựa chọn), flashItemId trỏ tới món của đợt.
     * Dòng có vấn đề (đặt quá số suất còn lại, quá giới hạn mỗi khách) vẫn hiện giá flash kèm flashNote; lúc đặt hàng
     * hold() sẽ từ chối cả dòng (D-18). Khách đã mua đủ giới hạn thì dòng tính giá thường, kèm flashNote giải thích.
     *
     * @param CartLine[] $lines
     * @param int|null   $userId khách đang đăng nhập (null: khách vãng lai, chưa xét giới hạn mỗi khách)
     */
    public function applyToLines(array $lines, ?int $userId): void
    {
        if (!$lines) {
            return;
        }
        $running = $this->running();

        $wanted = [];       // id món flash => tổng số lượng của mọi dòng cùng món
        $missed = [];       // id món không còn đợt nào đang chạy: có thể đợt vừa kết thúc
        foreach ($lines as $line) {
            if (!$line->available) {
                continue;
            }
            $item = $running[$line->productId] ?? null;
            if ($item === null) {
                $missed[$line->productId] = true;
            } elseif ($this->priceApplies($item, $line)) {
                $wanted[$item['id']] = ($wanted[$item['id']] ?? 0) + $line->quantity;
            } elseif ($item['remaining'] <= 0 && $item['flash_price'] > 0 && $item['flash_price'] < $line->basePrice) {
                // Đợt vẫn chạy nhưng đã hết suất: dòng tính giá thường, nói rõ cho khách biết vì sao
                $line->flashNote = self::SOLD_OUT_NOTE;
            }
        }
        if ($missed) {
            $this->noteJustEnded($lines, array_keys($missed));
        }
        if (!$wanted) {
            return;
        }
        $bought = $userId === null ? [] : $this->repo->boughtByUser($userId, array_keys($wanted));

        foreach ($lines as $line) {
            $item = $running[$line->productId] ?? null;
            if (!$line->available || $item === null || !isset($wanted[$item['id']]) || !$this->priceApplies($item, $line)) {
                continue;
            }
            $limit  = $item['per_customer_limit'];
            $mine   = $bought[$item['id']] ?? 0;
            $total  = $wanted[$item['id']];
            if ($limit !== null && $mine >= $limit) {
                // Khách đã mua đủ số suất của mình: dòng này tính giá thường, không giữ suất
                $line->flashNote = self::LIMIT_REACHED_PREFIX . $limit . ' suất giá flash của món này nên dòng này tính giá thường.';
                continue;
            }
            $line->flashItemId      = $item['id'];
            $line->regularUnitPrice = $line->unitPrice;
            $line->unitPrice        = max(0, $line->unitPrice - $line->basePrice + $item['flash_price']);
            $line->flashRemaining   = $item['remaining'];
            $line->flashEndsAt      = $item['ends_at'];
            if ($limit !== null && $mine + $total > $limit) {
                $line->flashNote = $userId === null
                    ? 'Mỗi khách chỉ mua tối đa ' . $limit . ' suất giá flash; phần vượt sẽ bị từ chối khi đặt.'
                    : $this->limitMessage($limit, $mine, null) . ' Bạn giảm còn ' . max(0, $limit - $mine) . ' phần để giữ giá flash.';
            } elseif ($total > $item['remaining']) {
                $line->flashNote = 'Chỉ còn ' . $item['remaining'] . ' suất giá flash. Bạn giảm số lượng trước khi đặt nhé.';
            }
        }
    }

    /**
     * Dòng giỏ của món vừa hết đợt flash (đợt kết thúc trong JUST_ENDED_WINDOW giây gần đây, giá flash thấp hơn giá gốc):
     * ghi chú cho khách biết dòng đã về giá thường. Chỉ là lời giải thích, đọc lỗi thì bỏ qua.
     *
     * @param CartLine[] $lines
     * @param int[]      $productIds món không còn đợt nào đang chạy
     */
    private function noteJustEnded(array $lines, array $productIds): void
    {
        try {
            $now   = time();
            $ended = $this->repo->endedItems($productIds, date('Y-m-d H:i:s', $now - self::JUST_ENDED_WINDOW), date('Y-m-d H:i:s', $now));
        } catch (\Throwable $e) {
            error_log('[flash-sale] Không đọc được đợt vừa kết thúc: ' . $e->getMessage());
            return;
        }
        foreach ($lines as $line) {
            $item = $ended[$line->productId] ?? null;
            if ($line->available && $line->flashNote === null && $item !== null && $item['flash_price'] < $line->basePrice) {
                $line->flashNote = self::ENDED_NOTE;
            }
        }
    }

    /** Món của đợt có đang cho dòng này giá flash không: còn suất và giá flash thấp hơn giá gốc hiện tại của món. */
    private function priceApplies(array $item, CartLine $line): bool
    {
        return $item['remaining'] > 0 && $item['flash_price'] > 0 && $item['flash_price'] < $line->basePrice;
    }

    // ------------------------------------------------------------------
    // Lúc đặt hàng (UC-6.4 bước 5-6, TT-6.4)
    // ------------------------------------------------------------------

    /**
     * Các món đang được giá flash trong danh sách dòng: id món => id món của đợt. CheckoutService nhớ kết quả này mỗi lần
     * dựng trang thanh toán, để lúc đặt biết khách đã thấy giá flash của món nào.
     *
     * @param CartLine[] $lines
     * @return array<int, int>
     */
    public function flashProducts(array $lines): array
    {
        $map = [];
        foreach ($lines as $line) {
            if ($line->available && $line->flashItemId !== null) {
                $map[$line->productId] = $line->flashItemId;
            }
        }
        return $map;
    }

    /**
     * Khách đã thấy giá flash của một món ở trang thanh toán mà lúc đặt món đó không còn giá flash (vừa hết suất hoặc đợt
     * vừa kết thúc): không tự đổi sang giá thường, báo để khách xem lại rồi đặt lại (UC-6.4 luồng phụ bước 5).
     *
     * @param CartLine[]      $lines dòng của đơn, vừa tính giá lại
     * @param array<int, int> $seen  kết quả flashProducts() của lần xem trang thanh toán gần nhất
     * @throws ValidationException
     */
    public function assertStillFlash(array $lines, array $seen): void
    {
        if (!$seen) {
            return;
        }
        $running = $this->running();
        foreach ($lines as $line) {
            if (!$line->available || $line->flashItemId !== null || !isset($seen[$line->productId])) {
                continue;
            }
            // Đã mua đủ giới hạn từ các đơn trước: dòng tính giá thường và khách vẫn đặt được (UC-6.4 luồng phụ)
            if ($line->flashNote !== null && str_starts_with($line->flashNote, self::LIMIT_REACHED_PREFIX)) {
                continue;
            }
            $item = $running[$line->productId] ?? null;
            throw new ValidationException($item !== null && $item['remaining'] <= 0
                ? $this->soldOutMessage($line->name, $line->unitPrice)
                : $this->endedMessage($line->name, $line->unitPrice));
        }
    }

    /**
     * Giữ suất cho các dòng giá flash của đơn sắp tạo, trong giao dịch tạo đơn: khoá dòng món của đợt, kiểm tra còn trong
     * khung giờ, giới hạn mỗi khách rồi tới số suất, sau đó tăng số suất đang giữ bằng lệnh có điều kiện.
     * Không giữ được thì ném lỗi: cả đơn không được tạo, giỏ giữ nguyên, giá không tự đổi sang giá thường.
     *
     * @param CartLine[] $lines dòng của đơn (đã qua applyToLines())
     * @return array<int, int> id món => id món của đợt đã giữ suất (truyền cho markHeld() sau khi ghi các dòng đơn)
     * @throws ValidationException
     */
    public function hold(array $lines, int $userId): array
    {
        $wanted = [];       // id món của đợt => [quantity, product_id, name, regular]
        foreach ($lines as $line) {
            if (!$line->available || $line->flashItemId === null) {
                continue;
            }
            $id = $line->flashItemId;
            if (!isset($wanted[$id])) {
                $wanted[$id] = ['quantity' => 0, 'product_id' => $line->productId, 'name' => $line->name, 'regular' => (int) $line->regularUnitPrice];
            }
            $wanted[$id]['quantity'] += $line->quantity;
        }
        if (!$wanted) {
            return [];
        }
        ksort($wanted);
        $items  = $this->repo->lockItems(array_keys($wanted));
        $bought = $this->repo->boughtByUser($userId, array_keys($wanted));
        $now    = date('Y-m-d H:i:s');

        $held = [];
        foreach ($wanted as $id => $want) {
            $item = $items[$id] ?? null;
            if ($item === null || $item['product_id'] !== $want['product_id'] || $now < $item['starts_at'] || $now >= $item['ends_at']) {
                throw new ValidationException($this->endedMessage($want['name'], $want['regular']));
            }
            $limit = $item['per_customer_limit'];
            $mine  = $bought[$id] ?? 0;
            if ($limit !== null && $mine + $want['quantity'] > $limit) {
                throw new ValidationException($this->limitMessage($limit, $mine, $want['name']) . ' Bạn giảm số lượng rồi đặt lại nhé.');
            }
            if ($item['remaining'] <= 0) {
                throw new ValidationException($this->soldOutMessage($want['name'], $want['regular']));
            }
            if ($want['quantity'] > $item['remaining']) {
                throw new ValidationException(
                    'Chỉ còn ' . $item['remaining'] . ' suất giá flash của món "' . $want['name'] . '". Bạn giảm số lượng rồi đặt lại nhé.'
                );
            }
            if (!$this->repo->hold($id, $want['quantity'])) {
                throw new ValidationException($this->soldOutMessage($want['name'], $want['regular']));
            }
            $held[$want['product_id']] = $id;
        }
        self::resetCache();
        return $held;
    }

    /**
     * Ghi dấu giữ suất lên các dòng của đơn vừa tạo.
     *
     * @param array<int, int> $held kết quả của hold()
     */
    public function markHeld(int $orderId, array $held): void
    {
        foreach ($held as $productId => $itemId) {
            $this->repo->markHeld($orderId, (int) $productId, (int) $itemId);
        }
    }

    // ------------------------------------------------------------------
    // Vòng đời đơn (UC-6.4 bước 7, D-88)
    // ------------------------------------------------------------------

    /**
     * Đơn huỷ trước khi hoàn tất: trả các suất flash đơn còn giữ. Dấu giữ trên dòng đơn được xoá trong cùng giao dịch
     * nên gọi lặp không trả hai lần.
     *
     * @return int tổng số suất vừa trả
     */
    public function releaseOfOrder(int $orderId): int
    {
        $released = 0;
        foreach ($this->repo->heldLinesOfOrder($orderId) as $line) {
            $this->repo->release($line['item_id'], $line['held']);
            $this->repo->clearHeld($line['id']);
            $released += $line['held'];
        }
        if ($released > 0) {
            self::resetCache();
        }
        return $released;
    }

    /**
     * Đơn Hoàn tất (kể cả COD): các suất còn giữ chuyển thành đã dùng, không quay lại khả dụng.
     *
     * @return int tổng số suất vừa chuyển
     */
    public function consumeOfOrder(int $orderId): int
    {
        $used = 0;
        foreach ($this->repo->heldLinesOfOrder($orderId) as $line) {
            $this->repo->consume($line['item_id'], $line['held']);
            $this->repo->clearHeld($line['id']);
            $used += $line['held'];
        }
        if ($used > 0) {
            self::resetCache();
        }
        return $used;
    }

    // ------------------------------------------------------------------
    // Câu báo
    // ------------------------------------------------------------------

    private function soldOutMessage(string $name, int $currentPrice): string
    {
        return 'Món "' . $name . '" vừa hết suất giá flash. Giá hiện tại là ' . money($currentPrice) . '. Bạn xem lại đơn rồi đặt lại nhé.';
    }

    private function endedMessage(string $name, int $currentPrice): string
    {
        return 'Giá flash của món "' . $name . '" vừa kết thúc. Giá hiện tại là ' . money($currentPrice) . '. Bạn xem lại đơn rồi đặt lại nhé.';
    }

    /** "Mỗi khách chỉ mua tối đa n suất…"; $name null: câu ngắn hiện ngay dưới dòng món trong giỏ. */
    private function limitMessage(int $limit, int $bought, ?string $name): string
    {
        return 'Mỗi khách chỉ mua tối đa ' . $limit . ' suất giá flash' . ($name === null ? ' của món này' : ' của món "' . $name . '"')
            . ($bought > 0 ? ' (bạn đã mua ' . $bought . ' suất).' : '.');
    }
}
