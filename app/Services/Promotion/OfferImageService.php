<?php
namespace App\Services\Promotion;

use App\Core\ValidationException;
use App\Repositories\Promotion\OfferImageRepository;
use App\Services\Shared\ImageStorage;

class OfferImageService
{
    /** Ảnh mẫu đã ghép sẵn; chỉ dùng nếu file thực sự có trên máy chủ. */
    public static function defaultUrl(string $type, string $key): ?string
    {
        $defaults = [
            'coupon:CHAOBANMOI' => '/uploads/promotions/1080x/1.png',
            'coupon:THITOTNHA' => '/uploads/promotions/1080x/4.png',
            'coupon:MUC10' => '/uploads/promotions/1080x/5.png',
            'coupon:MUC20' => '/uploads/promotions/1080x/5.png',
            'coupon:MUC30' => '/uploads/promotions/1080x/5.png',
            'promotion:buy_x_discount_y:douong' => '/uploads/promotions/1080x/6.png',
            'promotion:category_discount:douong' => '/uploads/promotions/1080x/3.png',
            'promotion:category_discount:anvat' => '/uploads/promotions/1080x/2.png',
        ];
        $url = $defaults[$type . ':' . $key] ?? null;
        return $url !== null && is_file(BASE_PATH . '/public' . $url) ? $url : null;
    }

    public function choices(): array
    {
        $groups = (new OfferImageRepository())->choices();
        foreach ($groups as $type => &$offers) {
            foreach ($offers as &$offer) {
                $key = $type === 'promotion' ? $offer['promotion_type'] . ':' . $offer['category_slug'] : $offer['name'];
                $offer['default_image'] = self::defaultUrl($type, $key);
            }
            unset($offer);
        }
        unset($offers);
        return $groups;
    }

    public function groups(): array
    {
        return (new OfferImageRepository())->displayGroups();
    }

    public function group(string $type, string $root, $members): void
    {
        if (!in_array($type, ['promotion', 'coupon', 'flash'], true) || !ctype_digit($root) || strlen($root) > 10 || (int) $root < 1 || !is_array($members)) {
            throw new ValidationException('Hãy chọn loại, ưu đãi gốc và các ưu đãi cần gộp.');
        }
        $ids = [(int) $root => (int) $root];
        foreach ($members as $id) {
            if (!is_string($id) || !ctype_digit($id) || strlen($id) > 10 || (int) $id < 1) throw new ValidationException('Danh sách ưu đãi không hợp lệ.');
            $ids[(int) $id] = (int) $id;
        }
        if (count($ids) < 2 || count($ids) > 100) throw new ValidationException('Chọn ít nhất một mục khác và tối đa 100 mục cho một nhóm.');
        (new OfferImageRepository())->createDisplayGroup($type, (int) $root, array_values($ids));
    }

    public function ungroup(string $type, string $root): void
    {
        if (!in_array($type, ['promotion', 'coupon', 'flash'], true) || !ctype_digit($root) || strlen($root) > 10 || (int) $root < 1) throw new ValidationException('Nhóm ưu đãi không hợp lệ.');
        (new OfferImageRepository())->removeDisplayGroup($type, (int) $root);
    }

    public function upload(string $type, string $id, $file): void
    {
        $repo = new OfferImageRepository();
        if (!ctype_digit($id) || strlen($id) > 10 || (int) $id < 1 || !$repo->exists($type, (int) $id)) {
            throw new ValidationException('Ưu đãi không tồn tại. Vui lòng tải lại trang.');
        }
        $storage = new ImageStorage();
        $image = $storage->store(is_array($file) ? $file : [], 'theme');
        try {
            if (!$repo->exists($type, (int) $id)) {
                throw new ValidationException('Ưu đãi đã bị xóa. Vui lòng tải lại trang.');
            }
            $repo->save($type, (int) $id, $image['url']);
        } catch (\Throwable $e) {
            $storage->delete($image['url'], $image['public_id']);
            throw $e;
        }
    }

    public function remove(string $type, string $id): void
    {
        $repo = new OfferImageRepository();
        if (!ctype_digit($id) || strlen($id) > 10 || (int) $id < 1 || !$repo->exists($type, (int) $id)) {
            throw new ValidationException('Ưu đãi không tồn tại. Vui lòng tải lại trang.');
        }
        $repo->remove($type, (int) $id);
    }
}
