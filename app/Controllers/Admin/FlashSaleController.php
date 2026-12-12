<?php
namespace App\Controllers\Admin;

use App\Core\ValidationException;
use App\Services\Promotion\AdminFlashSaleService;

/** Quản lý đợt flash sale (UC-6.4, chỉ chủ tiệm): tên, giờ bắt đầu / kết thúc, món kèm giá flash, số suất, giới hạn mỗi khách. */
class FlashSaleController extends AdminController
{
    private const BASE = '/admin/flash-sale';

    /** Số dòng món để trống hiện sẵn ở cuối form (nút "Thêm dòng món" thêm tiếp, tối đa 50 món). */
    private const BLANK_ROWS = 3;

    private AdminFlashSaleService $sales;

    public function __construct()
    {
        $this->sales = new AdminFlashSaleService();
    }

    public function index(): void
    {
        $sales = $this->sales->all();
        $this->admin('admin/flash_sales/index', [
            'title'  => 'Flash sale',
            'active' => 'flash_sales',
            'sales'  => $sales,
            'schedules' => $this->sales->schedules($sales),
            'states' => AdminFlashSaleService::STATES,
            'now'    => time(),
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        try {
            $this->sales->create($_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/them', $e->getMessage(), $this->oldInput(['items_json' => $this->itemsJson()]));
        } catch (\PDOException $e) {
            $this->failOnLock($e, self::BASE . '/them');
        }
        $this->done(self::BASE, 'Đã tạo đợt flash sale.');
    }

    public function edit(string $id): void
    {
        $found = $this->sales->find($this->id($id));
        if ($found === null) {
            $this->notFound();
            return;
        }
        $this->form($found);
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $this->sales->update($id, $_POST);
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $e->getMessage(), $this->oldInput(['items_json' => $this->itemsJson()]));
        } catch (\PDOException $e) {
            $this->failOnLock($e, self::BASE . '/' . $id . '/sua');
        }
        $this->done(self::BASE, 'Đã lưu đợt flash sale.');
    }

    /** POST /admin/flash-sale/{id}/dung: dừng đợt đang chạy ngay (giờ kết thúc = bây giờ). */
    public function stop(string $id): void
    {
        $id = $this->id($id);
        try {
            $name = $this->sales->stop($id);
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        } catch (\PDOException $e) {
            if (!in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205], true)) {
                throw $e;
            }
            $this->fail(self::BASE, 'Hệ thống đang bận xử lý một đơn hàng. Vui lòng bấm Dừng ngay lần nữa.');
        }
        $next = $this->sales->schedule($id) !== null ? ' Đợt kế tiếp theo lịch lặp vẫn mở đúng giờ; muốn dừng cả lịch, sửa đợt và chọn "Không lặp".' : '';
        $this->done(self::BASE, 'Đã dừng đợt "' . $name . '". Giá flash đã tắt; đơn đã đặt vẫn giữ giá flash.' . $next);
    }

    public function destroy(string $id): void
    {
        try {
            $this->sales->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        } catch (\PDOException $e) {
            $this->failOnLock($e, self::BASE);
        }
        $this->done(self::BASE, 'Đã xoá đợt flash sale.');
    }

    // ------------------------------------------------------------------

    /** @param array{sale: array, items: array<int, array>}|null $found null: tạo mới */
    private function form(?array $found): void
    {
        // Sau một lần gửi lỗi: điền lại đúng các dòng món chủ tiệm vừa nhập
        $rows = null;
        if (old('_submitted') === '1') {
            $decoded = json_decode(old('items_json'), true);
            $rows    = is_array($decoded) ? $decoded : [];
        }
        if ($rows === null) {
            $rows = [];
            foreach ($found['items'] ?? [] as $item) {
                $rows[] = [
                    'product_id'  => (string) $item['product_id'],
                    'flash_price' => (string) $item['flash_price'],
                    'quantity'    => (string) $item['quantity'],
                    'limit'       => $item['per_customer_limit'] === null ? '' : (string) $item['per_customer_limit'],
                ];
            }
        }
        for ($i = 0; $i < self::BLANK_ROWS; $i++) {
            $rows[] = ['product_id' => '', 'flash_price' => '', 'quantity' => '', 'limit' => ''];
        }

        // Số suất đã giữ / đã dùng của từng món đang có trong đợt, để hiện cạnh ô "Số suất"
        $taken = [];
        foreach ($found['items'] ?? [] as $item) {
            $taken[(int) $item['product_id']] = [
                'held' => (int) $item['held_qty'], 'used' => (int) $item['used_qty'], 'quantity' => (int) $item['quantity'],
            ];
        }

        $this->admin('admin/flash_sales/form', [
            'title'    => $found === null ? 'Tạo đợt flash sale' : 'Sửa đợt flash sale',
            'active'   => 'flash_sales',
            'sale'     => $found['sale'] ?? null,
            'rows'     => $rows,
            'taken'    => $taken,
            'products' => $this->sales->productChoices(),
            'busy'     => $this->sales->busyProducts(isset($found['sale']) ? (int) $found['sale']['id'] : null),
            'busyWindows' => $this->sales->busyWindows(isset($found['sale']) ? (int) $found['sale']['id'] : null),
            'states'   => AdminFlashSaleService::STATES,
            'now'      => time(),
            'maxItems' => AdminFlashSaleService::MAX_ITEMS,
            'schedule' => isset($found['sale']) ? $this->sales->schedule((int) $found['sale']['id']) : null,
        ]);
    }

    /** Các dòng món vừa gửi (mảng lồng nên oldInput() không giữ), dạng JSON để điền lại form. */
    private function itemsJson(): string
    {
        $rows = [];
        foreach (is_array($_POST['items'] ?? null) ? array_slice($_POST['items'], 0, 60) : [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $clean = [];
            foreach (['product_id', 'flash_price', 'quantity', 'limit'] as $key) {
                $clean[$key] = is_string($row[$key] ?? null) ? mb_substr($row[$key], 0, 20) : '';
            }
            if (implode('', $clean) !== '') {
                $rows[] = $clean;
            }
        }
        return (string) json_encode($rows);
    }

    /** CSDL huỷ giao dịch vì tranh chấp khoá với một đơn đang đặt: chưa có gì được ghi, chủ tiệm chỉ cần lưu lại. */
    private function failOnLock(\PDOException $e, string $to): void
    {
        if (!in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205], true)) {
            throw $e;
        }
        $this->fail($to, 'Hệ thống đang bận xử lý một đơn hàng. Vui lòng bấm lưu lại.', $this->oldInput(['items_json' => $this->itemsJson()]));
    }
}
