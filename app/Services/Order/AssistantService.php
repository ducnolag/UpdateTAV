<?php
namespace App\Services\Order;


use App\Services\Catalog\CatalogService;
use App\Services\System\Settings;
use App\Services\Promotion\OfferService;
use App\Models\Product;
use App\Repositories\Catalog\AssistantMenuRepository;
use App\Repositories\Catalog\MenuRepository;
use App\Repositories\Promotion\PricingRepository;

/**
 * Trợ lý trả lời tự động cho khung chat (UC-2.10): nhận câu hỏi tiếng Việt (có dấu hoặc không dấu),
 * nhận ra ý định bằng từ khoá rồi trả lời từ dữ liệu thật (cấu hình cửa hàng, khu vực giao, phương thức
 * thanh toán, ưu đãi trong CSDL). Không nhận ra thì tìm món theo tên và khoảng giá ("món cay dưới 40k").
 *
 *  - Chỉ gợi ý món đang bán (không ẩn, không "Tạm hết").
 *  - Không có món phù hợp: gợi ý món bán chạy.
 *  - Không hiểu câu hỏi: trả lời mặc định kèm số điện thoại tiệm và link Liên hệ.
 * Không bao giờ tự bịa thông tin. Độ dài câu hỏi và số thẻ món là tham số vận hành (config/settings/qt6_noi_dung.php).
 */
class AssistantService
{
    /** Số từ khoá tối đa đem đi tìm món (cùng mức với trang thực đơn). */
    private const MAX_SEARCH_TERMS = 6;

    /** Giá lớn nhất còn coi là giá món khi đọc "dưới 40k" (tránh số điện thoại, mã đơn bị hiểu thành giá). */
    private const MAX_PRICE = 100000000;

    /** Ý định => các cụm từ khoá (đã bỏ dấu). Thứ tự quan trọng: ý định cụ thể đứng trước. */
    private const INTENTS = [
        'cancel'   => ['huy', 'huy don', 'cancel', 'bo don', 'khong dat nua'],
        'order'    => ['dat hang', 'dat mon', 'cach mua', 'cach dat', 'mua hang', 'mua nhu the nao', 'mua the nao', 'order', 'dat online'],
        'payment'  => ['thanh toan', 'tra tien', 'chuyen khoan', 'cod', 'momo', 'qr', 'tien mat', 'banking', 'ngan hang'],
        'promo'    => ['khuyen mai', 'ma giam', 'giam gia', 'uu dai', 'voucher', 'coupon', 'sale', 'freeship', 'deal', 'ma code', 'km'],
        'delivery' => ['ship', 'giao', 'giao hang', 'van chuyen', 'khu vuc', 'quan nao', 'delivery', 'phi ship', 'phi giao'],
        'hours'    => ['gio mo cua', 'mo cua', 'dong cua', 'may gio', 'gio nao', 'gio lam viec', 'gio hoat dong', 'luc nao', 'con mo', 'mo khong', 'mo den'],
        'contact'  => ['lien he', 'hotline', 'so dien thoai', 'sdt', 'dien thoai', 'email', 'dia chi', 'o dau', 'facebook', 'fanpage', 'instagram', 'tiktok', 'goi dien'],
        'menu'     => ['menu', 'thuc don', 'ban gi', 'co mon gi', 'mon gi', 'ban chay', 'best seller', 'mon ngon', 'goi y'],
    ];

    /** Từ đệm bị bỏ khi tìm món theo tên (đã bỏ dấu). */
    private const STOP_WORDS = [
        'co', 'khong', 'ko', 'k', 'hong', 'hok', 'ban', 'oi', 'a', 'ah', 'ad', 'shop', 'tiem', 'cho', 'minh', 'toi', 'em',
        'anh', 'chi', 'muon', 'can', 'tim', 'mon', 'gi', 'nao', 'la', 'nhe', 'nha', 'voi', 'va', 'the', 'thi', 'duoc',
        'bao', 'nhieu', 'gia', 'con', 'hay', 'nay', 'do', 'kia', 'xem', 'hoi', 've', 'loai', 'cai', 'mot', 'it',
    ];

