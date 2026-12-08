<?php
namespace App\Services\Catalog;


use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Services\Order\OrderService;
use App\Core\ValidationException;
use App\Repositories\Catalog\InventoryRepository;

/**
 * Kho nguyên liệu: nhà cung cấp, nguyên liệu, định mức món, phiếu nhập (giá vốn bình quân gia quyền),
 * phiếu kiểm kho (điều chỉnh tồn về số đếm thực tế), tự trừ kho khi đơn hoàn tất, và giá vốn ước tính.
 *
 * Số lượng tính bằng số nguyên PHẦN NGHÌN (1,5 kg = 1500) để không sai số; chỉ đổi sang chuỗi "1.500" khi ghi CSDL.
 * Tiền là số nguyên VND.
 *
 * Giá vốn bình quân khi nhập: avg mới = (tồn cũ x avg cũ + SL nhập x đơn giá nhập) / (tồn cũ + SL nhập), làm tròn đến đồng;
 * tồn cũ âm hoặc bằng 0 được coi là 0 (avg mới = đơn giá nhập).
 */
class InventoryService
{
    public const PER_PAGE = 30;
    /** Số dòng trống của form phiếu nhập / định mức khi mở lần đầu (admin-inventory.js thêm dòng khi cần). */
    public const FORM_ROWS = 6;
    public const MAX_LINES = 100;
    /** Trần số lượng của một dòng: 999.999.999,999 vừa cột DECIMAL(12,3). */
    private const MAX_MILLI = 999999999999;
    private const UNITS_HINT = 'gói, kg, g, lít, ml, chai, quả...';

    private InventoryRepository $repo;

    public function __construct(?InventoryRepository $repo = null)
    {
        $this->repo = $repo ?? new InventoryRepository();
    }

    // ------------------------------------------------------------------
    // Số lượng
    // ------------------------------------------------------------------

    /** Chuỗi DECIMAL của CSDL ("-1.500") -> số nguyên phần nghìn (-1500). */
    public static function toMilli($value): int
    {
        $text = trim((string) $value);
        if (!preg_match('/^(-?)(\d+)(?:\.(\d{1,3})\d*)?$/', $text, $m)) {
            return 0;
        }
        $milli = (int) $m[2] * 1000 + (int) str_pad($m[3] ?? '', 3, '0');
        return $m[1] === '-' ? -$milli : $milli;
    }

    /** Số nguyên phần nghìn -> chuỗi cho CSDL ("1.500"). */
    public static function toDecimal(int $milli): string
    {
        $sign = $milli < 0 ? '-' : '';
        $abs  = abs($milli);
        return $sign . intdiv($abs, 1000) . '.' . str_pad((string) ($abs % 1000), 3, '0', STR_PAD_LEFT);
    }

    /** Hiển thị số lượng kiểu Việt Nam, bỏ số 0 thừa: "1.500" -> "1,5"; "1250.000" -> "1.250". */
    public static function qty($value): string
    {
        $milli = is_int($value) ? $value : self::toMilli($value);
        $text  = number_format(abs($milli) / 1000, 3, ',', '.');
        $text  = rtrim(rtrim($text, '0'), ',');
        return ($milli < 0 ? '-' : '') . $text;
    }

