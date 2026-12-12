<?php
namespace App\Services\Promotion;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Repositories\Promotion\FlashSaleRepository;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;

/**
 * Chủ tiệm quản lý đợt flash sale (UC-6.4 bước 1-2): tên, giờ bắt đầu / kết thúc, các món kèm giá flash, số suất và
 * giới hạn mỗi khách. Quy tắc kiểm tra khi lưu:
 *  - giá flash > 0 và nhỏ hơn giá bán thường của món; số suất >= 1;
 *  - một món không nằm trong hai đợt chồng giờ;
 *  - món mới đưa vào đợt phải đang bán;
 *  - đợt đã có khách đặt: không giảm số suất xuống dưới số đã giữ + đã dùng, không bỏ món đã có đơn, không xoá đợt
 *    (muốn dừng sớm thì sửa giờ kết thúc);
 *  - đợt có lịch lặp: các đợt sẽ mở theo lịch cũng không chồng giờ với đợt khác có cùng món (xét trong một năm tới).
 */
class AdminFlashSaleService
{
    public const STATES = [
        'upcoming' => 'Chưa bắt đầu',
        'running'  => 'Đang chạy',
        'ended'    => 'Đã kết thúc',
    ];

    private const MAX_QUANTITY = 100000;
    public const MAX_ITEMS     = 50;

    /** Câu báo giờ kết thúc không sau giờ bắt đầu (update() nối thêm gợi ý khi đợt chưa bắt đầu). */
    private const END_BEFORE_START = 'Giờ kết thúc phải sau giờ bắt đầu.';

    private FlashSaleRepository $repo;
    private ?RecurringPromotionService $recurring;

    public function __construct(?FlashSaleRepository $repo = null, ?RecurringPromotionService $recurring = null)
    {
        $this->repo      = $repo ?? new FlashSaleRepository();
        $this->recurring = $recurring;
    }

    private function recurring(): RecurringPromotionService
    {
        return $this->recurring ??= new RecurringPromotionService();
    }

    /** Lịch lặp của các đợt (chỉ đợt mới nhất của mỗi chuỗi mang lịch), theo id đợt. */
    public function schedules(array $sales): array
    {
        return $this->recurring()->forTargets('flash_sale', array_map(static fn (array $s): int => (int) $s['id'], $sales));
    }

    public function schedule(int $id): ?array
    {
        return $this->recurring()->forTarget('flash_sale', $id);
    }

    /** @return array<int, array> mọi đợt kèm số món, số suất và trạng thái ('state') */
    public function all(): array
    {
        $now = date('Y-m-d H:i:s');
        return array_map(static function (array $sale) use ($now): array {
            $sale['state'] = self::state($sale, $now);
            return $sale;
        }, $this->repo->allSales());
    }

    /** @return array{sale: array, items: array<int, array>}|null */
    public function find(int $id): ?array
    {
        $sale = $this->repo->findSale($id);
        if ($sale === null) {
            return null;
        }
        $sale['state'] = self::state($sale, date('Y-m-d H:i:s'));
        return ['sale' => $sale, 'items' => array_values($this->repo->itemsOfSale($id))];
    }

    /** @return array<int, array> món chưa ẩn để chọn vào đợt */
    public function productChoices(): array
    {
        return $this->repo->productChoices();
    }

    /**
     * Món đang nằm trong một đợt khác đang chạy hoặc sắp chạy, để ô chọn món ghi chú "(đang trong đợt X đến …)".
     *
     * @return array<int, array{sale_name: string, starts_at: string, ends_at: string}> theo id món
     */
    public function busyProducts(?int $exceptSaleId): array
    {
        return $this->repo->busyProducts(date('Y-m-d H:i:s'), $exceptSaleId);
    }

    public function busyWindows(?int $exceptSaleId): array
    {
        return $this->repo->busyWindows($exceptSaleId);
    }

    /** "bắt đầu sau 2 ngày 03:00:00" / "kết thúc sau 01:20:00" / "" (đã kết thúc) cho dòng dưới huy hiệu trạng thái. */
    public static function timeLeftText(array $sale, int $now): string
    {
        $state = $sale['state'] ?? self::state($sale, date('Y-m-d H:i:s', $now));
        if ($state === 'upcoming') {
            return FlashSaleService::startCountdownText((int) strtotime($sale['starts_at']) - $now);
        }
        if ($state === 'running') {
            return FlashSaleService::countdownText((int) strtotime($sale['ends_at']) - $now);
        }
        return '';
    }

