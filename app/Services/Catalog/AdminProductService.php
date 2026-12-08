<?php
namespace App\Services\Catalog;


use App\Services\Shared\ImageStorage;
use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
use App\Core\ValidationException;
use App\Models\Product;
use App\Models\SalesChannel;
use App\Repositories\Catalog\AdminProductRepository;

/**
 * Nghiệp vụ quản lý sản phẩm ở trang quản trị: danh sách, thêm/sửa/xoá,
 * nhóm lựa chọn (Độ cay, Size...), giá riêng theo sàn và bật/tắt "tạm hết".
 */
class AdminProductService
{
    public const PER_PAGE     = 20;
    public const DEFAULT_SORT = 'moi-nhat';

    /** Các kiểu sắp xếp cho phép: mã trên URL => nhãn hiển thị. */
    public const SORTS = [
        'moi-nhat' => 'Mới nhất',
        'ten'      => 'Tên A-Z',
        'gia-tang' => 'Giá tăng dần',
        'gia-giam' => 'Giá giảm dần',
        'ban-chay' => 'Bán chạy',
    ];

    public const STATUSES = [
        'available' => 'Đang bán',
        'sold_out'  => 'Tạm hết',
        'hidden'    => 'Đang ẩn',
    ];

    // Giới hạn để form không vượt quá số trường PHP nhận trong một request (max_input_vars)
    public const MAX_GROUPS            = 10;
    public const MAX_CHOICES_PER_GROUP = 20;

    private const MAX_DELTA = 10000000;

    private AdminProductRepository $repo;
    private ImageStorage $images;

    public function __construct(?AdminProductRepository $repo = null, ?ImageStorage $images = null)
    {
        $this->repo   = $repo ?? new AdminProductRepository();
        $this->images = $images ?? new ImageStorage();
    }

    // ------------------------------------------------------------------
    // Đọc
    // ------------------------------------------------------------------

    /**
     * Một trang danh sách sản phẩm. Bộ lọc không hợp lệ được đưa về mặc định; số trang vượt quá thì lấy trang cuối.
     *
     * @return array{products: Product[], total: int, page: int, totalPages: int, sort: string,
     *               keyword: string, categoryId: ?int, status: ?string}
     */
    public function list(string $keyword, string $categoryId, string $status, string $sort, int $page): array
    {
        $keyword    = mb_check_encoding($keyword, 'UTF-8') ? mb_substr(trim($keyword), 0, 100) : '';
        $categoryId = ctype_digit($categoryId) && (int) $categoryId > 0 ? (int) $categoryId : null;
        $status     = isset(self::STATUSES[$status]) ? $status : null;
        $sort       = isset(self::SORTS[$sort]) ? $sort : self::DEFAULT_SORT;

        $total      = $this->repo->count($categoryId, $status, $keyword);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page       = min(max(1, $page), $totalPages);

        return [
            'products'   => $total === 0 ? [] : $this->repo->search(
                $categoryId, $status, $keyword, $sort, self::PER_PAGE, ($page - 1) * self::PER_PAGE
            ),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'sort'       => $sort,
            'keyword'    => $keyword,
            'categoryId' => $categoryId,
            'status'     => $status,
        ];
    }

    public function find(int $id): ?Product
    {
        return $this->repo->find($id);
    }

    /**
     * Các nhóm lựa chọn của món ở dạng mảng, cùng cấu trúc với dữ liệu form gửi lên
     * (để view dùng chung một cách hiển thị cho dữ liệu trong CSDL và dữ liệu vừa nhập bị lỗi).
     *
     * @return array<int, array{id: int, name: string, min_select: int, max_select: int, choices: array}>
     */
    public function optionGroups(int $productId): array
    {
        $groups = [];
        foreach ($this->repo->optionsOf($productId) as $option) {
            $choices = [];
            foreach ($option->choices as $choice) {
                $choices[] = [
                    'id'           => $choice->id,
                    'name'         => $choice->name,
                    'price_delta'  => $choice->priceDelta,
                    'is_available' => $choice->isAvailable ? '1' : '0',
                ];
            }
            $groups[] = [
                'id'         => $option->id,
                'name'       => $option->name,
                'min_select' => $option->minSelect,
                'max_select' => $option->maxSelect,
                'choices'    => $choices,
            ];
        }
        return $groups;
    }

