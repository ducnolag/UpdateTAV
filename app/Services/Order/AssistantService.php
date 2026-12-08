<?php
namespace App\Services\Order;


use App\Services\Catalog\CatalogService;
use App\Services\System\Settings;
use App\Services\Promotion\OfferService;
use App\Models\Product;
use App\Repositories\Catalog\MenuRepository;
use App\Repositories\Promotion\PricingRepository;

/**
 * Trợ lý trả lời tự động cho khung chat: nhận câu hỏi tiếng Việt (có dấu hoặc không dấu),
 * nhận ra ý định bằng từ khoá rồi trả lời từ dữ liệu thật (cấu hình cửa hàng, khu vực giao, phương thức
 * thanh toán, ưu đãi trong CSDL). Không nhận ra thì tìm món theo tên. Không bao giờ tự bịa thông tin:
 * thiếu dữ liệu thì mời khách gọi số điện thoại của tiệm.
 */
class AssistantService
{
    public const MAX_QUESTION_LENGTH = 200;
    public const MAX_PRODUCTS = 5;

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

    private CatalogService $catalog;

    public function __construct(?CatalogService $catalog = null)
    {
        $this->catalog = $catalog ?? new CatalogService();
    }

    /**
     * @return array{answer: string, products: array<int, array{name: string, url: string, price: int, image: ?string}>,
     *               links: array<int, array{label: string, url: string}>}
     */
    public function answer(string $question): array
    {
        $question = mb_check_encoding($question, 'UTF-8') ? trim((string) preg_replace('/\s+/u', ' ', $question)) : '';
        $question = mb_substr($question, 0, self::MAX_QUESTION_LENGTH);
        if ($question === '') {
            return $this->reply('Bạn muốn hỏi gì về Tiệm ạ? Ví dụ: giờ mở cửa, phí ship, mã giảm giá, hoặc tên món bạn đang thèm.');
        }

        $text    = ' ' . self::normalize($question) . ' ';
        $answers = [];
        $links   = [];
        $products = [];
        foreach (self::INTENTS as $intent => $keywords) {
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
                'products' => array_slice($products, 0, self::MAX_PRODUCTS),
                'links'    => $this->uniqueLinks($links),
            ];
        }
        return $this->searchProducts($question);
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
        $products = array_map([$this, 'productCard'], $this->catalog->bestSellers(self::MAX_PRODUCTS));
        return $this->part('Đây là những món bán chạy nhất của Tiệm. Bạn xem thêm theo từng danh mục nhé:', $links, $products);
    }

    // ------------------------------------------------------------------

    /** Không nhận ra ý định: tìm món theo các từ có nghĩa trong câu hỏi. */
    private function searchProducts(string $question): array
    {
        $phone    = Settings::get('store_phone');
        $keywords = $this->keywords($question);
        if ($keywords !== '') {
            $found = $this->catalog->listProducts(null, $keywords, CatalogService::DEFAULT_SORT, 1);
            if ($found['products']) {
                $products = array_map([$this, 'productCard'], array_slice($found['products'], 0, self::MAX_PRODUCTS));
                $more     = $found['total'] > count($products) ? ' (còn ' . ($found['total'] - count($products)) . ' món khác)' : '';
                return [
                    'answer'   => 'Mình tìm thấy ' . $found['total'] . ' món phù hợp với "' . $keywords . '"' . $more . ':',
                    'products' => $products,
                    'links'    => [['label' => 'Xem tất cả kết quả', 'url' => '/san-pham?' . http_build_query(['q' => $keywords])]],
                ];
            }
        }
        return $this->reply(
            'Xin lỗi, mình chưa có câu trả lời cho câu hỏi này. Bạn xem thực đơn hoặc gọi ' . $phone . ' để tiệm hỗ trợ trực tiếp nhé.',
            [
                ['label' => 'Xem thực đơn', 'url' => '/san-pham'],
                ['label' => 'Gọi ' . $phone, 'url' => 'tel:' . $phone],
            ]
        );
    }

    /** Giữ nguyên các từ gốc (có dấu) trừ từ đệm, để tìm theo tên món. */
    private function keywords(string $question): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', $question, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $kept  = [];
        foreach ($words as $word) {
            if (!in_array(self::normalize($word), self::STOP_WORDS, true)) {
                $kept[] = $word;
            }
        }
        return mb_substr(implode(' ', $kept), 0, 100);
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
