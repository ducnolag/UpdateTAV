<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\Product;
use App\Services\Catalog\AdminCategoryService;
use App\Services\Catalog\AdminProductService;
use App\Services\Catalog\ProductTagService;
use App\Services\Shared\ImageStorage;

/**
 * Quản lý sản phẩm (UC-5.1) và nhãn gắn trên món (UC-5.2). Chỉ chủ tiệm (quyền khai báo trong config/routes.php).
 * "Tạm hết" / "Đang bán" do hệ thống tự chuyển theo tồn nguyên liệu, không có thao tác bật tay (D-57, D-79).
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
            // QT-2 (D-14): ô "Số phần còn bán" được kiểm tra trước, ghi sau khi món đã lưu
            $portion = \App\Services\Catalog\ProductPortionService::fromForm($_POST['portion_left'] ?? null);
            $id = $this->products->create($_POST, $_FILES['image'] ?? null);
            if (array_key_exists('portion_left', $_POST)) {
                (new \App\Services\Catalog\ProductPortionService())->save($id, $portion);
            }
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/them', $this->withImageNote($e->getMessage()), $this->oldProductInput());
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
            // QT-2 (D-14): ô "Số phần còn bán" được kiểm tra trước, ghi sau khi món đã lưu
            $portion = \App\Services\Catalog\ProductPortionService::fromForm($_POST['portion_left'] ?? null);
            $this->products->update($id, $_POST, $_FILES['image'] ?? null);
            if (array_key_exists('portion_left', $_POST)) {
                (new \App\Services\Catalog\ProductPortionService())->save($id, $portion);
            }
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $this->withImageNote($e->getMessage()), $this->oldProductInput());
        }
        $this->done(self::BASE . '/' . $id . '/sua', 'Đã cập nhật sản phẩm.');
    }

    public function destroy(string $id): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $result = $this->products->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, $result['result'] === 'hidden'
            ? 'Sản phẩm ' . implode(', ', $result['reasons']) . ' nên không xoá hẳn được. '
                . 'Đã chuyển sang trạng thái "Đang ẩn": khách không thấy món, dữ liệu cũ vẫn giữ.'
            : 'Đã xoá sản phẩm.');
    }

    private function form(?Product $product): void
    {
        $tags = new ProductTagService();
        $this->admin('admin/products/form', [
            'title'         => $product === null ? 'Thêm sản phẩm' : 'Sửa sản phẩm',
            'active'        => 'products',
            'product'       => $product,
            'tree'          => (new AdminCategoryService())->tree(),
            'statuses'      => AdminProductService::FORM_STATUSES,
            'groups'        => $product === null ? [] : $this->products->optionGroups($product->id),
            'channels'      => $this->products->platformChannels(),
            'channelPrices' => $product === null ? [] : $this->products->channelPrices($product->id),
            'maxGroups'     => AdminProductService::maxGroups(),
            'maxChoices'    => AdminProductService::maxChoices(),
            'tags'          => $tags->selectable(),   // nhãn gắn tay; nhãn "Combo" đi theo ô "Đây là combo"
            'productTagIds' => $product === null ? [] : $tags->idsOfProduct($product->id),
            'maxTags'       => ProductTagService::maxPerProduct(),
        ]);
    }

    /** Trình duyệt không giữ lại file đã chọn khi form bị trả về: nhắc chọn lại ảnh nếu lúc gửi có chọn ảnh. */
    private function withImageNote(string $message): string
    {
        return ImageStorage::hasUpload($_FILES['image'] ?? null) ? $message . ' Vui lòng chọn lại ảnh.' : $message;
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
            'tags_json'           => (string) json_encode(
                is_array($_POST['tags'] ?? null) ? array_values(array_filter($_POST['tags'], 'is_string')) : [],
                JSON_PARTIAL_OUTPUT_ON_ERROR
            ),
        ]);
    }
}
