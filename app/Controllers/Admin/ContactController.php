<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\Support\ContactService;

/** Hộp thư liên hệ: tin nhắn khách gửi từ trang Liên hệ (chủ tiệm và nhân viên). */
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
            $this->notFound();
            return;
        }
        $this->admin('admin/contacts/show', [
            'title'   => 'Tin nhắn liên hệ',
            'active'  => 'contacts',
            'message' => $message,
            'back'    => $this->backTo(self::BASE),
        ]);
    }

    /** Đánh dấu đã xử lý hoặc mở lại. */
    public function handled(string $id): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $message = $this->contacts->setHandled($this->id($id), $this->input('handled') === '1');
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, $message->isNew() ? 'Đã mở lại tin nhắn.' : 'Đã đánh dấu tin nhắn là đã xử lý.');
    }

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
