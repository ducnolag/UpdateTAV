<?php
namespace App\Services\Promotion;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Core\View;
use App\Repositories\Promotion\ContentPageRepository;
use App\Repositories\Promotion\PricingRepository;
use App\Services\Shared\AdminInput;
use App\Services\Shared\HtmlSanitizer;
use App\Services\System\ActivityLog;

/**
 * Trang thông tin (UC-6.6): các trang Chính sách và Hướng dẫn mà chủ tiệm sửa được trong Quản trị > Trang thông tin.
 *
 * Mỗi trang có tiêu đề, mô tả cho Google và nội dung. Mặc định của cả ba nằm trong mã nguồn: tiêu đề, mô tả ở PAGES,
 * nội dung ở view (app/Views/pages/policies, guides) - nội dung mặc định tự lấy số liệu thật (khu vực và phí giao,
 * giờ mở cửa, phương thức thanh toán đang bật). Phần chủ tiệm đã sửa lưu ở bảng content_pages; phần chưa sửa để NULL
 * và tiếp tục dùng mặc định. Nội dung đã sửa là HTML qua HtmlSanitizer cả lúc lưu lẫn lúc in ra.
 *
 * Trang Giới thiệu và Khuyến mãi sửa ở Quản trị > Giao diện (ThemeRegistry), không nằm ở đây.
 */
class ContentPageService
{
    public const TITLE_MIN       = 3;
    public const TITLE_MAX       = 100;
    public const DESCRIPTION_MAX = 300;
    /** Giới hạn kỹ thuật của ô nội dung (ký tự HTML), tránh gửi lên dữ liệu quá lớn. */
    public const BODY_MAX        = 60000;

    public const SECTIONS = ['policy' => 'Chính sách', 'guide' => 'Hướng dẫn'];

    /**
     * Khoá trang (đường dẫn công khai bỏ dấu "/" đầu) => nhóm, view nội dung mặc định, tiêu đề và mô tả mặc định.
     * 'zones' => true: view mặc định cần danh sách khu vực đang giao.
     */
    public const PAGES = [
        'chinh-sach/thanh-toan' => [
            'section' => 'policy', 'view' => 'pages/policies/payment', 'title' => 'Chính sách thanh toán',
            'description' => 'Các cách trả tiền khi đặt món trên web, và tiệm xác nhận tiền như thế nào.',
        ],
        'chinh-sach/giao-hang' => [
            'section' => 'policy', 'view' => 'pages/policies/shipping', 'title' => 'Chính sách giao hàng', 'zones' => true,
            'description' => 'Tiệm giao nhanh trong bán kính dưới 5 km để món còn nóng, đồ uống tách đá riêng.',
        ],
        'chinh-sach/bao-mat' => [
            'section' => 'policy', 'view' => 'pages/policies/privacy', 'title' => 'Chính sách bảo mật',
            'description' => 'Tiệm thu thông tin gì của bạn, dùng vào việc gì, chia sẻ cho ai và bạn có quyền gì với thông tin đó.',
        ],
        'chinh-sach/san-pham' => [
            'section' => 'policy', 'view' => 'pages/policies/product', 'title' => 'Chính sách về sản phẩm',
            'description' => 'Cách tiệm chọn nguyên liệu, nấu, đóng gói và xử lý khi món vừa hết.',
        ],
        'chinh-sach/doi-tra' => [
            'section' => 'policy', 'view' => 'pages/policies/return', 'title' => 'Chính sách đổi trả',
            'description' => 'Món nấu nóng dùng trong ngày nên tiệm xử lý khiếu nại nhanh, công bằng và giữ vệ sinh an toàn thực phẩm.',
        ],
        'huong-dan/mua-hang' => [
            'section' => 'guide', 'view' => 'pages/guides/order', 'title' => 'Hướng dẫn mua hàng', 'zones' => true,
            'description' => 'Đặt món trên web trong vài bước: chọn món, kiểm tra giỏ, điền nơi nhận, chọn cách trả tiền rồi theo dõi đơn.',
        ],
        'huong-dan/huy-don' => [
            'section' => 'guide', 'view' => 'pages/guides/cancel', 'title' => 'Hướng dẫn hủy đơn',
            'description' => 'Đổi ý sau khi đặt? Báo tiệm càng sớm càng tốt để bếp chưa kịp nấu, tránh phí nguyên liệu.',
        ],
    ];

    private ContentPageRepository $repo;

    public function __construct(?ContentPageRepository $repo = null)
    {
        $this->repo = $repo ?? new ContentPageRepository();
    }

