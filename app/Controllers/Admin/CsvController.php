<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\CsvService;

/** Xuất / nhập file CSV trong trang quản trị. */
class CsvController extends AdminController
{
    /** GET /admin/don-hang/xuat-csv?...bộ lọc như trang danh sách... */
    public function orders(): void
    {
        $this->download('don-hang-' . date('Ymd-His') . '.csv');
        (new CsvService())->writeOrders($_GET);
    }

    /** GET /admin/san-pham/xuat-csv: danh sách món và giá (cũng là file mẫu để nhập giá). */
    public function products(): void
    {
        $this->download('san-pham-' . date('Ymd') . '.csv');
        (new CsvService())->writeProducts();
    }

    /** POST /admin/san-pham/nhap-csv: cập nhật giá hàng loạt từ file CSV. */
    public function importPrices(): void
    {
        try {
            $result = (new CsvService())->importPrices($_FILES['file'] ?? []);
        } catch (ValidationException $e) {
            $this->fail('/admin/san-pham', $e->getMessage());
        }
        $this->done('/admin/san-pham', 'Đã nhập file giá: ' . $result['updated'] . ' sản phẩm đổi giá, '
            . $result['unchanged'] . ' sản phẩm giữ nguyên.');
    }

    private function download(string $filename): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
    }
}
