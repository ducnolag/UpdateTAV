<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\System\AdminSettingsService;
use App\Services\Shared\ImageStorage;

/** Trang Cấu hình (chỉ chủ tiệm): thông tin cửa hàng, thanh toán, tích điểm, khu vực giao hàng, kênh bán. */
class SettingsController extends AdminController
{
    private const BASE = '/admin/cau-hinh';

    private AdminSettingsService $settings;

    public function __construct()
    {
        $this->settings = new AdminSettingsService();
    }

    public function index(): void
    {
        $this->admin('admin/settings/index', [
            'title'       => 'Cấu hình',
            'active'      => 'settings',
            'values'      => $this->settings->values(),
            'zones'       => $this->settings->zones(),
            'channels'    => $this->settings->channels(),
            'imageDriver' => (new ImageStorage())->driver(),
        ]);
    }

    public function update(): void
    {
        try {
            $this->settings->update($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã lưu cấu hình.');
    }

    /** Mục "Mã QR nhận tiền": tải/đổi/gỡ ảnh mã QR của tiệm, tiêu đề và chú thích. */
    public function updatePaymentQr(): void
    {
        try {
            $this->settings->updatePaymentQr($_POST, $_FILES['qr_image'] ?? null);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#ma-qr', $e->getMessage());
        }
        $this->done(self::BASE . '#ma-qr', 'Đã lưu mã QR nhận tiền.');
    }

    /** Mục "Liên hệ và mạng xã hội" (trang Liên hệ, chân trang, trợ lý trả lời tự động). */
    public function updateContact(): void
    {
        try {
            $this->settings->updateContact($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#lien-he', $e->getMessage());
        }
        $this->done(self::BASE . '#lien-he', 'Đã lưu thông tin liên hệ.');
    }

    /** Mục "Hoá đơn in". */
    public function updateReceipt(): void
    {
        try {
            $this->settings->updateReceipt($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#hoa-don', $e->getMessage());
        }
        $this->done(self::BASE . '#hoa-don', 'Đã lưu thông tin hoá đơn.');
    }

    public function storeZone(): void
    {
        try {
            $this->settings->createZone($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#khu-vuc', $e->getMessage());
        }
        $this->done(self::BASE . '#khu-vuc', 'Đã thêm khu vực giao hàng.');
    }

    public function updateZone(string $id): void
    {
        try {
            $this->settings->updateZone($this->id($id), $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#khu-vuc', $e->getMessage());
        }
        $this->done(self::BASE . '#khu-vuc', 'Đã lưu khu vực giao hàng.');
    }

    public function destroyZone(string $id): void
    {
        try {
            $result = $this->settings->deleteZone($this->id($id));
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#khu-vuc', $e->getMessage());
        }
        $this->done(self::BASE . '#khu-vuc', $result === 'deactivated'
            ? 'Khu vực đang có đơn hàng hoặc địa chỉ của khách sử dụng nên không xoá được. Đã chuyển sang ngừng giao.'
            : 'Đã xoá khu vực giao hàng.');
    }

    public function updateChannel(string $id): void
    {
        try {
            $this->settings->updateChannel($this->id($id), $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#kenh-ban', $e->getMessage());
        }
        $this->done(self::BASE . '#kenh-ban', 'Đã lưu kênh bán.');
    }
}
