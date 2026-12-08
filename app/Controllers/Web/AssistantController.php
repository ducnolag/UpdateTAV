<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Services\Order\AssistantService;
use App\Services\Shared\RateLimiter;
use App\Services\System\Settings;

/**
 * API JSON cho các tiện ích phía trình duyệt: trợ lý trả lời tự động (khung chat), gợi ý món ngẫu nhiên
 * ("Hôm nay ăn gì?") và thực đơn rút gọn.
 */
class AssistantController extends Controller
{
    /** Mỗi phiên hỏi tối đa ASK_MAX câu trong ASK_WINDOW giây. */
    private const ASK_MAX    = 20;
    private const ASK_WINDOW = 60;

    /** GET /api/tro-ly?q=... */
    public function ask(): void
    {
        header('Cache-Control: no-store');
        if (!RateLimiter::attemptInSession('assistant', self::ASK_MAX, self::ASK_WINDOW)) {
            $this->json([
                'answer'   => 'Bạn hỏi hơi nhanh, đợi một chút rồi hỏi tiếp nhé. Cần gấp thì gọi ' . Settings::get('store_phone') . ' ạ.',
                'products' => [],
                'links'    => [],
            ], 429);
            return;
        }
        $this->json((new AssistantService())->answer($this->query('q')));
    }

    /** GET /api/goi-y-mon?danh-muc=slug */
    public function suggest(): void
    {
        header('Cache-Control: no-store');
        $product = (new AssistantService())->suggest($this->query('danh-muc'));
        if ($product === null) {
            $this->json(['product' => null, 'message' => 'Không có món nào đang bán trong danh mục này.'], 404);
            return;
        }
        $this->json(['product' => $product]);
    }

    /** GET /api/thuc-don */
    public function menu(): void
    {
        // Cho trình duyệt giữ thực đơn 1 phút (private: phản hồi có thể kèm cookie phiên nên proxy không được lưu)
        header_remove('Pragma');
        header_remove('Expires');
        header('Cache-Control: private, max-age=60');
        $this->json((new AssistantService())->menu());
    }

    private function query(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? $value : '';
    }
}