    public static function exists(string $key): bool
    {
        return isset(self::PAGES[$key]);
    }

    public function known(string $key): bool
    {
        return self::exists($key) || (preg_match('~^(chinh-sach|huong-dan)/[a-z0-9]+(?:-[a-z0-9]+)*$~D', $key)
            && $this->repo->find($key) !== null);
    }

    public function create(array $input): string
    {
        $section = AdminInput::choice($input['section'] ?? null, array_keys(self::SECTIONS), 'nhóm trang');
        $title = AdminInput::text($input['title'] ?? null, 'tiêu đề trang', self::TITLE_MIN, self::TITLE_MAX);
        $prefix = $section === 'policy' ? 'chinh-sach/' : 'huong-dan/';
        $slug = AdminInput::slug($input['slug'] ?? null, $title, 60 - strlen($prefix));
        $key = $prefix . $slug;
        if ($this->known($key)) { throw new ValidationException('Đường dẫn trang đã tồn tại. Hãy chọn đường dẫn khác.'); }
        $description = AdminInput::text($input['description'] ?? null, 'mô tả trang', 0, self::DESCRIPTION_MAX);
        $body = $this->validateBody($input['body'] ?? null);
        $order = AdminInput::int($input['sort_order'] ?? '100', 'thứ tự hiển thị', 0, 9999);
        $this->repo->createPage($key, $title, $description, $body, $order, Auth::id());
        ActivityLog::record('page.create', 'content_page', null, $title . ' (/' . $key . ')');
        return $key;
    }

    public function reorder(array $orders): void
    {
        $valid = [];
        foreach ($this->list() as $page) {
            if (!array_key_exists($page['key'], $orders)) { throw new ValidationException('Thiếu thứ tự của trang. Vui lòng tải lại.'); }
            $valid[$page['key']] = AdminInput::int($orders[$page['key']], 'thứ tự hiển thị', 0, 9999);
        }
        foreach ($valid as $key => $order) { $this->repo->setOrder($key, $order); }
        ActivityLog::record('page.reorder', 'content_page', null, 'Sắp xếp trang thông tin');
    }

    public function deleteCreated(string $key): void
    {
        if (self::exists($key)) {
            throw new ValidationException('Không thể xoá trang thông tin mặc định.');
        }
        if (!$this->known($key) || !$this->repo->deleteCreated($key)) {
            throw new ValidationException('Trang tự tạo không tồn tại hoặc đã bị xoá.');
        }
        ActivityLog::record('page.delete', 'content_page', null, '/' . $key);
    }

    public function setDefaultHidden(string $key, bool $hidden): void
    {
        if (!self::exists($key)) {
            throw new ValidationException('Chỉ có thể ẩn hoặc khôi phục trang mặc định.');
        }
        $orders = $this->repo->navigation();
        if (!isset($orders[$key])) {
            foreach ($this->list() as $page) {
                if ($page['key'] === $key) { $this->repo->setOrder($key, $page['sortOrder']); break; }
            }
        }
        $this->repo->setHidden($key, $hidden);
        ActivityLog::record($hidden ? 'page.hide' : 'page.restore', 'content_page', null, '/' . $key);
    }

    // ------------------------------------------------------------------
    // Trang khách
    // ------------------------------------------------------------------

    /**
     * Dữ liệu để hiện một trang cho khách; null nếu không có trang này.
     * CSDL lỗi thì vẫn hiện nội dung mặc định.
     *
     * @return array{key: string, path: string, section: string, title: string, description: string, body: string, custom: bool}|null
     */
    public function display(string $key): ?array
    {
        if (!$this->known($key)) {
            return null;
        }
        if (isset($this->repo->hiddenPages()[$key])) {
            return null;
        }
        $page = self::PAGES[$key] ?? ['section' => str_starts_with($key, 'chinh-sach/') ? 'policy' : 'guide', 'title' => '', 'description' => ''];
        try {
            $saved = $this->repo->find($key);
        } catch (\Throwable $e) {
            error_log('Không đọc được nội dung trang thông tin, dùng mặc định: ' . $e->getMessage());
            $saved = null;
        }
        $body = $saved !== null && $saved['body'] !== null ? HtmlSanitizer::clean($saved['body']) : '';

        return [
            'key'         => $key,
            'path'        => '/' . $key,
            'section'     => $page['section'],
            'title'       => $saved['title'] ?? $page['title'],
            'description' => $saved['meta_description'] ?? $page['description'],
            'body'        => $body !== '' ? $body : (self::exists($key) ? $this->defaultBody($key) : ''),
            'custom'      => $body !== '',
        ];
    }

