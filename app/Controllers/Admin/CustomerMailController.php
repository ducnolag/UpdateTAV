<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Support\CustomerMailService;

/**
 * "Trả lời qua email" (UC-4.7): nhân viên / chủ tiệm soạn và gửi thư cho khách từ một tin liên hệ, một đơn, một khách,
 * một đánh giá hoặc một ticket sự cố. Gửi lỗi thì nội dung được lưu nháp để gửi lại.
 */
class CustomerMailController extends AdminController
{
    /** GET /admin/thu-khach/{source}/{id}?mau=<mẫu>&nhap=<id nháp> */
    public function form(string $source, string $id): void
    {
        $service = new CustomerMailService();
        $ctx     = $service->context($source, $this->id($id));
        if ($ctx === null) {
            $this->notFound();
            return;
        }
        $draft    = $service->draft($this->id($this->query('nhap')), $source, $ctx['source_id']);
        $template = $this->query('mau');
        $body     = $draft !== null ? (string) $draft['body'] : $service->templateBody($template, $ctx['to_name']);
        $this->admin('admin/mail/form', [
            'title'     => 'Trả lời qua email',
            'active'    => $this->activeOf($source),
            'ctx'       => $ctx,
            'draft'     => $draft,
            'subject'   => $draft !== null ? (string) $draft['subject'] : $ctx['subject'],
            'body'      => $body,
            'template'  => isset(CustomerMailService::TEMPLATES[$template]) ? $template : '',
            'templates' => CustomerMailService::TEMPLATES,
            'bodyMax'   => CustomerMailService::bodyMax(),
            'history'   => $service->history(
                $ctx['contact_id'] !== null ? 'contact' : ($ctx['incident_id'] !== null ? 'incident' : ($ctx['order_id'] !== null ? 'order' : 'customer')),
                (int) ($ctx['contact_id'] ?? $ctx['incident_id'] ?? $ctx['order_id'] ?? $ctx['user_id'] ?? 0)
            ),
        ]);
    }

    /** POST /admin/thu-khach/{source}/{id} */
    public function send(string $source, string $id): void
    {
        $service  = new CustomerMailService();
        $sourceId = $this->id($id);
        $ctx      = $service->context($source, $sourceId);
        if ($ctx === null) {
            $this->notFound();
            return;
        }
        $formUrl = '/admin/thu-khach/' . $source . '/' . $sourceId;
        $draftId = $this->id($this->input('draft_id'));
        try {
            $result = $service->send($source, $sourceId, $_POST['subject'] ?? null, $_POST['body'] ?? null, (int) Auth::id(), $draftId);
        } catch (ValidationException $e) {
            $this->fail($formUrl . ($draftId > 0 ? '?nhap=' . $draftId : ''), $e->getMessage(), $this->oldInput());
        }
        if (!$result['sent']) {
            // Gửi lỗi: nội dung đã lưu nháp, mở lại đúng nháp đó để gửi lại
            $this->fail($formUrl . '?nhap=' . $result['draft_id'], $result['message']);
        }
        $this->done($ctx['back'], $result['message']);
    }

    private function activeOf(string $source): string
    {
        return ['contact' => 'contacts', 'order' => 'orders', 'customer' => 'customers', 'review' => 'reviews', 'incident' => 'incidents'][$source] ?? '';
    }
}