    /** @return SalesChannel[] */
    public function platformChannels(): array
    {
        return $this->repo->platformChannels();
    }

    /** @return array<int, int> id kênh => giá riêng */
    public function channelPrices(int $productId): array
    {
        return $this->repo->channelPrices($productId);
    }

    // ------------------------------------------------------------------
    // Thêm / sửa
    // ------------------------------------------------------------------

    /**
     * @param array      $input category_id, name, slug, description, price, price_old, is_combo, status,
     *                          options[] (nhóm lựa chọn), channel_prices[id kênh]
     * @param array|null $file  $_FILES['image']
     */
    public function create(array $input, ?array $file): int
    {
        $data    = $this->validateProduct($input, null);
        $groups  = $this->validateOptions($input['options'] ?? [], $data['price'], []);
        $prices  = $this->validateChannelPrices($input['channel_prices'] ?? []);

        // Chỉ lưu ảnh sau khi mọi dữ liệu khác đã hợp lệ, để form lỗi không để lại file thừa
        $image = ImageStorage::hasUpload($file) ? $this->images->store($file, 'products') : null;
        $data['image_url']       = $image['url'] ?? null;
        $data['image_public_id'] = $image['public_id'] ?? null;

        try {
            // Giao dịch: sản phẩm, các nhóm lựa chọn và giá theo kênh hoặc lưu đủ, hoặc không lưu gì
            $id = $this->repo->transaction(function () use ($data, $groups, $prices): int {
                $id = $this->repo->insert($data);
                $this->syncOptions($id, $groups, []);
                $this->syncChannelPrices($id, $prices);
                return $id;
            });
        } catch (\Throwable $e) {
            if ($image) {
                $this->images->delete($image['url'], $image['public_id']);
            }
            throw $e;
        }

        ActivityLog::record('product.create', 'product', $id, $data['name'] . ' - ' . money($data['price']));
        return $id;
    }

    public function update(int $id, array $input, ?array $file): void
    {
        $product  = $this->mustFind($id);
        $existing = $this->existingOptionIds($id);

        $data   = $this->validateProduct($input, $product);
        $groups = $this->validateOptions($input['options'] ?? [], $data['price'], $existing);
        $prices = $this->validateChannelPrices($input['channel_prices'] ?? []);

        $image = ImageStorage::hasUpload($file) ? $this->images->store($file, 'products') : null;
        $data['image_url']       = $product->imageUrl;
        $data['image_public_id'] = $product->imagePublicId;
        if ($image) {
            $data['image_url']       = $image['url'];
            $data['image_public_id'] = $image['public_id'];
        } elseif (AdminInput::bool($input['remove_image'] ?? null)) {
            $data['image_url']       = null;
            $data['image_public_id'] = null;
        }

        try {
            $this->repo->transaction(function () use ($id, $data, $groups, $prices, $existing): void {
                $this->repo->update($id, $data);
                $this->syncOptions($id, $groups, $existing);
                $this->syncChannelPrices($id, $prices);
            });
        } catch (\Throwable $e) {
            if ($image) {
                $this->images->delete($image['url'], $image['public_id']);
            }
            throw $e;
        }
        // Ảnh cũ chỉ xoá sau khi CSDL đã trỏ sang ảnh mới
        if ($data['image_url'] !== $product->imageUrl) {
            $this->images->delete($product->imageUrl, $product->imagePublicId);
        }

        $detail = $data['name'];
        if ($data['price'] !== $product->price) {
            $detail .= ' - giá ' . money($product->price) . ' -> ' . money($data['price']);
        }
        if ($data['status'] !== $product->status) {
            $detail .= ' - ' . self::STATUSES[$data['status']];
        }
        ActivityLog::record('product.update', 'product', $id, $detail);
    }