    /** Đơn vị tiền đi sau con số: 'k', 'nghìn', 'ngàn' nhân 1.000; 'đ', 'đồng', 'vnd' giữ nguyên (đã bỏ dấu). */
    private const PRICE_UNITS = ['k' => 1000, 'nghin' => 1000, 'ngan' => 1000, 'd' => 1, 'dong' => 1, 'vnd' => 1];

    /**
     * Cụm từ so sánh giá đứng TRƯỚC con số (đã bỏ dấu) => [đầu khoảng giá, có lấy cả mức đó không].
     * Cụm hai từ đứng trước cụm một từ để "nhỏ hơn" không bị hiểu thành "hơn".
     */
    private const PRICE_BEFORE = [
        'nho hon'   => ['max', false], 'it hon'    => ['max', false], 're hon'  => ['max', false], 'thap hon' => ['max', false],
        'khong qua' => ['max', true],  'toi da'    => ['max', true],
        'lon hon'   => ['min', false], 'cao hon'   => ['min', false],
        'it nhat'   => ['min', true],  'toi thieu' => ['min', true],
        'duoi'      => ['max', false],
        'tren'      => ['min', false], 'hon'       => ['min', false],
        'tu'        => ['min', true],
    ];

    /** Cụm từ so sánh giá đứng SAU con số: "40k trở xuống", "30k trở lên". */
    private const PRICE_AFTER = [
        'tro xuong' => ['max', true], 'do lai' => ['max', true], 'do xuong' => ['max', true],
        'tro len'   => ['min', true], 'do len' => ['min', true],
    ];

    private CatalogService $catalog;
    private AssistantMenuRepository $menu;

    public function __construct(?CatalogService $catalog = null, ?AssistantMenuRepository $menu = null)
    {
        $this->catalog = $catalog ?? new CatalogService();
        $this->menu    = $menu ?? new AssistantMenuRepository();
    }

    /**
     * @return array{answer: string, products: array<int, array{name: string, url: string, price: int, image: ?string}>,
     *               links: array<int, array{label: string, url: string}>}
     */
    public function answer(string $question): array
    {
        $question = mb_check_encoding($question, 'UTF-8') ? trim((string) preg_replace('/\s+/u', ' ', $question)) : '';
        $question = mb_substr($question, 0, max(1, Settings::int('assistant_question_max_length')));
        if ($question === '') {
            return $this->reply('Bạn muốn hỏi gì về Tiệm ạ? Ví dụ: giờ mở cửa, phí ship, mã giảm giá, hoặc tên món bạn đang thèm.');
        }

        // "dưới 40k", "từ 20k đến 40k"...: khách đang tìm món theo giá
        [$price, $words] = $this->parsePrice($question);

        $text    = ' ' . self::normalize($question) . ' ';
        $answers = [];
        $links   = [];
        $products = [];
        foreach (self::INTENTS as $intent => $keywords) {
            if ($intent === 'menu' && $price !== null) {
                continue;      // "món gì dưới 30k": tìm món theo giá chứ không liệt kê món bán chạy
            }
            foreach ($keywords as $keyword) {
                if (strpos($text, ' ' . $keyword . ' ') !== false) {
                    $part      = $this->{'intent' . ucfirst($intent)}();
                    $answers[] = $part['answer'];
                    $links     = array_merge($links, $part['links']);
                    $products  = array_merge($products, $part['products']);
                    break;
                }
            }
            if (count($answers) >= 3) {
                break;
            }
        }
        if ($answers) {
            return [
                'answer'   => implode("\n\n", $answers),
                'products' => array_slice($products, 0, $this->maxProducts()),
                'links'    => $this->uniqueLinks($links),
            ];
        }
        return $this->searchProducts($words, $price);
    }

