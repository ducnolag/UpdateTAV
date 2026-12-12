<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Models\Banner;
use App\Services\Promotion\BannerService;
use App\Services\Shared\ImageStorage;

/** Quản lý banner trang chủ và popup quảng cáo (chỉ chủ tiệm). */
class BannerController extends AdminController
{
    private const BASE = '/admin/banner';

    private BannerService $banners;

    public function __construct()
    {
        $this->banners = new BannerService();
    }

    public function index(): void
    {
        $type = '';
        $this->admin('admin/banners/index', [
            'title'   => 'Banner',
            'active'  => 'banners',
            'banners' => $this->banners->all($type === '' ? null : $type),
            'type'    => $type,
            'types'   => Banner::TYPES,
            'shownPopupId' => $this->banners->shownPopupId(),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        try {
            $this->banners->create($_POST, $_FILES['image'] ?? null);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/them', $this->withReselect($e->getMessage()), $this->oldInput());
        }
        $this->done('/admin/giao-dien?nhom=trang-chu#banner', 'Đã thêm banner.');
    }

    public function edit(string $id): void
    {
        $banner = $this->banners->find($this->id($id));
        if ($banner === null) {
            $this->notFound();
            return;
        }
        $this->form($banner);
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->banners->update($id, $_POST, $_FILES['image'] ?? null);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $this->withReselect($e->getMessage()), $this->oldInput());
        }
        $this->done('/admin/giao-dien?nhom=trang-chu#banner', 'Đã lưu banner.');
    }

    public function destroy(string $id): void
    {
        $back = $this->backTo('/admin/giao-dien');
        if ($back === '/admin/giao-dien') {
            $back = '/admin/giao-dien?nhom=trang-chu#banner';
        }
        try {
            $this->banners->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã xoá banner.');
    }

    /** Form bị trả về sau khi đã chọn ảnh: trình duyệt không giữ lại file, nhắc chọn lại để khỏi lưu nhầm ảnh cũ / thiếu ảnh. */
    private function withReselect(string $message): string
    {
        return ImageStorage::hasUpload($_FILES['image'] ?? null) ? $message . ' Vui lòng chọn lại ảnh.' : $message;
    }

    private function form(?Banner $banner): void
    {
        $this->admin('admin/banners/form', [
            'title'       => $banner === null ? 'Thêm banner' : 'Sửa banner',
            'active'      => 'banners',
            'banner'      => $banner,
            'types'       => Banner::TYPES,
            'imageDriver' => (new ImageStorage())->driver(),
            'shownPopupId' => $this->banners->shownPopupId(),
        ]);
    }
}