    // ------------------------------------------------------------------
    // Xoá / đổi trạng thái
    // ------------------------------------------------------------------

    /**
     * Xoá sản phẩm. Món đã từng được bán (có trong đơn hàng) thì chỉ chuyển sang "Đang ẩn"
     * để đơn cũ và thống kê vẫn còn liên kết tới món.
     *
     * @return string 'deleted' nếu đã xoá hẳn, 'hidden' nếu chỉ ẩn
     */
    public function delete(int $id): string
    {
        $product = $this->mustFind($id);

        if ($this->repo->countOrderItems($id) > 0) {
            $this->repo->setStatus($id, 'hidden');
            ActivityLog::record('product.hide', 'product', $id, $product->name . ' (đã có đơn hàng nên chỉ ẩn)');
            return 'hidden';
        }

        $this->repo->delete($id);
        $this->images->delete($product->imageUrl, $product->imagePublicId);
        ActivityLog::record('product.delete', 'product', $id, $product->name);
        return 'deleted';
    }

    /** Bật/tắt nhanh "tạm hết" từ danh sách. Chỉ đổi qua lại giữa Đang bán và Tạm hết; món đang ẩn phải sửa trong form. */
    public function setAvailability(int $id, string $status): Product
    {
        if ($status !== 'available' && $status !== 'sold_out') {
            throw new ValidationException('Trạng thái không hợp lệ.');
        }
        $product = $this->mustFind($id);
        if ($product->status === 'hidden') {
            throw new ValidationException('Sản phẩm đang ẩn. Chủ tiệm cần mở bán lại trong trang sửa sản phẩm.');
        }
        if ($product->status !== $status) {
            $this->repo->setStatus($id, $status);
            $product->status = $status;
            ActivityLog::record('product.status', 'product', $id, $product->name . ' -> ' . self::STATUSES[$status]);
        }
        return $product;
    }

    // ------------------------------------------------------------------
    // Kiểm tra dữ liệu
    // ------------------------------------------------------------------

    private function mustFind(int $id): Product
    {
        $product = $this->repo->find($id);
        if ($product === null) {
            throw new ValidationException('Sản phẩm không tồn tại hoặc đã bị xoá.');
        }
        return $product;
    }

    private function validateProduct(array $input, ?Product $current): array
    {
        $categoryId = AdminInput::int($input['category_id'] ?? null, 'danh mục', 1, PHP_INT_MAX);
        if (!$this->repo->categoryExists($categoryId)) {
            throw new ValidationException('Danh mục không tồn tại.');
        }
        $name = AdminInput::text($input['name'] ?? null, 'tên sản phẩm', 2, 150);
        $slug = $this->uniqueSlug($input['slug'] ?? null, $name, $current === null ? null : $current->id);

        $price    = AdminInput::money($input['price'] ?? null, 'giá bán', 1);
        $priceOld = AdminInput::nullableMoney($input['price_old'] ?? null, 'giá cũ', 1);
        if ($priceOld !== null && $priceOld <= $price) {
            throw new ValidationException('Giá cũ (giá gạch ngang) phải lớn hơn giá bán. Để trống nếu món không giảm giá.');
        }

        return [
            'category_id' => $categoryId,
            'name'        => $name,
            'slug'        => $slug,
            'description' => AdminInput::multiline($input['description'] ?? null, 'mô tả', 5000),
            'price'       => $price,
            'price_old'   => $priceOld,
            'is_combo'    => AdminInput::bool($input['is_combo'] ?? null),
            'status'      => AdminInput::choice($input['status'] ?? null, array_keys(self::STATUSES), 'trạng thái'),
        ];
    }

