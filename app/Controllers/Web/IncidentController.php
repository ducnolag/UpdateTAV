<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\Support\IncidentService;

/** "Sự cố của tôi" (UC-4.10 bước 9): khách có tài khoản xem ticket sự cố của mình và diễn biến tiệm công khai. Chỉ xem. */
class IncidentController extends Controller
{
    public function index(): void
    {
        $this->view('account/incidents', [
            'title'     => 'Sự cố của tôi',
            'incidents' => (new IncidentService())->ofCustomer((int) Auth::id()),
        ]);
    }

    public function show(string $id): void
    {
        $detail = ctype_digit($id) && strlen($id) <= 10 ? (new IncidentService())->customerDetail((int) $id, (int) Auth::id()) : null;
        if ($detail === null) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy trang']);
            return;
        }
        $this->view('account/incident', $detail + ['title' => 'Sự cố ' . $detail['incident']->code]);
    }
}
