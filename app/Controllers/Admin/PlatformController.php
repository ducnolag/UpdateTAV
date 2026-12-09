<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Pos\PlatformConnectionService;
use App\Services\Pos\PlatformOrderService;

/**
 * Đơn nhận từ sàn tự động (UC-3.3), phần của trang quản trị:
 *  - các nút của nhân viên trên đơn sàn: Nhận đơn, Sẵn sàng, "Đã giao tài xế", ghép tay món sàn chưa gắn (chủ tiệm + nhân viên);
 *  - bảng ghép mã món trên sàn với món của tiệm (chủ tiệm + nhân viên);
 *  - kết nối từng sàn và sàn giả lập của bản đồ án, D-06 (chỉ chủ tiệm).
 * Phân quyền khai báo ở config/routes/qt3_quay_san.php.
 */
class PlatformController extends AdminController
{
    private const ORDERS      = '/admin/don-hang';
    private const MAPS        = '/admin/ghep-mon-san';
    private const CONNECTIONS = '/admin/ket-noi-san';

    // ------------------------------------------------------------------
    // Nhân viên xử lý đơn sàn
    // ------------------------------------------------------------------

    public function accept(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = (new PlatformOrderService())->accept($id, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->backToOrder($id), $e->getMessage());
        }
        $this->done($this->backToOrder($id), 'Đã nhận đơn ' . $order->code . ' và báo "đã nhận" cho sàn. Làm món xong thì bấm "Sẵn sàng".');
    }

    public function ready(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = (new PlatformOrderService())->ready($id, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->backToOrder($id), $e->getMessage());
        }
        $this->done($this->backToOrder($id), 'Đã báo "đã sẵn sàng" cho sàn. Tài xế đến lấy món thì bấm "Đã giao tài xế" ở đơn ' . $order->code . '.');
    }

    public function handover(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = (new PlatformOrderService())->handover($id, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->backToOrder($id), $e->getMessage());
        }
        $this->done($this->backToOrder($id), 'Đã giao tài xế. Đơn ' . $order->code . ' hoàn tất và đã trừ kho theo định mức.');
    }

    public function mapItem(string $id): void
    {
        $id = $this->id($id);
        try {
            $order = (new PlatformOrderService())->mapItem($id, $this->id($this->input('item_id')), $this->id($this->input('product_id')), (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($this->backToOrder($id), $e->getMessage());
        }
        $this->done(
            $this->backToOrder($id),
            $order->unmappedCount > 0
                ? 'Đã ghép món. Đơn ' . $order->code . ' còn ' . $order->unmappedCount . ' món chưa ghép.'
                : 'Đã ghép món. Mọi món của đơn ' . $order->code . ' đã gắn với món của tiệm; các đơn sau mang mã này sẽ tự khớp.'
        );
    }

    // ------------------------------------------------------------------
    // Bảng ghép mã món
    // ------------------------------------------------------------------

    public function maps(): void
    {
        $this->admin('admin/platforms/maps', (new PlatformConnectionService())->mapScreen() + [
            'title'  => 'Ghép món sàn',
            'active' => 'platform-maps',
        ]);
    }

    public function saveMap(): void
    {
        try {
            $result = (new PlatformConnectionService())->saveMap($_POST, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail(self::MAPS, $e->getMessage(), $this->oldInput());
        }
        $this->done(
            self::MAPS,
            'Đã ghép mã "' . $result['code'] . '" của ' . $result['channel']->name . ' với món "' . $result['product'] . '".'
            . ($result['orders'] > 0 ? ' Đã gắn luôn cho ' . $result['orders'] . ' đơn đang mở.' : '')
        );
    }

    public function deleteMap(string $id): void
    {
        try {
            (new PlatformConnectionService())->deleteMap($this->id($id));
        } catch (ValidationException $e) {
            $this->fail(self::MAPS, $e->getMessage());
        }
        $this->done(self::MAPS, 'Đã xoá dòng ghép.');
    }

    // ------------------------------------------------------------------
    // Kết nối sàn và sàn giả lập (chỉ chủ tiệm)
    // ------------------------------------------------------------------

    public function index(): void
    {
        // Trang có khoá bí mật: không cho trình duyệt lưu đệm
        header('Cache-Control: no-store');
        $this->admin('admin/platforms/index', (new PlatformConnectionService())->overview() + [
            'title'  => 'Kết nối sàn',
            'active' => 'platform-connections',
        ]);
    }

    public function save(string $id): void
    {
        try {
            $result = (new PlatformConnectionService())->save($this->id($id), $_POST, (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail(self::CONNECTIONS, $e->getMessage());
        }
        $anchor = '#san-' . $result['channel']->id;
        $this->done(
            self::CONNECTIONS . $anchor,
            'Đã lưu kết nối ' . $result['channel']->name . ': ' . ($result['enabled'] ? 'đang nhận đơn tự động' : 'đang tắt, đơn sàn ghi tay ở màn Bán hàng') . '.'
            . ($result['regenerated'] ? ' Đã sinh khoá bí mật mới: nhớ cập nhật khoá này ở phía sàn.' : '')
        );
    }

    /** Sàn giả lập: máy chủ dựng và ký một lần gửi (JSON); admin-platform.js gửi nó tới địa chỉ nhận đơn như một máy chủ sàn. */
    public function simulate(string $id): void
    {
        header('Cache-Control: no-store');
        try {
            $request = (new PlatformConnectionService())->simulate($this->id($id), $_POST);
        } catch (ValidationException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
            return;
        }
        $this->json(['ok' => true] + $request);
    }

    /** Quay lại trang đang đứng (danh sách đơn kèm bộ lọc) hoặc trang chi tiết của đơn. */
    private function backToOrder(int $id): string
    {
        if ($this->input('_back') !== '' || $id < 1) {
            return $this->backTo(self::ORDERS);
        }
        return self::ORDERS . '/' . $id;
    }
}
