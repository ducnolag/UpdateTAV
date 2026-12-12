<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\Catalog\AdminCategoryService;
use App\Services\Catalog\AdminPriceService;

/** Cập nhật giá hàng loạt (chỉ chủ tiệm): xem trước bằng GET, áp dụng bằng POST. */
class PriceController extends AdminController
{
    private const BASE = '/admin/san-pham/cap-nhat-gia';

    /**
     * Form chọn cách đổi giá. Khi URL có ?xem-truoc=1 thì máy chủ tính và hiện bảng giá cũ -> mới;
     * bước này chỉ đọc dữ liệu nên dùng GET.
     */
    public function index(): void
    {
        $params  = [
            'category_id' => $this->query('danh-muc'),
            'mode'        => $this->query('cach-tinh') ?: 'percent',
            'direction'   => $this->query('huong') ?: 'up',
            'amount'      => $this->query('muc'),
            'rounding'    => $this->query('lam-tron') ?: '0',
        ];
        $preview = null;
        $error   = null;
        if ($this->query('xem-truoc') === '1') {
            try {
                $preview = (new AdminPriceService())->preview($params);
            } catch (ValidationException $e) {
                $error = $e->getMessage();
            }
        }

        $this->admin('admin/products/bulk_price', [
            'title'      => 'Cập nhật giá hàng loạt',
            'active'     => 'prices',
            'tree'       => (new AdminCategoryService())->tree(),
            'modes'      => AdminPriceService::MODES,
            'directions' => AdminPriceService::DIRECTIONS,
            'roundings'  => AdminPriceService::ROUNDINGS,
            'params'     => $params,
            'preview'    => $preview,
            'error'      => $error,
        ]);
    }

    public function apply(): void
    {
        $params = [
            'category_id' => $this->input('category_id'),
            'mode'        => $this->input('mode'),
            'direction'   => $this->input('direction'),
            'amount'      => $this->input('amount'),
            'rounding'    => $this->input('rounding'),
        ];
        // Lỗi thì quay lại đúng màn xem trước với các lựa chọn cũ để chủ tiệm thấy bảng giá mới nhất
        $back = self::BASE . '?' . http_build_query([
            'danh-muc'  => $params['category_id'],
            'cach-tinh' => $params['mode'],
            'huong'     => $params['direction'],
            'muc'       => $params['amount'],
            'lam-tron'  => $params['rounding'],
            'xem-truoc' => '1',
        ]);

        try {
            // Các món chủ tiệm còn tích ở bảng xem trước (không gửi gì: coi như bỏ chọn hết)
            $picks   = is_array($_POST['pick'] ?? null) ? array_values($_POST['pick']) : [];
            $changed = (new AdminPriceService())->apply($params, $this->input('token'), $picks);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã cập nhật giá cho ' . $changed . ' sản phẩm. Giá trên website đã đổi; đơn đã đặt giữ giá lúc đặt.');
    }
}