    /**
     * Một món đang bán chọn ngẫu nhiên cho nút "Hôm nay ăn gì?".
     *
     * @return array{name: string, url: string, price: int, image: ?string, category: ?string}|null
     *         null nếu danh mục không tồn tại hoặc không còn món nào đang bán
     */
    public function suggest(string $categorySlug): ?array
    {
        $category = null;
        if ($categorySlug !== '') {
            $category = $this->catalog->findCategory($categorySlug);
            if ($category === null) {
                return null;
            }
        }
        $product = (new MenuRepository())->randomAvailable($category === null ? null : $category->id);
        if ($product === null) {
            return null;
        }
        $owner = $category ?? $this->catalog->categoryOf($product);
        return $this->productCard($product) + ['category' => $owner === null ? null : $owner->name];
    }

    /**
     * Thực đơn rút gọn cho các tiện ích phía trình duyệt (thay cho /data/product.json cũ).
     *
     * @return array{categories: array<int, array{name: string, slug: string, url: string, products: array}>}
     */
    public function menu(): array
    {
        $byCategory = [];
        foreach ((new MenuRepository())->visibleProducts() as $product) {
            $byCategory[$product->categoryId][] = [
                'id'       => $product->id,
                'name'     => $product->name,
                'slug'     => $product->slug,
                'url'      => $product->url(),
                'price'    => $product->price,
                'priceOld' => $product->isOnSale() ? $product->priceOld : null,
                'image'    => $product->imageUrl,
                'soldOut'  => $product->isSoldOut(),
            ];
        }
        $categories = [];
        foreach ($this->catalog->categories() as $category) {
            if (empty($byCategory[$category->id])) {
                continue;
            }
            $categories[] = [
                'name'     => $category->name,
                'slug'     => $category->slug,
                'url'      => $category->url(),
                'products' => $byCategory[$category->id],
            ];
        }
        return ['categories' => $categories];
    }

    /** Chữ thường, bỏ dấu tiếng Việt, chỉ giữ chữ-số và một dấu cách giữa các từ: "Giờ mở cửa?" -> "gio mo cua". */
    public static function normalize(string $text): string
    {
        return trim(str_replace('-', ' ', slugify($text)));
    }

    // ------------------------------------------------------------------
    // Các ý định
    // ------------------------------------------------------------------

    private function intentHours(): array
    {
        $shop  = shop_info();
        $range = 'từ ' . $shop['open'] . ' đến ' . $shop['close'] . ($shop['overnight'] ? ' sáng hôm sau' : '');
        $now   = $shop['isOpen'] ? 'Hiện tại tiệm đang nhận đơn.' : 'Hiện tại tiệm đã ngừng nhận đơn, bạn quay lại trong giờ mở cửa nhé.';
        return $this->part('Tiệm nhận đơn ' . $range . ' mỗi ngày. ' . $now, [
            ['label' => 'Đặt món ngay', 'url' => '/san-pham'],
        ]);
    }

    private function intentDelivery(): array
    {
        $zones = (new PricingRepository())->activeZones();
        $phone = Settings::get('store_phone');
        if (!$zones) {
            return $this->part('Hiện tiệm chưa mở khu vực giao hàng nào trên website. Bạn vui lòng gọi ' . $phone . ' để được hỗ trợ.', [
                ['label' => 'Gọi ' . $phone, 'url' => 'tel:' . $phone],
            ]);
        }
        $parts = [];
        $fees  = [];
        foreach ($zones as $zone) {
            $fee     = $zone->shippingFee === 0 ? 'miễn phí giao hàng' : 'phí giao ' . money($zone->shippingFee);
            $parts[] = $zone->name . ' (' . $fee . ')';
            $fees[$zone->shippingFee] = true;
        }
        $answer = 'Tiệm đang giao hàng tới: ' . implode(', ', $parts) . '.';
        if (count($fees) === 1 && isset($fees[0])) {
            $answer = 'Tiệm đang giao hàng tới: ' . implode(', ', array_map(function ($z) { return $z->name; }, $zones))
                . '. Hiện tất cả các khu vực này đều miễn phí giao hàng.';
        }
        $answer .= ' Khu vực khác vui lòng gọi ' . $phone . ' để tiệm kiểm tra giúp bạn.';
        return $this->part($answer, [
            ['label' => 'Chính sách giao hàng', 'url' => '/chinh-sach/giao-hang'],
            ['label' => 'Gọi ' . $phone, 'url' => 'tel:' . $phone],
        ]);
    }

