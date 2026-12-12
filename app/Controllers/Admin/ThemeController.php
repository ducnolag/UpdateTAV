<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\Shared\ImageStorage;
use App\Services\Promotion\ThemeRegistry;
use App\Services\Promotion\ThemeService;
use App\Services\Catalog\ProductTagService;
use App\Services\Promotion\OfferImageService;
use App\Services\Promotion\BannerService;
use App\Models\Banner;
use App\Services\Promotion\FounderService;

/**
 * Trang Giao diện (chỉ chủ tiệm): đổi logo, ảnh và chữ của các khối trên website mà không cần sửa mã.
 * Mỗi thẻ (?nhom=...) là một nhóm trong ThemeRegistry.
 */
class ThemeController extends AdminController
{
    private const BASE = '/admin/giao-dien';

    private ThemeService $theme;

    public function __construct()
    {
        $this->theme = new ThemeService();
    }

    public function index(): void
    {
        $groups = ThemeRegistry::groups();
        $group  = $this->query('nhom');
        if ($group === 'nguoi-lap-tiem') {
            $group = 'trang-chu';
        }
        if (!isset($groups[$group])) {
            $group = (string) array_key_first($groups);
        }
        $this->admin('admin/theme/index', [
            'title'       => 'Giao diện',
            'active'      => 'theme',
            'groups'      => $groups,
            'group'       => $group,
            'rows'        => $this->theme->fieldsOf($group),
            'imageDriver' => (new ImageStorage())->driver(),
            'homeTags'    => $group === 'trang-chu' ? (new ProductTagService())->selectable() : [],
            'offerImages' => $group === 'trang-khac' ? (new OfferImageService())->choices() : [],
            'offerGroups' => $group === 'trang-khac' ? (new OfferImageService())->groups() : [],
            'banners'     => $group === 'trang-chu' ? (new BannerService())->all(null) : [],
            'bannerTypes' => Banner::TYPES,
            'shownPopupId' => $group === 'trang-chu' ? (new BannerService())->shownPopupId() : null,
            'founders'     => $group === 'trang-chu' ? (new FounderService())->all() : [],
        ]);
    }

    public function saveFounder(string $id = ''): void
    {
        $back = self::BASE . '?nhom=trang-chu#nguoi-lap-tiem';
        try {
            if ($id !== '' && (!ctype_digit($id) || (int) $id < 1)) { throw new ValidationException('Người lập tiệm không hợp lệ.'); }
            (new FounderService())->save($id === '' ? null : (int) $id, $_POST, $_FILES['image'] ?? null);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã lưu người lập tiệm.');
    }

    public function deleteFounder(string $id): void
    {
        $back = self::BASE . '?nhom=trang-chu#nguoi-lap-tiem';
        try {
            if (!ctype_digit($id) || (int) $id < 1) { throw new ValidationException('Người lập tiệm không hợp lệ.'); }
            (new FounderService())->delete((int) $id);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã xoá người lập tiệm.');
    }

    public function saveHomeTags(): void
    {
        try {
            (new ProductTagService())->setHomeSelection($_POST['shown_tags'] ?? null, $_POST['home_tags'] ?? []);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '?nhom=trang-chu#nhan-trang-chu', $e->getMessage());
        }
        $this->done(self::BASE . '?nhom=trang-chu#nhan-trang-chu', 'Đã lưu nhãn hiển thị trên trang chủ.');
    }

    public function saveOfferImage(): void
    {
        $back = self::BASE . '?nhom=trang-khac#anh-uu-dai';
        try {
            (new OfferImageService())->upload($this->input('type'), $this->input('id'), $_FILES['image'] ?? null);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã lưu ảnh ưu đãi.');
    }

    public function groupOffers(): void
    {
        $back = self::BASE . '?nhom=trang-khac#anh-uu-dai';
        try {
            (new OfferImageService())->group($this->input('type'), $this->input('root_id'), $_POST['members'] ?? []);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã gộp cách hiển thị; cách áp dụng ưu đãi không thay đổi.');
    }

    public function ungroupOffers(): void
    {
        $back = self::BASE . '?nhom=trang-khac#anh-uu-dai';
        try {
            (new OfferImageService())->ungroup($this->input('type'), $this->input('root_id'));
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã bỏ gộp cách hiển thị.');
    }

    public function removeOfferImage(): void
    {
        $back = self::BASE . '?nhom=trang-khac#anh-uu-dai';
        try {
            (new OfferImageService())->remove($this->input('type'), $this->input('id'));
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã bỏ ảnh tùy chỉnh của ưu đãi.');
    }

    /** Lưu các ô chữ của một thẻ. */
    public function saveTexts(): void
    {
        $group = $this->input('nhom');
        $back  = $this->tab($group);
        try {
            $count = $this->theme->saveTexts($group, $_POST);
        } catch (ValidationException $e) {
            $this->fail($back . '#chu', $e->getMessage(), $this->oldInput());
        }
        $this->done($back . '#chu', $count > 0 ? 'Đã lưu ' . $count . ' mục chữ. Website đã cập nhật.' : 'Không có thay đổi nào.');
    }

    /** Tải ảnh mới cho một trường ảnh. */
    public function saveImage(): void
    {
        $key  = $this->input('key');
        $back = $this->tab((string) ThemeRegistry::groupOf($key)) . '#' . $this->anchor($key);
        try {
            $this->theme->saveImage($key, $_FILES['image'] ?? null);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã thay ảnh. Website đã cập nhật.');
    }

    /** Khôi phục một trường (ảnh hoặc chữ) về mặc định. */
    public function reset(): void
    {
        $key  = $this->input('key');
        $back = $this->tab((string) ThemeRegistry::groupOf($key)) . '#' . $this->anchor($key);
        try {
            $changed = $this->theme->reset($key);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, $changed ? 'Đã khôi phục mặc định.' : 'Mục này đang dùng mặc định.');
    }

    private function tab(string $group): string
    {
        return ThemeRegistry::group($group) === null ? self::BASE : self::BASE . '?nhom=' . rawurlencode($group);
    }

    /** id của khối trên trang để quay về đúng chỗ. */
    private function anchor(string $key): string
    {
        return ThemeRegistry::has($key) ? 'f-' . str_replace('.', '-', $key) : 'chu';
    }
}
