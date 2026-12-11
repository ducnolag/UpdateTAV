<?php
namespace App\Controllers\Api;

use App\Middleware\ApiAuthMiddleware;
use App\Services\System\ApiDataService;
use App\Services\System\ApiException;
use App\Services\System\ApiKeyService;

/**
 * Web API chỉ đọc cho ứng dụng ngoài (UC-7.9). Khoá, quyền và giới hạn tần suất đã được ApiAuthMiddleware kiểm tra.
 *
 *   GET /api/v1/thuc-don           thực đơn (trang, moi-trang, danh-muc)            quyền: đọc thực đơn
 *   GET /api/v1/mon/{id}           chi tiết một món                                 quyền: đọc thực đơn
 *   GET /api/v1/don-hang           đơn theo ngày (ngay, trang-thai, trang, moi-trang) quyền: đọc đơn hàng
 *   GET /api/v1/don-hang/{code}    trạng thái và nội dung một đơn                   quyền: đọc đơn hàng
 *   GET /api/v1/thong-ke/doanh-thu thống kê doanh thu theo khoảng ngày (tu, den)     quyền: đọc đơn hàng
 *
 * Tài liệu cho người dùng API hiện ở trang Quản trị > Khoá API.
 */
class ApiV1Controller extends ApiController
{
    public function menu(): void
    {
        $this->respond(static function (ApiDataService $data): array {
            return $data->menu($_GET);
        });
    }

    public function product(string $id): void
    {
        $this->respond(static function (ApiDataService $data) use ($id): array {
            return $data->product($id);
        });
    }

    public function orders(): void
    {
        $this->respond(static function (ApiDataService $data): array {
            return $data->orders($_GET);
        });
    }

    public function order(string $code): void
    {
        $this->respond(static function (ApiDataService $data) use ($code): array {
            return $data->order($code);
        });
    }

    public function revenue(): void
    {
        $this->respond(static function (ApiDataService $data): array {
            return $data->revenue($_GET);
        });
    }

    /** Địa chỉ không có trong API (khoá đã hợp lệ). */
    public function notFound(): void
    {
        self::fail('not_found', 'Địa chỉ này không có trong API. Xem danh sách địa chỉ ở tài liệu API.');
    }

    /**
     * Lấy dữ liệu, ghi lần dùng gần nhất của khoá rồi trả 200 (HĐ-7.9 bước A8, A9).
     * Tham số sai trả 400, không có món / đơn trả 404; lỗi khác trả 500 dạng JSON, chi tiết chỉ ghi vào log.
     */
    private function respond(callable $load): void
    {
        try {
            $payload = $load(new ApiDataService());
        } catch (ApiException $e) {
            self::fail($e->errorCode(), $e->getMessage());
        } catch (\Throwable $e) {
            error_log($e);
            self::fail('server_error', 'Máy chủ gặp lỗi khi lấy dữ liệu. Hãy thử lại sau.');
        }

        $key = ApiAuthMiddleware::key();
        if ($key !== null) {
            (new ApiKeyService())->touch($key['id']);
        }
        self::send($payload);
    }
}
