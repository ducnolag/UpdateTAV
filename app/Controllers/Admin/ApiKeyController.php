<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\System\ApiKeyService;
use App\Services\System\Settings;

/** Trang Khoá API (chỉ chủ tiệm, UC-7.8): tạo khoá cho ứng dụng ngoài, xem danh sách, thu hồi; kèm tài liệu API (UC-7.9). */
class ApiKeyController extends AdminController
{
    private const BASE = '/admin/khoa-api';

    private ApiKeyService $keys;

    public function __construct()
    {
        $this->keys = new ApiKeyService();
    }

    public function index(): void
    {
        // Khoá vừa tạo: chỉ có trong thông báo một lần này, tải lại trang là mất (CSDL chỉ lưu bản băm)
        $created = flash('api_key_created');

        $this->admin('admin/api_keys/index', [
            'title'        => 'Khoá API',
            'active'       => 'api_keys',
            'keys'         => $this->keys->all(),
            'scopes'       => ApiKeyService::SCOPES,
            'created'      => is_array($created) ? $created : null,
            'ttlDays'      => ApiKeyService::ttlDays(),
            'expiringDays' => ApiKeyService::expiringDays(),
            'rateLimit'    => Settings::int('api_rate_limit_per_minute'),
            'pageSize'     => Settings::int('api_page_size'),
            'pageSizeMax'  => Settings::int('api_page_size_max'),
            'apiBase'      => app_url('/api/v1'),
        ]);
    }

    public function store(): void
    {
        try {
            $created = $this->keys->create($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage(), ['name' => mb_substr($this->input('name'), 0, 100), 'scope' => $this->input('scope')]);
        }
        flash('api_key_created', ['name' => $created['name'], 'key' => $created['key']]);
        $this->done(self::BASE, 'Đã tạo khoá API cho "' . $created['name'] . '". Hãy chép khoá ngay: khoá chỉ hiện một lần.');
    }

    public function revoke(string $id): void
    {
        try {
            $name = $this->keys->revoke($this->id($id));
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã thu hồi khoá API của "' . $name . '". Khoá hết tác dụng ngay.');
    }
}