    /**
     * Số lượng người dùng nhập ("1,5", "1.5", "2", "0,250") -> phần nghìn. Tối đa 3 chữ số thập phân.
     * Dấu chấm theo sau đúng 3 chữ số được hiểu là phần nghìn kiểu Việt Nam ("1.250" = một nghìn hai trăm năm mươi)
     * chỉ khi có từ hai nhóm trở lên; một dấu chấm/phẩy đơn lẻ là dấu thập phân.
     *
     * @throws ValidationException
     */
    public static function parseQty($value, string $label, bool $allowZero = false): int
    {
        $text = is_string($value) ? str_replace(' ', '', trim($value)) : '';
        if ($text === '') {
            throw new ValidationException('Vui lòng nhập ' . $label . '.');
        }
        if (preg_match('/^\d{1,3}(\.\d{3}){2,}(,\d{1,3})?$/', $text)) {
            $text = str_replace('.', '', $text);
        }
        $text = str_replace(',', '.', $text);
        if (!preg_match('/^(\d{1,9})(?:\.(\d{1,3}))?$/', $text, $m)) {
            throw new ValidationException(self::ucfirst($label) . ' phải là số không âm, tối đa 3 chữ số sau dấu phẩy (ví dụ 1,5).');
        }
        $milli = (int) $m[1] * 1000 + (int) str_pad($m[2] ?? '', 3, '0');
        if ($milli === 0 && !$allowZero) {
            throw new ValidationException(self::ucfirst($label) . ' phải lớn hơn 0.');
        }
        if ($milli > self::MAX_MILLI) {
            throw new ValidationException(self::ucfirst($label) . ' quá lớn.');
        }
        return $milli;
    }

    // ------------------------------------------------------------------
    // Tổng quan và cảnh báo
    // ------------------------------------------------------------------

    /** @return array[] nguyên liệu kèm stock (phần nghìn), low (<= ngưỡng), negative */
    public function ingredients(): array
    {
        $list = [];
        foreach ($this->repo->ingredients() as $row) {
            $list[] = $this->ingredientView($row);
        }
        return $list;
    }

    /** @return array{items: array[], total: int} nguyên liệu tồn <= ngưỡng cảnh báo (kể cả tồn âm) cho trang Tổng quan */
    public function lowStock(int $limit = 8): array
    {
        $items = [];
        foreach ($this->repo->lowStock($limit) as $row) {
            $items[] = [
                'id'       => (int) $row['id'],
                'name'     => $row['name'],
                'unit'     => $row['unit'],
                'stock'    => self::toMilli($row['stock_qty']),
                'min'      => self::toMilli($row['min_qty']),
                'negative' => self::toMilli($row['stock_qty']) < 0,
            ];
        }
        return ['items' => $items, 'total' => $this->repo->lowStockCount()];
    }

    // ------------------------------------------------------------------
    // Nhà cung cấp
    // ------------------------------------------------------------------

    public function suppliers(): array
    {
        return $this->repo->suppliers();
    }

    public function supplier(int $id): ?array
    {
        return $id > 0 ? $this->repo->findSupplier($id) : null;
    }

    /** Thêm (id null) hoặc sửa nhà cung cấp. */
    public function saveSupplier(?int $id, array $input): int
    {
        $name    = AdminInput::text($input['name'] ?? null, 'tên nhà cung cấp', 2, 150);
        $phone   = AdminInput::nullablePhone($input['phone'] ?? null);
        $address = AdminInput::text($input['address'] ?? null, 'địa chỉ', 0, 255);
        $note    = AdminInput::text($input['note'] ?? null, 'ghi chú', 0, 255);
        if ($id === null) {
            $id = $this->repo->insertSupplier($name, $phone, $address === '' ? null : $address, $note === '' ? null : $note);
            ActivityLog::record('supplier.create', 'supplier', $id, $name);
            return $id;
        }
        if ($this->supplier($id) === null) {
            throw new ValidationException('Không tìm thấy nhà cung cấp.');
        }
        $this->repo->updateSupplier($id, $name, $phone, $address === '' ? null : $address, $note === '' ? null : $note);
        ActivityLog::record('supplier.update', 'supplier', $id, $name);
        return $id;
    }

    public function deleteSupplier(int $id): void
    {
        $supplier = $this->supplier($id);
        if ($supplier === null) {
            throw new ValidationException('Không tìm thấy nhà cung cấp.');
        }
        if ($this->repo->supplierHasPurchases($id)) {
            throw new ValidationException('Nhà cung cấp "' . $supplier['name'] . '" đã có phiếu nhập nên không xoá được (giữ lịch sử nhập hàng).');
        }
        $this->repo->deleteSupplier($id);
        ActivityLog::record('supplier.delete', 'supplier', $id, $supplier['name']);
    }

