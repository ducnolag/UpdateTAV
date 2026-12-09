<?php
namespace App\Services\System;


use App\Services\Shared\ImageStorage;
use App\Services\Shared\AdminInput;
use App\Core\ValidationException;
use App\Models\DeliveryZone;
use App\Models\SalesChannel;
use App\Repositories\System\AdminShopRepository;

/**
 * Nghiệp vụ trang Cấu hình: thông tin cửa hàng, giờ mở cửa, tài khoản nhận chuyển khoản, tích điểm,
 * tham số vận hành khai trong config/settings/*.php (đọc/ghi qua App\Services\System\Settings),
 * khu vực giao hàng và kênh bán.
 */
class AdminSettingsService
{
    private AdminShopRepository $repo;
    private ImageStorage $images;

    public function __construct(?AdminShopRepository $repo = null, ?ImageStorage $images = null)
    {
        $this->repo   = $repo ?? new AdminShopRepository();
        $this->images = $images ?? new ImageStorage();
    }

    // ------------------------------------------------------------------
    // Cấu hình chung
    // ------------------------------------------------------------------

    /** @return array<string, string> giá trị hiện tại của mọi khoá trong Settings::DEFAULTS */
    public function values(): array
    {
        $values = [];
        foreach (array_keys(Settings::DEFAULTS) as $key) {
            $values[$key] = Settings::get($key);
        }
        return $values;
    }

    /** @param array $input các khoá trong Settings::DEFAULTS */
    public function update(array $input): void
    {
        $new = $this->validate($input);
        $old = $this->values();

        $changed = [];
        foreach ($new as $key => $value) {
            if ($value !== $old[$key]) {
                $changed[] = $key;
            }
        }
        if (!$changed) {
            return;
        }
        // Một giao dịch để không lưu dở dang (ví dụ có số tài khoản mới nhưng tên ngân hàng cũ)
        $this->repo->transaction(function () use ($new, $changed): void {
            foreach ($changed as $key) {
                Settings::set($key, $new[$key]);
            }
        });
        ActivityLog::record('settings.update', 'settings', null, 'Đã đổi: ' . implode(', ', $changed));
    }

    /** @return array<string, string> */
    private function validate(array $input): array
    {
        $values = [
            'store_name'    => AdminInput::text($input['store_name'] ?? null, 'tên cửa hàng', 2, 100),
            'store_phone'   => AdminInput::text($input['store_phone'] ?? null, 'số điện thoại cửa hàng', 0, 15),
            'store_email'   => trim(is_string($input['store_email'] ?? null) ? $input['store_email'] : ''),
            'store_address' => AdminInput::text($input['store_address'] ?? null, 'địa chỉ cửa hàng', 0, 255),
        ];
        if ($values['store_phone'] !== '' && !preg_match('/^0\d{9,10}$/', $values['store_phone'])) {
            throw new ValidationException('Số điện thoại cửa hàng phải gồm 10-11 chữ số và bắt đầu bằng số 0.');
        }
        if ($values['store_email'] !== '') {
            $values['store_email'] = AdminInput::email($values['store_email']);
        }

        // Giờ nhận đơn: giờ đóng nhỏ hơn giờ mở nghĩa là mở qua nửa đêm, nên chỉ cấm hai giờ trùng nhau
        $open  = AdminInput::nullableTime($input['open_time'] ?? null, 'giờ mở cửa');
        $close = AdminInput::nullableTime($input['close_time'] ?? null, 'giờ đóng cửa');
        if ($open === null || $close === null) {
            throw new ValidationException('Vui lòng nhập đủ giờ mở cửa và giờ đóng cửa.');
        }
        if ($open === $close) {
            throw new ValidationException('Giờ mở cửa và giờ đóng cửa không được trùng nhau.');
        }
        $values['open_time']  = $open;
        $values['close_time'] = $close;

        $values += $this->validateBank($input);

        $values['payment_expire_minutes'] = (string) AdminInput::int(
            $input['payment_expire_minutes'] ?? null, 'thời gian chờ chuyển khoản (phút)', 5, 60
        );

        $perPoint = AdminInput::money($input['loyalty_spend_per_point'] ?? null, 'số tiền cho mỗi điểm', 0, 10000000);
        if ($perPoint !== 0 && $perPoint < 1000) {
            throw new ValidationException('Số tiền cho mỗi điểm phải là 0 (tắt tích điểm) hoặc từ 1.000đ trở lên.');
        }
        $values['loyalty_spend_per_point'] = (string) $perPoint;

        return $values;
    }

