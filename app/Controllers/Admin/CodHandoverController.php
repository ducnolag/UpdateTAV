<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Order\CodHandoverService;

/**
 * Trang Tiền COD (chủ tiệm và nhân viên, UC-2.20): chọn người giao, xem các đơn COD đã giao xong chưa bàn giao,
 * nhập số tiền thực nhận rồi bấm "Đã nhận"; xem lịch sử bàn giao, tiền còn treo và in phiếu bàn giao.
 */
class CodHandoverController extends AdminController
{
    private const BASE = '/admin/tien-cod';

    private CodHandoverService $handovers;

    public function __construct()
    {
        $this->handovers = new CodHandoverService();
    }

    public function index(): void
    {
        $shipperId = $this->id($this->query('nguoi-giao'));
        $result    = $this->handovers->overview($shipperId, (int) $this->query('trang'));

        $this->admin('admin/cod/index', $result + [
            'title'  => 'Tiền COD',
            'active' => 'cod',
            // Phiếu vừa ghi (sau khi bấm "Đã nhận"): hiện nút in phiếu
            'newSlip' => $this->handovers->slip($this->id($this->query('phieu'))),
        ]);
    }

    /** Bấm "Đã nhận": ghi phiếu bàn giao cho các đơn đang liệt kê của người giao. */
    public function store(): void
    {
        $shipperId = $this->id($this->input('shipper_id'));
        $back      = self::BASE . ($shipperId > 0 ? '?nguoi-giao=' . $shipperId : '');
        try {
            $slip = $this->handovers->handover(
                $shipperId, $_POST['order_ids'] ?? null, $_POST['amount'] ?? null, $_POST['note'] ?? null, (int) Auth::id()
            );
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage(), $this->oldInput());
        }
        $message = 'Đã nhận tiền COD: ' . money($slip['received']) . ' của ' . $slip['orders'] . ' đơn.';
        if ($slip['difference'] !== 0) {
            $message .= ' Phiếu ' . ($slip['difference'] < 0 ? 'thiếu ' : 'thừa ') . money(abs($slip['difference'])) . ' so với số phải nộp.';
        }
        $this->done($back . ($shipperId > 0 ? '&' : '?') . 'phieu=' . $slip['id'], $message);
    }

    /** Trang in phiếu bàn giao: không có khung quản trị, tự mở hộp thoại in. */
    public function slip(string $id): void
    {
        $slip = $this->handovers->slip($this->id($id));
        if ($slip === null) {
            $this->notFound();
            return;
        }
        $this->view('admin/cod/slip', $slip, null);
    }
}