    // ------------------------------------------------------------------
    // Nguyên liệu
    // ------------------------------------------------------------------

    public function ingredient(int $id): ?array
    {
        $row = $id > 0 ? $this->repo->findIngredient($id) : null;
        return $row === null ? null : $this->ingredientView($row);
    }

    /** Thêm (id null) hoặc sửa nguyên liệu. Tồn kho và giá vốn không sửa tay ở đây (đi qua phiếu nhập / kiểm kho). */
    public function saveIngredient(?int $id, array $input): int
    {
        $name = AdminInput::text($input['name'] ?? null, 'tên nguyên liệu', 2, 150);
        $unit = AdminInput::text($input['unit'] ?? null, 'đơn vị tính (' . self::UNITS_HINT . ')', 1, 20);
        $min  = self::toDecimal(self::parseQty($input['min_qty'] ?? '0', 'ngưỡng cảnh báo', true));
        if ($this->repo->ingredientNameExists($name, $id)) {
            throw new ValidationException('Đã có nguyên liệu tên "' . $name . '".');
        }
        if ($id === null) {
            $id = $this->repo->insertIngredient($name, $unit, $min);
            ActivityLog::record('ingredient.create', 'ingredient', $id, $name . ' (' . $unit . ')');
            return $id;
        }
        if ($this->repo->findIngredient($id) === null) {
            throw new ValidationException('Không tìm thấy nguyên liệu.');
        }
        $this->repo->updateIngredient($id, $name, $unit, $min);
        ActivityLog::record('ingredient.update', 'ingredient', $id, $name . ' (' . $unit . ', ngưỡng ' . self::qty($min) . ')');
        return $id;
    }

    public function deleteIngredient(int $id): void
    {
        $row = $id > 0 ? $this->repo->findIngredient($id) : null;
        if ($row === null) {
            throw new ValidationException('Không tìm thấy nguyên liệu.');
        }
        if ($this->repo->ingredientInUse($id)) {
            throw new ValidationException('Nguyên liệu "' . $row['name'] . '" đã có trong sổ kho hoặc định mức món nên không xoá được.');
        }
        $this->repo->deleteIngredient($id);
        ActivityLog::record('ingredient.delete', 'ingredient', $id, $row['name']);
    }

    /** @return array{ingredient: array, movements: array[], total: int, page: int, totalPages: int}|null */
    public function ledger(int $id, int $page): ?array
    {
        $ingredient = $this->ingredient($id);
        if ($ingredient === null) {
            return null;
        }
        $total      = $this->repo->ledgerCount($id);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);
        return [
            'ingredient' => $ingredient,
            'movements'  => $total === 0 ? [] : $this->repo->ledger($id, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
        ];
    }

    // ------------------------------------------------------------------
    // Định mức món
    // ------------------------------------------------------------------

    public function recipeProducts(): array
    {
        return $this->repo->productsWithRecipeCount();
    }

    /** @return array{product: array, recipe: array[], ingredients: array[], unitCost: int}|null */
    public function recipeEditor(int $productId): ?array
    {
        $product = $productId > 0 ? $this->repo->findProduct($productId) : null;
        if ($product === null) {
            return null;
        }
        $recipe = $this->repo->recipeOf($productId);
        $cost   = 0;
        foreach ($recipe as $row) {
            $cost += self::toMilli($row['quantity']) * (int) $row['avg_cost'];
        }
        return [
            'product'     => $product,
            'recipe'      => $recipe,
            'ingredients' => $this->repo->ingredients(),
            'unitCost'    => (int) round($cost / 1000),
        ];
    }

