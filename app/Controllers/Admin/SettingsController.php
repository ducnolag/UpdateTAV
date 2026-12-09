<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\Order\PaymentService;
use App\Services\System\AdminSettingsService;
use App\Services\System\Settings;
use App\Services\Shared\ImageStorage;

/** Trang Cấu hình (chỉ chủ tiệm): thông tin cửa hàng, thanh toán, tích điểm, tham số vận hành, khu vực giao hàng, kênh bán. */
class SettingsController extends AdminController
{
    private const BASE = '/admin/cau-hinh';

    /** Câu báo chung sau mỗi lần lưu một mục cấu hình (UC-7.4 bước 5). */
    private const SAVED = 'Đã lưu cấu hình.';

    /** Đường dẫn in trong mã QR gọi món tại quán: mở thực đơn, hình thức nhận chọn sẵn "Tại quán" (UC-2.3 bước 4). */
    public const DINE_IN_PATH = '/san-pham?nhan=tai-quan';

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
            'params'      => $this->settings->params(),
            'zones'       => $this->settings->zones(),
            'channels'    => $this->settings->channels(),
            'imageDriver' => (new ImageStorage())->driver(),
            // Cùng điều kiện với trang thanh toán của khách (PaymentService), để nhãn "Đang bật VietQR" không lệch thực tế
            'vietQrReady' => (new PaymentService())->vietQrConfigured(),
            'zoneDefaultFee' => Settings::int('zone_default_shipping_fee'),
            'dineInUrl'   => absolute_url(self::DINE_IN_PATH),
        ]);
    }

    public function update(): void
    {
        try {
            $this->settings->update($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, self::SAVED);
    }

    /**
     * Khối "Tham số vận hành": mọi tham số khai trong config/settings/*.php (form gửi mảng params[khoá]).
     * Lỗi thì quay lại kèm các ô vừa nhập (khoá "params.<khoá>") để điền lại.
     */
    public function updateParams(): void
    {
        $input = is_array($_POST['params'] ?? null) ? $_POST['params'] : [];
        try {
            $this->settings->updateParams($input);
        } catch (ValidationException $e) {
            $old = ['_params_submitted' => '1'];
            foreach ($input as $key => $value) {
                if (is_string($value)) {
                    $old['params.' . $key] = mb_substr($value, 0, 1000);
                }
            }
            $this->fail(self::BASE . '#tham-so', $e->getMessage(), $old);
        }
        $this->done(self::BASE . '#tham-so', self::SAVED);
    }

    /** Mục "Mã QR nhận tiền": tải/đổi/gỡ ảnh mã QR của tiệm, tiêu đề và chú thích. */
    public function updatePaymentQr(): void
    {
        try {
            $this->settings->updatePaymentQr($_POST, $_FILES['qr_image'] ?? null);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#ma-qr', $e->getMessage());
        }
        $this->done(self::BASE . '#ma-qr', self::SAVED);
    }

    /** Mục "Liên hệ và mạng xã hội" (trang Liên hệ, chân trang, trợ lý trả lời tự động). */
    public function updateContact(): void
    {
        try {
            $this->settings->updateContact($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#lien-he', $e->getMessage());
        }
        $this->done(self::BASE . '#lien-he', self::SAVED);
    }

    /** Mục "Hoá đơn in". */
    public function updateReceipt(): void
    {
        try {
            $this->settings->updateReceipt($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#hoa-don', $e->getMessage());
        }
        $this->done(self::BASE . '#hoa-don', self::SAVED);
    }

    public function storeZone(): void
    {
        try {
            $this->settings->createZone($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#khu-vuc', $e->getMessage());
        }
        $this->done(self::BASE . '#khu-vuc', self::SAVED);
    }

    public function updateZone(string $id): void
    {
        try {
            $this->settings->updateZone($this->id($id), $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '#khu-vuc', $e->getMessage());
        }
        $this->done(self::BASE . '#khu-vuc', self::SAVED);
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
        $this->done(self::BASE . '#kenh-ban', self::SAVED);
    }
}
