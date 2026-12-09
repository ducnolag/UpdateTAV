<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Catalog\PriceImportService;

/**
 * UC-5.7 Nhập bảng giá từ file CSV (chỉ chủ tiệm): tải file mẫu, tải file lên để xem trước giá cũ / giá mới và dòng lỗi,
 * rồi "Áp dụng". Đổi giá do chủ tiệm tự làm nên không qua duyệt (UC-5.9).
 */
class PriceImportController extends AdminController
{
    private const BASE = '/admin/san-pham/nhap-gia-csv';

    private PriceImportService $imports;

    public function __construct()
    {
        $this->imports = new PriceImportService();
    }

    public function index(): void
    {
        $this->admin('admin/price_import/index', [
            'title'    => 'Nhập giá từ CSV',
            'active'   => 'priceimport',
            'history'  => $this->imports->history(),
            'statuses' => PriceImportService::STATUSES,
            'headers'  => PriceImportService::HEADERS,
            'maxKb'    => intdiv(PriceImportService::maxBytes(), 1024),
        ]);
    }

    /** File CSV mẫu: mã món, tên món, giá hiện tại và cột giá mới để sửa. */
    public function template(): void
    {
        $csv = $this->imports->template();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="bang-gia-mau-' . date('Ymd') . '.csv"');
        header('Content-Length: ' . strlen($csv));
        header('Cache-Control: no-store');
        echo $csv;
    }

    public function upload(): void
    {
        try {
            $id = $this->imports->preview($_FILES['file'] ?? null, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        redirect(self::BASE . '/' . $id);
    }

    /** Bảng xem trước giá cũ / giá mới và các dòng lỗi của một lần tải file (cũng là trang xem lại lịch sử). */
    public function show(string $id): void
    {
        $data = $this->imports->find($this->id($id));
        if ($data === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/price_import/show', $data + [
            'title'    => 'Xem trước bảng giá',
            'active'   => 'priceimport',
            'statuses' => PriceImportService::STATUSES,
        ]);
    }

    public function apply(string $id): void
    {
        $id = $this->id($id);
        try {
            $changed = $this->imports->apply($id);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id, $e->getMessage());
        }
        $this->done(self::BASE . '/' . $id, 'Đã cập nhật bảng giá: ' . $changed . ' món đổi giá.');
    }
}