    /**
     * Lưu định mức một món: mảng ingredient_id[] và quantity[] cùng thứ tự (lượng nguyên liệu cho MỘT phần).
     * Dòng để trống nguyên liệu bị bỏ qua; một nguyên liệu không được lặp; lưu rỗng = xoá định mức.
     */
    public function saveRecipe(int $productId, array $input): void
    {
        $product = $productId > 0 ? $this->repo->findProduct($productId) : null;
        if ($product === null) {
            throw new ValidationException('Không tìm thấy món.');
        }
        $ids  = is_array($input['ingredient_id'] ?? null) ? array_values($input['ingredient_id']) : [];
        $qtys = is_array($input['quantity'] ?? null) ? array_values($input['quantity']) : [];
        if (count($ids) > self::MAX_LINES) {
            throw new ValidationException('Mỗi món tối đa ' . self::MAX_LINES . ' nguyên liệu.');
        }
        $known = [];
        foreach ($this->repo->ingredients() as $row) {
            $known[(int) $row['id']] = $row['name'];
        }
        $rows = [];
        foreach ($ids as $i => $rawId) {
            $id = is_string($rawId) && ctype_digit($rawId) ? (int) $rawId : 0;
            if ($id === 0) {
                continue;
            }
            if (!isset($known[$id])) {
                throw new ValidationException('Nguyên liệu không tồn tại. Vui lòng tải lại trang.');
            }
            if (isset($rows[$id])) {
                throw new ValidationException('Nguyên liệu "' . $known[$id] . '" bị nhập hai dòng. Hãy gộp lại thành một dòng.');
            }
            $rows[$id] = self::toDecimal(self::parseQty($qtys[$i] ?? null, 'lượng "' . $known[$id] . '" cho một phần'));
        }
        ksort($rows);
        $this->repo->transaction(function () use ($productId, $rows): void {
            $this->repo->replaceRecipe($productId, $rows);
        });
        ActivityLog::record('recipe.update', 'product', $productId, $product['name'] . ': ' . count($rows) . ' nguyên liệu');
    }

    // ------------------------------------------------------------------
    // Phiếu nhập
    // ------------------------------------------------------------------

    /**
     * Tạo phiếu nhập: mỗi dòng cộng tồn (movement 'in'), tính lại giá vốn bình quân; tổng tiền = Σ làm tròn(SL x đơn giá).
     *
     * @param array $input supplier_id, note, ingredient_id[], quantity[], unit_cost[]
     * @return int id phiếu
     * @throws ValidationException
     */
    public function createPurchase(array $input, int $staffId): int
    {
        $supplierId = is_string($input['supplier_id'] ?? null) && ctype_digit($input['supplier_id']) ? (int) $input['supplier_id'] : 0;
        $supplier   = $this->supplier($supplierId);
        if ($supplier === null) {
            throw new ValidationException('Vui lòng chọn nhà cung cấp.');
        }
        $note  = AdminInput::text($input['note'] ?? null, 'ghi chú', 0, 255);
        $lines = $this->purchaseLines($input);

        $id = $this->repo->transaction(function () use ($supplierId, $note, $lines, $staffId): int {
            $now    = date('Y-m-d H:i:s');
            $locked = $this->repo->lockIngredients(array_keys($lines));
            $total  = 0;
            foreach ($lines as $line) {
                $total += $line['amount'];
            }
            if ($total > AdminInput::MAX_MONEY * 10) {
                throw new ValidationException('Tổng tiền phiếu nhập quá lớn. Vui lòng kiểm tra lại số lượng và đơn giá.');
            }
            $purchaseId = null;
            for ($try = 0; $purchaseId === null; $try++) {
                if ($try >= 5) {
                    throw new \RuntimeException('Không sinh được mã phiếu nhập duy nhất.');
                }
                $purchaseId = $this->repo->insertPurchase($this->newCode('PN'), $supplierId, $staffId, $total, $note === '' ? null : $note, $now);
            }
            foreach ($lines as $ingredientId => $line) {
                $row = $locked[$ingredientId] ?? null;
                if ($row === null) {
                    throw new ValidationException('Nguyên liệu không còn tồn tại. Vui lòng tải lại trang.');
                }
                $oldQty = max(0, self::toMilli($row['stock_qty']));
                $newAvg = (int) round(($oldQty * (int) $row['avg_cost'] + $line['qty'] * $line['unit_cost']) / ($oldQty + $line['qty']));

                $qty = self::toDecimal($line['qty']);
                $this->repo->insertPurchaseItem($purchaseId, $ingredientId, $qty, $line['unit_cost']);
                $this->repo->changeStock($ingredientId, $qty);
                $this->repo->setAvgCost($ingredientId, $newAvg);
                $this->repo->insertMovement($ingredientId, 'in', $qty, 'purchase', $purchaseId, 'Nhập hàng', $staffId, $now);
            }
            return $purchaseId;
        });
        $purchase = $this->repo->findPurchase($id);
        ActivityLog::record('purchase.create', 'purchase_order', $id, $purchase['code'] . ' - ' . $supplier['name'] . ' - ' . money((int) $purchase['total']));
        return $id;
    }