    private function intentPayment(): array
    {
        $lines = [];
        foreach ((new PaymentService())->availableMethods() as $method) {
            $lines[] = '- ' . $method['title'] . ': ' . $method['description'] . '.';
        }
        return $this->part("Khi đặt hàng trên website, bạn chọn một trong các cách thanh toán:\n" . implode("\n", $lines), [
            ['label' => 'Chính sách thanh toán', 'url' => '/chinh-sach/thanh-toan'],
        ]);
    }

    private function intentPromo(): array
    {
        $offers  = new OfferService();
        $coupons = $offers->coupons();
        $promos  = $offers->promotions();
        if (!$coupons && !$promos) {
            return $this->part('Hiện tiệm chưa có chương trình ưu đãi nào đang chạy. Bạn theo dõi trang Khuyến mãi để không bỏ lỡ nhé.', [
                ['label' => 'Trang khuyến mãi', 'url' => '/khuyen-mai'],
            ]);
        }
        $lines = [];
        foreach ($coupons as $c) {
            // Mô tả do chủ tiệm viết thường đã nói đủ mức giảm và điều kiện; không có mô tả thì dùng nhãn tự sinh
            $lines[] = '- Mã ' . $c['code'] . ': ' . rtrim($c['description'] !== '' ? $c['description'] : $c['title'], '.') . '.';
        }
        foreach ($promos as $p) {
            $lines[] = '- ' . $p['name'] . ': ' . $p['summary'] . ($p['window'] !== null ? ' Khung giờ ' . $p['window'] . ' hằng ngày.' : ' Tự động áp dụng.');
        }
        $intro = $coupons ? 'Tiệm đang có các ưu đãi sau (nhập mã ở bước thanh toán):' : 'Tiệm đang có các ưu đãi sau:';
        return $this->part($intro . "\n" . implode("\n", $lines), [
            ['label' => 'Xem chi tiết khuyến mãi', 'url' => '/khuyen-mai'],
        ]);
    }

    private function intentOrder(): array
    {
        $methods = array_map(function (array $m): string { return $m['title']; }, (new PaymentService())->availableMethods());
        return $this->part(
            "Đặt món trên website rất nhanh:\n"
            . "- Chọn món ở trang Sản phẩm và bấm thêm vào giỏ.\n"
            . "- Mở Giỏ hàng, kiểm tra món rồi bấm đặt hàng.\n"
            . "- Đăng nhập (hoặc đăng ký), điền thông tin nhận hàng, nhập mã giảm giá nếu có.\n"
            . '- Chọn cách thanh toán (' . implode(', ', $methods) . ') rồi xác nhận đặt hàng.',
            [
                ['label' => 'Hướng dẫn mua hàng', 'url' => '/huong-dan/mua-hang'],
                ['label' => 'Xem thực đơn', 'url' => '/san-pham'],
            ]
        );
    }

    private function intentCancel(): array
    {
        $phone = Settings::get('store_phone');
        return $this->part(
            'Bạn tự huỷ được đơn trong mục Tài khoản > Đơn hàng khi đơn còn ở trạng thái "Chờ xác nhận". '
            . 'Khi tiệm đã xác nhận đơn, vui lòng gọi ' . $phone . ' để được hỗ trợ.',
            [
                ['label' => 'Đơn hàng của tôi', 'url' => '/tai-khoan/don-hang'],
                ['label' => 'Hướng dẫn huỷ đơn', 'url' => '/huong-dan/huy-don'],
                ['label' => 'Gọi ' . $phone, 'url' => 'tel:' . $phone],
            ]
        );
    }

