<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Support\CouponGiftService;

/**
 * "Tặng mã" / "Nâng cấp mã" cho một khách (UC-4.8): mở từ đánh giá đang xử lý, tin liên hệ, ticket sự cố hoặc trang khách hàng.
 * Mức trần của nhân viên (giá trị mỗi mã, số lần mỗi tháng) kiểm ở CouponGiftService; vượt thì cần chủ tiệm.
 */
class CouponGiftController extends AdminController
{
    /** GET /admin/tang-ma/{userId}?nguon=review|contact|incident|customer&id=<id nguồn> */
    public function form(string $userId): void
    {
        $origin   = in_array($this->query('nguon'), CouponGiftService::ORIGINS, true) ? $this->query('nguon') : 'customer';
        $originId = $this->id($this->query('id'));
        $data     = (new CouponGiftService())->form($this->id($userId), $origin, $originId, (int) Auth::id());
        if ($data['customer'] === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/gifts/form', $data + [
            'title'    => 'Tặng mã giảm giá',
            'active'   => ['review' => 'reviews', 'contact' => 'contacts', 'incident' => 'incidents'][$origin] ?? 'customers',
            'origin'   => $origin,
            'originId' => $originId,
            'back'     => $this->backOf($origin, $originId, $this->id($userId)),
            'isOwner'  => Auth::role() === 'owner',
        ]);
    }

    /** POST /admin/tang-ma/{userId}: tặng một mã mới vào ví khách. */
    public function gift(string $userId): void
    {
        $this->run($userId, function (array $input): array {
            return (new CouponGiftService())->gift((int) Auth::id(), (string) Auth::role(), $input);
        });
    }

    /** POST /admin/tang-ma/{userId}/nang-cap: nâng cấp một mã khách đang có trong ví. */
    public function upgrade(string $userId): void
    {
        $this->run($userId, function (array $input): array {
            return (new CouponGiftService())->upgrade((int) Auth::id(), (string) Auth::role(), $input);
        });
    }

    private function run(string $userId, callable $work): void
    {
        $id       = $this->id($userId);
        $origin   = in_array($this->input('origin'), CouponGiftService::ORIGINS, true) ? $this->input('origin') : 'customer';
        $originId = $this->id($this->input('origin_id'));
        $formUrl  = '/admin/tang-ma/' . $id . '?nguon=' . $origin . ($originId > 0 ? '&id=' . $originId : '');
        try {
            $result = $work(['user_id' => (string) $id] + $_POST);
        } catch (ValidationException $e) {
            $this->fail($formUrl, $e->getMessage(), $this->oldInput());
        }
        $this->done($this->backOf($origin, $originId, $id), $result['message']);
    }

    private function backOf(string $origin, int $originId, int $userId): string
    {
        if ($originId > 0) {
            $map = ['review' => '/admin/danh-gia/', 'contact' => '/admin/lien-he/', 'incident' => '/admin/su-co/'];
            if (isset($map[$origin])) {
                return $map[$origin] . $originId;
            }
        }
        return '/admin/khach-hang/' . $userId;
    }
}
