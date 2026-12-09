<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\Promotion\ContentPageService;

/**
 * Trang thông tin (UC-6.6, chỉ chủ tiệm): sửa tiêu đề, mô tả cho Google và nội dung của các trang Chính sách, Hướng dẫn.
 * Khoá trang trên URL là {section}/{slug}, đúng bằng đường dẫn công khai (ví dụ chinh-sach/thanh-toan).
 */
class ContentPageController extends AdminController
{
    private const BASE = '/admin/trang-thong-tin';

    private ContentPageService $pages;

    public function __construct()
    {
        $this->pages = new ContentPageService();
    }

    public function index(): void
    {
        $this->admin('admin/pages/index', [
            'title'  => 'Trang thông tin',
            'active' => 'pages',
            'pages'  => $this->pages->list(),
        ]);
    }

    public function edit(string $section, string $slug): void
    {
        $page = $this->pages->forEdit($section . '/' . $slug);
        if ($page === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/pages/form', [
            'title'  => 'Sửa trang thông tin',
            'active' => 'pages',
            'page'   => $page,
        ]);
    }

    public function update(string $section, string $slug): void
    {
        $key = $section . '/' . $slug;
        if (!ContentPageService::exists($key)) {
            $this->notFound();
            return;
        }
        try {
            $changed = $this->pages->update($key, $_POST);
        } catch (ValidationException $e) {
            // oldInput() cắt mỗi ô còn 6.000 ký tự; nội dung trang dài hơn nên giữ riêng để không mất phần đang soạn
            $this->fail(self::BASE . '/' . $key, $e->getMessage(), $this->oldInput([
                'body' => mb_substr($this->input('body'), 0, ContentPageService::BODY_MAX),
            ]));
        }
        $this->done(self::BASE . '/' . $key, $changed ? 'Đã lưu trang thông tin. Website đã cập nhật.' : 'Không có thay đổi nào.');
    }

    /** Bỏ phần đã sửa: trang dùng lại tiêu đề, mô tả, nội dung mặc định. */
    public function reset(string $section, string $slug): void
    {
        $key = $section . '/' . $slug;
        if (!ContentPageService::exists($key)) {
            $this->notFound();
            return;
        }
        try {
            $changed = $this->pages->reset($key);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $key, $e->getMessage());
        }
        $this->done(self::BASE . '/' . $key, $changed ? 'Đã khôi phục nội dung mặc định.' : 'Trang này đang dùng nội dung mặc định.');
    }
}
