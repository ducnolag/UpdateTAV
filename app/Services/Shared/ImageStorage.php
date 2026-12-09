<?php
namespace App\Services\Shared;

use App\Core\ValidationException;

/**
 * Lưu ảnh do chủ tiệm tải lên (ảnh sản phẩm, ảnh danh mục, ảnh mã QR nhận tiền).
 *
 * Hai nơi lưu, chọn lúc chạy:
 *  - Cloudinary: khi .env có đủ CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET.
 *  - Trên máy chủ: thư mục public/uploads/ (không đưa lên Git), trả về đường dẫn "/uploads/...".
 *
 * An toàn: loại file xác định bằng nội dung thật (finfo), không tin tên file hay đuôi file của trình duyệt;
 * tên file lưu là chuỗi ngẫu nhiên, đuôi file do máy chủ chọn theo loại ảnh.
 */
class ImageStorage
{
    public const MAX_BYTES = 3145728;   // 3 MB

    /** Loại ảnh cho phép: MIME thật => đuôi file sẽ dùng khi lưu. */
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        // Chỉ nhận khi nơi gọi cho phép rõ ($rules['types'], ví dụ biểu tượng tab trình duyệt của Giao diện)
        'image/vnd.microsoft.icon' => 'ico',
    ];

    /** Loại mặc định khi nơi gọi không truyền $rules['types']. */
    private const DEFAULT_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Thư mục con cho phép (cũng là tên folder trên Cloudinary). */
    private const FOLDERS = ['products', 'categories', 'payment', 'banners', 'posts', 'theme'];

    private const LOCAL_PREFIX = '/uploads/';
    private const CLOUD_FOLDER = 'tiem-an-vat';

    /** Form có gửi kèm file hay không (ô chọn ảnh để trống thì trình duyệt gửi UPLOAD_ERR_NO_FILE). */
    public static function hasUpload($file): bool
    {
        return is_array($file) && isset($file['error']) && !is_array($file['error'])
            && (int) $file['error'] !== UPLOAD_ERR_NO_FILE;
    }

    public function driver(): string
    {
        return $this->cloudName() !== '' && $this->apiKey() !== '' && $this->apiSecret() !== '' ? 'cloudinary' : 'local';
    }

    /**
     * Kiểm tra rồi lưu một file trong $_FILES.
     *
     * @param array  $file   phần tử của $_FILES (name, tmp_name, error, size)
     * @param string $folder 'products', 'categories', 'payment' (ảnh mã QR nhận tiền), 'banners' (ảnh trình chiếu, popup),
     *                       'posts' (ảnh bài viết) hoặc 'theme' (ảnh giao diện: logo, ảnh các khối trang chủ...)
     * @param array  $rules  luật thêm, không bắt buộc:
     *                       types (MIME được nhận, mặc định JPG/PNG/WebP; thêm 'image/vnd.microsoft.icon' để nhận ICO), typeError (câu báo sai loại),
     *                       min_width, max_width, min_height, max_height (px), square (phải là ảnh vuông),
     *                       variants (false: không sinh bản WebP thu nhỏ)
     * @return array{url: string, public_id: ?string} url để ghi vào *.image_url; public_id chỉ có với Cloudinary
     * @throws ValidationException file không hợp lệ hoặc không lưu được
     */
    public function store(array $file, string $folder, array $rules = []): array
    {
        if (!in_array($folder, self::FOLDERS, true)) {
            throw new \InvalidArgumentException("Thư mục ảnh không hợp lệ: $folder");
        }
        $extension = $this->validate($file, $rules);
        $tmpPath   = (string) $file['tmp_name'];

        return $this->driver() === 'cloudinary'
            ? $this->storeOnCloudinary($tmpPath, $folder)
            : $this->storeLocally($tmpPath, $folder, $extension, ($rules['variants'] ?? true) && $extension !== 'ico');
    }

    /**
     * Xoá ảnh cũ khi thay ảnh hoặc xoá sản phẩm/danh mục. Chỉ xoá ảnh do chính lớp này lưu:
     * ảnh mẫu trong /assets/ và liên kết ngoài được giữ nguyên. Không xoá được thì chỉ ghi log.
     */
    public function delete(?string $url, ?string $publicId = null): void
    {
        try {
            if ($publicId !== null && $publicId !== '') {
                $this->destroyOnCloudinary($publicId);
            } elseif ($url !== null && strncmp($url, self::LOCAL_PREFIX, strlen(self::LOCAL_PREFIX)) === 0) {
                $this->deleteLocalFile($url);
            } elseif ($url !== null && ($derived = $this->publicIdFromUrl($url)) !== null) {
                // Bảng categories không có cột lưu mã ảnh nên suy ra mã từ đường dẫn Cloudinary
                $this->destroyOnCloudinary($derived);
            }
        } catch (\Throwable $e) {
            error_log('Không xoá được ảnh cũ: ' . $e->getMessage());
        }
    }

    /**
     * Đưa một file ảnh ĐANG CÓ trên máy chủ (không phải file vừa tải lên) lên Cloudinary bằng cùng chữ ký REST như store().
     * Dùng cho script chuyển ảnh sang Cloudinary khi triển khai (bin/media-cloudinary.php).
     *
     * @param string $path   đường dẫn tuyệt đối tới file ảnh
     * @param string $folder thư mục con trên Cloudinary (chữ thường, số, gạch ngang)
     * @return array{url: string, public_id: string}
     * @throws ValidationException khi chưa cấu hình Cloudinary, file không đọc được hoặc Cloudinary báo lỗi
     */
    public function uploadExistingFile(string $path, string $folder): array
    {
        if ($this->driver() !== 'cloudinary') {
            throw new ValidationException('Chưa cấu hình Cloudinary (CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET).');
        }
        if (!preg_match('/^[a-z0-9-]{1,40}$/', $folder)) {
            throw new \InvalidArgumentException("Thư mục ảnh không hợp lệ: $folder");
        }
        if (!is_file($path) || !is_readable($path)) {
            throw new ValidationException('Không đọc được file ảnh: ' . $path);
        }
        return $this->storeOnCloudinary($path, $folder);
    }

    // ------------------------------------------------------------------
    // Kiểm tra file
    // ------------------------------------------------------------------

    /** @return string đuôi file ứng với loại ảnh thật */
    private function validate(array $file, array $rules = []): string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if (is_array($error) || !isset($file['tmp_name']) || !is_string($file['tmp_name'])) {
            throw new ValidationException('Mỗi lần chỉ tải lên được một ảnh.');
        }
        $tooLarge = 'Ảnh quá lớn. Dung lượng tối đa là ' . (self::MAX_BYTES / 1048576) . ' MB.';
        switch ((int) $error) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new ValidationException($tooLarge);
            case UPLOAD_ERR_NO_FILE:
                throw new ValidationException('Vui lòng chọn ảnh.');
            default:
                throw new ValidationException('Tải ảnh lên không thành công. Vui lòng thử lại.');
        }

        $tmpPath = $file['tmp_name'];
        // is_uploaded_file: chỉ nhận file do chính request này tải lên, không nhận đường dẫn tuỳ ý
        if (!is_uploaded_file($tmpPath)) {
            throw new ValidationException('Tải ảnh lên không thành công. Vui lòng thử lại.');
        }
        $size = filesize($tmpPath);
        if ($size === false || $size === 0) {
            throw new ValidationException('File ảnh bị rỗng.');
        }
        if ($size > self::MAX_BYTES) {
            throw new ValidationException($tooLarge);
        }

        $mime    = $this->normalizeMime((string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath));
        $allowed = $rules['types'] ?? self::DEFAULT_TYPES;
        if (!isset(self::TYPES[$mime]) || !in_array($mime, $allowed, true)) {
            throw new ValidationException($rules['typeError'] ?? 'Chỉ nhận ảnh JPG, PNG hoặc WebP.');
        }
        // Đọc được kích thước mới là ảnh thật (loại file chỉ có vài byte đầu giống ảnh)
        $info = @getimagesize($tmpPath);
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $this->normalizeMime((string) ($info['mime'] ?? '')) !== $mime) {
            throw new ValidationException('File không phải là ảnh hợp lệ.');
        }
        $this->checkDimensions((int) $info[0], (int) $info[1], $rules);
        return self::TYPES[$mime];
    }

    /** Hai tên MIME của file ICO được coi là một. */
    private function normalizeMime(string $mime): string
    {
        return $mime === 'image/x-icon' ? 'image/vnd.microsoft.icon' : $mime;
    }

    /** Kích thước ảnh theo $rules (min_width, max_width, min_height, max_height, square). */
    private function checkDimensions(int $width, int $height, array $rules): void
    {
        $size = $width . '×' . $height . ' px';
        if (!empty($rules['square']) && $width !== $height) {
            throw new ValidationException("Ảnh phải là ảnh vuông (ảnh vừa chọn là $size).");
        }
        if (isset($rules['min_width']) && $width < (int) $rules['min_width']) {
            throw new ValidationException('Ảnh quá nhỏ: cần rộng ít nhất ' . (int) $rules['min_width'] . " px (ảnh vừa chọn là $size).");
        }
        if (isset($rules['min_height']) && $height < (int) $rules['min_height']) {
            throw new ValidationException('Ảnh quá nhỏ: cần cao ít nhất ' . (int) $rules['min_height'] . " px (ảnh vừa chọn là $size).");
        }
        if (isset($rules['max_width']) && $width > (int) $rules['max_width']) {
            throw new ValidationException('Ảnh quá lớn: rộng tối đa ' . (int) $rules['max_width'] . " px (ảnh vừa chọn là $size).");
        }
        if (isset($rules['max_height']) && $height > (int) $rules['max_height']) {
            throw new ValidationException('Ảnh quá lớn: cao tối đa ' . (int) $rules['max_height'] . " px (ảnh vừa chọn là $size).");
        }
    }

    // ------------------------------------------------------------------
    // Lưu trên máy chủ
    // ------------------------------------------------------------------

    private function storeLocally(string $tmpPath, string $folder, string $extension, bool $variants = true): array
    {
        $dir = $this->uploadRoot() . '/' . $folder;
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            error_log("Không tạo được thư mục ảnh: $dir");
            throw new ValidationException('Máy chủ không lưu được ảnh. Vui lòng thử lại sau.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($tmpPath, $dir . '/' . $name)) {
            error_log("Không lưu được ảnh vào: $dir/$name");
            throw new ValidationException('Máy chủ không lưu được ảnh. Vui lòng thử lại sau.');
        }
        // Bản WebP thu nhỏ cho srcset; lỗi ở bước này không làm hỏng việc lưu ảnh (trang dùng ảnh gốc).
        // Logo, biểu tượng tab (ICO) không cần: trang hiện thẳng ảnh gốc.
        if ($variants) {
            try {
                (new ImageVariants($this->uploadRoot()))->generate($dir . '/' . $name);
            } catch (\Throwable $e) {
                error_log('Không tạo được bản WebP thu nhỏ: ' . $e->getMessage());
            }
        }
        return ['url' => self::LOCAL_PREFIX . $folder . '/' . $name, 'public_id' => null];
    }

    private function deleteLocalFile(string $url): void
    {
        // Chỉ nhận đúng dạng do storeLocally() sinh ra, nên không thể trỏ ra ngoài thư mục uploads
        if (!preg_match('#^/uploads/(' . implode('|', self::FOLDERS) . ')/([a-f0-9]{32}\.(?:jpg|png|webp|ico))$#', $url, $m)) {
            return;
        }
        $path = $this->uploadRoot() . '/' . $m[1] . '/' . $m[2];
        if (is_file($path)) {
            @unlink($path);
        }
        (new ImageVariants($this->uploadRoot()))->deleteFor($path);
    }

    private function uploadRoot(): string
    {
        return BASE_PATH . '/public/uploads';
    }

    // ------------------------------------------------------------------
    // Cloudinary (tải lên có chữ ký qua REST API)
    // ------------------------------------------------------------------

    private function storeOnCloudinary(string $tmpPath, string $folder): array
    {
        $params = [
            'folder'    => self::CLOUD_FOLDER . '/' . $folder,
            'timestamp' => (string) time(),
        ];
        $response = $this->cloudinaryRequest('upload', $params + [
            'file' => new \CURLFile($tmpPath),
        ], $params);

        if (empty($response['secure_url']) || empty($response['public_id'])) {
            error_log('Cloudinary trả về dữ liệu không mong đợi: ' . json_encode($response));
            throw new ValidationException('Không tải được ảnh lên Cloudinary. Vui lòng thử lại sau.');
        }
        return ['url' => (string) $response['secure_url'], 'public_id' => (string) $response['public_id']];
    }

    private function destroyOnCloudinary(string $publicId): void
    {
        if ($this->driver() !== 'cloudinary') {
            return;     // đã tắt Cloudinary thì không còn khoá để xoá ảnh cũ
        }
        $params = ['public_id' => $publicId, 'timestamp' => (string) time()];
        $this->cloudinaryRequest('destroy', $params, $params);
    }

    /**
     * @param array $fields       các trường gửi đi (có thể kèm file)
     * @param array $signedParams các tham số phải ký (mọi tham số trừ file và api_key)
     */
    private function cloudinaryRequest(string $action, array $fields, array $signedParams): array
    {
        $fields['api_key']   = $this->apiKey();
        $fields['signature'] = $this->signature($signedParams);

        $curl = curl_init('https://api.cloudinary.com/v1_1/' . rawurlencode($this->cloudName()) . '/image/' . $action);
        curl_setopt_array($curl, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $fields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
        ] + CurlTls::options());
        $body   = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error  = curl_error($curl);
        curl_close($curl);

        $json = is_string($body) ? json_decode($body, true) : null;
        if ($body === false || $status !== 200 || !is_array($json)) {
            error_log("Cloudinary $action lỗi (HTTP $status): " . ($error !== '' ? $error : (string) $body));
            throw new ValidationException('Không kết nối được dịch vụ lưu ảnh. Vui lòng thử lại sau.');
        }
        return $json;
    }

    /** Chữ ký của Cloudinary: sha1 của các tham số sắp theo tên, nối bằng "&", cộng khoá bí mật ở cuối. */
    private function signature(array $params): string
    {
        ksort($params);
        $pairs = [];
        foreach ($params as $key => $value) {
            $pairs[] = $key . '=' . $value;
        }
        return sha1(implode('&', $pairs) . $this->apiSecret());
    }

    /** Mã ảnh nằm trong đường dẫn Cloudinary của chính tài khoản này: .../image/upload/v123/<mã ảnh>.<đuôi> */
    private function publicIdFromUrl(string $url): ?string
    {
        $cloud = $this->cloudName();
        if ($cloud === '') {
            return null;
        }
        $pattern = '#^https://res\.cloudinary\.com/' . preg_quote($cloud, '#') . '/image/upload/(?:v\d+/)?(.+)\.[a-z0-9]+$#i';
        return preg_match($pattern, $url, $m) ? $m[1] : null;
    }

    private function cloudName(): string
    {
        return trim((string) env('CLOUDINARY_CLOUD_NAME', ''));
    }

    private function apiKey(): string
    {
        return trim((string) env('CLOUDINARY_API_KEY', ''));
    }

    private function apiSecret(): string
    {
        return trim((string) env('CLOUDINARY_API_SECRET', ''));
    }
}