    /** Trạng thái của đợt theo giờ: 'upcoming' | 'running' | 'ended'. */
    public static function state(array $sale, string $now): string
    {
        if ($now < $sale['starts_at']) {
            return 'upcoming';
        }
        return $now < $sale['ends_at'] ? 'running' : 'ended';
    }

    public function create(array $input): int
    {
        $data = $this->validate($input);
        if ($data['ends_at'] <= date('Y-m-d H:i:s')) {
            throw new ValidationException('Giờ kết thúc phải sau thời điểm hiện tại.');
        }
        $repeat = RecurringPromotionService::parse($input, $data['starts_at'], $data['ends_at']);
        $id = $this->repo->transaction(function () use ($data, $repeat): int {
            $products = $this->checkItems($data, null, []);
            $this->recurring()->assertFlashNoClash(array_map(static fn (array $p): string => $p['name'], $products),
                $data['starts_at'], $data['ends_at'], $repeat, null);
            $saleId = $this->repo->insertSale($data['name'], $data['starts_at'], $data['ends_at'], Auth::id());
            foreach ($data['items'] as $item) {
                $this->repo->insertItem($saleId, $item['product_id'], $item['flash_price'], $item['quantity'], $item['limit']);
            }
            $this->recurring()->save('flash_sale', $saleId, $repeat, $data['starts_at'], $data['ends_at']);
            return $saleId;
        });
        FlashSaleService::resetCache();
        ActivityLog::record('flash_sale.create', 'flash_sale', $id, $data['name'] . ' (' . count($data['items']) . ' món'
            . ($repeat ? '; ' . RecurringPromotionService::describe($repeat) : '') . ')');
        return $id;
    }

    public function update(int $id, array $input): void
    {
        try {
            $data = $this->validate($input);
        } catch (ValidationException $e) {
            // Đợt chưa bắt đầu mà chủ tiệm kéo giờ kết thúc về trước giờ bắt đầu (thường là để "dừng" đợt): chỉ cách đúng
            $sale = $e->getMessage() === self::END_BEFORE_START ? $this->repo->findSale($id) : null;
            if ($sale !== null && self::state($sale, date('Y-m-d H:i:s')) === 'upcoming') {
                throw new ValidationException(self::END_BEFORE_START
                    . ' Đợt này chưa bắt đầu nên không cần dừng: muốn huỷ đợt thì bấm Xoá ở danh sách, hoặc dời giờ bắt đầu sớm hơn giờ kết thúc.');
            }
            throw $e;
        }
        $repeat = RecurringPromotionService::parse($input, $data['starts_at'], $data['ends_at']);
        $this->repo->transaction(function () use ($id, $data, $repeat): void {
            // Khoá món trước (cả món sắp bỏ khỏi đợt) rồi mới tới đợt và món của đợt: cùng thứ tự với lúc khách đặt hàng,
            // nên lưu đợt và giữ suất không chờ chéo nhau
            $this->repo->lockProducts(array_merge(array_column($data['items'], 'product_id'), array_keys($this->repo->itemsOfSale($id))));
            if ($this->repo->findSale($id, true) === null) {
                throw new ValidationException('Đợt flash sale không tồn tại hoặc đã bị xoá.');
            }
            $current = $this->repo->itemsOfSale($id, true);      // theo id món
            $products = $this->checkItems($data, $id, $current);
            $this->recurring()->assertFlashNoClash(array_map(static fn (array $p): string => $p['name'], $products),
                $data['starts_at'], $data['ends_at'], $repeat, $id);

            $keep = [];
            foreach ($data['items'] as $item) {
                $old = $current[$item['product_id']] ?? null;
                $keep[$item['product_id']] = true;
                if ($old === null) {
                    $this->repo->insertItem($id, $item['product_id'], $item['flash_price'], $item['quantity'], $item['limit']);
                    continue;
                }
                $taken = (int) $old['held_qty'] + (int) $old['used_qty'];
                if ($item['quantity'] < $taken) {
                    throw new ValidationException(
                        'Số suất của món "' . $old['product_name'] . '" không được nhỏ hơn số suất đã giữ và đã dùng (' . $taken . ').'
                    );
                }
                $this->repo->updateItem((int) $old['id'], $item['flash_price'], $item['quantity'], $item['limit']);
            }
            foreach ($current as $productId => $old) {
                if (isset($keep[$productId])) {
                    continue;
                }
                if ($this->repo->itemHasOrders((int) $old['id'])) {
                    throw new ValidationException('Món "' . $old['product_name'] . '" đã có khách đặt theo giá flash nên không bỏ khỏi đợt được.');
                }
                $this->repo->deleteItem((int) $old['id']);
            }
            $this->repo->updateSale($id, $data['name'], $data['starts_at'], $data['ends_at']);
            $this->recurring()->save('flash_sale', $id, $repeat, $data['starts_at'], $data['ends_at']);
        });
        FlashSaleService::resetCache();
        ActivityLog::record('flash_sale.update', 'flash_sale', $id, $data['name'] . ($repeat ? ' (' . RecurringPromotionService::describe($repeat) . ')' : ''));
    }