    private function intentContact(): array
    {
        $lines = [];
        foreach ([
            'store_address' => 'Địa chỉ', 'store_phone' => 'Điện thoại', 'store_phone_2' => 'Tổng đài', 'store_email' => 'Email',
        ] as $key => $label) {
            $value = Settings::get($key);
            if ($value !== '') {
                $lines[] = '- ' . $label . ': ' . $value;
            }
        }
        $links = [['label' => 'Trang liên hệ', 'url' => '/lien-he']];
        foreach (['social_facebook' => 'Facebook', 'social_instagram' => 'Instagram', 'social_tiktok' => 'TikTok'] as $key => $label) {
            $url = Settings::get($key);
            if ($url !== '') {
                $links[] = ['label' => $label, 'url' => $url];
            }
        }
        return $this->part("Thông tin liên hệ của Tiệm:\n" . implode("\n", $lines), $links);
    }

    private function intentMenu(): array
    {
        $links = [];
        foreach ($this->catalog->categories() as $category) {
            if ($category->productCount > 0) {
                $links[] = ['label' => $category->name, 'url' => $category->url()];
            }
        }
        // Chỉ gợi ý món đang bán: bỏ món ẩn và món "Tạm hết"
        $products = array_map([$this, 'productCard'], $this->menu->bestSellers($this->maxProducts()));
        return $this->part('Đây là những món bán chạy nhất của Tiệm. Bạn xem thêm theo từng danh mục nhé:', $links, $products);
    }

    // ------------------------------------------------------------------

    /**
     * Không nhận ra ý định: tìm món đang bán theo các từ có nghĩa trong câu hỏi và khoảng giá (nếu khách nêu).
     *  - Có món khớp: trả lời kèm thẻ món.
     *  - Không có món khớp: gợi ý món bán chạy.
     *  - Câu hỏi không có từ nào để tìm và không nêu giá (không hiểu câu hỏi): trả lời mặc định kèm số điện thoại và link Liên hệ.
     *
     * @param string[] $words các từ của câu hỏi (đã bỏ phần nói về giá)
     * @param array{min: ?int, minInclusive: bool, max: ?int, maxInclusive: bool}|null $price
     */
    private function searchProducts(array $words, ?array $price): array
    {
        $terms = array_slice($this->keywords($words), 0, self::MAX_SEARCH_TERMS);
        if (!$terms && $price === null) {
            return $this->unknown();
        }
        $limit  = $this->maxProducts();
        $phrase = implode(' ', $terms);
        // Mô tả điều kiện tìm để khách biết trợ lý hiểu câu hỏi thế nào: giá dưới 40.000₫, phù hợp với "cay"
        $criteria = trim(($price !== null ? ' ' . $this->priceLabel($price) : '') . ($terms ? ' phù hợp với "' . $phrase . '"' : ''));

        $total = $this->menu->count($terms, $price);
        $found = $total > 0 ? $this->menu->search($terms, $price, $limit) : [];
        if (!$found && count($terms) > 1) {
            // Không món nào chứa đủ mọi từ: lấy món có tên chứa ít nhất hai từ của câu hỏi ("mì cay có mấy cấp độ")
            $found = $this->menu->searchByName($terms, $price, $limit, 2);
            $total = count($found);
        }
        if ($found) {
            $products = array_map([$this, 'productCard'], $found);
            $more     = $total > count($products) ? ' (còn ' . ($total - count($products)) . ' món khác)' : '';
            $links    = $terms ? [['label' => 'Xem tất cả kết quả', 'url' => '/san-pham?' . http_build_query(['q' => $phrase])]]
                               : [['label' => 'Xem thực đơn', 'url' => '/san-pham']];
            return [
                'answer'   => 'Mình tìm thấy ' . $total . ' món đang bán ' . $criteria . $more . ':',
                'products' => $products,
                'links'    => $links,
            ];
        }

        // Không có món phù hợp: gợi ý món bán chạy (cũng chỉ lấy món đang bán)
        $best = array_map([$this, 'productCard'], $this->menu->bestSellers($limit));
        if (!$best) {
            return $this->unknown();
        }
        return [
            'answer'   => 'Mình chưa tìm thấy món nào ' . $criteria . '. Bạn tham khảo các món bán chạy của Tiệm nhé:',
            'products' => $best,
            'links'    => [
                ['label' => 'Xem thực đơn', 'url' => '/san-pham'],
                ['label' => 'Liên hệ', 'url' => '/lien-he'],
            ],
        ];
    }

