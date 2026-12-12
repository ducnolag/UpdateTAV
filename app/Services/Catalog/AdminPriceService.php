<?php
namespace App\Services\Catalog;


use App\Services\System\ActivityLog;
use App\Services\Shared\AdminInput;
use App\Core\ValidationException;
use App\Repositories\Catalog\AdminProductRepository;

/**
 * Cập nhật giá bán hàng loạt: tăng/giảm theo % hoặc số tiền cố định cho một danh mục hoặc toàn bộ món.
 * Luôn qua hai bước: xem trước (máy chủ tính, chưa ghi gì) rồi áp dụng trong một giao dịch.
 * Ở bảng xem trước chủ tiệm có thể bỏ chọn bớt món; mỗi dòng mang một dấu vân tay riêng (pick) để khi áp dụng
 * máy chủ kiểm tra đúng các món đã chọn vẫn còn giá như lúc xem trước.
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
     * @return array{params: array, rows: array[], changed: int, invalid: int, droppedPriceOld: int, token: string}
     *         rows: id, sku, name, category, old, new, old_price_old, new_price_old, changed, error, pick
     *               (error: lý do giá mới không hợp lệ, ví dụ ≤ 0; pick: giá trị ô chọn "id:dấu vân tay" gửi kèm khi áp dụng)
     *         changed: số món hợp lệ sẽ đổi giá; invalid: số món ra giá không hợp lệ (có thì không áp dụng được);
     *         droppedPriceOld: số món sẽ bỏ giá cũ gạch ngang; token: dấu vân tay của cả bảng giá vừa tính
     */
    public function preview(array $input): array
    {
        $params = $this->validate($input);
        $rows   = $this->compute($params, $this->repo->pricesInCategory($params['category_id'], false));
        foreach ($rows as &$row) {
            $row['pick'] = $row['id'] . ':' . $this->rowHash($params, $row);
        }
        unset($row);

        $changed = array_filter($rows, static fn (array $row): bool => $row['changed']);
        return [
            'params'          => $params,
            'rows'            => $rows,
            'changed'         => count($changed),
            'invalid'         => count(array_filter($rows, static fn (array $row): bool => $row['error'] !== null)),
            'droppedPriceOld' => count(array_filter($changed, static fn (array $row): bool => $row['old_price_old'] !== null && $row['new_price_old'] === null)),
            'token'           => $this->token($params, $rows),
        ];
    }

    /**
     * Áp dụng giá mới. Máy chủ tính lại từ đầu; nếu kết quả khác bảng đã xem trước ($token)
     * - ví dụ có người vừa sửa giá một món - thì dừng lại để chủ tiệm xem lại.
     *
     * @param string[]|null $picks các ô "id:dấu vân tay" chủ tiệm giữ lại ở bảng xem trước; null: áp dụng cả bảng (kiểm tra bằng $token)
     * @return int số món đã đổi giá
     */
    public function apply(array $input, string $token, ?array $picks = null): int
    {
        $params   = $this->validate($input);
        $selected = $picks === null ? null : $this->parsePicks($picks);
        $stale    = 'Giá sản phẩm đã thay đổi sau khi xem trước. Vui lòng xem lại bảng giá mới rồi áp dụng.';

        // Một giao dịch: hoặc mọi món đã chọn đổi giá, hoặc không món nào đổi
        $changed = $this->repo->transaction(function () use ($params, $token, $selected, $stale): int {
            $rows = $this->compute($params, $this->repo->pricesInCategory($params['category_id'], true));
            // Có món ra giá ≤ 0 trong phạm vi đã chọn thì không áp dụng được (bỏ chọn món đó cũng không lách được)
            $this->assertNoInvalid($rows);
            if ($selected === null) {
                if (!hash_equals($this->token($params, $rows), $token)) {
                    throw new ValidationException($stale);
                }
            } else {
                $byId = array_column($rows, null, 'id');
                foreach ($selected as $id => $hash) {
                    if (!isset($byId[$id]) || !hash_equals($this->rowHash($params, $byId[$id]), $hash)) {
                        throw new ValidationException($stale);
                    }
                }
                $rows = array_values(array_filter($rows, static fn (array $row): bool => isset($selected[$row['id']])));
            }

            $changed = 0;
            foreach ($rows as $row) {
                if ($row['changed']) {
                    $this->repo->updatePrice($row['id'], $row['new'], $row['new_price_old']);
                    $changed++;
                }
            }
            if ($changed === 0) {
                throw new ValidationException('Không có món nào đổi giá trong các món đã chọn.');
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
                . ($selected !== null ? ' (chủ tiệm tự chọn)' : '')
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
            $error = null;
            if ($new <= 0) {
                $error = 'Giá mới nhỏ hơn hoặc bằng 0đ';
            } elseif ($new > AdminInput::MAX_MONEY) {
                $error = 'Giá mới vượt mức cho phép (' . money(AdminInput::MAX_MONEY) . ')';
            }

            $oldPriceOld = $product['price_old'] === null ? null : (int) $product['price_old'];
            // Giá cũ (gạch ngang) chỉ có nghĩa khi lớn hơn giá bán; không còn lớn hơn thì bỏ
            $newPriceOld = $error === null && !($oldPriceOld !== null && $oldPriceOld > $new) ? null : $oldPriceOld;

            $rows[] = [
                'id'            => (int) $product['id'],
                'sku'           => isset($product['sku']) && $product['sku'] !== '' ? (string) $product['sku'] : null,
                'name'          => $product['name'],
                'category'      => $product['category_name'],
                'old'           => $old,
                'new'           => $new,
                'old_price_old' => $oldPriceOld,
                'new_price_old' => $newPriceOld,
                'changed'       => $error === null && ($new !== $old || $newPriceOld !== $oldPriceOld),
                'error'         => $error,
            ];
        }
        return $rows;
    }

    /** Có món ra giá không hợp lệ (≤ 0 hoặc vượt mức) thì không áp dụng món nào. */
    private function assertNoInvalid(array $rows): void
    {
        $invalid = array_column(array_filter($rows, static fn (array $row): bool => $row['error'] !== null), 'name');
        if ($invalid) {
            $names = implode(', ', array_slice($invalid, 0, 5)) . (count($invalid) > 5 ? '...' : '');
            throw new ValidationException(
                'Không thể áp dụng: ' . count($invalid) . ' sản phẩm sẽ có giá nhỏ hơn hoặc bằng 0 (hoặc vượt mức cho phép): ' . $names . '.'
            );
        }
    }

    /**
     * @param mixed $picks các giá trị "id:dấu vân tay"
     * @return array<int, string> id món => dấu vân tay lúc xem trước
     */
    private function parsePicks($picks): array
    {
        $selected = [];
        foreach (is_array($picks) ? $picks : [] as $pick) {
            if (!is_string($pick) || !preg_match('/^([1-9]\d{0,9}):([a-f0-9]{64})$/', $pick, $m)) {
                throw new ValidationException('Danh sách món đã chọn không hợp lệ. Vui lòng bấm "Xem trước" lại.');
            }
            $selected[(int) $m[1]] = $m[2];
        }
        if (!$selected) {
            throw new ValidationException('Chưa chọn món nào để đổi giá. Hãy tích ít nhất một món ở bảng xem trước.');
        }
        return $selected;
    }

    /** Dấu vân tay của một dòng: đổi khi lựa chọn, giá hiện tại, giá cũ gạch ngang hoặc giá mới tính ra khác lúc xem trước. */
    private function rowHash(array $params, array $row): string
    {
        return hash('sha256', json_encode($params) . '|' . $row['id'] . ':' . $row['old'] . ':' . ($row['old_price_old'] ?? '-') . ':'
            . $row['new'] . ':' . ($row['new_price_old'] ?? '-'));
    }

    private function token(array $params, array $rows): string
    {
        $parts = [json_encode($params)];
        foreach ($rows as $row) {
            $parts[] = $row['id'] . ':' . $row['old'] . ':' . ($row['old_price_old'] ?? '-') . ':'
                . $row['new'] . ':' . ($row['new_price_old'] ?? '-');
        }
        return hash('sha256', implode('|', $parts));
    }
}