    /**
     * Slug để trống: sinh từ tên và tự thêm số ở cuối nếu trùng.
     * Slug nhập tay: phải chưa có món khác dùng (không tự đổi thứ chủ tiệm đã gõ).
     */
    private function uniqueSlug($value, string $name, ?int $exceptId): string
    {
        $typed = is_string($value) && trim($value) !== '';
        $slug  = AdminInput::slug($value, $name, 170);
        if (!$this->repo->slugExists($slug, $exceptId)) {
            return $slug;
        }
        if ($typed) {
            throw new ValidationException('Đường dẫn (slug) "' . $slug . '" đã được sản phẩm khác sử dụng.');
        }
        $base = substr($slug, 0, 160);
        for ($n = 2; $n <= 200; $n++) {
            if (!$this->repo->slugExists($base . '-' . $n, $exceptId)) {
                return $base . '-' . $n;
            }
        }
        throw new ValidationException('Không tự tạo được đường dẫn (slug) cho sản phẩm. Vui lòng nhập tay.');
    }

    /**
     * @param mixed $raw      options[] từ form
     * @param array $existing id nhóm đang có => [id các lựa chọn đang có] (rỗng khi thêm mới)
     * @return array<int, array{id: ?int, name: string, min_select: int, max_select: int, choices: array}>
     */
    private function validateOptions($raw, int $price, array $existing): array
    {
        if (!is_array($raw)) {
            return [];
        }
        if (count($raw) > self::MAX_GROUPS) {
            throw new ValidationException('Mỗi sản phẩm có tối đa ' . self::MAX_GROUPS . ' nhóm lựa chọn.');
        }

        $stale    = 'Nhóm lựa chọn đã thay đổi ở nơi khác. Vui lòng tải lại trang rồi sửa lại.';
        $groups   = [];
        $seenIds  = [];
        $position = 0;
        foreach ($raw as $group) {
            $position++;
            if (!is_array($group)) {
                throw new ValidationException('Dữ liệu nhóm lựa chọn không hợp lệ.');
            }
            $name  = AdminInput::text($group['name'] ?? null, 'tên nhóm lựa chọn thứ ' . $position, 1, 100);
            $label = 'nhóm "' . $name . '"';

            $groupId = AdminInput::nullableInt($group['id'] ?? null, 'mã nhóm lựa chọn', 1, PHP_INT_MAX);
            if ($groupId !== null && (!isset($existing[$groupId]) || isset($seenIds['g' . $groupId]))) {
                throw new ValidationException($stale);
            }
            $seenIds['g' . $groupId] = true;

            $rawChoices = $group['choices'] ?? [];
            if (!is_array($rawChoices) || count($rawChoices) === 0) {
                throw new ValidationException('Nhóm "' . $name . '" phải có ít nhất một lựa chọn.');
            }
            if (count($rawChoices) > self::MAX_CHOICES_PER_GROUP) {
                throw new ValidationException('Nhóm "' . $name . '" có tối đa ' . self::MAX_CHOICES_PER_GROUP . ' lựa chọn.');
            }

            $choices   = [];
            $available = 0;
            foreach ($rawChoices as $choice) {
                if (!is_array($choice)) {
                    throw new ValidationException('Dữ liệu lựa chọn không hợp lệ.');
                }
                $choiceName = AdminInput::text($choice['name'] ?? null, 'tên lựa chọn trong ' . $label, 1, 100);
                $delta      = AdminInput::money(
                    $choice['price_delta'] ?? '0', 'phụ thu của "' . $choiceName . '"', -self::MAX_DELTA, self::MAX_DELTA
                );
                if ($price + $delta <= 0) {
                    throw new ValidationException('Phụ thu của "' . $choiceName . '" làm giá món nhỏ hơn hoặc bằng 0.');
                }
                $choiceId = AdminInput::nullableInt($choice['id'] ?? null, 'mã lựa chọn', 1, PHP_INT_MAX);
                if ($choiceId !== null
                    && ($groupId === null || !in_array($choiceId, $existing[$groupId], true) || isset($seenIds['c' . $choiceId]))) {
                    throw new ValidationException($stale);
                }
                $seenIds['c' . $choiceId] = true;

                $isAvailable = AdminInput::bool($choice['is_available'] ?? null);
                $available  += $isAvailable ? 1 : 0;
                $choices[]   = ['id' => $choiceId, 'name' => $choiceName, 'price_delta' => $delta, 'is_available' => $isAvailable];
            }

            $count = count($choices);
            $min   = AdminInput::int($group['min_select'] ?? null, 'số chọn tối thiểu của ' . $label, 0, 255);
            $max   = AdminInput::int($group['max_select'] ?? null, 'số chọn tối đa của ' . $label, 1, 255);
            if ($min > $max) {
                throw new ValidationException('Ở ' . $label . ', số chọn tối thiểu không được lớn hơn số chọn tối đa.');
            }
            if ($max > $count) {
                throw new ValidationException('Ở ' . $label . ', số chọn tối đa (' . $max . ') không được lớn hơn số lựa chọn (' . $count . ').');
            }
            if ($min > $available) {
                // Nếu không, khách không bao giờ chọn đủ và món không đặt được
                throw new ValidationException(
                    'Ở ' . $label . ', khách phải chọn ít nhất ' . $min . ' mục nhưng chỉ có ' . $available . ' lựa chọn đang phục vụ.'
                );
            }

            $groups[] = ['id' => $groupId, 'name' => $name, 'min_select' => $min, 'max_select' => $max, 'choices' => $choices];
        }
        return $groups;
    }