    /** Không hiểu câu hỏi: câu trả lời mặc định kèm số điện thoại tiệm và link Liên hệ. */
    private function unknown(): array
    {
        $phone = Settings::get('store_phone');
        $links = [['label' => 'Liên hệ', 'url' => '/lien-he']];
        if ($phone !== '') {
            $links[] = ['label' => 'Gọi ' . $phone, 'url' => 'tel:' . $phone];
        }
        $links[] = ['label' => 'Xem thực đơn', 'url' => '/san-pham'];
        return $this->reply(
            'Xin lỗi, mình chưa hiểu câu hỏi này. Bạn ' . ($phone !== '' ? 'gọi ' . $phone . ' hoặc ' : '')
            . 'nhắn cho tiệm ở trang Liên hệ để được hỗ trợ trực tiếp nhé.',
            $links
        );
    }

    /** Số thẻ món tối đa trong một câu trả lời (tham số vận hành). */
    private function maxProducts(): int
    {
        return max(1, Settings::int('assistant_max_products'));
    }

    /**
     * Các từ gốc (có dấu) để tìm theo tên món, bỏ từ đệm.
     * @param string[] $words
     * @return string[]
     */
    private function keywords(array $words): array
    {
        $kept = [];
        foreach ($words as $word) {
            if (!in_array(self::normalize($word), self::STOP_WORDS, true)) {
                $kept[] = mb_substr($word, 0, 50);
            }
        }
        return $kept;
    }

    /**
     * Đọc khoảng giá khách nêu trong câu hỏi: "dưới 40k", "không quá 40.000đ", "trên 30 nghìn", "từ 20k đến 40k",
     * "40k trở xuống". Con số chỉ được coi là giá khi đi kèm từ so sánh; số trần không đơn vị (ví dụ "dưới 40")
     * hiểu là nghìn đồng.
     *
     * @return array{0: array{min: ?int, minInclusive: bool, max: ?int, maxInclusive: bool}|null, 1: string[]}
     *         [khoảng giá hoặc null, các từ còn lại của câu hỏi sau khi bỏ phần nói về giá]
     */
    private function parsePrice(string $question): array
    {
        // "40.000" / "40,000" -> "40000" trước khi tách từ
        $text  = (string) preg_replace('/(?<=\d)[.,](?=\d{3}(?!\d))/', '', $question);
        $words = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $norm  = array_map([self::class, 'normalize'], $words);
        $count = count($words);

        $price = ['min' => null, 'minInclusive' => true, 'max' => null, 'maxInclusive' => true];
        $used  = [];
        $apply = static function (array $bound, int $amount) use (&$price): void {
            [$side, $inclusive] = $bound;
            $price[$side]               = $amount;
            $price[$side . 'Inclusive'] = $inclusive;
        };

        for ($i = 0; $i < $count; $i++) {
            // Từ so sánh đứng trước con số: thử cụm hai từ rồi tới một từ
            $bound  = null;
            $length = 0;
            foreach ([2, 1] as $size) {
                $phrase = implode(' ', array_slice($norm, $i, $size));
                if ($i + $size <= $count && isset(self::PRICE_BEFORE[$phrase])) {
                    $bound  = self::PRICE_BEFORE[$phrase];
                    $length = $size;
                    break;
                }
            }
            if ($bound !== null) {
                $at = $i + $length;
                while ($at < $count && in_array($norm[$at], ['gia', 'muc', 'khoang', 'tam'], true)) {
                    $at++;      // "dưới mức 40k", "trên khoảng 30k"
                }
                $amount = $this->amountAt($norm, $at);
                if ($amount === null) {
                    continue;   // "trên web", "từ hôm qua": không phải nói về giá
                }
                $apply($bound, $amount[0]);
                $end = $at + $amount[1];
                // "từ 20k đến 40k": phần sau "đến" là mức trên
                if ($bound[0] === 'min' && $end < $count && in_array($norm[$end], ['den', 'toi'], true)) {
                    $upper = $this->amountAt($norm, $end + 1);
                    if ($upper !== null) {
                        $apply(['max', true], $upper[0]);
                        $end += 1 + $upper[1];
                    }
                }
                for ($k = $i; $k < $end; $k++) {
                    $used[$k] = true;
                }
                $i = $end - 1;
                continue;
            }

            // Từ so sánh đứng sau con số: "40k trở xuống"
            $amount = $this->amountAt($norm, $i);
            if ($amount !== null) {
                $after = implode(' ', array_slice($norm, $i + $amount[1], 2));
                if (isset(self::PRICE_AFTER[$after])) {
                    $apply(self::PRICE_AFTER[$after], $amount[0]);
                    $end = $i + $amount[1] + 2;
                    for ($k = $i; $k < $end; $k++) {
                        $used[$k] = true;
                    }
                    $i = $end - 1;
                }
            }
        }

        if ($price['min'] === null && $price['max'] === null) {
            return [null, $words];
        }
        return [$price, array_values(array_diff_key($words, $used))];
    }

