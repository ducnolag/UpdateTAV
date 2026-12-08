<?php
namespace App\Services\Catalog;


use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
use App\Core\ValidationException;
use App\Repositories\Catalog\AdminProductRepository;

/**
 * Cập nhật giá bán hàng loạt: tăng/giảm theo % hoặc số tiền cố định cho một danh mục hoặc toàn bộ món.
 * Luôn qua hai bước: xem trước (máy chủ tính, chưa ghi gì) rồi áp dụng trong một giao dịch.
 */
class AdminPriceService
{
    public const MODES      = ['percent' => 'Theo phần trăm (%)', 'fixed' => 'Theo số tiền (đ)'];
    public const DIRECTIONS = ['up' => 'Tăng giá', 'down' => 'Giảm giá'];
    public const ROUNDINGS  = ['0' => 'Không làm tròn', '500' => 'Làm tròn tới 500đ', '1000' => 'Làm tròn tới 1.000đ'];

    private AdminProductRepository $repo;

    public function __construct(?AdminProductRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminProductRepository();
    }

    /**
     * Tính bảng giá mới, CHƯA ghi vào CSDL.
     *
     * @param array $input category_id ('' = mọi danh mục), mode, direction, amount, rounding
     * @return array{params: array, rows: array[], changed: int, token: string}
     *         rows: id, name, category, old, new, old_price_old, new_price_old, changed
     *         token: dấu vân tay của bảng giá vừa tính, gửi kèm khi áp dụng
     */
    public function preview(array $input): array
    {
        $params = $this->validate($input);
        $rows   = $this->compute($params, $this->repo->pricesInCategory($params['category_id'], false));

        return [
            'params'  => $params,
            'rows'    => $rows,
            'changed' => count(array_filter(array_column($rows, 'changed'))),
            'token'   => $this->token($params, $rows),
        ];
    }

    /**
     * Áp dụng giá mới. Máy chủ tính lại từ đầu; nếu kết quả khác bảng đã xem trước ($token)
     * - ví dụ có người vừa sửa giá một món - thì dừng lại để chủ tiệm xem lại.
     *
     * @return int số món đã đổi giá
     */
    public function apply(array $input, string $token): int
    {
        $params = $this->validate($input);

        // Một giao dịch: hoặc mọi món đổi giá, hoặc không món nào đổi
        $changed = $this->repo->transaction(function () use ($params, $token): int {
            $rows = $this->compute($params, $this->repo->pricesInCategory($params['category_id'], true));
            if (!hash_equals($this->token($params, $rows), $token)) {
                throw new ValidationException('Giá sản phẩm đã thay đổi sau khi xem trước. Vui lòng xem lại bảng giá mới rồi áp dụng.');
            }
            $changed = 0;
            foreach ($rows as $row) {
                if ($row['changed']) {
                    $this->repo->updatePrice($row['id'], $row['new'], $row['new_price_old']);
                    $changed++;
                }
            }
            return $changed;
        });

        ActivityLog::record(
            'product.bulk_price',
            'category',
            $params['category_id'],
            self::DIRECTIONS[$params['direction']] . ' '
                . ($params['mode'] === 'percent' ? $params['amount'] . '%' : money($params['amount']))
                . ($params['rounding'] > 0 ? ', làm tròn ' . money($params['rounding']) : '')
                . ' - ' . $changed . ' món'
                . ($params['category_id'] === null ? ' (mọi danh mục)' : '')
        );
        return $changed;
    }

    // ------------------------------------------------------------------

    /** @return array{category_id: ?int, mode: string, direction: string, amount: int, rounding: int} */
    private function validate(array $input): array
    {
        $categoryId = AdminInput::nullableInt($input['category_id'] ?? null, 'danh mục', 1, PHP_INT_MAX);
        if ($categoryId !== null && !$this->repo->categoryExists($categoryId)) {
            throw new ValidationException('Danh mục không tồn tại.');
        }
        $mode      = AdminInput::choice($input['mode'] ?? null, array_keys(self::MODES), 'cách tính');
        $direction = AdminInput::choice($input['direction'] ?? null, array_keys(self::DIRECTIONS), 'hướng thay đổi');
        $amount    = $mode === 'percent'
            ? AdminInput::int($input['amount'] ?? null, 'mức thay đổi (%)', 1, 100)
            : AdminInput::money($input['amount'] ?? null, 'mức thay đổi (đ)', 1);
        $rounding  = (int) AdminInput::choice((string) ($input['rounding'] ?? '0'), array_map('strval', array_keys(self::ROUNDINGS)), 'kiểu làm tròn');

        return [
            'category_id' => $categoryId,
            'mode'        => $mode,
            'direction'   => $direction,
            'amount'      => $amount,
            'rounding'    => $rounding,
        ];
    }

    /**
     * @param array[] $products id, name, price, price_old, category_name
     * @return array[]
     */
    private function compute(array $params, array $products): array
    {
        if (!$products) {
            throw new ValidationException('Không có sản phẩm nào trong danh mục đã chọn.');
        }

        $sign    = $params['direction'] === 'up' ? 1 : -1;
        $rows    = [];
        $invalid = [];
        foreach ($products as $product) {
            $old = (int) $product['price'];
            if ($params['mode'] === 'percent') {
                // Toàn số nguyên; +50 rồi chia 100 là làm tròn tới đồng gần nhất
                $new = intdiv($old * (100 + $sign * $params['amount']) + 50, 100);
            } else {
                $new = $old + $sign * $params['amount'];
            }
            if ($params['rounding'] > 0 && $new > 0) {
                $step = $params['rounding'];
                $new  = intdiv($new + intdiv($step, 2), $step) * $step;
            }
            if ($new <= 0 || $new > AdminInput::MAX_MONEY) {
                $invalid[] = $product['name'];
                continue;
            }

            $oldPriceOld = $product['price_old'] === null ? null : (int) $product['price_old'];
            // Giá cũ (gạch ngang) chỉ có nghĩa khi lớn hơn giá bán; không còn lớn hơn thì bỏ
            $newPriceOld = $oldPriceOld !== null && $oldPriceOld > $new ? $oldPriceOld : null;

            $rows[] = [
                'id'            => (int) $product['id'],
                'name'          => $product['name'],
                'category'      => $product['category_name'],
                'old'           => $old,
                'new'           => $new,
                'old_price_old' => $oldPriceOld,
                'new_price_old' => $newPriceOld,
                'changed'       => $new !== $old || $newPriceOld !== $oldPriceOld,
            ];
        }

        if ($invalid) {
            $names = implode(', ', array_slice($invalid, 0, 5)) . (count($invalid) > 5 ? '...' : '');
            throw new ValidationException(
                'Không thể áp dụng: ' . count($invalid) . ' sản phẩm sẽ có giá nhỏ hơn hoặc bằng 0 (hoặc vượt mức cho phép): ' . $names . '.'
            );
        }
        return $rows;
    }

    private function token(array $params, array $rows): string
    {
        $parts = [json_encode($params)];
        foreach ($rows as $row) {
            $parts[] = $row['id'] . ':' . $row['old'] . ':' . $row['new'] . ':' . ($row['new_price_old'] ?? '-');
        }
        return hash('sha256', implode('|', $parts));
    }
}
