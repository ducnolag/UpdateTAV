<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ValidationException;
use App\Services\Account\AddressService;

/** Sổ địa chỉ của khách: /tai-khoan/dia-chi. */
class AddressController extends Controller
{
    private const BASE = '/tai-khoan/dia-chi';
    private const FIELDS = ['receiver_name', 'phone', 'address_line', 'zone_id', 'is_default'];

    private AddressService $addresses;

    public function __construct()
    {
        $this->addresses = new AddressService();
    }

    public function index(): void
    {
        $this->page(null);
    }

    public function edit(string $id): void
    {
        $address = $this->addresses->find($this->id($id), (int) Auth::id());
        if ($address === null) {
            flash('error', 'Không tìm thấy địa chỉ trong sổ địa chỉ của bạn.');
            redirect(self::BASE);
        }
        $this->page($address);
    }

    public function store(): void
    {
        try {
            $this->addresses->create((int) Auth::id(), $this->input());
            flash('success', 'Đã thêm địa chỉ.');
            redirect(self::BASE);
        } catch (ValidationException $e) {
            $this->failBack(self::BASE, $e->getMessage());
        }
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->addresses->update($id, (int) Auth::id(), $this->input());
            flash('success', 'Đã lưu địa chỉ.');
            redirect(self::BASE);
        } catch (ValidationException $e) {
            $this->failBack(self::BASE . '/' . $id . '/sua', $e->getMessage());
        }
    }

    public function destroy(string $id): void
    {
        try {
            $this->addresses->delete($this->id($id), (int) Auth::id());
            flash('success', 'Đã xoá địa chỉ.');
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
        }
        redirect(self::BASE);
    }

    public function makeDefault(string $id): void
    {
        try {
            $this->addresses->setDefault($this->id($id), (int) Auth::id());
            flash('success', 'Đã đặt địa chỉ mặc định. Trang thanh toán sẽ chọn sẵn địa chỉ này.');
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
        }
        redirect(self::BASE);
    }

    // ---------- Dùng chung ----------

    private function page($editing): void
    {
        $userId = (int) Auth::id();
        $this->view('account/addresses', [
            'title'     => 'Sổ địa chỉ',
            'addresses' => $this->addresses->listOf($userId),
            'zones'     => $this->addresses->zones(),
            'editing'   => $editing,
            'max'       => AddressService::maxAddresses(),
        ]);
    }

    /** Chỉ lấy các trường của form, dạng chuỗi. */
    private function input(): array
    {
        $input = [];
        foreach (self::FIELDS as $key) {
            if (isset($_POST[$key]) && is_string($_POST[$key])) {
                $input[$key] = $_POST[$key];
            }
        }
        return $input;
    }

    private function failBack(string $to, string $message): void
    {
        flash('error', $message);
        $old = ['_submitted' => '1'];
        foreach ($this->input() as $key => $value) {
            $old[$key] = mb_substr($value, 0, 300);
        }
        flash('_old', $old);
        redirect($to);
    }

    private function id(string $value): int
    {
        return ctype_digit($value) && strlen($value) <= 10 ? (int) $value : 0;
    }
}
