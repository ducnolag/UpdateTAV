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
 *    (muốn dừng sớm thì sửa giờ kết thúc).
 */
class AdminFlashSaleService
{
    public const STATES = [
        'upcoming' => 'Chưa bắt đầu',
        'running'  => 'Đang chạy',
        'ended'    => 'Đã kết thúc',
    ];

    private const MAX_QUANTITY = 100000;

    private FlashSaleRepository $repo;

    public function __construct(?FlashSaleRepository $repo = null)
    {
        $this->repo = $repo ?? new FlashSaleRepository();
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

    /** Trạng thái của đợt theo giờ: 'upcoming' | 'running' | 'ended'. */
    public static function state(array $sale, string $now): string
    {
        if ($now < $sale['starts_at']) {
            return 'upcoming';
        }
        return $now < $sale['ends_at'] ? 'running' : 'ended';
    }

    /** @return array{id: int, skipped: array<int, array{product_name: string, sale_name: string}>} */
    public function create(array $input): array
    {
        $data = $this->validate($input);
        if ($data['ends_at'] <= date('Y-m-d H:i:s')) {
            throw new ValidationException('Giờ kết thúc phải sau thời điểm hiện tại.');
        }
        $result = $this->repo->transaction(function () use ($data): array {
            $checked = $this->checkItems($data, null, []);
            if (!$checked['items']) {
                throw new ValidationException($this->noItemsMessage($checked['skipped']));
            }
            $saleId = $this->repo->insertSale($data['name'], $data['starts_at'], $data['ends_at'], Auth::id());
            foreach ($checked['items'] as $item) {
                $this->repo->insertItem($saleId, $item['product_id'], $item['flash_price'], $item['quantity'], $item['limit']);
            }
            return ['id' => $saleId, 'items' => $checked['items'], 'skipped' => $checked['skipped']];
        });
        FlashSaleService::resetCache();
        ActivityLog::record('flash_sale.create', 'flash_sale', $result['id'], $data['name'] . ' (' . count($result['items']) . ' món)');
        return ['id' => $result['id'], 'skipped' => $result['skipped']];
    }

    /** @return array<int, array{product_id: int, product_name: string, sale_name: string}> món bị bỏ qua do trùng giờ */
    public function update(int $id, array $input): array
    {
        $data = $this->validate($input);
        $skipped = $this->repo->transaction(function () use ($id, $data): array {
            // Khoá món trước (cả món sắp bỏ khỏi đợt) rồi mới tới đợt và món của đợt: cùng thứ tự với lúc khách đặt hàng,
            // nên lưu đợt và giữ suất không chờ chéo nhau
            $this->repo->lockProducts(array_merge(array_column($data['items'], 'product_id'), array_keys($this->repo->itemsOfSale($id))));
            if ($this->repo->findSale($id, true) === null) {
                throw new ValidationException('Đợt flash sale không tồn tại hoặc đã bị xoá.');
            }
            $current = $this->repo->itemsOfSale($id, true);      // theo id món
            $checked = $this->checkItems($data, $id, $current);
            if (!$checked['items']) {
                throw new ValidationException($this->noItemsMessage($checked['skipped']));
            }
            foreach ($checked['skipped'] as $item) {
                $old = $current[$item['product_id']] ?? null;
                if ($old !== null && $this->repo->itemHasOrders((int) $old['id'])) {
                    throw new ValidationException(
                        'Món "' . $item['product_name'] . '" bị trùng giờ với đợt "' . $item['sale_name']
                        . '" nhưng đã có khách đặt; không thể bỏ món này khỏi đợt.'
                    );
                }
            }

            $keep = [];
            foreach ($checked['items'] as $item) {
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
            return $checked['skipped'];
        });
        FlashSaleService::resetCache();
        ActivityLog::record('flash_sale.update', 'flash_sale', $id, $data['name']);
        return $skipped;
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
            return (string) $sale['name'];
        });
        FlashSaleService::resetCache();
        ActivityLog::record('flash_sale.delete', 'flash_sale', $id, $name);
    }

    // ------------------------------------------------------------------