    /**
     * @param mixed $raw channel_prices[id kênh] => giá (để trống: dùng giá website)
     * @return array<int, ?int> id kênh => giá riêng, null nghĩa là bỏ giá riêng
     */
    private function validateChannelPrices($raw): array
    {
        $raw    = is_array($raw) ? $raw : [];
        $prices = [];
        foreach ($this->repo->platformChannels() as $channel) {
            $prices[$channel->id] = AdminInput::nullableMoney($raw[$channel->id] ?? null, 'giá trên ' . $channel->name, 1);
        }
        return $prices;
    }

    // ------------------------------------------------------------------
    // Ghi nhóm lựa chọn và giá theo kênh (gọi bên trong giao dịch)
    // ------------------------------------------------------------------

    /** @return array<int, int[]> id nhóm => id các lựa chọn của nhóm */
    private function existingOptionIds(int $productId): array
    {
        $existing = [];
        foreach ($this->repo->optionsOf($productId) as $option) {
            $existing[$option->id] = [];
            foreach ($option->choices as $choice) {
                $existing[$option->id][] = $choice->id;
            }
        }
        return $existing;
    }

    /**
     * Đưa các nhóm lựa chọn trong CSDL về đúng như form gửi lên.
     * Nhóm/lựa chọn còn giữ thì CẬP NHẬT tại chỗ (không xoá rồi tạo lại) để id không đổi:
     * giỏ hàng của khách lưu id lựa chọn, đổi id là các dòng giỏ đó hỏng.
     */
    private function syncOptions(int $productId, array $groups, array $existing): void
    {
        $keptOptions = [];
        foreach ($groups as $group) {
            if ($group['id'] !== null) {
                $optionId = $group['id'];
                $this->repo->updateOption($optionId, $group['name'], $group['min_select'], $group['max_select']);
                $keptOptions[] = $optionId;
            } else {
                $optionId = $this->repo->insertOption($productId, $group['name'], $group['min_select'], $group['max_select']);
            }

            $keptChoices = [];
            foreach ($group['choices'] as $choice) {
                if ($choice['id'] !== null) {
                    $this->repo->updateChoice($choice['id'], $choice['name'], $choice['price_delta'], $choice['is_available']);
                    $keptChoices[] = $choice['id'];
                } else {
                    $this->repo->insertChoice($optionId, $choice['name'], $choice['price_delta'], $choice['is_available']);
                }
            }
            $this->repo->deleteChoices(array_diff($existing[$optionId] ?? [], $keptChoices));
        }
        $this->repo->deleteOptions(array_diff(array_keys($existing), $keptOptions));
    }

    private function syncChannelPrices(int $productId, array $prices): void
    {
        foreach ($prices as $channelId => $price) {
            if ($price === null) {
                $this->repo->deleteChannelPrice($productId, $channelId);
            } else {
                $this->repo->setChannelPrice($productId, $channelId, $price);
            }
        }
    }
}
