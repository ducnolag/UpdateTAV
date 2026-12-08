<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Catalog\InventoryService;

/**
 * Kho nguyên liệu. Chủ tiệm: mọi màn hình. Nhân viên: xem tồn kho, sổ kho, tạo/xem phiếu nhập và phiếu kiểm kho
 * (phân quyền khai báo ở config/routes.php).
 */
class InventoryController extends AdminController
{
    private const BASE = '/admin/kho';

    private InventoryService $inventory;

    public function __construct()
    {
        $this->inventory = new InventoryService();
    }

    // ---------- Tổng quan tồn kho và sổ kho ----------

    public function index(): void
    {
        $this->admin('admin/inventory/index', [
            'title'       => 'Tồn kho',
            'active'      => 'inventory',
            'ingredients' => $this->inventory->ingredients(),
            'isOwner'     => Auth::role() === 'owner',
        ]);
    }

    public function ledger(string $id): void
    {
        $data = $this->inventory->ledger($this->id($id), (int) $this->query('trang'));
        if ($data === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/inventory/ledger', $data + ['title' => 'Sổ kho: ' . $data['ingredient']['name'], 'active' => 'inventory']);
    }

    // ---------- Nhà cung cấp (chủ tiệm) ----------

    public function suppliers(): void
    {
        $this->admin('admin/inventory/suppliers', [
            'title'     => 'Nhà cung cấp',
            'active'    => 'suppliers',
            'suppliers' => $this->inventory->suppliers(),
            'editing'   => null,
        ]);
    }

    public function editSupplier(string $id): void
    {
        $supplier = $this->inventory->supplier($this->id($id));
        if ($supplier === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/inventory/suppliers', [
            'title'     => 'Sửa nhà cung cấp',
            'active'    => 'suppliers',
            'suppliers' => $this->inventory->suppliers(),
            'editing'   => $supplier,
        ]);
    }

    public function storeSupplier(): void
    {
        try {
            $this->inventory->saveSupplier(null, $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nha-cung-cap', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE . '/nha-cung-cap', 'Đã thêm nhà cung cấp.');
    }

    public function updateSupplier(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->inventory->saveSupplier($id, $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nha-cung-cap/' . $id . '/sua', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE . '/nha-cung-cap', 'Đã lưu nhà cung cấp.');
    }

    public function destroySupplier(string $id): void
    {
        try {
            $this->inventory->deleteSupplier($this->id($id));
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nha-cung-cap', $e->getMessage());
        }
        $this->done(self::BASE . '/nha-cung-cap', 'Đã xoá nhà cung cấp.');
    }

    // ---------- Nguyên liệu (chủ tiệm) ----------

    public function ingredients(): void
    {
        $this->admin('admin/inventory/ingredients', [
            'title'       => 'Nguyên liệu',
            'active'      => 'ingredients',
            'ingredients' => $this->inventory->ingredients(),
            'editing'     => null,
        ]);
    }

    public function editIngredient(string $id): void
    {
        $ingredient = $this->inventory->ingredient($this->id($id));
        if ($ingredient === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/inventory/ingredients', [
            'title'       => 'Sửa nguyên liệu',
            'active'      => 'ingredients',
            'ingredients' => $this->inventory->ingredients(),
            'editing'     => $ingredient,
        ]);
    }

    public function storeIngredient(): void
    {
        try {
            $this->inventory->saveIngredient(null, $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nguyen-lieu', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE . '/nguyen-lieu', 'Đã thêm nguyên liệu. Tồn kho bắt đầu từ 0 - hãy tạo phiếu nhập hoặc phiếu kiểm kho.');
    }

    public function updateIngredient(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->inventory->saveIngredient($id, $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nguyen-lieu/' . $id . '/sua', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE . '/nguyen-lieu', 'Đã lưu nguyên liệu.');
    }

    public function destroyIngredient(string $id): void
    {
        try {
            $this->inventory->deleteIngredient($this->id($id));
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nguyen-lieu', $e->getMessage());
        }
        $this->done(self::BASE . '/nguyen-lieu', 'Đã xoá nguyên liệu.');
    }

    // ---------- Định mức món (chủ tiệm) ----------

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
        $this->admin('admin/inventory/recipe_form', $data + ['title' => 'Định mức: ' . $data['product']['name'], 'active' => 'recipes']);
    }

    public function updateRecipe(string $productId): void
    {
        $id = $this->id($productId);
        try {
            $this->inventory->saveRecipe($id, $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/dinh-muc/' . $id, $e->getMessage());
        }
        $this->done(self::BASE . '/dinh-muc/' . $id, 'Đã lưu định mức. Đơn hoàn tất từ bây giờ sẽ tự trừ kho theo định mức này.');
    }

    // ---------- Phiếu nhập (chủ tiệm + nhân viên) ----------

    public function purchases(): void
    {
        $this->admin('admin/inventory/purchases', $this->inventory->purchases((int) $this->query('trang')) + [
            'title' => 'Phiếu nhập', 'active' => 'purchases',
        ]);
    }

    public function createPurchase(): void
    {
        $this->admin('admin/inventory/purchase_form', [
            'title'       => 'Tạo phiếu nhập',
            'active'      => 'purchases',
            'suppliers'   => $this->inventory->suppliers(),
            'ingredients' => $this->inventory->ingredients(),
            'rows'        => InventoryService::FORM_ROWS,
        ]);
    }

    public function storePurchase(): void
    {
        try {
            $id = $this->inventory->createPurchase($_POST, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/nhap-hang/them', $e->getMessage());
        }
        $this->done(self::BASE . '/nhap-hang/' . $id, 'Đã lưu phiếu nhập và cộng tồn kho.');
    }

    public function showPurchase(string $id): void
    {
        $data = $this->inventory->purchase($this->id($id));
        if ($data === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/inventory/purchase_show', $data + ['title' => 'Phiếu nhập ' . $data['purchase']['code'], 'active' => 'purchases']);
    }

    // ---------- Phiếu kiểm kho (chủ tiệm + nhân viên) ----------

    public function counts(): void
    {
        $this->admin('admin/inventory/counts', $this->inventory->counts((int) $this->query('trang')) + [
            'title' => 'Kiểm kho', 'active' => 'stockcounts',
        ]);
    }

    public function createCount(): void
    {
        $this->admin('admin/inventory/count_form', [
            'title'       => 'Tạo phiếu kiểm kho',
            'active'      => 'stockcounts',
            'ingredients' => $this->inventory->ingredients(),
        ]);
    }

    public function storeCount(): void
    {
        try {
            $id = $this->inventory->createCount($_POST, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/kiem-kho/them', $e->getMessage());
        }
        $this->done(self::BASE . '/kiem-kho/' . $id, 'Đã lưu phiếu kiểm kho và điều chỉnh tồn theo số đếm thực tế.');
    }

    public function showCount(string $id): void
    {
        $data = $this->inventory->count($this->id($id));
        if ($data === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/inventory/count_show', $data + ['title' => 'Phiếu kiểm kho ' . $data['count']['code'], 'active' => 'stockcounts']);
    }
}
