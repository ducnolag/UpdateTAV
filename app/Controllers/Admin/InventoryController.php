<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\User;
use App\Services\Catalog\InventoryApprovalService;
use App\Services\Catalog\InventoryService;
use App\Services\Catalog\StockRequestService;

/**
 * Kho nguyên liệu (QT-5). Chỉ chủ tiệm và nhân viên kho (D-12): phân quyền khai báo ở config/routes.php.
 * Chủ tiệm: thao tác nào cũng áp dụng ngay (nút "Lưu"). Nhân viên kho: mọi thay đổi là một yêu cầu "Gửi duyệt",
 * chỉ có hiệu lực khi chủ tiệm duyệt ở màn "Yêu cầu chờ duyệt" (UC-5.9, D-43, D-57).
 */
class InventoryController extends AdminController
{
    private const BASE = '/admin/kho';

    private InventoryService $inventory;

    public function __construct()
    {
        $this->inventory = new InventoryService();
    }

    private function isOwner(): bool
    {
        return Auth::role() === User::ROLE_OWNER;
    }

    // ---------- Tổng quan tồn kho và sổ kho ----------

    public function index(): void
    {
        $this->admin('admin/inventory/index', [
            'title'       => 'Tồn kho',
            'active'      => 'inventory',
            'ingredients' => $this->inventory->ingredients(),
            'isOwner'     => $this->isOwner(),
        ]);
    }

