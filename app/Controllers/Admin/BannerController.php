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
        $type = $this->query('loai');
        $type = isset(Banner::TYPES[$type]) ? $type : '';
        $this->admin('admin/banners/index', [
            'title'   => 'Banner',
            'active'  => 'banners',
            'banners' => $this->banners->all($type === '' ? null : $type),
            'type'    => $type,
            'types'   => Banner::TYPES,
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
            $this->fail(self::BASE . '/them', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã thêm banner.');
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
            $this->fail(self::BASE . '/' . $id . '/sua', $e->getMessage(), $this->oldInput());
        }
        $this->done(self::BASE, 'Đã lưu banner.');
    }

    public function destroy(string $id): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $this->banners->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã xoá banner.');
    }

    private function form(?Banner $banner): void
    {
        $this->admin('admin/banners/form', [
            'title'       => $banner === null ? 'Thêm banner' : 'Sửa banner',
            'active'      => 'banners',
            'banner'      => $banner,
            'types'       => Banner::TYPES,
            'imageDriver' => (new ImageStorage())->driver(),
        ]);
    }
}