    /**
     * Kiểm tra phần không cần đọc CSDL và chuẩn hoá dữ liệu form.
     *
     * @return array{name: string, starts_at: string, ends_at: string, items: array<int, array{product_id: int, price_mode: string, flash_price: int, quantity: int, limit: ?int}>}
     */
    private function validate(array $input): array
    {
        $name     = AdminInput::text($input['name'] ?? null, 'tên đợt', 2, 150);
        $startsAt = AdminInput::dateTime($input['starts_at'] ?? null, 'giờ bắt đầu');
        $endsAt   = AdminInput::dateTime($input['ends_at'] ?? null, 'giờ kết thúc');
        if ($endsAt <= $startsAt) {
            throw new ValidationException('Giờ kết thúc phải sau giờ bắt đầu.');
        }

        $items = [];
        $rows  = is_array($input['items'] ?? null) ? $input['items'] : [];
        $line  = 0;
        foreach ($rows as $row) {
            if (!is_array($row) || !is_string($row['product_id'] ?? null) || trim($row['product_id']) === '') {
                continue;       // dòng để trống ô "Món": bỏ qua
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
            $priceMode = AdminInput::choice($row['price_mode'] ?? 'fixed', ['fixed', 'percent', 'amount'], 'cách đặt giá ' . $label);
            $flashPrice = $priceMode === 'percent'
                ? AdminInput::int($row['flash_price'] ?? null, 'phần trăm giảm ' . $label, 1, 99)
                : AdminInput::money($row['flash_price'] ?? null, $priceMode === 'amount' ? 'mức giảm ' . $label : 'giá flash ' . $label, 1);
            $items[$productId] = [
                'product_id'  => $productId,
                'price_mode'  => $priceMode,
                'flash_price' => $flashPrice,
                'quantity'    => $quantity,
                'limit'       => $limit,
            ];
        }
        if (!$items) {
            throw new ValidationException('Đợt flash sale cần ít nhất một món.');
        }
        return ['name' => $name, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'items' => array_values($items)];
    }

    /**
     * Kiểm tra các món của đợt với CSDL, trong giao dịch lưu đợt: món tồn tại và đang bán, giá flash nhỏ hơn giá thường,
     * không nằm trong đợt khác chồng giờ. Các dòng món bị khoá đến hết giao dịch.
     *
     * @param array<int, array> $current món đang có của đợt (theo id món) - món cũ không bị xét lại điều kiện "đang bán"
     * @return array{items: array<int, array{product_id: int, price_mode: string, flash_price: int, quantity: int, limit: ?int}>, skipped: array<int, array{product_id: int, product_name: string, sale_name: string}>}
     */
    private function checkItems(array $data, ?int $saleId, array $current): array
    {
        $productIds = array_column($data['items'], 'product_id');
        $products   = $this->repo->lockProducts($productIds);
        $overlaps   = $this->repo->overlapping($productIds, $data['starts_at'], $data['ends_at'], $saleId);
        $items = [];
        $skipped = [];
        foreach ($data['items'] as $index => $item) {
            $product = $products[$item['product_id']] ?? null;
            if ($product === null) {
                throw new ValidationException('Món ở dòng món thứ ' . ($index + 1) . ' không tồn tại hoặc đã ngừng bán.');
            }
            if (isset($overlaps[$item['product_id']])) {
                $skipped[] = [
                    'product_id' => $item['product_id'],
                    'product_name' => $product['name'],
                    'sale_name' => $overlaps[$item['product_id']],
                ];
                continue;
            }
            if ($product['status'] === 'hidden') {
                throw new ValidationException('Món ở dòng món thứ ' . ($index + 1) . ' không tồn tại hoặc đã ngừng bán.');
            }
            if (!isset($current[$item['product_id']]) && $product['status'] !== 'available') {
                throw new ValidationException('Món "' . $product['name'] . '" đang tạm hết hàng nên chưa đưa vào đợt được.');
            }
            if ($item['price_mode'] === 'percent') {
                $flashPrice = (int) (round($product['price'] * (100 - $item['flash_price']) / 100 / 1000) * 1000);
            } elseif ($item['price_mode'] === 'amount') {
                $flashPrice = (int) (round(($product['price'] - $item['flash_price']) / 1000) * 1000);
            } else {
                $flashPrice = $item['flash_price'];
            }
            if ($flashPrice >= $product['price']) {
                throw new ValidationException(
                    'Giá flash của món "' . $product['name'] . '" phải nhỏ hơn giá bán thường (' . money($product['price']) . ').'
                );
            }
            if ($flashPrice <= 0) {
                throw new ValidationException(
                    'Mức giảm của món "' . $product['name'] . '" quá cao, giá flash sau khi làm tròn phải lớn hơn 0.'
                );
            }
            $data['items'][$index]['flash_price'] = $flashPrice;
            $items[] = $data['items'][$index];
        }
        return ['items' => $items, 'skipped' => $skipped];
    }

    /** @param array<int, array{product_name: string, sale_name: string}> $skipped */
    private function noItemsMessage(array $skipped): string
    {
        if (!$skipped) {
            return 'Đợt flash sale cần ít nhất một món không bị trùng giờ.';
        }
        $names = array_map(static function (array $item): string {
            return '"' . $item['product_name'] . '" (đợt "' . $item['sale_name'] . '")';
        }, $skipped);
        return 'Không có món nào được lưu vì tất cả đều trùng giờ: ' . implode(', ', $names) . '.';
    }
}
