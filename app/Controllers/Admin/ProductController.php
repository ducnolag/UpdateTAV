<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\Product;
use App\Services\Catalog\AdminCategoryService;
use App\Services\Catalog\AdminProductService;

/**
 * Quản lý sản phẩm. Chủ tiệm: thêm/sửa/xoá. Nhân viên: chỉ xem danh sách và bật/tắt "tạm hết"
 * (quyền của từng đường dẫn khai báo trong config/routes.php).
 */
class ProductController extends AdminController
{
    private const BASE = '/admin/san-pham';

    private AdminProductService $products;

    public function __construct()
    {
        $this->products = new AdminProductService();
    }

    public function index(): void
    {
        $result = $this->products->list(
            $this->query('q'),
            $this->query('danh-muc'),
            $this->query('trang-thai'),
            $this->query('sap-xep'),
            (int) $this->query('trang')
        );

        $this->admin('admin/products/index', $result + [
            'title'     => 'Sản phẩm',
            'active'    => 'products',
            'tree'      => (new AdminCategoryService())->tree(),
            'sorts'     => AdminProductService::SORTS,
            'statuses'  => AdminProductService::STATUSES,
            'canManage' => Auth::role() === 'owner',
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        try {
            $id = $this->products->create($_POST, $_FILES['image'] ?? null);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/them', $e->getMessage(), $this->oldProductInput());
        }
        $this->done(self::BASE . '/' . $id . '/sua', 'Đã thêm sản phẩm.');
    }

    public function edit(string $id): void
    {
        $product = $this->products->find($this->id($id));
        if ($product === null) {
            $this->notFound();
            return;
        }
        $this->form($product);
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->products->update($id, $_POST, $_FILES['image'] ?? null);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $e->getMessage(), $this->oldProductInput());
        }
        $this->done(self::BASE . '/' . $id . '/sua', 'Đã lưu sản phẩm.');
    }

    public function destroy(string $id): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $result = $this->products->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, $result === 'hidden'
            ? 'Sản phẩm đã có trong đơn hàng nên không xoá hẳn được. Đã chuyển sang trạng thái "Đang ẩn".'
            : 'Đã xoá sản phẩm.');
    }

    /** Bật/tắt nhanh "tạm hết" từ danh sách; trả JSON cho App.post, hoặc quay lại danh sách nếu gửi form thường. */
    public function status(string $id): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $product = $this->products->setAvailability($this->id($id), $this->input('status'));
        } catch (ValidationException $e) {
            if ($this->wantsJson()) {
                $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
                return;
            }
            $this->fail($back, $e->getMessage());
        }

        $label = AdminProductService::STATUSES[$product->status];
        if ($this->wantsJson()) {
            $this->json([
                'ok'      => true,
                'message' => '"' . $product->name . '": ' . $label,
                'status'  => $product->status,
                'label'   => $label,
            ]);
            return;
        }
        $this->done($back, '"' . $product->name . '": ' . $label);
    }

    private function form(?Product $product): void
    {
        $this->admin('admin/products/form', [
            'title'         => $product === null ? 'Thêm sản phẩm' : 'Sửa sản phẩm',
            'active'        => 'products',
            'product'       => $product,
            'tree'          => (new AdminCategoryService())->tree(),
            'statuses'      => AdminProductService::STATUSES,
            'groups'        => $product === null ? [] : $this->products->optionGroups($product->id),
            'channels'      => $this->products->platformChannels(),
            'channelPrices' => $product === null ? [] : $this->products->channelPrices($product->id),
            'maxGroups'     => AdminProductService::MAX_GROUPS,
            'maxChoices'    => AdminProductService::MAX_CHOICES_PER_GROUP,
        ]);
    }

    /** Ngoài các ô thường, giữ lại cả nhóm lựa chọn và giá theo kênh (là mảng nên gói thành JSON). */
    private function oldProductInput(): array
    {
        $options = is_array($_POST['options'] ?? null) ? array_values($_POST['options']) : [];
        foreach ($options as &$group) {
            $group = is_array($group) ? $group : [];
            $group['choices'] = is_array($group['choices'] ?? null) ? array_values($group['choices']) : [];
        }
        unset($group);

        return $this->oldInput([
            'options_json'        => (string) json_encode($options, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR),
            'channel_prices_json' => (string) json_encode(
                is_array($_POST['channel_prices'] ?? null) ? $_POST['channel_prices'] : [],
                JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR
            ),
        ]);
    }
}
