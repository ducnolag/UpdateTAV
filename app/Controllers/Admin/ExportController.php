<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\System\CsvExportService;

/**
 * Xuất CSV (UC-7.10) từ trang Đơn hàng, Sản phẩm, Thống kê. Chỉ chủ tiệm (route).
 *
 * Nút "Xuất CSV" được admin.js gọi bằng fetch kèm header "X-Export: 1" để vừa tải file vừa hiện được thông báo:
 *  - không có dữ liệu: vẫn trả file chỉ có dòng tiêu đề, kèm header "X-Export-Empty: 1";
 *  - khoảng ngày quá dài: trả JSON 422 {message}.
 * Trình duyệt tắt JavaScript mở thẳng đường dẫn: vẫn tải được file; lỗi khoảng ngày thì quay lại trang trước kèm thông báo.
 */
class ExportController extends AdminController
{
    public const EMPTY_MESSAGE = 'Không có dữ liệu trong khoảng đã chọn.';

    public function orders(): void
    {
        $this->export('/admin/don-hang', static function (CsvExportService $service): array {
            return $service->orders($_GET);
        });
    }

    public function products(): void
    {
        $this->export('/admin/san-pham', static function (CsvExportService $service): array {
            return $service->products($_GET);
        });
    }

    public function stats(): void
    {
        $this->export('/admin/thong-ke', static function (CsvExportService $service): array {
            return $service->stats($_GET);
        });
    }

    private function export(string $back, callable $build): void
    {
        $viaScript = ($_SERVER['HTTP_X_EXPORT'] ?? '') === '1';
        try {
            $file = $build(new CsvExportService());
        } catch (ValidationException $e) {
            if ($viaScript) {
                http_response_code(422);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
                return;
            }
            $query = $_SERVER['QUERY_STRING'] ?? '';
            $this->fail($back . ($query !== '' ? '?' . $query : ''), $e->getMessage());
            return;
        }

        if ($file['rows'] === 0) {
            if ($viaScript) {
                header('X-Export-Empty: 1');
            } else {
                // Không có JavaScript: thông báo hiện ở lần mở trang kế tiếp
                flash('info', self::EMPTY_MESSAGE);
            }
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $file['filename'] . '"');
        header('Content-Length: ' . strlen($file['content']));
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        echo $file['content'];
    }
}