    /** HTML nội dung mặc định của trang (view trong mã nguồn, điền số liệu hiện tại của tiệm). */
    public function defaultBody(string $key): string
    {
        $page = self::PAGES[$key];
        ob_start();
        try {
            View::partial($page['view'], [
                'shop'  => shop_info(),
                'zones' => empty($page['zones']) ? [] : (new PricingRepository())->activeZones(),
            ]);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return trim((string) ob_get_clean());
    }

    // ------------------------------------------------------------------
    // Trang quản trị
    // ------------------------------------------------------------------

    /**
     * Mọi trang kèm trạng thái đã sửa hay chưa, theo nhóm.
     * @return array<int, array{key: string, path: string, section: string, sectionLabel: string, title: string,
     *                          customized: string[], updatedAt: ?string, updatedBy: ?string}>
     */
    public function list(): array
    {
        $saved = $this->repo->summaries();
        $orders = $this->repo->navigation();
        $hidden = $this->repo->hiddenPages();
        $rows  = [];
        $definitions = self::PAGES;
        foreach ($saved as $key => $row) {
            if (!isset($definitions[$key]) && isset($orders[$key]) && preg_match('~^(chinh-sach|huong-dan)/[a-z0-9]+(?:-[a-z0-9]+)*$~D', $key, $match)) {
                $definitions[$key] = ['section' => $match[1] === 'chinh-sach' ? 'policy' : 'guide', 'title' => $row['title'] ?? ''];
            }
        }
        $position = 0;
        foreach ($definitions as $key => $page) {
            $row        = $saved[$key] ?? null;
            $customized = [];
            if ($row !== null) {
                if ($row['title'] !== null) {
                    $customized[] = 'tiêu đề';
                }
                if ((int) $row['has_description'] === 1) {
                    $customized[] = 'mô tả';
                }
                if ((int) $row['has_body'] === 1) {
                    $customized[] = 'nội dung';
                }
            }
            $rows[] = [
                'key'          => $key,
                'path'         => '/' . $key,
                'section'      => $page['section'],
                'sectionLabel' => self::SECTIONS[$page['section']],
                'title'        => $row['title'] ?? $page['title'],
                'customized'   => $customized,
                'updatedAt'    => $customized ? $row['updated_at'] : null,
                'updatedBy'    => $customized ? $row['updated_by_name'] : null,
                'sortOrder'    => isset($orders[$key]) ? (int) $orders[$key] : $position * 10,
                'position'     => $position++,
                'isNewPage'    => !self::exists($key),
                'isHidden'     => isset($hidden[$key]),
            ];
        }
        usort($rows, static fn ($a, $b) => [$a['section'], $a['sortOrder'], $a['position']] <=> [$b['section'], $b['sortOrder'], $b['position']]);
        return $rows;
    }

    /**
     * Dữ liệu cho form sửa một trang; null nếu không có trang này.
     * Ô nội dung chưa sửa được điền sẵn nội dung mặc định (đã lọc) để chủ tiệm sửa tiếp từ đó.
     *
     * @return array{key: string, path: string, section: string, sectionLabel: string, title: string, description: string,
     *               body: string, defaultTitle: string, defaultDescription: string, customTitle: bool,
     *               customDescription: bool, customBody: bool, updatedAt: ?string, updatedBy: ?string}|null
     */
    public function forEdit(string $key): ?array
    {
        if (!$this->known($key)) {
            return null;
        }
        $page  = self::PAGES[$key] ?? null;
        $saved = $this->repo->find($key);
        if ($page === null) {
            $page = ['section' => str_starts_with($key, 'chinh-sach/') ? 'policy' : 'guide', 'title' => $saved['title'], 'description' => $saved['meta_description'] ?? ''];
        }

        return [
            'key'                => $key,
            'path'               => '/' . $key,
            'section'            => $page['section'],
            'sectionLabel'       => self::SECTIONS[$page['section']],
            'title'              => $saved['title'] ?? $page['title'],
            'description'        => $saved['meta_description'] ?? $page['description'],
            'body'               => isset($saved['body']) ? HtmlSanitizer::clean($saved['body']) : HtmlSanitizer::clean($this->defaultBody($key)),
            'defaultTitle'       => $page['title'],
            'defaultDescription' => $page['description'],
            'customTitle'        => isset($saved['title']),
            'customDescription'  => isset($saved['meta_description']),
            'customBody'         => isset($saved['body']),
            'updatedAt'          => $saved['updated_at'] ?? null,
            'updatedBy'          => $saved['updated_by_name'] ?? null,
            'isNewPage'          => !self::exists($key),
        ];
    }

    /**
     * Lưu tiêu đề, mô tả, nội dung của một trang. Chỉ lưu ô khác mặc định; ô trùng mặc định thì bỏ phần đã lưu
     * (ô đó lại dùng mặc định của mã nguồn).
     *
     * @param array $input $_POST: title, description, body
     * @return string[] tên các phần vừa đổi so với lần lưu trước ('tiêu đề', 'mô tả', 'nội dung'); rỗng = không đổi gì
     * @throws ValidationException
     */
    public function update(string $key, array $input): array
    {
        if (!$this->known($key)) {
            throw new ValidationException('Trang thông tin không tồn tại.');
        }
        if (!self::exists($key)) {
            $title = AdminInput::text($input['title'] ?? null, 'tiêu đề trang', self::TITLE_MIN, self::TITLE_MAX);
            $description = AdminInput::text($input['description'] ?? null, 'mô tả trang', 0, self::DESCRIPTION_MAX);
            $body = $this->validateBody($input['body'] ?? null);
            $this->repo->save($key, $title, $description, $body, Auth::id());
            ActivityLog::record('page.update', 'content_page', null, $title . ' (/' . $key . ')');
            return ['nội dung'];
        }
        $page = self::PAGES[$key];

        $title       = AdminInput::text($input['title'] ?? null, 'tiêu đề trang', self::TITLE_MIN, self::TITLE_MAX);
        // Mô tả không bắt buộc (UC-6.6 chỉ giới hạn tối đa 300 ký tự): để trống là dùng mô tả mặc định của trang
        $description = AdminInput::text($input['description'] ?? null, 'mô tả trang', 0, self::DESCRIPTION_MAX);
        if ($description === '') {
            $description = $page['description'];
        }
        $body        = $this->validateBody($input['body'] ?? null);

        // Phần trùng mặc định lưu NULL. Nội dung so theo dạng đã chuẩn hoá vì trình soạn thảo có thể ghi lại HTML khác khoảng trắng.
        $newTitle       = $title === $page['title'] ? null : $title;
        $newDescription = $description === $page['description'] ? null : $description;
        $newBody        = HtmlSanitizer::canonical($body) === HtmlSanitizer::canonical($this->defaultBody($key)) ? null : $body;

        $saved   = $this->repo->find($key);
        $changed = [];
        if ($newTitle !== ($saved['title'] ?? null)) {
            $changed[] = 'tiêu đề';
        }
        if ($newDescription !== ($saved['meta_description'] ?? null)) {
            $changed[] = 'mô tả';
        }
        $oldBody = $saved['body'] ?? null;
        if (($newBody === null) !== ($oldBody === null)
            || ($newBody !== null && HtmlSanitizer::canonical($newBody) !== HtmlSanitizer::canonical($oldBody))) {
            $changed[] = 'nội dung';
        }
        if (!$changed) {
            return [];
        }

        if ($newTitle === null && $newDescription === null && $newBody === null) {
            $this->repo->delete($key);
        } else {
            $this->repo->save($key, $newTitle, $newDescription, $newBody, Auth::id());
        }
        ActivityLog::record('page.update', 'content_page', null, $title . ' (/' . $key . ') - đã đổi: ' . implode(', ', $changed));
        return $changed;
    }

    /**
     * Khôi phục tiêu đề, mô tả và nội dung mặc định của một trang.
     * @return bool false khi trang vốn đang dùng mặc định
     * @throws ValidationException
     */
    public function reset(string $key): bool
    {
        if (!self::exists($key)) {
            throw new ValidationException('Trang thông tin không tồn tại.');
        }
        if (!$this->repo->delete($key)) {
            return false;
        }
        ActivityLog::record('page.reset', 'content_page', null, self::PAGES[$key]['title'] . ' (/' . $key . ')');
        return true;
    }

    // ------------------------------------------------------------------

    /** Nội dung trang: HTML đã lọc an toàn, phải còn chữ sau khi lọc. */
    private function validateBody($raw): string
    {
        if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
            throw new ValidationException('Nội dung trang chứa ký tự không hợp lệ.');
        }
        if (mb_strlen($raw) > self::BODY_MAX) {
            throw new ValidationException('Nội dung trang quá dài (tối đa ' . number_format(self::BODY_MAX, 0, ',', '.') . ' ký tự kể cả định dạng).');
        }
        $body = HtmlSanitizer::clean($raw);
        if (HtmlSanitizer::text($body) === '') {
            throw new ValidationException('Vui lòng nhập nội dung trang.');
        }
        return $body;
    }
}
