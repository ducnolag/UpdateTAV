<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\Incident;
use App\Services\Support\CustomerMailService;
use App\Services\Support\IncidentService;

/**
 * Sổ sự cố (UC-4.10) - chủ tiệm và nhân viên: tạo ticket từ đơn / tin liên hệ, kiểm tra đúng sai, giao lại / giao bù,
 * hoàn tiền qua sổ hoàn tiền chung, đóng ticket. Việc chi tiền của khoản hoàn làm ở /admin/hoan-tien (UC-2.16).
 */
class IncidentController extends AdminController
{
    private const BASE = '/admin/su-co';

    private IncidentService $incidents;

    public function __construct()
    {
        $this->incidents = new IncidentService();
    }

    public function index(): void
    {
        $this->admin('admin/incidents/index', $this->incidents->adminList($_GET, (int) $this->query('trang')) + [
            'title'  => 'Sự cố',
            'active' => 'incidents',
        ]);
    }

    /** GET /admin/su-co/tao?don=<id đơn>&ma-don=<mã đơn>&lien-he=<id tin> */
    public function create(): void
    {
        $form = $this->incidents->createForm($this->id($this->query('don')), $this->id($this->query('lien-he')), trim($this->query('ma-don')));
        $this->admin('admin/incidents/create', $form + [
            'title'   => 'Tạo ticket sự cố',
            'active'  => 'incidents',
            'types'   => array_intersect_key(Incident::TYPES, array_flip(Incident::MANUAL_TYPES)),
            'sources' => array_diff_key(Incident::SOURCES, ['system' => true]),
        ]);
    }

    public function store(): void
    {
        try {
            $result = $this->incidents->create($_POST, (int) Auth::id());
        } catch (ValidationException $e) {
            $query = array_filter([
                'don'     => $this->id($this->input('order_id')) ?: null,
                'ma-don'  => $this->id($this->input('order_id')) ? null : (trim($this->input('order_code')) ?: null),
                'lien-he' => $this->id($this->input('contact_id')) ?: null,
            ]);
            $this->fail(self::BASE . '/tao' . ($query ? '?' . http_build_query($query) : ''), $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE . '/' . $result['incident']->id, $result['message']);
    }

    public function show(string $id): void
    {
        $detail = $this->incidents->detail($this->id($id));
        if ($detail === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/incidents/show', $detail + [
            'title'         => 'Sự cố ' . $detail['incident']->code,
            'active'        => 'incidents',
            'mails'         => (new CustomerMailService())->history('incident', $detail['incident']->id),
            'refundMethods' => IncidentService::REFUND_METHODS,
            'isOwner'       => Auth::role() === 'owner',
        ]);
    }

    public function note(string $id): void
    {
        $this->run($id, function (int $id): string {
            return $this->incidents->addNote($id, $_POST['note'] ?? null, $this->input('public') === '1', (int) Auth::id());
        });
    }

    /** Kiểm tra sự cố đúng / sai. */
    public function verify(string $id): void
    {
        $this->run($id, function (int $id): string {
            return $this->incidents->verify($id, $_POST, (int) Auth::id());
        });
    }

    /** Bắt đầu giao lại đơn / giao bù món. */
    public function action(string $id): void
    {
        $this->run($id, function (int $id): string {
            return $this->incidents->startAction($id, $this->input('action'), $_POST['note'] ?? null, (int) Auth::id());
        });
    }

    /** Kết quả giao lại / giao bù: khách đã nhận hoặc thất bại. */
    public function actionResult(string $id): void
    {
        $this->run($id, function (int $id): string {
            return $this->incidents->finishAction($id, $this->input('received') === '1', $_POST['note'] ?? null, (int) Auth::id());
        });
    }

    public function refund(string $id): void
    {
        $this->run($id, function (int $id): string {
            return $this->incidents->refund($id, $_POST['amount'] ?? null, $this->input('method'), $_POST['note'] ?? null, (int) Auth::id());
        });
    }

    public function close(string $id): void
    {
        $this->run($id, function (int $id): string {
            return $this->incidents->close($id, $_POST['conclusion'] ?? null, $this->input('send_email') === '1', (int) Auth::id());
        });
    }

    private function run(string $id, callable $work): void
    {
        $back = self::BASE . '/' . $this->id($id);
        try {
            $message = $work($this->id($id));
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage(), $this->oldInput());
        }
        $this->done($back, $message);
    }
}
