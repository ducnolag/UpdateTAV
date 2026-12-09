<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Core\ValidationException;
use App\Models\CartLine;
use App\Services\Order\CartService;
use App\Services\Order\CheckoutService;

/**
 * Giỏ hàng. Request chỉ mang id món, id lựa chọn, số lượng, ghi chú - KHÔNG nhận giá từ trình duyệt;
 * giá do CartService tính lại từ CSDL.
 * Mỗi thao tác POST trả JSON nếu trình duyệt gửi "Accept: application/json" (App.post), còn lại thì chuyển về trang giỏ hàng.
 */
class CartController extends Controller
{
    private CartService $cart;

    public function __construct()
    {
        $this->cart = new CartService();
    }

    public function index(): void
    {
        // Ngăn giỏ hàng trượt (mini-cart) hỏi nội dung giỏ: trả JSON, không dựng trang
        if ($this->wantsJson()) {
            $lines = [];
            foreach ($this->cart->lines() as $line) {
                $lines[] = [
                    'name'      => $line->name,
                    'url'       => '/san-pham/' . rawurlencode($line->slug),
                    'image'     => $this->thumb($line->imageUrl),
                    'options'   => $line->optionsText(),
                    'note'      => $line->note,
                    'available' => $line->available,
                    'reason'    => $line->unavailableReason,
                ] + $this->linePayload($line);
            }
            header('Cache-Control: no-store');
            $this->json([
                'ok'             => true,
                'lines'          => $lines,
                'count'          => $this->cart->count(),
                'subtotal'       => money($this->cart->subtotal()),
                'subtotal_value' => $this->cart->subtotal(),
                'can_checkout'   => $this->cart->hasPurchasableLine(),
                'max_quantity'   => CartService::maxQuantityPerLine(),
            ]);
            return;
        }
        $lines = $this->cart->lines();
        // UC-2.4: chế độ chọn một phần (/gio-hang?chon=1) chỉ có khi giỏ có từ 2 dòng; các dòng đã tích lần trước được tích lại
        $selectMode = ($_GET['chon'] ?? null) === '1' && count($lines) >= 2;
        $this->view('cart/index', [
            'title'       => 'Giỏ hàng',
            'lines'       => $lines,
            'subtotal'    => $this->cart->subtotal(),
            'canCheckout' => $this->cart->hasPurchasableLine(),
            'maxQuantity' => CartService::maxQuantityPerLine(),
            'selectMode'  => $selectMode,
            'selected'    => $selectMode ? (new CheckoutService())->selectedLineKeys() : [],
            'orderBlock'  => CheckoutService::orderingBlock(),
        ]);
    }

    /**
     * UC-2.4: khách bấm "Thanh toán" ở chế độ chọn một phần. Ghi nhớ các dòng đã tích trong phiên rồi mở trang thanh toán
     * của các dòng đó; tích hết mọi dòng thì thành đặt cả giỏ (D-77); chưa tích dòng nào thì báo lỗi.
     */
    public function checkout(): void
    {
        $keys = $_POST['lines'] ?? [];
        try {
            $partial = (new CheckoutService())->selectLines(is_array($keys) ? $keys : []);
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
            redirect('/gio-hang?chon=1');
        }
        redirect($partial ? '/thanh-toan?chon=1' : '/thanh-toan');
    }

    public function add(): void
    {
        try {
            $line = $this->cart->add(
                $this->intInput('product_id'),
                $this->choiceIdsInput(),
                $this->intInput('quantity'),
                $this->stringInput('note')
            );
        } catch (ValidationException $e) {
            $this->respond(false, $e->getMessage());
            return;
        }
        $this->respond(true, 'Đã thêm "' . $line->name . '" vào giỏ hàng.', ['line' => $this->linePayload($line)]);
    }

    public function update(): void
    {
        try {
            $line = $this->cart->updateQuantity((string) $this->stringInput('line'), $this->intInput('quantity'));
        } catch (ValidationException $e) {
            $this->respond(false, $e->getMessage());
            return;
        }
        $this->respond(true, 'Đã cập nhật số lượng.', ['line' => $this->linePayload($line)]);
    }

    public function remove(): void
    {
        $this->cart->remove((string) $this->stringInput('line'));
        $this->respond(true, 'Đã xoá món khỏi giỏ hàng.');
    }

    public function clear(): void
    {
        $this->cart->clear();
        $this->respond(true, 'Đã xoá toàn bộ giỏ hàng.');
    }

    // ---------- Dùng chung ----------

    /** Trả JSON (kèm số liệu mới của giỏ để trang tự cập nhật) hoặc đặt thông báo rồi về trang giỏ hàng. */
    private function respond(bool $ok, string $message, array $extra = []): void
    {
        if ($this->wantsJson()) {
            $this->json([
                'ok'             => $ok,
                'message'        => $message,
                'count'          => $this->cart->count(),
                'line_count'     => count($this->cart->lines()),
                'subtotal'       => money($this->cart->subtotal()),
                'subtotal_value' => $this->cart->subtotal(),
                'can_checkout'   => $this->cart->hasPurchasableLine(),
            ] + $extra, $ok ? 200 : 422);
            return;
        }
        flash($ok ? 'success' : 'error', $message);
        redirect('/gio-hang');
    }

    /** Ảnh nhỏ nhất có sẵn (bản WebP 320px) cho ô ảnh 64px của giỏ hàng trượt. */
    private function thumb(?string $url): string
    {
        if ($url === null || $url === '') {
            return '/assets/logo.svg';
        }
        $info = (new \App\Services\Shared\ImageVariants())->describe($url);
        return $info !== null && $info['variants'] ? (string) reset($info['variants']) : $url;
    }

    private function linePayload(CartLine $line): array
    {
        return [
            'key'              => $line->key,
            'quantity'         => $line->quantity,
            'unit_price'       => money($line->unitPrice),
            'unit_price_value' => $line->unitPrice,
            'line_total'       => money($line->lineTotal()),
            'line_total_value' => $line->lineTotal(),
            // UC-6.4: dòng đang tính giá flash và điều khách cần biết (chỉ còn N suất, quá giới hạn mỗi khách...)
            'flash'            => $line->isFlash(),
            'flash_note'       => $line->flashNote,
        ];
    }

    private function wantsJson(): bool
    {
        return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    }

    /** Số nguyên từ form; giá trị thiếu hoặc không phải số nguyên trả về 0 để CartService báo lỗi. */
    private function intInput(string $key): int
    {
        $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
        return $value === false ? 0 : $value;
    }

    private function stringInput(string $key): ?string
    {
        $value = $_POST[$key] ?? null;
        return is_string($value) ? $value : null;
    }

    /** @return int[] id các lựa chọn đã tích trong form (choice_ids[]); ô để trống thì bỏ qua. */
    private function choiceIdsInput(): array
    {
        $raw = $_POST['choice_ids'] ?? [];
        $ids = [];
        foreach (is_array($raw) ? $raw : [$raw] as $value) {
            if ($value === '') {
                continue;
            }
            $id    = filter_var($value, FILTER_VALIDATE_INT);
            $ids[] = $id === false ? 0 : $id;
        }
        return $ids;
    }
}