    /** @return array<int, array{qty: int, unit_cost: int, amount: int, name: string}> theo id nguyên liệu tăng dần */
    private function purchaseLines(array $input): array
    {
        $ids   = is_array($input['ingredient_id'] ?? null) ? array_values($input['ingredient_id']) : [];
        $qtys  = is_array($input['quantity'] ?? null) ? array_values($input['quantity']) : [];
        $costs = is_array($input['unit_cost'] ?? null) ? array_values($input['unit_cost']) : [];
        if (count($ids) > self::MAX_LINES) {
            throw new ValidationException('Mỗi phiếu tối đa ' . self::MAX_LINES . ' dòng.');
        }
        $known = [];
        foreach ($this->repo->ingredients() as $row) {
            $known[(int) $row['id']] = $row['name'];
        }
        $lines = [];
        foreach ($ids as $i => $rawId) {
            $id = is_string($rawId) && ctype_digit($rawId) ? (int) $rawId : 0;
            if ($id === 0) {
                continue;
            }
            if (!isset($known[$id])) {
                throw new ValidationException('Nguyên liệu không tồn tại. Vui lòng tải lại trang.');
            }
            if (isset($lines[$id])) {
                throw new ValidationException('Nguyên liệu "' . $known[$id] . '" bị nhập hai dòng. Hãy gộp lại thành một dòng.');
            }
            $qty  = self::parseQty($qtys[$i] ?? null, 'số lượng nhập của "' . $known[$id] . '"');
            $cost = AdminInput::money($costs[$i] ?? null, 'đơn giá nhập của "' . $known[$id] . '"', 0, AdminInput::MAX_MONEY);
            $lines[$id] = ['qty' => $qty, 'unit_cost' => $cost, 'amount' => (int) round($qty * $cost / 1000), 'name' => $known[$id]];
        }
        if (!$lines) {
            throw new ValidationException('Phiếu nhập chưa có dòng nào. Chọn nguyên liệu, số lượng và đơn giá.');
        }
        ksort($lines);
        return $lines;
    }

    public function purchases(int $page): array
    {
        $total      = $this->repo->purchaseCount();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);
        return [
            'purchases'  => $total === 0 ? [] : $this->repo->purchases(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'      => $total, 'page' => $page, 'totalPages' => $totalPages,
        ];
    }

    /** @return array{purchase: array, items: array[]}|null */
    public function purchase(int $id): ?array
    {
        $purchase = $id > 0 ? $this->repo->findPurchase($id) : null;
        return $purchase === null ? null : ['purchase' => $purchase, 'items' => $this->repo->purchaseItems($id)];
    }

    // ------------------------------------------------------------------
    // Phiếu kiểm kho
    // ------------------------------------------------------------------

