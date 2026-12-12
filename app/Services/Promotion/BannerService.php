<?php
namespace App\Services\Promotion;


use App\Services\Shared\ImageStorage;
use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
use App\Core\ValidationException;
use App\Models\Banner;
use App\Repositories\Promotion\BannerRepository;

/**
 * Banner trang chủ (ảnh trình chiếu) và popup quảng cáo: đọc cho trang khách, thêm/sửa/xoá cho chủ tiệm.
 */
class BannerService
{
    private BannerRepository $repo;
    private ImageStorage $images;

    public function __construct(?BannerRepository $repo = null, ?ImageStorage $images = null)
    {
        $this->repo   = $repo ?? new BannerRepository();
        $this->images = $images ?? new ImageStorage();
    }

    /** @return Banner[] Banner đang bật của loại 'slide' hoặc 'popup', theo thứ tự hiển thị. */
    public function active(string $type): array
    {
        if (!isset(Banner::TYPES[$type])) {
            return [];
        }
        return $this->repo->active($type);
    }

    /**
     * Liên kết của banner: để trống, đường dẫn nội bộ bắt đầu bằng "/" (ví dụ /khuyen-mai) hoặc URL https.
     * Chặn "//ten-mien" (trình duyệt hiểu là trang ngoài), "javascript:" và mọi dạng lạ khác.
     */
    public static function cleanLink($value): string
    {
        $link = is_string($value) ? trim($value) : '';
        if ($link === '') {
            return '';
        }
        if (strlen($link) > 255 || preg_match('/[\s\\\\\x00-\x1F\x7F<>"\']/', $link)) {
            throw new ValidationException('Liên kết không hợp lệ (không được chứa khoảng trắng, dấu ngoặc hay ký tự đặc biệt, tối đa 255 ký tự).');
        }
        if ($link[0] === '/' && ($link[1] ?? '') !== '/') {
            return $link;
        }
        $parts = parse_url($link);
        if (strncmp($link, 'https://', 8) === 0 && filter_var($link, FILTER_VALIDATE_URL)
            && is_array($parts) && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass'])) {
            return $link;
        }
        throw new ValidationException('Liên kết phải là đường dẫn trong website (bắt đầu bằng "/", ví dụ /khuyen-mai) hoặc địa chỉ https://...');
    }

    // ------------------------------------------------------------------
    // Trang quản trị
    // ------------------------------------------------------------------

    /** @return Banner[] */
    public function all(?string $type): array
    {
        return $this->repo->all($type !== null && isset(Banner::TYPES[$type]) ? $type : null);
    }

    public function find(int $id): ?Banner
    {
        return $this->repo->find($id);
    }

    /** Id popup đang thật sự hiện cho khách (popup bật có thứ tự nhỏ nhất, như partials/popup.php); null: không có. */
    public function shownPopupId(): ?int
    {
        $popup = $this->active('popup')[0] ?? null;
        return $popup === null ? null : $popup->id;
    }

    /** @param array|null $file phần tử $_FILES của ô chọn ảnh (bắt buộc khi thêm mới) */
    public function create(array $input, ?array $file): int
    {
        $data = $this->validate($input);
        if (!ImageStorage::hasUpload($file)) {
            throw new ValidationException('Vui lòng chọn ảnh cho banner.');
        }
        // Chỉ lưu ảnh khi các ô chữ đã hợp lệ, để lỗi nhập liệu không để lại file mồ côi
        $image = $this->images->store($file, 'banners');
        $data['image_url'] = $image['url'];
        try {
            $id = $this->repo->insert($data);
        } catch (\Throwable $e) {
            $this->images->delete($image['url'], $image['public_id']);
            throw $e;
        }
        ActivityLog::record('banner.create', 'banner', $id, $this->describe($data));
        return $id;
    }

    /** Sửa banner; không chọn ảnh mới thì giữ ảnh cũ. */
    public function update(int $id, array $input, ?array $file): void
    {
        $banner = $this->mustFind($id);
        $data   = $this->validate($input);
        $image = ImageStorage::hasUpload($file) ? $this->images->store($file, 'banners') : null;
        $data['image_url'] = $image['url'] ?? $banner->imageUrl;

        try {
            $this->repo->update($id, $data);
        } catch (\Throwable $e) {
            if ($image !== null) {
                $this->images->delete($image['url'], $image['public_id']);
            }
            throw $e;
        }
        if ($data['image_url'] !== $banner->imageUrl) {
            $this->deleteImageIfUnused($banner->imageUrl, $id);
        }
        ActivityLog::record('banner.update', 'banner', $id, $this->describe($data)
            . ($data['image_url'] !== $banner->imageUrl ? ' (ảnh mới)' : ''));
    }

    public function delete(int $id): void
    {
        $banner = $this->mustFind($id);
        $this->repo->delete($id);
        $this->deleteImageIfUnused($banner->imageUrl, $id);
        ActivityLog::record('banner.delete', 'banner', $id, $banner->typeLabel() . ': ' . ($banner->title !== '' ? $banner->title : $banner->imageUrl));
    }

    // ------------------------------------------------------------------

    private function mustFind(int $id): Banner
    {
        $banner = $this->repo->find($id);
        if ($banner === null) {
            throw new ValidationException('Banner không tồn tại hoặc đã bị xoá.');
        }
        return $banner;
    }

    /** @return array dữ liệu theo tên cột (trừ image_url) */
    private function validate(array $input): array
    {
        return [
            'type'       => AdminInput::choice($input['type'] ?? null, array_keys(Banner::TYPES), 'loại banner'),
            'title'      => AdminInput::text($input['title'] ?? null, 'tiêu đề', 0, 150),
            'link'       => self::cleanLink($input['link'] ?? null),
            'sort_order' => AdminInput::int($input['sort_order'] ?? '0', 'thứ tự hiển thị', 0, 9999),
            'is_active'  => AdminInput::bool($input['is_active'] ?? null),
        ];
    }

    /** ImageStorage chỉ xoá ảnh do chính nó lưu; ảnh có sẵn trong /uploads/banners/slide/... được giữ nguyên. */
    private function deleteImageIfUnused(string $url, int $exceptId): void
    {
        if ($this->repo->countByImage($url, $exceptId) === 0) {
            $this->images->delete($url);
        }
    }

    private function describe(array $data): string
    {
        return (Banner::TYPES[$data['type']] ?? $data['type']) . ': ' . ($data['title'] !== '' ? $data['title'] : '(không tiêu đề)')
            . ($data['link'] !== '' ? ' -> ' . $data['link'] : '') . ($data['is_active'] ? '' : ' (tắt)');
    }
}