    /** Tài khoản nhận chuyển khoản (VietQR): để trống cả bốn ô = chưa bật thanh toán QR; đã nhập thì phải đủ và đúng dạng. */
    private function validateBank(array $input): array
    {
        $bank = [];
        foreach (['bank_bin', 'bank_name', 'bank_account_no', 'bank_account_name'] as $key) {
            $bank[$key] = AdminInput::text($input[$key] ?? null, 'thông tin ngân hàng', 0, 100);
        }
        if (implode('', $bank) === '') {
            return $bank;
        }
        if (in_array('', $bank, true)) {
            throw new ValidationException('Thông tin tài khoản ngân hàng phải nhập đủ cả 4 ô, hoặc để trống cả 4 ô để tắt thanh toán QR.');
        }
        if (!preg_match('/^\d{6}$/', $bank['bank_bin'])) {
            throw new ValidationException('Mã BIN ngân hàng phải gồm đúng 6 chữ số (ví dụ MB Bank: 970422).');
        }
        if (!preg_match('/^\d{6,19}$/', $bank['bank_account_no'])) {
            throw new ValidationException('Số tài khoản chỉ gồm chữ số (6-19 số).');
        }
        // Tên in trên mã VietQR theo chuẩn ngân hàng: chữ hoa không dấu. Chữ thường thì tự đổi sang hoa,
        // còn chữ có dấu thì yêu cầu nhập lại vì tên phải khớp đúng với tên tài khoản ở ngân hàng.
        $bank['bank_account_name'] = strtoupper($bank['bank_account_name']);
        if (!preg_match('/^[A-Z0-9 ]{2,100}$/', $bank['bank_account_name'])) {
            throw new ValidationException('Tên chủ tài khoản phải viết HOA KHÔNG DẤU, chỉ gồm chữ cái, chữ số và khoảng trắng (ví dụ NGUYEN VAN A).');
        }
        return $bank;
    }

    // ------------------------------------------------------------------
    // Tham số vận hành (sổ đăng ký config/settings/*.php)
    // ------------------------------------------------------------------

    /**
     * Mọi tham số trong sổ đăng ký kèm giá trị hiện tại, gom theo nhóm để trang Cấu hình tự vẽ.
     *
     * @return array<string, array<string, array>> tên nhóm => khoá => định nghĩa (Settings::registry()) + 'value'
     */
    public function params(): array
    {
        $groups = [];
        foreach (Settings::registry() as $key => $definition) {
            $groups[$definition['group']][$key] = $definition + ['value' => Settings::get($key)];
        }
        return $groups;
    }

    /**
     * Lưu khối "Tham số vận hành": kiểm tra từng ô theo kiểu / min / max khai trong sổ đăng ký,
     * chỉ lưu những ô thật sự đổi (trong một giao dịch) và ghi nhật ký các tham số đã đổi (UC-7.4).
     * Tham số không có trong form (ví dụ vừa được thêm sau khi trang mở) thì giữ nguyên.
     *
     * @param array $input khoá tham số => giá trị gửi từ form
     * @return string[] khoá các tham số vừa đổi
     * @throws ValidationException
     */
    public function updateParams(array $input): array
    {
        $changed = [];
        foreach (Settings::registry() as $key => $definition) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            $old = Settings::get($key);
            $new = $this->paramValue($definition, $input[$key]);
            if ($new !== $old) {
                $changed[$key] = ['old' => $old, 'new' => $new, 'label' => $definition['label']];
            }
        }
        if (!$changed) {
            return [];
        }
        $this->repo->transaction(function () use ($changed): void {
            foreach ($changed as $key => $change) {
                Settings::set($key, $change['new']);
            }
        });