    /**
     * Tạo phiếu kiểm kho: với mỗi nguyên liệu được nhập số đếm thực tế, chụp lại tồn hệ thống NGAY LÚC LƯU (đã khoá dòng),
     * ghi chênh lệch thành movement 'adjust' và đặt tồn bằng số thực tế.
     *
     * @param array $input actual[id nguyên liệu] = số đếm (để trống = không kiểm), reason[id] = lý do, note
     * @return int id phiếu
     */
    public function createCount(array $input, int $staffId): int
    {
        $note    = AdminInput::text($input['note'] ?? null, 'ghi chú', 0, 255);
        $actual  = is_array($input['actual'] ?? null) ? $input['actual'] : [];
        $reasons = is_array($input['reason'] ?? null) ? $input['reason'] : [];

        $known = [];
        foreach ($this->repo->ingredients() as $row) {
            $known[(int) $row['id']] = $row['name'];
        }
        $counted = [];
        foreach ($actual as $rawId => $value) {
            $id = (int) $rawId;
            if (!is_string($value) || trim($value) === '' || (string) $id !== (string) $rawId) {
                continue;
            }
            if (!isset($known[$id])) {
                throw new ValidationException('Nguyên liệu không tồn tại. Vui lòng tải lại trang.');
            }
            $counted[$id] = [
                'qty'    => self::parseQty($value, 'số đếm thực tế của "' . $known[$id] . '"', true),
                'reason' => AdminInput::text($reasons[$rawId] ?? null, 'lý do chênh lệch của "' . $known[$id] . '"', 0, 255),
            ];
        }
        if (!$counted) {
            throw new ValidationException('Nhập số đếm thực tế cho ít nhất một nguyên liệu.');
        }
        ksort($counted);

        $id = $this->repo->transaction(function () use ($counted, $note, $staffId): int {
            $now    = date('Y-m-d H:i:s');
            $locked = $this->repo->lockIngredients(array_keys($counted));
            $countId = null;
            for ($try = 0; $countId === null; $try++) {
                if ($try >= 5) {
                    throw new \RuntimeException('Không sinh được mã phiếu kiểm kho duy nhất.');
                }
                $countId = $this->repo->insertCount($this->newCode('KK'), $staffId, $note === '' ? null : $note, $now);
            }
            foreach ($counted as $ingredientId => $line) {
                $row = $locked[$ingredientId] ?? null;
                if ($row === null) {
                    throw new ValidationException('Nguyên liệu không còn tồn tại. Vui lòng tải lại trang.');
                }
                $system = self::toMilli($row['stock_qty']);
                $diff   = $line['qty'] - $system;
                $reason = $line['reason'] === '' ? null : $line['reason'];
                $this->repo->insertCountItem($countId, $ingredientId, self::toDecimal($system), self::toDecimal($line['qty']), $reason);
                if ($diff !== 0) {
                    $this->repo->setStock($ingredientId, self::toDecimal($line['qty']));
                    $this->repo->insertMovement($ingredientId, 'adjust', self::toDecimal($diff), 'count', $countId,
                        'Kiểm kho' . ($reason !== null ? ': ' . $reason : ''), $staffId, $now);
                }
            }
            return $countId;
        });
        $count = $this->repo->findCount($id);
        ActivityLog::record('stockcount.create', 'stock_count', $id, $count['code'] . ' - ' . count($counted) . ' nguyên liệu');
        return $id;
    }

    public function counts(int $page): array
    {
        $total      = $this->repo->countCount();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);
        return [
            'counts' => $total === 0 ? [] : $this->repo->counts(self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'total'  => $total, 'page' => $page, 'totalPages' => $totalPages,
        ];
    }

    /** @return array{count: array, items: array[]}|null */
    public function count(int $id): ?array
    {
        $count = $id > 0 ? $this->repo->findCount($id) : null;
        return $count === null ? null : ['count' => $count, 'items' => $this->repo->countItems($id)];
    }

    // ------------------------------------------------------------------
    // Trừ kho khi đơn hoàn tất
    // ------------------------------------------------------------------