    public function ledger(string $id): void
    {
        $data = $this->inventory->ledger($this->id($id), (int) $this->query('trang'));
        if ($data === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/inventory/ledger', $data + [
            'title' => 'Sổ kho: ' . $data['ingredient']['name'], 'active' => 'inventory', 'isOwner' => $this->isOwner(),
        ]);
    }

    // ---------- Nhà cung cấp ----------

    public function suppliers(): void
    {
        $this->prefillFromRejected('supplier', 'create');
        $this->admin('admin/inventory/suppliers', [
            'title'     => 'Nhà cung cấp',
            'active'    => 'suppliers',
            'suppliers' => $this->inventory->suppliers(),
            'editing'   => null,
            'isOwner'   => $this->isOwner(),
        ]);
    }

    public function editSupplier(string $id): void
    {
        $supplier = $this->inventory->supplier($this->id($id));
        if ($supplier === null) {
            $this->notFound();
            return;
        }
        $this->prefillFromRejected('supplier', 'update', (int) $supplier['id']);
        $this->admin('admin/inventory/suppliers', [
            'title'     => 'Sửa nhà cung cấp',
            'active'    => 'suppliers',
            'suppliers' => $this->inventory->suppliers(),
            'editing'   => $supplier,
            'isOwner'   => $this->isOwner(),
        ]);
    }

    public function storeSupplier(): void
    {
        try {
            $result = $this->inventory->saveSupplier(null, $_POST, (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nha-cung-cap', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE . '/nha-cung-cap', $this->outcome($result, 'Đã thêm nhà cung cấp.', 'thêm nhà cung cấp'));
    }

    public function updateSupplier(string $id): void
    {
        $id = $this->id($id);
        try {
            $result = $this->inventory->saveSupplier($id, $_POST, (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nha-cung-cap/' . $id . '/sua', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE . '/nha-cung-cap', $this->outcome($result, 'Đã lưu nhà cung cấp.', 'sửa nhà cung cấp'));
    }

    public function destroySupplier(string $id): void
    {
        try {
            $result = $this->inventory->deleteSupplier($this->id($id), (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nha-cung-cap', $e->getMessage());
        }
        $this->done(self::BASE . '/nha-cung-cap', $this->outcome($result, 'Đã xoá nhà cung cấp.', 'xoá nhà cung cấp'));
    }

    // ---------- Nguyên liệu ----------

    public function ingredients(): void
    {
        $this->prefillFromRejected('ingredient', 'create');
        $this->admin('admin/inventory/ingredients', [
            'title'       => 'Nguyên liệu',
            'active'      => 'ingredients',
            'ingredients' => $this->inventory->ingredients(),
            'editing'     => null,
            'isOwner'     => $this->isOwner(),
        ]);
    }

    public function editIngredient(string $id): void
    {
        $ingredient = $this->inventory->ingredient($this->id($id));
        if ($ingredient === null) {
            $this->notFound();
            return;
        }
        $this->prefillFromRejected('ingredient', 'update', $ingredient['id']);
        $this->admin('admin/inventory/ingredients', [
            'title'       => 'Sửa nguyên liệu',
            'active'      => 'ingredients',
            'ingredients' => $this->inventory->ingredients(),
            'editing'     => $ingredient,
            'isOwner'     => $this->isOwner(),
        ]);
    }

    public function storeIngredient(): void
    {
        try {
            $result = $this->inventory->saveIngredient(null, $_POST, (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nguyen-lieu', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE . '/nguyen-lieu', $this->outcome(
            $result, 'Đã thêm nguyên liệu. Tồn kho bắt đầu từ 0 - hãy tạo phiếu nhập hoặc phiếu kiểm kho.', 'thêm nguyên liệu'
        ));
    }

    public function updateIngredient(string $id): void
    {
        $id = $this->id($id);
        try {
            $result = $this->inventory->saveIngredient($id, $_POST, (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nguyen-lieu/' . $id . '/sua', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE . '/nguyen-lieu', $this->outcome($result, 'Đã lưu nguyên liệu.', 'sửa nguyên liệu'));
    }

    public function destroyIngredient(string $id): void
    {
        try {
            $result = $this->inventory->deleteIngredient($this->id($id), (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nguyen-lieu', $e->getMessage());
        }
        $this->done(self::BASE . '/nguyen-lieu', $this->outcome($result, 'Đã xoá nguyên liệu.', 'xoá nguyên liệu'));
    }

    // ---------- Định mức món ----------

    public function recipes(): void
    {
        $this->admin('admin/inventory/recipes', [
            'title'    => 'Định mức món',
            'active'   => 'recipes',
            'products' => $this->inventory->recipeProducts(),
        ]);
    }

    public function editRecipe(string $productId): void
    {
        $data = $this->inventory->recipeEditor($this->id($productId));
        if ($data === null) {
            $this->notFound();
            return;
        }
        // Dòng điền lại: nội dung vừa nhập bị lỗi, hoặc nội dung của yêu cầu bị từ chối (để sửa rồi gửi lại)
        $lines = $this->oldLines();
        if ($lines === null) {
            $rejected = (new InventoryApprovalService())->rejectedOf($this->id($this->query('yeu-cau')), (int) Auth::id(), 'recipe');
            if ($rejected !== null && $rejected['ref_id'] === (int) $data['product']['id']) {
                $lines = [];
                foreach ($rejected['payload']['after']['rows'] ?? [] as $ingredientId => $qty) {
                    $lines[] = ['ingredient_id' => (string) $ingredientId, 'quantity' => InventoryService::qtyInput($qty)];
                }
            }
        }
        $this->admin('admin/inventory/recipe_form', $data + [
            'title'   => 'Định mức: ' . $data['product']['name'],
            'active'  => 'recipes',
            'lines'   => $lines,
            'isOwner' => $this->isOwner(),
        ]);
    }

    public function updateRecipe(string $productId): void
    {
        $id = $this->id($productId);
        try {
            $result = $this->inventory->saveRecipe($id, $_POST, (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/dinh-muc/' . $id, $e->getMessage(), $this->oldInput(['lines_json' => $this->postedLines(['quantity'])]));
        }
        $this->done(self::BASE . '/dinh-muc/' . $id, $this->outcome(
            $result, 'Đã lưu định mức. Đơn hoàn tất từ bây giờ sẽ tự trừ kho theo định mức này.', 'sửa định mức'
        ));
    }

    // ---------- Phiếu nhập ----------

    public function purchases(): void
    {
        $this->admin('admin/inventory/purchases', $this->inventory->purchases((int) $this->query('trang')) + [
            'title' => 'Phiếu nhập', 'active' => 'purchases', 'isOwner' => $this->isOwner(), 'statuses' => InventoryService::STATUSES,
        ]);
    }

    public function createPurchase(): void
    {
        // Điền sẵn từ yêu cầu nhập hàng đã duyệt (?yeu-cau=<id>): nhà cung cấp và các dòng dự kiến, người lập sửa thành số thực nhận
        $prefill = ['supplier_id' => '', 'stock_request_id' => '', 'note' => ''];
        $lines   = $this->oldLines();
        if ($lines === null) {
            $request = (new StockRequestService())->find($this->id($this->query('yeu-cau')));
            if ($request !== null && $request['request']['status'] === 'approved') {
                $prefill['supplier_id']      = (string) $request['request']['supplier_id'];
                $prefill['stock_request_id'] = (string) $request['request']['id'];
                $lines = $this->linesOf($request['items']);
            }
        }
        $this->purchaseForm(null, $prefill, $lines);
    }

    public function storePurchase(): void
    {
        try {
            $purchase = $this->inventory->createPurchase($_POST, (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            // Báo lỗi và giữ nội dung đã nhập (HĐ-5.5 A4)
            $this->fail(self::BASE . '/nhap-hang/them', $e->getMessage(), $this->oldInput(['lines_json' => $this->postedLines(['quantity', 'unit_cost'])]));
        }
        $this->done(self::BASE . '/nhap-hang/' . $purchase['id'], $purchase['result'] === InventoryService::SAVED
            ? 'Đã lưu phiếu và cộng tồn kho'
            : 'Đã gửi duyệt phiếu ' . $purchase['code']);
    }

    public function showPurchase(string $id): void
    {
        $data = $this->inventory->purchase($this->id($id));
        if ($data === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/inventory/purchase_show', $data + [
            'title'    => 'Phiếu nhập ' . $data['purchase']['code'],
            'active'   => 'purchases',
            'isOwner'  => $this->isOwner(),
            'statuses' => InventoryService::STATUSES,
            'canEdit'  => $this->canResubmit($data['purchase']),
        ]);
    }

    /** Người lập mở lại phiếu bị từ chối để sửa rồi gửi lại. */
    public function editPurchase(string $id): void
    {
        $data = $this->inventory->purchase($this->id($id));
        if ($data === null) {
            $this->notFound();
            return;
        }
        if (!$this->canResubmit($data['purchase'])) {
            $this->fail(self::BASE . '/nhap-hang/' . $data['purchase']['id'], 'Chỉ người lập mới sửa được phiếu nhập bị từ chối. Phiếu đã duyệt không sửa, không xoá.');
        }
        $prefill = [
            'supplier_id'      => (string) $data['purchase']['supplier_id'],
            'stock_request_id' => (string) ($data['purchase']['stock_request_id'] ?? ''),
            'note'             => (string) ($data['purchase']['note'] ?? ''),
        ];
        $this->purchaseForm($data['purchase'], $prefill, $this->oldLines() ?? $this->linesOf($data['items']));
    }

    public function updatePurchase(string $id): void
    {
        $id = $this->id($id);
        try {
            $purchase = $this->inventory->resubmitPurchase($id, $_POST, (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nhap-hang/' . $id . '/sua', $e->getMessage(), $this->oldInput(['lines_json' => $this->postedLines(['quantity', 'unit_cost'])]));
        }
        $this->done(self::BASE . '/nhap-hang/' . $purchase['id'], $purchase['result'] === InventoryService::SAVED
            ? 'Đã lưu phiếu và cộng tồn kho'
            : 'Đã gửi duyệt phiếu ' . $purchase['code']);
    }

    /**
     * @param array|null   $editing phiếu bị từ chối đang sửa (null: phiếu mới)
     * @param array        $prefill supplier_id, stock_request_id, note
     * @param array[]|null $lines   các dòng điền sẵn: ingredient_id, quantity, unit_cost
     */
    private function purchaseForm(?array $editing, array $prefill, ?array $lines): void
    {
        $this->admin('admin/inventory/purchase_form', [
            'title'       => $editing === null ? 'Tạo phiếu nhập' : 'Sửa phiếu nhập ' . $editing['code'],
            'active'      => 'purchases',
            'suppliers'   => $this->inventory->suppliers(),
            'ingredients' => $this->inventory->ingredients(),
            'requests'    => (new StockRequestService())->approved(),
            'rows'        => InventoryService::FORM_ROWS,
            'editing'     => $editing,
            'prefill'     => $prefill,
            'lines'       => $lines ?? [],
            'isOwner'     => $this->isOwner(),
        ]);
    }

    private function canResubmit(array $purchase): bool
    {
        return $purchase['status'] === 'rejected' && (int) $purchase['staff_id'] === (int) Auth::id();
    }

    // ---------- Phiếu kiểm kho ----------

    public function counts(): void
    {
        $this->admin('admin/inventory/counts', $this->inventory->counts((int) $this->query('trang')) + [
            'title' => 'Kiểm kho', 'active' => 'stockcounts', 'isOwner' => $this->isOwner(), 'statuses' => InventoryService::STATUSES,
        ]);
    }

    public function createCount(): void
    {
        $decode = static function (string $json): array {
            $data = json_decode($json, true);
            return is_array($data) ? array_filter($data, 'is_string') : [];
        };
        $this->admin('admin/inventory/count_form', [
            'title'       => 'Tạo phiếu kiểm kho',
            'active'      => 'stockcounts',
            'ingredients' => $this->inventory->ingredients(),
            'isOwner'     => $this->isOwner(),
            // Nội dung vừa nhập bị lỗi: số đếm và lý do theo id nguyên liệu
            'oldNote'     => old('note'),
            'oldActual'   => $decode(old('actual_json')),
            'oldReason'   => $decode(old('reason_json')),
        ]);
    }

    public function storeCount(): void
    {
        try {
            $count = $this->inventory->createCount($_POST, (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            $encode = static function ($value): string {
                $map = [];
                foreach (is_array($value) ? $value : [] as $key => $text) {
                    if (is_string($text) && $text !== '') {
                        $map[(string) $key] = mb_substr($text, 0, 255);
                    }
                }
                return (string) json_encode($map, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
            };
            $this->fail(self::BASE . '/kiem-kho/them', $e->getMessage(), $this->oldInput([
                'actual_json' => $encode($_POST['actual'] ?? null),
                'reason_json' => $encode($_POST['reason'] ?? null),
            ]));
        }
        if ($count['diffs'] === 0) {
            $message = 'Đã lưu phiếu kiểm kho ' . $count['code'] . '. Số đếm khớp tồn hệ thống nên không cần điều chỉnh.';
        } elseif ($count['result'] === InventoryService::SAVED) {
            $message = 'Đã lưu phiếu kiểm kho ' . $count['code'] . ' và điều chỉnh tồn theo phần chênh lệch.';
        } else {
            $message = 'Đã gửi duyệt phiếu ' . $count['code'] . '. Tồn kho chưa đổi cho tới khi chủ tiệm duyệt.';
        }
        $this->done(self::BASE . '/kiem-kho/' . $count['id'], $message);
    }

    public function showCount(string $id): void
    {
        $data = $this->inventory->count($this->id($id));
        if ($data === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/inventory/count_show', $data + [
            'title' => 'Phiếu kiểm kho ' . $data['count']['code'], 'active' => 'stockcounts',
            'isOwner' => $this->isOwner(), 'statuses' => InventoryService::STATUSES,
        ]);
    }

    // ------------------------------------------------------------------

    /** Câu báo sau một thao tác kho nền: chủ tiệm thì đã lưu, nhân viên kho thì đã gửi duyệt. */
    private function outcome(string $result, string $saved, string $what): string
    {
        return $result === InventoryService::SAVED
            ? $saved
            : 'Đã gửi yêu cầu ' . $what . '. Thay đổi chỉ có hiệu lực khi chủ tiệm duyệt.';
    }

    /**
     * Các dòng của form phiếu (ingredient_id[], quantity[], unit_cost[]) vừa gửi lên, gói thành JSON để điền lại khi lỗi.
     *
     * @param string[] $fields các cột ngoài ingredient_id
     */
    private function postedLines(array $fields): string
    {
        $ids   = is_array($_POST['ingredient_id'] ?? null) ? array_values($_POST['ingredient_id']) : [];
        $lines = [];
        foreach (array_slice($ids, 0, 400) as $i => $id) {
            $line = ['ingredient_id' => is_string($id) ? mb_substr($id, 0, 12) : ''];
            foreach ($fields as $field) {
                $values       = is_array($_POST[$field] ?? null) ? array_values($_POST[$field]) : [];
                $line[$field] = is_string($values[$i] ?? null) ? mb_substr($values[$i], 0, 20) : '';
            }
            if (implode('', $line) !== '') {
                $lines[] = $line;
            }
        }
        return (string) json_encode($lines, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    /** Các dòng người dùng vừa nhập ở lần gửi bị lỗi; null nếu không phải form vừa bị trả về. */
    private function oldLines(): ?array
    {
        if (old('_submitted') !== '1') {
            return null;
        }
        $lines = json_decode(old('lines_json'), true);
        return is_array($lines) ? array_values(array_filter($lines, 'is_array')) : [];
    }

    /** Dòng của phiếu / yêu cầu đã lưu -> dòng để điền vào form. */
    private function linesOf(array $items): array
    {
        $lines = [];
        foreach ($items as $item) {
            $lines[] = [
                'ingredient_id' => (string) $item['ingredient_id'],
                'quantity'      => InventoryService::qtyInput($item['quantity']),
                'unit_cost'     => (string) (int) $item['unit_cost'],
            ];
        }
        return $lines;
    }

    /**
     * Mở form từ một yêu cầu bị từ chối của chính người lập (?yeu-cau=<id>): điền lại nội dung đã gửi để sửa rồi gửi lại
     * (UC-5.4 luồng phụ bước 6). Không đụng tới khi form vừa bị trả về vì lỗi.
     */
    private function prefillFromRejected(string $type, string $action, ?int $refId = null): void
    {
        $requestId = $this->id($this->query('yeu-cau'));
        if ($requestId === 0 || isset($_SESSION['_flash']['_old'])) {
            return;
        }
        $request = (new InventoryApprovalService())->rejectedOf($requestId, (int) Auth::id(), $type);
        if ($request === null || $request['action'] !== $action || ($refId !== null && $request['ref_id'] !== $refId)) {
            return;
        }
        $after = is_array($request['payload']['after'] ?? null) ? $request['payload']['after'] : [];
        if (isset($after['min_qty'])) {
            $after['min_qty'] = InventoryService::qtyInput($after['min_qty']);
        }
        flash('_old', array_map('strval', array_filter($after, 'is_scalar')) + ['_submitted' => '1']);
    }
}