        $parts = [];
        foreach ($changed as $key => $change) {
            $parts[] = $key . ': ' . $change['old'] . ' -> ' . $change['new'];
        }
        ActivityLog::record('settings.update', 'settings', null, 'Tham số vận hành: ' . implode('; ', $parts));
        return array_keys($changed);
    }

    /** Chuẩn hoá một giá trị form theo định nghĩa tham số; trả về chuỗi để lưu vào bảng settings. */
    private function paramValue(array $definition, $raw): string
    {
        $label = '"' . $definition['label'] . '"';
        switch ($definition['type']) {
            case 'bool':
                return AdminInput::bool($raw) ? '1' : '0';
            case 'int':
                return (string) AdminInput::int($raw, $label, $definition['min'] ?? 0, $definition['max'] ?? 2147483647);
            default:
                return AdminInput::text($raw, $label, $definition['min'] ?? 0, $definition['max'] ?? 1000);
        }
    }

    // ------------------------------------------------------------------
    // Mã QR nhận tiền và hoá đơn in
    // ------------------------------------------------------------------

    /**
     * Ảnh mã QR nhận tiền của tiệm (ví dụ mã QR MoMo) cùng tiêu đề và chú thích hiện kèm ảnh.
     * Khi có ảnh, trang đơn hàng của khách hiện ảnh này thay cho mã VietQR tự sinh và nhân viên xác nhận tiền bằng tay.
     *
     * @param array      $input payment_qr_title, payment_qr_caption, remove_image (ô đánh dấu gỡ ảnh)
     * @param array|null $file  phần tử $_FILES của ô chọn ảnh (có thể không gửi)
     */
    public function updatePaymentQr(array $input, ?array $file): void
    {
        $title   = AdminInput::text($input['payment_qr_title'] ?? null, 'tiêu đề trên mã QR', 0, 60);
        $caption = AdminInput::text($input['payment_qr_caption'] ?? null, 'chú thích dưới mã QR', 0, 120);
        $remove  = AdminInput::bool($input['remove_image'] ?? null);

        $oldImage = Settings::get('payment_qr_image');
        $newImage = $oldImage;
        if (ImageStorage::hasUpload($file)) {
            // Chỉ lưu ảnh sau khi các ô chữ đã hợp lệ, để lỗi nhập liệu không để lại file mồ côi
            $newImage = $this->images->store($file, 'payment')['url'];
        } elseif ($remove) {
            $newImage = '';
        }

        $changed = [];
        foreach (['payment_qr_title' => $title, 'payment_qr_caption' => $caption, 'payment_qr_image' => $newImage] as $key => $value) {
            if ($value !== Settings::get($key)) {
                $changed[$key] = $value;
            }
        }
        if (!$changed) {
            return;
        }
        $this->repo->transaction(function () use ($changed): void {
            foreach ($changed as $key => $value) {
                Settings::set($key, $value);
            }
        });
        if ($newImage !== $oldImage && $oldImage !== '') {
            $this->images->delete($oldImage);
        }

        $detail = 'Đã đổi: ' . implode(', ', array_keys($changed));
        if (isset($changed['payment_qr_image'])) {
            $detail .= $newImage === '' ? ' (gỡ ảnh mã QR)' : ' (ảnh mã QR mới)';
        }
        ActivityLog::record('settings.update', 'settings', null, $detail);
    }

    /**
     * Số điện thoại thứ hai (tổng đài), bản đồ nhúng của trang Liên hệ và các trang mạng xã hội.
     * Bản đồ chỉ nhận địa chỉ nhúng của Google Maps (trang web chỉ cho phép khung nhúng từ google.com);
     * mạng xã hội chỉ nhận https của đúng trang đó. Để trống thì không hiện.
     */
    public function updateContact(array $input): void
    {
        $new = [
            'store_phone_2'       => preg_replace('/[\s.\-]/', '', AdminInput::text($input['store_phone_2'] ?? null, 'số điện thoại thứ hai', 0, 15)),
            'store_map_embed_url' => AdminInput::text($input['store_map_embed_url'] ?? null, 'địa chỉ bản đồ', 0, 1000),
            'social_facebook'     => AdminInput::text($input['social_facebook'] ?? null, 'trang Facebook', 0, 255),
            'social_instagram'    => AdminInput::text($input['social_instagram'] ?? null, 'trang Instagram', 0, 255),
            'social_tiktok'       => AdminInput::text($input['social_tiktok'] ?? null, 'trang TikTok', 0, 255),
        ];
        if ($new['store_phone_2'] !== '' && !preg_match('/^(0\d{9,10}|1[89]00\d{4,6})$/', $new['store_phone_2'])) {
            throw new ValidationException('Số điện thoại thứ hai phải là số điện thoại 10-11 chữ số bắt đầu bằng 0, hoặc tổng đài 1800/1900.');
        }
        if ($new['store_map_embed_url'] !== '' && !preg_match('#^https://www\.google\.com/maps[/?][^\s"\'<>]*$#', $new['store_map_embed_url'])) {
            throw new ValidationException('Bản đồ phải là địa chỉ nhúng của Google Maps, bắt đầu bằng https://www.google.com/maps (mở Google Maps > Chia sẻ > Nhúng bản đồ, chép phần src).');
        }
        $hosts = [
            'social_facebook'  => ['facebook.com', 'Facebook'],
            'social_instagram' => ['instagram.com', 'Instagram'],
            'social_tiktok'    => ['tiktok.com', 'TikTok'],
        ];
        foreach ($hosts as $key => [$domain, $label]) {
            $url = $new[$key];
            if ($url === '') {
                continue;
            }
            $host = (string) parse_url($url, PHP_URL_HOST);
            $ok   = strncmp($url, 'https://', 8) === 0 && filter_var($url, FILTER_VALIDATE_URL)
                && ($host === $domain || substr($host, -strlen('.' . $domain)) === '.' . $domain);
            if (!$ok) {
                throw new ValidationException("Địa chỉ $label phải bắt đầu bằng https:// và thuộc $domain.");
            }
        }

        $changed = [];
        foreach ($new as $key => $value) {
            if ($value !== Settings::get($key)) {
                $changed[$key] = $value;
            }
        }
        if (!$changed) {
            return;
        }
        $this->repo->transaction(function () use ($changed): void {
            foreach ($changed as $key => $value) {
                Settings::set($key, $value);
            }
        });
        ActivityLog::record('settings.update', 'settings', null, 'Đã đổi: ' . implode(', ', array_keys($changed)));
    }

    /** Thông tin in trên hoá đơn: tên tiệm ở đầu hoá đơn, các số điện thoại, lời chào cuối hoá đơn. */
    public function updateReceipt(array $input): void
    {
        $new = [
            'receipt_title'  => AdminInput::text($input['receipt_title'] ?? null, 'tên tiệm trên hoá đơn', 2, 60),
            'receipt_phones' => AdminInput::text($input['receipt_phones'] ?? null, 'số điện thoại trên hoá đơn', 0, 60),
            'receipt_footer' => AdminInput::text($input['receipt_footer'] ?? null, 'lời chào cuối hoá đơn', 0, 150),
        ];
        $changed = [];
        foreach ($new as $key => $value) {
            if ($value !== Settings::get($key)) {
                $changed[$key] = $value;
            }
        }
        if (!$changed) {
            return;
        }
        $this->repo->transaction(function () use ($changed): void {
            foreach ($changed as $key => $value) {
                Settings::set($key, $value);
            }
        });
        ActivityLog::record('settings.update', 'settings', null, 'Đã đổi: ' . implode(', ', array_keys($changed)));
    }

    // ------------------------------------------------------------------
    // Khu vực giao hàng
    // ------------------------------------------------------------------

    /** @return DeliveryZone[] */
    public function zones(): array
    {
        return $this->repo->zones();
    }

    public function createZone(array $input): int
    {
        $data = $this->validateZone($input, null);
        $id   = $this->repo->insertZone($data['name'], $data['shipping_fee'], $data['is_active']);
        ActivityLog::record('zone.create', 'delivery_zone', $id, $data['name'] . ' - phí ' . money($data['shipping_fee']));
        return $id;
    }

    /** Chỉ lưu và ghi nhật ký khi có ô thật sự đổi (UC-7.4 bước 4). */
    public function updateZone(int $id, array $input): void
    {
        $zone = $this->mustFindZone($id);
        $data = $this->validateZone($input, $zone);
        if ($data['name'] === $zone->name && $data['shipping_fee'] === $zone->shippingFee && $data['is_active'] === $zone->isActive) {
            return;
        }
        $this->repo->updateZone($id, $data['name'], $data['shipping_fee'], $data['is_active']);

        $detail = $data['name'];
        if ($data['name'] !== $zone->name) {
            $detail = $zone->name . ' -> ' . $data['name'];
        }
        if ($data['shipping_fee'] !== $zone->shippingFee) {
            $detail .= ' - phí ' . money($zone->shippingFee) . ' -> ' . money($data['shipping_fee']);
        }
        if ($data['is_active'] !== $zone->isActive) {
            $detail .= $data['is_active'] ? ' - bật' : ' - tắt';
        }
        ActivityLog::record('zone.update', 'delivery_zone', $id, $detail);
    }

    /**
     * Xoá khu vực. Khu vực đã có đơn hàng hoặc địa chỉ của khách dùng thì chỉ ngừng nhận giao
     * (khoá ngoại không cho xoá, và đơn cũ vẫn cần biết giao tới đâu).
     *
     * @return string 'deleted' hoặc 'deactivated'
     */
    public function deleteZone(int $id): string
    {
        $zone = $this->mustFindZone($id);
        if ($this->repo->countZoneReferences($id) > 0) {
            $this->repo->setZoneActive($id, false);
            ActivityLog::record('zone.deactivate', 'delivery_zone', $id, $zone->name . ' (đang có đơn hàng/địa chỉ dùng nên chỉ ngừng)');
            return 'deactivated';
        }
        $this->repo->deleteZone($id);
        ActivityLog::record('zone.delete', 'delivery_zone', $id, $zone->name);
        return 'deleted';
    }

    private function mustFindZone(int $id): DeliveryZone
    {
        $zone = $this->repo->findZone($id);
        if ($zone === null) {
            throw new ValidationException('Khu vực giao hàng không tồn tại hoặc đã bị xoá.');
        }
        return $zone;
    }

    /** @return array{name: string, shipping_fee: int, is_active: bool} */
    private function validateZone(array $input, ?DeliveryZone $current): array
    {
        $name = AdminInput::text($input['name'] ?? null, 'tên khu vực', 2, 100);
        if ($this->repo->zoneNameExists($name, $current === null ? null : $current->id)) {
            throw new ValidationException('Đã có khu vực tên ' . $name . '.');
        }
        return [
            'name'         => $name,
            'shipping_fee' => AdminInput::money($input['shipping_fee'] ?? null, 'phí giao hàng', 0, 1000000),
            'is_active'    => AdminInput::bool($input['is_active'] ?? null),
        ];
    }

    // ------------------------------------------------------------------
    // Kênh bán
    // ------------------------------------------------------------------

    /** @return SalesChannel[] */
    public function channels(): array
    {
        return $this->repo->channels();
    }

    /** Chỉ sửa tên hiển thị, % phí sàn và bật/tắt; mã kênh và loại kênh cố định. Chỉ lưu khi có ô thật sự đổi (UC-7.4 bước 4). */
    public function updateChannel(int $id, array $input): void
    {
        $channel = $this->repo->findChannel($id);
        if ($channel === null) {
            throw new ValidationException('Kênh bán không tồn tại.');
        }
        $name = AdminInput::text($input['name'] ?? null, 'tên kênh bán', 2, 100);

        $rate = str_replace(',', '.', trim(is_string($input['commission_rate'] ?? null) ? $input['commission_rate'] : ''));
        if (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $rate) || (float) $rate > 100) {
            throw new ValidationException('Phí sàn phải là số từ 0 đến 100 (%), tối đa 2 chữ số thập phân.');
        }
        $rate     = number_format((float) $rate, 2, '.', '');
        $isActive = AdminInput::bool($input['is_active'] ?? null);

        $current = number_format((float) $channel->commissionRate, 2, '.', '');
        if ($name === $channel->name && $rate === $current && $isActive === $channel->isActive) {
            return;
        }
        $this->repo->updateChannel($id, $name, $rate, $isActive);

        $detail = $channel->code . ': ' . ($name !== $channel->name ? $channel->name . ' -> ' . $name : $name);
        if ($rate !== $current) {
            $detail .= ' - phí ' . $channel->commissionRate . '% -> ' . $rate . '%';
        }
        if ($isActive !== $channel->isActive) {
            $detail .= $isActive ? ' - bật' : ' - tắt';
        }
        ActivityLog::record('channel.update', 'sales_channel', $id, $detail);
    }
}
