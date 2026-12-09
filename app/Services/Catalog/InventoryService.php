<?php
namespace App\Services\Catalog;


use App\Core\Events;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;
use App\Core\ValidationException;
use App\Repositories\Catalog\ChangeRequestRepository;
use App\Repositories\Catalog\InventoryRepository;
use App\Repositories\Catalog\StockRequestRepository;

/**
 * Kho nguyên liệu: nhà cung cấp, nguyên liệu, định mức món, phiếu nhập (giá vốn bình quân gia quyền),
 * phiếu kiểm kho (cộng / trừ phần chênh lệch so với số đếm), tự trừ kho khi đơn hoàn tất, tự chuyển món
 * "Tạm hết" / "Đang bán" theo tồn, và giá vốn ước tính.
 *
 * Kho theo kiểu yêu cầu - chủ tiệm duyệt (D-43, D-57, D-79): mọi thay đổi do NHÂN VIÊN KHO lập (thêm / sửa / xoá nhà cung cấp,
 * nguyên liệu, định mức; phiếu nhập; phiếu kiểm kho có lệch) chỉ tạo một yêu cầu "Chờ duyệt" (bảng change_requests), số liệu
 * kho chỉ đổi khi chủ tiệm duyệt ở InventoryApprovalService (UC-5.9). CHỦ TIỆM tự làm thì áp dụng ngay.
 * Các hàm ghi nhận tham số $isOwner (người thao tác là chủ tiệm) và trả về SAVED (đã áp dụng) hoặc PENDING (đã gửi duyệt).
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

    /** Kết quả của một thao tác ghi: đã áp dụng ngay (chủ tiệm) hoặc đã gửi chủ tiệm duyệt (nhân viên kho). */
    public const SAVED   = 'saved';
    public const PENDING = 'pending';

    /** Trạng thái duyệt của phiếu nhập / phiếu kiểm kho (cột status). */
    public const STATUSES = ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối'];

    /** Trần số lượng của một dòng: 999.999.999,999 vừa cột DECIMAL(12,3). */
    private const MAX_MILLI = 999999999999;
    private const UNITS_HINT = 'gói, kg, g, lít, ml, chai, quả...';

    private InventoryRepository $repo;
    private ChangeRequestRepository $requests;
    private StockRequestRepository $stockRequests;

    public function __construct(
        ?InventoryRepository $repo = null,
        ?ChangeRequestRepository $requests = null,
        ?StockRequestRepository $stockRequests = null
    ) {
        $this->repo          = $repo ?? new InventoryRepository();
        $this->requests      = $requests ?? new ChangeRequestRepository();
        $this->stockRequests = $stockRequests ?? new StockRequestRepository();
    }

    /** Số dòng tối đa của một phiếu nhập / yêu cầu nhập hàng / định mức (tham số inventory_max_lines); chỉ đếm dòng có chọn nguyên liệu. */
    public static function maxLines(): int
    {
        return max(1, Settings::int('inventory_max_lines'));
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

    /** Số lượng để điền vào ô nhập: không có dấu ngăn cách hàng nghìn (parseQty() đọc lại đúng), ví dụ 1250 hoặc "1,5". */
    public static function qtyInput($value): string
    {
        $milli = is_int($value) ? $value : self::toMilli($value);
        $text  = rtrim(rtrim(number_format(abs($milli) / 1000, 3, ',', ''), '0'), ',');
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
    // Gửi chủ tiệm duyệt (UC-5.9)
    // ------------------------------------------------------------------

    /**
     * Tạo một yêu cầu "Chờ duyệt" và báo chủ tiệm (huy hiệu ở menu "Yêu cầu chờ duyệt", sự kiện stock.change_requested).
     * Gọi BÊN TRONG giao dịch của thao tác lập yêu cầu.
     *
     * @param string     $type    'stock_request' | 'purchase' | 'stock_count' | 'supplier' | 'ingredient' | 'recipe'
     * @param string     $action  'create' | 'update' | 'delete'
     * @param array|null $payload ['before' => ..., 'after' => ...] của thay đổi kho nền; chứng từ thì để null
     * @return int id yêu cầu
     */
    public function submitChange(string $type, string $action, ?int $refId, string $summary, ?array $payload, int $actorId, string $now): int
    {
        $id = $this->requests->insert($type, $action, $refId, $summary, $payload, $actorId, $now);
        ActivityLog::record('stockchange.submit', 'change_request', $id, $summary);
        Events::dispatch('stock.change_requested', [
            'request_id' => $id, 'type' => $type, 'action' => $action, 'ref_id' => $refId, 'requested_by' => $actorId,
        ]);
        return $id;
    }

    /**
     * Áp một thay đổi kho nền đã được chủ tiệm duyệt (nhà cung cấp, nguyên liệu, định mức). Gọi BÊN TRONG giao dịch duyệt.
     * Kiểm tra lại dữ liệu lúc duyệt: đối tượng đã bị xoá, trùng tên... thì ném ValidationException để chủ tiệm từ chối.
     *
     * @param array $request dòng change_requests đã giải mã payload
     * @throws ValidationException
     */
    public function applyChange(array $request): void
    {
        $after = is_array($request['payload']['after'] ?? null) ? $request['payload']['after'] : [];
        $id    = $request['ref_id'];
        switch ($request['type'] . '.' . $request['action']) {
            case 'supplier.create':
                $this->writeSupplier(null, $this->supplierData($after));
                return;
            case 'supplier.update':
                if ($this->supplier((int) $id) === null) {
                    throw new ValidationException('Nhà cung cấp trong yêu cầu đã bị xoá.');
                }
                $this->writeSupplier((int) $id, $this->supplierData($after));
                return;
            case 'supplier.delete':
                $this->removeSupplier((int) $id, 'Nhà cung cấp trong yêu cầu đã bị xoá.');
                return;
            case 'ingredient.create':
                $this->writeIngredient(null, $this->ingredientData($after, null));
                return;
            case 'ingredient.update':
                if ($this->repo->findIngredient((int) $id) === null) {
                    throw new ValidationException('Nguyên liệu trong yêu cầu đã bị xoá.');
                }
                $this->writeIngredient((int) $id, $this->ingredientData($after, (int) $id));
                return;
            case 'ingredient.delete':
                $this->removeIngredient((int) $id, 'Nguyên liệu trong yêu cầu đã bị xoá.');
                return;
            case 'recipe.update':
                $product = $this->repo->findProduct((int) $id);
                if ($product === null) {
                    throw new ValidationException('Món trong yêu cầu đã bị xoá.');
                }
                $rows = [];
                foreach (is_array($after['rows'] ?? null) ? $after['rows'] : [] as $ingredientId => $qty) {
                    if ($this->repo->findIngredient((int) $ingredientId) === null) {
                        throw new ValidationException('Nguyên liệu trong yêu cầu đã bị xoá.');
                    }
                    $rows[(int) $ingredientId] = self::toDecimal(self::toMilli($qty));
                }
                $this->writeRecipe($product, $rows);
                return;
        }
        throw new ValidationException('Loại yêu cầu không hợp lệ.');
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

    /**
     * Thêm (id null) hoặc sửa nhà cung cấp. Chủ tiệm: lưu ngay. Nhân viên kho: gửi chủ tiệm duyệt (D-43, D-57).
     *
     * @return string SAVED | PENDING
     */
    public function saveSupplier(?int $id, array $input, int $actorId, bool $isOwner): string
    {
        $data    = $this->supplierData($input);
        $current = null;
        if ($id !== null && ($current = $this->supplier($id)) === null) {
            throw new ValidationException('Không tìm thấy nhà cung cấp.');
        }
        return $this->repo->transaction(function () use ($id, $data, $current, $actorId, $isOwner): string {
            if ($isOwner) {
                $this->writeSupplier($id, $data);
                return self::SAVED;
            }
            $this->submitChange(
                'supplier', $id === null ? 'create' : 'update', $id,
                ($id === null ? 'Thêm' : 'Sửa') . ' nhà cung cấp "' . $data['name'] . '"',
                ['before' => $current === null ? null : $this->supplierFields($current), 'after' => $data],
                $actorId, date('Y-m-d H:i:s')
            );
            return self::PENDING;
        });
    }

    /** @return string SAVED | PENDING */
    public function deleteSupplier(int $id, int $actorId, bool $isOwner): string
    {
        $supplier = $this->supplier($id);
        if ($supplier === null) {
            throw new ValidationException('Không tìm thấy nhà cung cấp.');
        }
        if ($this->repo->supplierHasPurchases($id)) {
            throw new ValidationException('Nhà cung cấp "' . $supplier['name'] . '" đã có phiếu nhập hoặc yêu cầu nhập hàng nên không xoá được (giữ lịch sử nhập hàng).');
        }
        return $this->repo->transaction(function () use ($id, $supplier, $actorId, $isOwner): string {
            if ($isOwner) {
                $this->removeSupplier($id, 'Không tìm thấy nhà cung cấp.');
                return self::SAVED;
            }
            $this->submitChange(
                'supplier', 'delete', $id, 'Xoá nhà cung cấp "' . $supplier['name'] . '"',
                ['before' => $this->supplierFields($supplier), 'after' => null], $actorId, date('Y-m-d H:i:s')
            );
            return self::PENDING;
        });
    }

    /** @return array{name: string, phone: ?string, address: ?string, note: ?string} */
    private function supplierData(array $input): array
    {
        $address = AdminInput::text($input['address'] ?? null, 'địa chỉ', 0, 255);
        $note    = AdminInput::text($input['note'] ?? null, 'ghi chú', 0, 255);
        return [
            'name'    => AdminInput::text($input['name'] ?? null, 'tên nhà cung cấp', 2, 150),
            'phone'   => AdminInput::nullablePhone($input['phone'] ?? null),
            'address' => $address === '' ? null : $address,
            'note'    => $note === '' ? null : $note,
        ];
    }

    private function supplierFields(array $row): array
    {
        return ['name' => $row['name'], 'phone' => $row['phone'], 'address' => $row['address'], 'note' => $row['note']];
    }

    private function writeSupplier(?int $id, array $data): int
    {
        if ($id === null) {
            $id = $this->repo->insertSupplier($data['name'], $data['phone'], $data['address'], $data['note']);
            ActivityLog::record('supplier.create', 'supplier', $id, $data['name']);
            return $id;
        }
        $this->repo->updateSupplier($id, $data['name'], $data['phone'], $data['address'], $data['note']);
        ActivityLog::record('supplier.update', 'supplier', $id, $data['name']);
        return $id;
    }

    private function removeSupplier(int $id, string $missingMessage): void
    {
        $supplier = $this->supplier($id);
        if ($supplier === null) {
            throw new ValidationException($missingMessage);
        }
        if ($this->repo->supplierHasPurchases($id)) {
            throw new ValidationException('Nhà cung cấp "' . $supplier['name'] . '" đã có phiếu nhập hoặc yêu cầu nhập hàng nên không xoá được (giữ lịch sử nhập hàng).');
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

    /**
     * Thêm (id null) hoặc sửa nguyên liệu. Tồn kho và giá vốn không sửa tay ở đây (đi qua phiếu nhập / kiểm kho).
     * Chủ tiệm: lưu ngay. Nhân viên kho: gửi chủ tiệm duyệt (D-43, D-57).
     *
     * @return string SAVED | PENDING
     */
    public function saveIngredient(?int $id, array $input, int $actorId, bool $isOwner): string
    {
        $data    = $this->ingredientData($input, $id);
        $current = null;
        if ($id !== null && ($current = $this->repo->findIngredient($id)) === null) {
            throw new ValidationException('Không tìm thấy nguyên liệu.');
        }
        return $this->repo->transaction(function () use ($id, $data, $current, $actorId, $isOwner): string {
            if ($isOwner) {
                $this->writeIngredient($id, $data);
                return self::SAVED;
            }
            $this->submitChange(
                'ingredient', $id === null ? 'create' : 'update', $id,
                ($id === null ? 'Thêm' : 'Sửa') . ' nguyên liệu "' . $data['name'] . '"',
                ['before' => $current === null ? null : $this->ingredientFields($current), 'after' => $data],
                $actorId, date('Y-m-d H:i:s')
            );
            return self::PENDING;
        });
    }

    /** @return string SAVED | PENDING */
    public function deleteIngredient(int $id, int $actorId, bool $isOwner): string
    {
        $row = $id > 0 ? $this->repo->findIngredient($id) : null;
        if ($row === null) {
            throw new ValidationException('Không tìm thấy nguyên liệu.');
        }
        if ($this->repo->ingredientInUse($id)) {
            throw new ValidationException('Nguyên liệu "' . $row['name'] . '" đã có trong sổ kho, phiếu kho hoặc định mức món nên không xoá được.');
        }
        return $this->repo->transaction(function () use ($id, $row, $actorId, $isOwner): string {
            if ($isOwner) {
                $this->removeIngredient($id, 'Không tìm thấy nguyên liệu.');
                return self::SAVED;
            }
            $this->submitChange(
                'ingredient', 'delete', $id, 'Xoá nguyên liệu "' . $row['name'] . '"',
                ['before' => $this->ingredientFields($row), 'after' => null], $actorId, date('Y-m-d H:i:s')
            );
            return self::PENDING;
        });
    }

    /**
     * @param array $input name, unit, min_qty ("1,5" từ form hoặc "1.500" từ yêu cầu đã lưu)
     * @return array{name: string, unit: string, min_qty: string} min_qty là chuỗi DECIMAL
     */
    private function ingredientData(array $input, ?int $exceptId): array
    {
        $name = AdminInput::text($input['name'] ?? null, 'tên nguyên liệu', 2, 150);
        $unit = AdminInput::text($input['unit'] ?? null, 'đơn vị tính (' . self::UNITS_HINT . ')', 1, 20);
        $min  = self::toDecimal(self::parseQty($input['min_qty'] ?? '0', 'ngưỡng cảnh báo', true));
        if ($this->repo->ingredientNameExists($name, $exceptId)) {
            throw new ValidationException('Đã có nguyên liệu tên "' . $name . '".');
        }
        return ['name' => $name, 'unit' => $unit, 'min_qty' => $min];
    }

    private function ingredientFields(array $row): array
    {
        return ['name' => $row['name'], 'unit' => $row['unit'], 'min_qty' => self::toDecimal(self::toMilli($row['min_qty']))];
    }

    private function writeIngredient(?int $id, array $data): int
    {
        if ($id === null) {
            $id = $this->repo->insertIngredient($data['name'], $data['unit'], $data['min_qty']);
            ActivityLog::record('ingredient.create', 'ingredient', $id, $data['name'] . ' (' . $data['unit'] . ')');
            return $id;
        }
        $this->repo->updateIngredient($id, $data['name'], $data['unit'], $data['min_qty']);
        ActivityLog::record('ingredient.update', 'ingredient', $id, $data['name'] . ' (' . $data['unit'] . ', ngưỡng ' . self::qty($data['min_qty']) . ')');
        return $id;
    }

    private function removeIngredient(int $id, string $missingMessage): void
    {
        $row = $id > 0 ? $this->repo->findIngredient($id) : null;
        if ($row === null) {
            throw new ValidationException($missingMessage);
        }
        if ($this->repo->ingredientInUse($id)) {
            throw new ValidationException('Nguyên liệu "' . $row['name'] . '" đã có trong sổ kho, phiếu kho hoặc định mức món nên không xoá được.');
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
     * Chủ tiệm: lưu ngay và cập nhật "Tạm hết" / "Đang bán" của món. Nhân viên kho: gửi chủ tiệm duyệt (D-43).
     *
     * @return string SAVED | PENDING
     */
    public function saveRecipe(int $productId, array $input, int $actorId, bool $isOwner): string
    {
        $product = $productId > 0 ? $this->repo->findProduct($productId) : null;
        if ($product === null) {
            throw new ValidationException('Không tìm thấy món.');
        }
        $ids  = is_array($input['ingredient_id'] ?? null) ? array_values($input['ingredient_id']) : [];
        $qtys = is_array($input['quantity'] ?? null) ? array_values($input['quantity']) : [];

        $known = $this->ingredientNames();
        $rows  = [];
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
            if (count($rows) > self::maxLines()) {
                throw new ValidationException('Mỗi món tối đa ' . self::maxLines() . ' nguyên liệu.');
            }
        }
        ksort($rows);

        return $this->repo->transaction(function () use ($product, $rows, $known, $actorId, $isOwner): string {
            if ($isOwner) {
                $this->writeRecipe($product, $rows);
                return self::SAVED;
            }
            $before = [];
            foreach ($this->repo->recipeOf((int) $product['id']) as $row) {
                $before[(int) $row['ingredient_id']] = self::toDecimal(self::toMilli($row['quantity']));
            }
            $names = [];
            foreach (array_keys($before + $rows) as $ingredientId) {
                $names[$ingredientId] = $known[$ingredientId] ?? ('#' . $ingredientId);
            }
            $this->submitChange(
                'recipe', 'update', (int) $product['id'],
                'Sửa định mức món "' . $product['name'] . '" (' . count($rows) . ' nguyên liệu)',
                ['before' => ['rows' => $before], 'after' => ['rows' => $rows], 'names' => $names],
                $actorId, date('Y-m-d H:i:s')
            );
            return self::PENDING;
        });
    }

    /** @param array<int, string> $rows id nguyên liệu => lượng cho một phần (chuỗi DECIMAL) */
    private function writeRecipe(array $product, array $rows): void
    {
        $this->repo->transaction(function () use ($product, $rows): void {
            $this->repo->replaceRecipe((int) $product['id'], $rows);
            ActivityLog::record('recipe.update', 'product', (int) $product['id'], $product['name'] . ': ' . count($rows) . ' nguyên liệu');
            // Định mức đổi thì mức "đủ nguyên liệu cho một phần" của món đổi theo
            $this->refreshAvailability([], [(int) $product['id']]);
        });
    }

    /** @return array<int, string> id nguyên liệu => tên */
    private function ingredientNames(): array
    {
        $known = [];
        foreach ($this->repo->ingredients() as $row) {
            $known[(int) $row['id']] = $row['name'];
        }
        return $known;
    }

    // ------------------------------------------------------------------
    // Phiếu nhập
    // ------------------------------------------------------------------

    /**
     * Lập phiếu nhập (UC-5.5). Nhân viên kho: BẮT BUỘC chọn một yêu cầu nhập hàng đã duyệt; phiếu lưu ở "Chờ duyệt",
     * chưa cộng tồn, chờ chủ tiệm duyệt (UC-5.9). Chủ tiệm: có thể không gắn yêu cầu; phiếu được áp ngay khi lưu.
     * Tổng tiền = Σ làm tròn(SL x đơn giá).
     *
     * @param array $input supplier_id, stock_request_id, note, ingredient_id[], quantity[], unit_cost[]
     * @return array{id: int, code: string, result: string} result: SAVED (đã cộng tồn) | PENDING (đã gửi duyệt)
     * @throws ValidationException
     */
    public function createPurchase(array $input, int $actorId, bool $isOwner): array
    {
        $data = $this->purchaseData($input, $isOwner);

        return $this->repo->transaction(function () use ($data, $actorId, $isOwner): array {
            $now        = date('Y-m-d H:i:s');
            $purchaseId = null;
            for ($try = 0; $purchaseId === null; $try++) {
                if ($try >= 5) {
                    throw new \RuntimeException('Không sinh được mã phiếu nhập duy nhất.');
                }
                $purchaseId = $this->repo->insertPurchase(
                    self::newCode('PN'), $data['supplier_id'], $actorId, $data['total'], $data['note'], $now, 'pending', $data['request_id']
                );
            }
            $this->insertPurchaseLines($purchaseId, $data['lines']);
            $purchase = $this->repo->findPurchase($purchaseId);
            $summary  = 'Phiếu nhập ' . $purchase['code'] . ' - ' . $purchase['supplier_name'] . ' - ' . money((int) $purchase['total']);
            ActivityLog::record('purchase.create', 'purchase_order', $purchaseId, $summary . ($isOwner ? '' : ' (chờ duyệt)'));

            if ($isOwner) {
                $this->applyPurchase($purchaseId, $actorId, $now);
                return ['id' => $purchaseId, 'code' => $purchase['code'], 'result' => self::SAVED];
            }
            $this->submitChange('purchase', 'create', $purchaseId, $summary, null, $actorId, $now);
            return ['id' => $purchaseId, 'code' => $purchase['code'], 'result' => self::PENDING];
        });
    }

    /**
     * Người lập sửa phiếu nhập bị từ chối rồi gửi duyệt lại (UC-5.5 luồng phụ bước 5): giữ mã phiếu, thay nội dung,
     * phiếu về "Chờ duyệt" kèm một yêu cầu duyệt mới. Phiếu đã duyệt hoặc đang chờ duyệt thì không sửa được.
     *
     * @return array{id: int, code: string, result: string}
     */
    public function resubmitPurchase(int $id, array $input, int $actorId, bool $isOwner): array
    {
        $data = $this->purchaseData($input, $isOwner);

        return $this->repo->transaction(function () use ($id, $data, $actorId, $isOwner): array {
            $purchase = $this->repo->lockPurchase($id);
            if ($purchase === null) {
                throw new ValidationException('Không tìm thấy phiếu nhập.');
            }
            if ($purchase['status'] !== 'rejected') {
                throw new ValidationException('Chỉ sửa được phiếu nhập bị từ chối. Phiếu đã duyệt không sửa, không xoá.');
            }
            if ((int) $purchase['staff_id'] !== $actorId) {
                throw new ValidationException('Chỉ người lập phiếu mới được sửa và gửi lại phiếu này.');
            }
            $now = date('Y-m-d H:i:s');
            $this->repo->resubmitPurchase($id, $data['supplier_id'], $data['total'], $data['note'], $data['request_id'], $now);
            $this->repo->deletePurchaseItems($id);
            $this->insertPurchaseLines($id, $data['lines']);

            $fresh   = $this->repo->findPurchase($id);
            $summary = 'Phiếu nhập ' . $fresh['code'] . ' - ' . $fresh['supplier_name'] . ' - ' . money((int) $fresh['total']);
            ActivityLog::record('purchase.resubmit', 'purchase_order', $id, $summary);
            if ($isOwner) {
                $this->applyPurchase($id, $actorId, $now);
                return ['id' => $id, 'code' => $fresh['code'], 'result' => self::SAVED];
            }
            $this->submitChange('purchase', 'update', $id, $summary . ' (gửi lại)', null, $actorId, $now);
            return ['id' => $id, 'code' => $fresh['code'], 'result' => self::PENDING];
        });
    }

    /**
     * Áp một phiếu nhập đang "Chờ duyệt": cộng tồn (movement 'in'), tính lại giá vốn bình quân, đóng yêu cầu nhập hàng
     * liên kết thành "Đã nhập hàng" và cập nhật "Tạm hết" / "Đang bán" của các món dùng nguyên liệu vừa nhập.
     * Gọi BÊN TRONG giao dịch (chủ tiệm tự lập phiếu, hoặc chủ tiệm duyệt ở UC-5.9): lỗi giữa chừng thì huỷ toàn phiếu.
     *
     * D-87: khoá dòng yêu cầu nhập hàng, chỉ áp khi yêu cầu còn "Đã duyệt"; mỗi yêu cầu có tối đa một phiếu được áp.
     *
     * @throws ValidationException khi phiếu không còn chờ duyệt hoặc yêu cầu liên kết đã đóng
     */
    public function applyPurchase(int $purchaseId, int $deciderId, string $now): void
    {
        $purchase = $this->repo->lockPurchase($purchaseId);
        if ($purchase === null) {
            throw new ValidationException('Phiếu nhập trong yêu cầu không còn tồn tại.');
        }
        if ($purchase['status'] !== 'pending') {
            throw new ValidationException('Phiếu nhập ' . $purchase['code'] . ' không còn ở trạng thái "Chờ duyệt".');
        }
        $requestId = $purchase['stock_request_id'] === null ? null : (int) $purchase['stock_request_id'];
        if ($requestId !== null) {
            $request = $this->stockRequests->lock($requestId);
            if ($request === null || $request['status'] !== 'approved') {
                throw new ValidationException(
                    'Yêu cầu nhập hàng ' . ($request['code'] ?? '') . ' của phiếu này không còn ở trạng thái "Đã duyệt"'
                    . ' (đã có phiếu nhập khác được áp dụng), nên không áp dụng được phiếu ' . $purchase['code'] . '.'
                );
            }
        }

        $items = $this->repo->purchaseItems($purchaseId);
        if (!$items) {
            throw new ValidationException('Phiếu nhập ' . $purchase['code'] . ' không có dòng nào.');
        }
        $ingredientIds = array_map('intval', array_column($items, 'ingredient_id'));
        $locked        = $this->repo->lockIngredients($ingredientIds);
        $staffId       = $purchase['staff_id'] === null ? null : (int) $purchase['staff_id'];
        foreach ($items as $item) {
            $ingredientId = (int) $item['ingredient_id'];
            $row          = $locked[$ingredientId] ?? null;
            if ($row === null) {
                throw new ValidationException('Nguyên liệu trong phiếu ' . $purchase['code'] . ' đã bị xoá.');
            }
            $qtyMilli = self::toMilli($item['quantity']);
            $oldQty   = max(0, self::toMilli($row['stock_qty']));
            $newAvg   = (int) round(($oldQty * (int) $row['avg_cost'] + $qtyMilli * (int) $item['unit_cost']) / ($oldQty + $qtyMilli));

            $qty = self::toDecimal($qtyMilli);
            $this->repo->changeStock($ingredientId, $qty);
            $this->repo->setAvgCost($ingredientId, $newAvg);
            $this->repo->insertMovement($ingredientId, 'in', $qty, 'purchase', $purchaseId, 'Nhập hàng', $staffId, $now);
        }
        if ($requestId !== null) {
            $this->stockRequests->markReceived($requestId, $purchaseId, $now);
        }
        $this->repo->setPurchaseDecision($purchaseId, 'approved', $deciderId, $now, null);
        $this->refreshAvailability($ingredientIds);
    }

    /** Ghi phiếu nhập bị từ chối (không đổi tồn, không đóng yêu cầu nhập hàng liên kết - D-87). Gọi trong giao dịch duyệt. */
    public function rejectPurchase(int $purchaseId, int $deciderId, string $now, string $reason): void
    {
        $purchase = $this->repo->lockPurchase($purchaseId);
        if ($purchase !== null && $purchase['status'] === 'pending') {
            $this->repo->setPurchaseDecision($purchaseId, 'rejected', $deciderId, $now, $reason);
        }
    }

    /**
     * Kiểm tra dữ liệu form phiếu nhập.
     *
     * @return array{supplier_id: int, request_id: ?int, note: ?string, total: int,
     *               lines: array<int, array{qty: int, unit_cost: int, amount: int, name: string}>}
     */
    private function purchaseData(array $input, bool $isOwner): array
    {
        // Nhân viên kho chỉ lập phiếu theo yêu cầu nhập hàng đã duyệt; chủ tiệm được lập trực tiếp (D-79)
        $rawRequest = $input['stock_request_id'] ?? '';
        $requestId  = is_string($rawRequest) && ctype_digit($rawRequest) && strlen($rawRequest) <= 10 ? (int) $rawRequest : 0;
        if ($requestId === 0 && (!$isOwner || (is_string($rawRequest) && trim($rawRequest) !== ''))) {
            throw new ValidationException('Chọn yêu cầu nhập hàng đã duyệt.');
        }
        if ($requestId !== 0) {
            $request = $this->stockRequests->find($requestId);
            if ($request === null || $request['status'] !== 'approved') {
                throw new ValidationException('Chọn yêu cầu nhập hàng đã duyệt.');
            }
        }
        $supplierId = is_string($input['supplier_id'] ?? null) && ctype_digit($input['supplier_id']) ? (int) $input['supplier_id'] : 0;
        if ($this->supplier($supplierId) === null) {
            throw new ValidationException('Vui lòng chọn nhà cung cấp.');
        }
        $note  = AdminInput::text($input['note'] ?? null, 'ghi chú', 0, 255);
        $lines = $this->documentLines($input, 'số lượng nhập', 'đơn giá nhập', 'Phiếu nhập chưa có dòng nào. Chọn nguyên liệu, số lượng và đơn giá.');
        $total = 0;
        foreach ($lines as $line) {
            $total += $line['amount'];
        }
        if ($total > Settings::int('purchase_max_total')) {
            throw new ValidationException(
                'Tổng tiền phiếu nhập vượt quá ' . money(Settings::int('purchase_max_total')) . '. Vui lòng kiểm tra lại số lượng và đơn giá.'
            );
        }
        return [
            'supplier_id' => $supplierId,
            'request_id'  => $requestId === 0 ? null : $requestId,
            'note'        => $note === '' ? null : $note,
            'total'       => $total,
            'lines'       => $lines,
        ];
    }

    /**
     * Các dòng nguyên liệu - số lượng - đơn giá của phiếu nhập hoặc yêu cầu nhập hàng (ingredient_id[], quantity[], unit_cost[]).
     * Dòng không chọn nguyên liệu bị bỏ qua và KHÔNG tính vào giới hạn số dòng.
     *
     * @return array<int, array{qty: int, unit_cost: int, amount: int, name: string}> theo id nguyên liệu tăng dần
     */
    public function documentLines(array $input, string $qtyLabel, string $costLabel, string $emptyMessage): array
    {
        $ids   = is_array($input['ingredient_id'] ?? null) ? array_values($input['ingredient_id']) : [];
        $qtys  = is_array($input['quantity'] ?? null) ? array_values($input['quantity']) : [];
        $costs = is_array($input['unit_cost'] ?? null) ? array_values($input['unit_cost']) : [];

        $known   = $this->ingredientNames();
        $maxCost = Settings::int('purchase_max_unit_cost');
        $lines   = [];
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
            if (count($lines) >= self::maxLines()) {
                throw new ValidationException('Mỗi phiếu tối đa ' . self::maxLines() . ' dòng.');
            }
            $qty  = self::parseQty($qtys[$i] ?? null, $qtyLabel . ' của "' . $known[$id] . '"');
            $cost = AdminInput::money($costs[$i] ?? null, $costLabel . ' của "' . $known[$id] . '"', 0, $maxCost);
            $lines[$id] = ['qty' => $qty, 'unit_cost' => $cost, 'amount' => (int) round($qty * $cost / 1000), 'name' => $known[$id]];
        }
        if (!$lines) {
            throw new ValidationException($emptyMessage);
        }
        ksort($lines);
        return $lines;
    }

    private function insertPurchaseLines(int $purchaseId, array $lines): void
    {
        foreach ($lines as $ingredientId => $line) {
            $this->repo->insertPurchaseItem($purchaseId, $ingredientId, self::toDecimal($line['qty']), $line['unit_cost']);
        }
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
     * Lập phiếu kiểm kho (UC-5.6): với mỗi nguyên liệu được nhập số đếm thực tế, chụp lại tồn hệ thống NGAY LÚC LƯU
     * (đã khoá dòng) và tính chênh lệch = số đếm - tồn hệ thống lúc kiểm.
     *  - Không có dòng lệch: phiếu lưu xong ngay, không ghi sổ kho, không cần duyệt.
     *  - Có lệch, chủ tiệm lập: điều chỉnh ngay.
     *  - Có lệch, nhân viên kho lập: phiếu "Chờ duyệt", tồn chưa đổi; chủ tiệm duyệt ở UC-5.9 (D-43).
     *
     * @param array $input actual[id nguyên liệu] = số đếm (để trống = không kiểm), reason[id] = lý do, note
     * @return array{id: int, code: string, result: string, diffs: int} result: SAVED | PENDING; diffs: số dòng lệch
     */
    public function createCount(array $input, int $actorId, bool $isOwner): array
    {
        $note      = AdminInput::text($input['note'] ?? null, 'ghi chú', 0, 255);
        $actual    = is_array($input['actual'] ?? null) ? $input['actual'] : [];
        $reasons   = is_array($input['reason'] ?? null) ? $input['reason'] : [];
        $reasonMax = min(255, max(1, Settings::int('stock_count_reason_max_length')));

        $known   = $this->ingredientNames();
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
                'reason' => AdminInput::text($reasons[$rawId] ?? null, 'lý do chênh lệch của "' . $known[$id] . '"', 0, $reasonMax),
            ];
        }
        if (!$counted) {
            throw new ValidationException('Nhập số đếm thực tế cho ít nhất một nguyên liệu.');
        }
        ksort($counted);

        return $this->repo->transaction(function () use ($counted, $note, $actorId, $isOwner): array {
            $now     = date('Y-m-d H:i:s');
            $locked  = $this->repo->lockIngredients(array_keys($counted));
            $diffs   = 0;
            $systems = [];
            foreach ($counted as $ingredientId => $line) {
                $row = $locked[$ingredientId] ?? null;
                if ($row === null) {
                    throw new ValidationException('Nguyên liệu không còn tồn tại. Vui lòng tải lại trang.');
                }
                $systems[$ingredientId] = self::toMilli($row['stock_qty']);
                $diffs += $line['qty'] !== $systems[$ingredientId] ? 1 : 0;
            }

            $countId = null;
            for ($try = 0; $countId === null; $try++) {
                if ($try >= 5) {
                    throw new \RuntimeException('Không sinh được mã phiếu kiểm kho duy nhất.');
                }
                // Phiếu không lệch là xong ngay ('approved'); phiếu có lệch chờ áp chênh lệch ('pending')
                $countId = $this->repo->insertCount(self::newCode('KK'), $actorId, $note === '' ? null : $note, $now, $diffs > 0 ? 'pending' : 'approved');
            }
            foreach ($counted as $ingredientId => $line) {
                $this->repo->insertCountItem(
                    $countId, $ingredientId, self::toDecimal($systems[$ingredientId]), self::toDecimal($line['qty']),
                    $line['reason'] === '' ? null : $line['reason']
                );
            }
            $count   = $this->repo->findCount($countId);
            $summary = 'Phiếu kiểm kho ' . $count['code'] . ' - ' . count($counted) . ' nguyên liệu, ' . $diffs . ' dòng lệch';
            ActivityLog::record('stockcount.create', 'stock_count', $countId, $summary . ($diffs > 0 && !$isOwner ? ' (chờ duyệt)' : ''));

            $result = self::SAVED;
            if ($diffs > 0 && $isOwner) {
                $this->applyCount($countId, $actorId, $now);
            } elseif ($diffs > 0) {
                $this->submitChange('stock_count', 'create', $countId, $summary, null, $actorId, $now);
                $result = self::PENDING;
            }
            return ['id' => $countId, 'code' => $count['code'], 'result' => $result, 'diffs' => $diffs];
        });
    }

    /**
     * Áp một phiếu kiểm kho đang "Chờ duyệt": cộng / trừ ĐÚNG PHẦN CHÊNH LỆCH (số đếm - tồn hệ thống lúc kiểm) vào tồn
     * hiện tại, không ghi đè tồn, để không mất các đơn bán ra trong lúc chờ duyệt; ghi sổ kho "Điều chỉnh" cho dòng lệch;
     * không đổi giá vốn; cập nhật "Tạm hết" / "Đang bán" của các món bị ảnh hưởng. Gọi BÊN TRONG giao dịch.
     *
     * @throws ValidationException khi phiếu không còn chờ duyệt
     */
    public function applyCount(int $countId, int $deciderId, string $now): void
    {
        $count = $this->repo->lockCount($countId);
        if ($count === null) {
            throw new ValidationException('Phiếu kiểm kho trong yêu cầu không còn tồn tại.');
        }
        if ($count['status'] !== 'pending') {
            throw new ValidationException('Phiếu kiểm kho ' . $count['code'] . ' không còn ở trạng thái "Chờ duyệt".');
        }
        $items         = $this->repo->countItems($countId);
        $ingredientIds = array_map('intval', array_column($items, 'ingredient_id'));
        $locked        = $this->repo->lockIngredients($ingredientIds);
        $staffId       = $count['staff_id'] === null ? null : (int) $count['staff_id'];
        $changed       = [];
        foreach ($items as $item) {
            $ingredientId = (int) $item['ingredient_id'];
            if (!isset($locked[$ingredientId])) {
                throw new ValidationException('Nguyên liệu trong phiếu ' . $count['code'] . ' đã bị xoá.');
            }
            $diff = self::toMilli($item['actual_qty']) - self::toMilli($item['system_qty']);
            if ($diff === 0) {
                continue;   // số đếm bằng tồn: có dòng phiếu nhưng không ghi sổ kho
            }
            $this->repo->changeStock($ingredientId, self::toDecimal($diff));
            $this->repo->insertMovement(
                $ingredientId, 'adjust', self::toDecimal($diff), 'count', $countId,
                'Kiểm kho' . ($item['reason'] !== null && $item['reason'] !== '' ? ': ' . $item['reason'] : ''), $staffId, $now
            );
            $changed[] = $ingredientId;
        }
        $this->repo->setCountDecision($countId, 'approved', $deciderId, $now, null);
        $this->refreshAvailability($changed);
    }

    /** Ghi phiếu kiểm kho bị từ chối (tồn không đổi). Gọi trong giao dịch duyệt. */
    public function rejectCount(int $countId, int $deciderId, string $now, string $reason): void
    {
        $count = $this->repo->lockCount($countId);
        if ($count !== null && $count['status'] === 'pending') {
            $this->repo->setCountDecision($countId, 'rejected', $deciderId, $now, $reason);
        }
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
     * Sau khi trừ, món nào không còn đủ nguyên liệu cho một phần thì tự chuyển "Tạm hết" (D-57, D-79).
     */
    public function deductForOrder(int $orderId, string $orderCode, ?int $staffId, string $now): void
    {
        $needs = $this->repo->needsOfOrder($orderId);
        if (!$needs || $this->repo->orderAlreadyDeducted($orderId)) {
            return;
        }
        // needsOfOrder() đã xếp theo id nguyên liệu tăng dần: cùng thứ tự khoá với phiếu nhập / kiểm kho
        $deducted = [];
        foreach ($needs as $need) {
            $milli = self::toMilli($need['quantity']);
            if ($milli <= 0) {
                continue;
            }
            $qty = self::toDecimal(-$milli);
            $this->repo->changeStock((int) $need['ingredient_id'], $qty);
            $this->repo->insertMovement((int) $need['ingredient_id'], 'out', $qty, 'order', $orderId, 'Xuất theo đơn ' . $orderCode, $staffId, $now);
            $deducted[] = (int) $need['ingredient_id'];
        }
        $this->refreshAvailability($deducted);
    }

    // ------------------------------------------------------------------
    // Tự chuyển "Tạm hết" / "Đang bán" theo tồn (UC-5.1, D-57, D-79)
    // ------------------------------------------------------------------

    /**
     * Đưa trạng thái bán của món về đúng mức đủ nguyên liệu cho MỘT phần: món "Đang bán" có một nguyên liệu trong định mức
     * tồn nhỏ hơn lượng một phần -> "Tạm hết"; món "Tạm hết" không còn thiếu nguyên liệu nào -> "Đang bán".
     * Không ai bật tay; không bao giờ mở món "Đang ẩn"; món chưa khai báo định mức không tự chuyển "Tạm hết".
     * Gọi sau mọi thay đổi tồn (trừ kho theo đơn, áp phiếu nhập, áp phiếu kiểm kho) hoặc thay đổi định mức, trong cùng giao dịch.
     *
     * @param int[] $ingredientIds nguyên liệu vừa đổi tồn: xét các món có định mức dùng chúng
     * @param int[] $productIds    xét thêm đúng các món này (món vừa đổi định mức, món chủ tiệm vừa lưu / mở bán lại)
     * @return array<int, string> id món => trạng thái mới, chỉ gồm món vừa đổi trạng thái
     */
    public function refreshAvailability(array $ingredientIds, array $productIds = []): array
    {
        $ids = array_values(array_unique(array_merge(
            array_map('intval', $productIds),
            $this->repo->productIdsUsingIngredients(array_values(array_unique(array_map('intval', $ingredientIds))))
        )));
        if (!$ids) {
            return [];
        }
        sort($ids);
        $before = $this->repo->productStatuses($ids);
        $this->repo->syncProductAvailability($ids);
        $changes = [];
        foreach ($this->repo->productStatuses($ids) as $id => $row) {
            if (isset($before[$id]) && $before[$id]['status'] !== $row['status']) {
                $changes[$id] = $row['status'];
                ActivityLog::record(
                    'product.auto_status', 'product', $id,
                    $row['name'] . ' -> ' . ($row['status'] === 'sold_out' ? 'Tạm hết (thiếu nguyên liệu cho một phần)' : 'Đang bán (đã đủ nguyên liệu)')
                );
            }
        }
        return $changes;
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

    /** Mã chứng từ: tiền tố (PN phiếu nhập, KK kiểm kho, YC yêu cầu nhập hàng) + ngày + 4 ký tự ngẫu nhiên, ví dụ PN261120-K7QX. */
    public static function newCode(string $prefix): string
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
