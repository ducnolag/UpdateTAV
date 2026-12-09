<?php
/**
 * Bảng các dòng nguyên liệu - số lượng - đơn giá của phiếu nhập và yêu cầu nhập hàng (admin-inventory.js thêm / bỏ dòng,
 * tính thành tiền tạm; máy chủ tính lại khi lưu). Dòng không chọn nguyên liệu được bỏ qua.
 *
 * @var array[] $ingredients xem InventoryService::ingredients()
 * @var array[] $lines       dòng điền sẵn: ingredient_id, quantity, unit_cost (chuỗi)
 * @var int     $rows        số dòng tối thiểu hiện trên form
 * @var string  $qtyHead     tiêu đề cột số lượng
 * @var string  $costHead    tiêu đề cột đơn giá
 */
$lines = array_values($lines);
$count = max($rows, count($lines) + 1);
?>
<div class="table-wrap">
    <table class="table table--fit inv-lines" data-inv-lines data-inv-amounts>
        <thead><tr><th>Nguyên liệu</th><th class="num"><?= e($qtyHead) ?></th><th class="num"><?= e($costHead) ?></th><th class="num">Thành tiền</th><th></th></tr></thead>
        <tbody>
        <?php for ($r = 0; $r < $count; $r++): ?>
            <?php $line = $lines[$r] ?? ['ingredient_id' => '', 'quantity' => '', 'unit_cost' => '']; ?>
            <tr data-inv-line>
                <td>
                    <select class="select" name="ingredient_id[]" aria-label="Nguyên liệu">
                        <option value="">-- Chọn nguyên liệu --</option>
                        <?php foreach ($ingredients as $i): ?>
                            <option value="<?= e($i['id']) ?>" data-unit="<?= e($i['unit']) ?>" data-cost="<?= e($i['avg_cost']) ?>"
                                <?= (string) ($line['ingredient_id'] ?? '') === (string) $i['id'] ? 'selected' : '' ?>><?= e($i['name']) ?> (<?= e($i['unit']) ?>)</option>
                        <?php endforeach ?>
                    </select>
                </td>
                <td class="num"><input class="input input--num" type="text" inputmode="decimal" name="quantity[]" maxlength="16" placeholder="0"
                                       aria-label="<?= e($qtyHead) ?>" data-inv-qty value="<?= e((string) ($line['quantity'] ?? '')) ?>"></td>
                <td class="num"><input class="input input--num" type="text" inputmode="numeric" name="unit_cost[]" maxlength="12" placeholder="0"
                                       aria-label="<?= e($costHead) ?>" data-inv-cost value="<?= e((string) ($line['unit_cost'] ?? '')) ?>"></td>
                <td class="num" data-inv-amount>—</td>
                <td><button type="button" class="btn btn--sm" data-inv-remove aria-label="Bỏ dòng">×</button></td>
            </tr>
        <?php endfor ?>
        </tbody>
        <tfoot><tr><th colspan="3" scope="row">Tổng tiền (tạm tính)</th><td class="num"><strong data-inv-total>0₫</strong></td><td></td></tr></tfoot>
    </table>
</div>
