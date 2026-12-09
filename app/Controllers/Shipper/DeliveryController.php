<?php
namespace App\Controllers\Shipper;

use App\Controllers\Admin\AdminController;
use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Order\DeliveryService;

/**
 * Trang Giao hàng của người giao hàng (/giao-hang, UC-2.18): chỉ các đơn được phân công cho chính người đang đăng nhập,
 * các nút "Đã lấy hàng", "Giao thành công" (đơn COD xác nhận đã thu đủ), "Giao thất bại" kèm lý do, tiền COD đang giữ,
 * và bắt đầu / kết thúc ca (người giao đang làm ca mới hiện ở danh sách phân công của UC-2.17).
 * Kiểm tra quyền nằm ở ShipperMiddleware (config/routes/giao_hang.php). Dùng chung khung trang nội bộ
 * (layouts/admin) với menu đã lọc theo vai trò người giao hàng.
 */
class DeliveryController extends AdminController
{
    private const BASE = '/giao-hang';

    private DeliveryService $delivery;

    public function __construct()
    {
        $this->delivery = new DeliveryService();
    }

    public function index(): void
    {
        $this->admin('shipper/index', $this->delivery->myOrders((int) Auth::id()) + [
            'title'  => 'Giao hàng',
            'active' => 'delivery',
        ]);
    }

    /** Chi tiết một đơn của mình; đơn của người khác: "Không tìm thấy đơn." */
    public function show(string $id): void
    {
        $detail = $this->delivery->findMine($this->id($id), (int) Auth::id());
        if ($detail === null) {
            http_response_code(404);
            $this->admin('shipper/not_found', ['title' => 'Giao hàng', 'active' => 'delivery', 'message' => DeliveryService::NOT_FOUND]);
            return;
        }
        $this->admin('shipper/show', $detail + [
            'title'  => 'Đơn ' . $detail['order']->code,
            'active' => 'delivery',
        ]);
    }

    /** Bắt đầu / kết thúc ca giao hàng. */
    public function shift(): void
    {
        $start = $this->input('action') === 'start';
        try {
            $start ? $this->delivery->startShift((int) Auth::id()) : $this->delivery->endShift((int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, $start
            ? 'Đã bắt đầu ca. Nhân viên có thể phân công đơn cho bạn.'
            : 'Đã kết thúc ca. Nhớ nộp tiền COD đang giữ ở quầy.');
    }

    /** "Đã lấy hàng": đơn sang "Đang giao". */
    public function pickUp(string $id): void
    {
        try {
            $result = $this->delivery->pickUp($this->id($id), (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã lấy hàng đơn ' . $result['order']->code . '. Đơn đang ở "' . $result['order']->statusLabel() . '".');
    }

    /** "Giao thành công": đơn sang "Hoàn tất"; đơn COD phải xác nhận đã thu đủ. Vượt ngưỡng tiền đang giữ thì nhắc nộp tiền. */
    public function complete(string $id): void
    {
        try {
            $result = $this->delivery->complete($this->id($id), (int) Auth::id(), $this->input('collected') === '1');
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        if ($result['overThreshold']) {
            flash('info', 'Bạn đang giữ ' . money($result['held']) . ' tiền COD, vượt mức ' . money($result['threshold']) . '. Hãy nộp tiền ở quầy.');
        }
        $this->done(self::BASE, 'Giao thành công đơn ' . $result['order']->code . '.');
    }

    /** "Giao thất bại" kèm lý do: đơn sang "Giao thất bại", nhân viên xử lý tiếp. */
    public function failed(string $id): void
    {
        try {
            $result = $this->delivery->fail($this->id($id), (int) Auth::id(), $_POST['reason'] ?? null, $_POST['note'] ?? null);
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã ghi giao thất bại đơn ' . $result['order']->code . '. Nhân viên sẽ gọi khách để xử lý tiếp.');
    }
}
