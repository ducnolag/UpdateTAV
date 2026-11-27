<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ValidationException;
use App\Services\DeliveryService;

/**
 * Trang của nhân viên giao hàng (vai trò shipper), thiết kế cho điện thoại.
 * Chỉ hiện và chỉ cho thao tác trên các đơn được phân công cho chính người đang đăng nhập.
 */
class DeliveryController extends Controller
{
    private const BASE = '/giao-hang';

    private DeliveryService $delivery;

    public function __construct()
    {
        $this->delivery = new DeliveryService();
    }

    public function index(): void
    {
        $this->view('delivery/index', $this->delivery->board((int) Auth::id()) + ['title' => 'Đơn giao của tôi'], 'layouts/delivery');
    }

    public function start(string $id): void
    {
        $this->act(function () use ($id) {
            return $this->delivery->start($this->id($id), (int) Auth::id());
        }, 'Đã nhận đơn %s đi giao.');
    }

    public function complete(string $id): void
    {
        $this->act(function () use ($id) {
            return $this->delivery->complete($this->id($id), (int) Auth::id());
        }, 'Đơn %s đã giao xong.');
    }

    public function fail(string $id): void
    {
        $this->act(function () use ($id) {
            return $this->delivery->fail($this->id($id), (int) Auth::id(), $_POST['reason'] ?? null);
        }, 'Đã báo giao thất bại cho đơn %s. Vui lòng mang hàng về quầy.');
    }

    private function act(callable $work, string $message): void
    {
        try {
            $order = $work();
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
            redirect(self::BASE);
        }
        flash('success', sprintf($message, $order->code));
        redirect(self::BASE);
    }

    private function id(string $value): int
    {
        return ctype_digit($value) && strlen($value) <= 10 ? (int) $value : 0;
    }
}
