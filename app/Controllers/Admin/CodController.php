<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\DeliveryService;

/** Đối soát tiền COD: các khoản người giao đã thu nhưng chưa nộp về quầy, và xác nhận đã nhận tiền. */
class CodController extends AdminController
{
    private const BASE = '/admin/tien-cod';

    public function index(): void
    {
        $this->admin('admin/cod/index', (new DeliveryService())->codBoard() + [
            'title'  => 'Tiền COD',
            'active' => 'cod',
        ]);
    }

    public function confirm(string $id): void
    {
        try {
            $handover = (new DeliveryService())->confirmHandover($this->id($id), (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã nhận ' . money((int) $handover['amount']) . ' tiền COD của đơn ' . $handover['code'] . '.');
    }
}