    /**
     * Trừ nguyên liệu theo định mức x số lượng món của đơn (movement 'out' tham chiếu đơn). Gọi BÊN TRONG giao dịch
     * hoàn tất đơn (OrderService::onCompleted), sau khi dòng đơn đã bị khoá. Tồn được phép âm (bán trước, nhập sau);
     * nguyên liệu âm hiện cảnh báo ở màn hình Kho và trang Tổng quan. Gọi lặp cho cùng một đơn thì không trừ hai lần.
     */
    public function deductForOrder(int $orderId, string $orderCode, ?int $staffId, string $now): void
    {
        $needs = $this->repo->needsOfOrder($orderId);
        if (!$needs || $this->repo->orderAlreadyDeducted($orderId)) {
            return;
        }
        // needsOfOrder() đã xếp theo id nguyên liệu tăng dần: cùng thứ tự khoá với phiếu nhập / kiểm kho
        foreach ($needs as $need) {
            $milli = self::toMilli($need['quantity']);
            if ($milli <= 0) {
                continue;
            }
            $qty = self::toDecimal(-$milli);
            $this->repo->changeStock((int) $need['ingredient_id'], $qty);
            $this->repo->insertMovement((int) $need['ingredient_id'], 'out', $qty, 'order', $orderId, 'Xuất theo đơn ' . $orderCode, $staffId, $now);
        }
    }

    // ------------------------------------------------------------------
    // Giá vốn ước tính
    // ------------------------------------------------------------------

    /**
     * Giá vốn ước tính của một đơn = Σ (định mức hiện tại x SL món x giá vốn bình quân hiện tại), chỉ với món có định mức.
     *
     * @param \App\Models\OrderItem[] $items
     * @return array{cost: int, covered_revenue: int, covered_items: int, total_items: int, margin: int, items: array<int, int>}
     */
    public function orderCost(int $orderId, array $items): array
    {
        $costs   = $this->repo->itemCostsOfOrder($orderId);
        $cost    = array_sum($costs);
        $revenue = 0;
        foreach ($items as $item) {
            if (isset($costs[$item->id])) {
                $revenue += $item->lineTotal;
            }
        }
        return [
            'cost'            => $cost,
            'covered_revenue' => $revenue,
            'covered_items'   => count($costs),
            'total_items'     => count($items),
            'margin'          => $revenue - $cost,
            'items'           => $costs,
        ];
    }

    /**
     * Giá vốn và lãi gộp ước tính của các đơn hoàn tất trong khoảng ngày, kèm độ phủ định mức.
     *
     * @return array{orders: int, item_revenue: int, covered_revenue: int, covered_orders: int, cogs: int,
     *               gross: int, margin_percent: ?float, coverage_percent: ?float, avg_cogs_per_order: int, zero_cost_ingredients: int}
     */
    public function costSummary(string $from, string $to): array
    {
        $s = $this->repo->costSummary($from, $to);
        $s['gross']              = $s['covered_revenue'] - $s['cogs'];
        $s['margin_percent']     = $s['covered_revenue'] > 0 ? round($s['gross'] * 100 / $s['covered_revenue'], 1) : null;
        $s['coverage_percent']   = $s['item_revenue'] > 0 ? round($s['covered_revenue'] * 100 / $s['item_revenue'], 1) : null;
        $s['avg_cogs_per_order'] = $s['covered_orders'] > 0 ? (int) round($s['cogs'] / $s['covered_orders']) : 0;
        return $s;
    }

    // ------------------------------------------------------------------

    private function ingredientView(array $row): array
    {
        $stock = self::toMilli($row['stock_qty']);
        $min   = self::toMilli($row['min_qty']);
        return [
            'id'           => (int) $row['id'],
            'name'         => $row['name'],
            'unit'         => $row['unit'],
            'stock'        => $stock,
            'min'          => $min,
            'avg_cost'     => (int) $row['avg_cost'],
            'value'        => (int) round(max(0, $stock) * (int) $row['avg_cost'] / 1000),
            'recipe_count' => (int) ($row['recipe_count'] ?? 0),
            'low'          => $stock <= $min,
            'negative'     => $stock < 0,
        ];
    }

    /** Mã chứng từ: tiền tố + ngày + 4 ký tự ngẫu nhiên, ví dụ PN261120-K7QX (cột code dài tối đa 20). */
    private function newCode(string $prefix): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code     = $prefix . date('ymd') . '-';
        for ($i = 0; $i < 4; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $code;
    }

    private static function ucfirst(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }
}