    /**
     * Dừng đợt đang chạy ngay lúc này: giờ kết thúc = bây giờ (UC-6.4: muốn dừng đợt thì sửa giờ kết thúc).
     * Đơn đã đặt giữ nguyên giá flash và suất đã giữ; giỏ của khách về giá thường từ lần tải trang kế tiếp.
     */
    public function stop(int $id): string
    {
        $now  = date('Y-m-d H:i:s');
        $name = $this->repo->transaction(function () use ($id, $now): string {
            // Cùng thứ tự khoá với lúc khách đặt hàng: món -> đợt
            $this->repo->lockProducts(array_keys($this->repo->itemsOfSale($id)));
            $sale = $this->repo->findSale($id, true);
            if ($sale === null) {
                throw new ValidationException('Đợt flash sale không tồn tại hoặc đã bị xoá.');
            }
            $state = self::state($sale, $now);
            if ($state === 'ended') {
                throw new ValidationException('Đợt "' . $sale['name'] . '" đã kết thúc rồi, không cần dừng nữa.');
            }
            if ($state === 'upcoming') {
                throw new ValidationException('Đợt "' . $sale['name'] . '" chưa bắt đầu nên không cần dừng: muốn huỷ đợt thì bấm Xoá, hoặc sửa giờ bắt đầu.');
            }
            $this->repo->endSale($id, $now);
            return (string) $sale['name'];
        });
        FlashSaleService::resetCache();
        ActivityLog::record('flash_sale.stop', 'flash_sale', $id, $name . ' (dừng lúc ' . date('H:i d/m/Y', strtotime($now)) . ')');
        return $name;
    }

    public function delete(int $id): void
    {
        $name = $this->repo->transaction(function () use ($id): string {
            $this->repo->lockProducts(array_keys($this->repo->itemsOfSale($id)));
            $sale = $this->repo->findSale($id, true);
            if ($sale === null) {
                throw new ValidationException('Đợt flash sale không tồn tại hoặc đã bị xoá.');
            }
            if ($this->repo->saleHasOrders($id)) {
                throw new ValidationException('Đợt này đã có đơn đặt theo giá flash nên không xoá được. Muốn dừng đợt, hãy sửa giờ kết thúc.');
            }
            $this->repo->deleteSale($id);
            $this->recurring()->delete('flash_sale', $id);
            return (string) $sale['name'];
        });
        FlashSaleService::resetCache();
        ActivityLog::record('flash_sale.delete', 'flash_sale', $id, $name);
    }

    // ------------------------------------------------------------------

