<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Support\ContactService;
use App\Services\Support\CustomerMailService;
use App\Services\Support\IncidentService;

/** Hộp thư liên hệ (UC-4.6): tin nhắn khách gửi từ trang Liên hệ (chủ tiệm và nhân viên). */
class ContactController extends AdminController
{
    private const BASE = '/admin/lien-he';

    private ContactService $contacts;

    public function __construct()
    {
        $this->contacts = new ContactService();
    }

    public function index(): void
    {
        $this->admin('admin/contacts/index', $this->contacts->list($this->query('q'), $this->query('trang-thai'), (int) $this->query('trang')) + [
            'title'  => 'Liên hệ',
            'active' => 'contacts',
        ]);
    }

    public function show(string $id): void
    {
        $message = $this->contacts->find($this->id($id));
        if ($message === null) {
            // UC-4.6: tin đã bị xoá thì báo ở hộp thư
            $this->fail(self::BASE, 'Tin nhắn không tồn tại hoặc đã bị xoá.');
        }
        $links = $this->contacts->links($message);
        $this->admin('admin/contacts/show', [
            'title'     => 'Tin nhắn liên hệ',
            'active'    => 'contacts',
            'message'   => $message,
            'links'     => $links,
            // Thư đã gửi / nháp cho tin này (UC-4.7) và ticket sự cố đang mở của đơn khách ghi (UC-4.10)
            'mails'     => (new CustomerMailService())->history('contact', $message->id),
            'incidents' => $links['order'] !== null ? (new IncidentService())->ofOrder((int) $links['order']['id']) : [],
            'isOwner'   => Auth::role() === 'owner',
            'back'      => $this->backTo(self::BASE),
        ]);
    }

    /** Đánh dấu đã xử lý (lưu ai xử lý, lúc nào) hoặc mở lại. */
    public function handled(string $id): void
    {
        $back = $this->backTo(self::BASE);
        if ($this->input('_from') === 'detail') {
            $back = self::BASE . '/' . $this->id($id);
        }
        try {
            $message = $this->contacts->setHandled($this->id($id), $this->input('handled') === '1', (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, $message->isNew() ? 'Đã mở lại tin nhắn.' : 'Đã đánh dấu tin nhắn là đã xử lý.');
    }

    /** Xoá tin rác (chỉ chủ tiệm). */
    public function destroy(string $id): void
    {
        try {
            $this->contacts->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail($this->backTo(self::BASE), $e->getMessage());
        }
        $this->done($this->backTo(self::BASE), 'Đã xoá tin nhắn.');
    }
}