    /**
     * Số tiền bắt đầu ở từ thứ $at: "40k", "40 nghìn", "40000đ", "40000", "40" (hiểu là 40 nghìn).
     * @param string[] $norm các từ đã bỏ dấu
     * @return array{0: int, 1: int}|null [số tiền (đồng), số từ đã dùng]; null nếu không phải số tiền
     */
    private function amountAt(array $norm, int $at): ?array
    {
        if (!isset($norm[$at]) || !preg_match('/^(\d{1,9})([a-z]*)$/', $norm[$at], $m)) {
            return null;
        }
        $number = (int) $m[1];
        $unit   = $m[2];
        $taken  = 1;
        if ($unit === '' && isset($norm[$at + 1], self::PRICE_UNITS[$norm[$at + 1]])) {
            $unit  = $norm[$at + 1];
            $taken = 2;
        }
        if ($unit !== '' && !isset(self::PRICE_UNITS[$unit])) {
            return null;        // "7up", "2x": không phải tiền
        }
        if ($unit === '' && $number < 10) {
            return null;        // "hơn 2 món", "từ 3 người": số nhỏ không đơn vị không coi là giá
        }
        $amount = $number * ($unit === '' ? 1 : self::PRICE_UNITS[$unit]);
        if ($amount < 1000) {
            $amount *= 1000;    // "dưới 40", "40đ": khách nói theo nghìn đồng
        }
        return $amount > 0 && $amount <= self::MAX_PRICE ? [$amount, $taken] : null;
    }

    /** Câu mô tả khoảng giá: "giá dưới 40.000₫", "giá từ 20.000₫ đến 40.000₫". */
    private function priceLabel(array $price): string
    {
        if ($price['min'] !== null && $price['max'] !== null) {
            return 'giá từ ' . money($price['min']) . ' đến ' . money($price['max']);
        }
        if ($price['max'] !== null) {
            return ($price['maxInclusive'] ? 'giá không quá ' : 'giá dưới ') . money($price['max']);
        }
        return ($price['minInclusive'] ? 'giá từ ' : 'giá trên ') . money($price['min']);
    }

    /** @return array{name: string, url: string, price: int, image: ?string} */
    private function productCard(Product $product): array
    {
        return [
            'id'    => $product->id,       // để khung chat và "Hôm nay ăn gì?" thêm nhanh vào giỏ
            'name'  => $product->name,
            'url'   => $product->url(),
            'price' => $product->price,
            'image' => $product->imageUrl,
        ];
    }

    private function part(string $answer, array $links, array $products = []): array
    {
        return ['answer' => $answer, 'links' => $links, 'products' => $products];
    }

    private function reply(string $answer, array $links = []): array
    {
        return ['answer' => $answer, 'products' => [], 'links' => $links];
    }

    private function uniqueLinks(array $links): array
    {
        $seen = [];
        $list = [];
        foreach ($links as $link) {
            if (!isset($seen[$link['url']])) {
                $seen[$link['url']] = true;
                $list[] = $link;
            }
        }
        return $list;
    }
}