    /**
     * Kiểm tra phần không cần đọc CSDL và chuẩn hoá dữ liệu form.
     *
     * @return array{name: string, starts_at: string, ends_at: string, items: array<int, array{product_id: int, flash_price: int, quantity: int, limit: ?int}>}
     */
    private function validate(array $input): array
    {
        $name     = AdminInput::text($input['name'] ?? null, 'tên đợt', 2, 150);
        $startsAt = AdminInput::dateTime($input['starts_at'] ?? null, 'giờ bắt đầu');
        $endsAt   = AdminInput::dateTime($input['ends_at'] ?? null, 'giờ kết thúc');
        if ($endsAt <= $startsAt) {
            throw new ValidationException(self::END_BEFORE_START);
        }

        $items = [];
        $rows  = is_array($input['items'] ?? null) ? $input['items'] : [];
        $line  = 0;
        foreach ($rows as $index => $row) {
            if (!is_array($row) || !is_string($row['product_id'] ?? null) || trim($row['product_id']) === '') {
                if (is_array($row)) {
                    foreach (['flash_price', 'quantity', 'limit'] as $field) {
                        if (isset($row[$field]) && (!is_string($row[$field]) || trim($row[$field]) !== '')) {
                            throw new ValidationException('Dòng món thứ ' . ((int) $index + 1) . ' đã nhập giá hoặc số suất nhưng chưa chọn món. Hãy chọn món hoặc xoá dữ liệu dòng này.');
                        }
                    }
                }
                continue;       // chỉ bỏ qua dòng thực sự trống
            }
            $line++;
            $label     = 'ở dòng món thứ ' . $line;
            $productId = AdminInput::int($row['product_id'], 'món ' . $label, 1, PHP_INT_MAX);
            if (isset($items[$productId])) {
                throw new ValidationException('Một món chỉ được chọn một lần trong đợt (dòng món thứ ' . $line . ' bị trùng).');
            }
            $quantity = AdminInput::int($row['quantity'] ?? null, 'số suất ' . $label, 1, self::MAX_QUANTITY);
            $limit    = AdminInput::nullableInt($row['limit'] ?? null, 'giới hạn mỗi khách ' . $label, 1, self::MAX_QUANTITY);
            if ($limit !== null && $limit > $quantity) {
                throw new ValidationException('Giới hạn mỗi khách ' . $label . ' không được lớn hơn số suất.');
            }
            $items[$productId] = [
                'product_id'  => $productId,
                'flash_price' => AdminInput::money($row['flash_price'] ?? null, 'giá flash ' . $label, 1),
                'quantity'    => $quantity,
                'limit'       => $limit,
            ];
        }
        if (!$items) {
            throw new ValidationException('Đợt flash sale cần ít nhất một món.');
        }
        if (count($items) > self::MAX_ITEMS) {
            throw new ValidationException('Mỗi đợt tối đa ' . self::MAX_ITEMS . ' món.');
        }
        return ['name' => $name, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'items' => array_values($items)];
    }

    /**
     * Kiểm tra các món của đợt với CSDL, trong giao dịch lưu đợt: món tồn tại và đang bán, giá flash nhỏ hơn giá thường,
     * không nằm trong đợt khác chồng giờ. Các dòng món bị khoá đến hết giao dịch.
     *
     * @param array<int, array> $current món đang có của đợt (theo id món) - món cũ không bị xét lại điều kiện "đang bán"
     * @return array<int, array{name: string, price: int, status: string}>
     */
    private function checkItems(array $data, ?int $saleId, array $current): array
    {
        $productIds = array_column($data['items'], 'product_id');
        $products   = $this->repo->lockProducts($productIds);
        foreach ($data['items'] as $index => $item) {
            $product = $products[$item['product_id']] ?? null;
            if ($product === null || $product['status'] === 'hidden') {
                throw new ValidationException('Món ở dòng món thứ ' . ($index + 1) . ' không tồn tại hoặc đã ngừng bán.');
            }
            if (!isset($current[$item['product_id']]) && $product['status'] !== 'available') {
                throw new ValidationException('Món "' . $product['name'] . '" đang tạm hết hàng nên chưa đưa vào đợt được.');
            }
            if ($item['flash_price'] >= $product['price']) {
                throw new ValidationException(
                    'Giá flash của món "' . $product['name'] . '" phải nhỏ hơn giá bán thường (' . money($product['price']) . ').'
                );
            }
        }
        $clash = $this->repo->overlapping($productIds, $data['starts_at'], $data['ends_at'], $saleId);
        if ($clash !== null) {
            throw new ValidationException(
                'Món "' . ($products[$clash['product_id']]['name'] ?? '') . '" đã nằm trong đợt "' . $clash['sale_name'] . '" chồng giờ với đợt này.'
            );
        }
        return $products;
    }
}
