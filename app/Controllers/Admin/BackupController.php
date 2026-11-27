<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\BackupService;

/** Sao lưu dữ liệu (chỉ chủ tiệm): tạo bản sao lưu, tải về để cất ở nơi khác. */
class BackupController extends AdminController
{
    private const BASE = '/admin/sao-luu';

    public function index(): void
    {
        $this->admin('admin/backups/index', [
            'title'   => 'Sao lưu dữ liệu',
            'active'  => 'backups',
            'backups' => (new BackupService())->all(),
            'keep'    => BackupService::KEEP,
        ]);
    }

    public function store(): void
    {
        try {
            $name = (new BackupService())->create();
        } catch (\RuntimeException $e) {
            error_log($e);
            $this->fail(self::BASE, 'Không tạo được bản sao lưu: ' . $e->getMessage());
        }
        $this->done(self::BASE, 'Đã tạo bản sao lưu ' . $name . '. Hãy tải về và cất ở nơi khác (Google Drive, USB...).');
    }

    /** Tải file: đọc từng đoạn từ ổ đĩa và gửi đi (readfile), không cần đặt file trong thư mục public. */
    public function download(string $name): void
    {
        try {
            $path = (new BackupService())->path($name);
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');
        readfile($path);
    }
}
