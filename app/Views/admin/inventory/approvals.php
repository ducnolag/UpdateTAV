<?php
use App\Services\Catalog\InventoryService as Inv;

/**
 * UC-5.9 "Yêu cầu chờ duyệt": liệt kê theo loại, mỗi yêu cầu hiện người lập, thời điểm, chi tiết và so sánh trước / sau;
 * chủ tiệm bấm "Duyệt" hoặc "Từ chối" kèm lý do.
 *
 * @var array<string, array[]> $groups   khoá nhóm => các yêu cầu (dòng change_requests + 'detail', xem InventoryApprovalService::detail())
 * @var array<string,string>   $types    khoá nhóm => tên nhóm
 * @var array<string,string>   $labels   loại yêu cầu => tên
 * @var array<string,string>   $statuses
 * @var array[]                $recent   yêu cầu vừa duyệt / từ chối gần đây
 * @var int                    $reasonMin
 * @var int                    $reasonMax
 * @var int                    $oldRejectId  yêu cầu vừa từ chối bị lỗi lý do (0 nếu không)
 * @var string                 $oldReason
 */
$actions = ['create' => 'Thêm', 'update' => 'Sửa', 'delete' => 'Xoá'];
$total   = array_sum(array_map('count', $groups));
$signed  = static fn (int $milli): string => ($milli > 0 ? '+' : '') . Inv::qty($milli);
$docLink = static function (array $request): ?string {
    $ref = (int) ($request['ref_id'] ?? 0);
    switch ($request['type']) {
        case 'stock_request': return '/admin/kho/yeu-cau-nhap/' . $ref;
        case 'purchase':      return '/admin/kho/nhap-hang/' . $ref;
        case 'stock_count':   return '/admin/kho/kiem-kho/' . $ref;
        default:              return null;
    }
};
?>
<div class="page-head">
    <div>
        <h2>Yêu cầu chờ duyệt</h2>
        <p>Mọi thay đổi kho do nhân viên kho lập chỉ có hiệu lực khi chủ tiệm duyệt. Mỗi yêu cầu chỉ duyệt hoặc từ chối một lần.</p>
    </div>
</div>

<?php if ($total === 0): ?>
    <div class="card"><div class="empty"><i class="fa-solid fa-clipboard-check"></i><p>Không có yêu cầu nào đang chờ duyệt.</p></div></div>
<?php endif ?>

<?php foreach ($groups as $group => $requests): ?>
    <?php if (!$requests) { continue; } ?>
    <h3 class="section-title"><?= e($types[$group] ?? $group) ?> <span class="badge badge--amber"><?= count($requests) ?></span></h3>
    <?php foreach ($requests as $request): ?>
        <?php
        $detail  = $request['detail'];
        $missing = !empty($detail['missing']);
        $link    = $docLink($request);
        ?>
        <div class="card" id="yc-<?= e($request['id']) ?>">
            <div class="card__head">
                <h3><?= e($request['summary']) ?></h3>
                <span class="muted"><?= e($labels[$request['type']] ?? $request['type']) ?><?= isset($actions[$request['action']]) && $group === 'base' ? ' · ' . e($actions[$request['action']]) : '' ?>
                    · người lập <strong><?= e($request['requester_name'] ?? '—') ?></strong> · <?= e(date('H:i d/m/Y', strtotime($request['created_at']))) ?>
                    <?php if ($link !== null && !$missing): ?> · <a href="<?= e($link) ?>">Xem chứng từ</a><?php endif ?></span>
            </div>

            <?php if ($missing): ?>
                <div class="card__body"><div class="alert alert--error"><i class="fa-solid fa-circle-xmark"></i>
                    <span>Món, nguyên liệu, nhà cung cấp hoặc chứng từ trong yêu cầu đã bị xoá: không áp dụng được. Hãy từ chối yêu cầu này.</span></div></div>
            <?php endif ?>

            <?php if ($detail['kind'] === 'stock_request' && !$missing): ?>
                <div class="card__body"><p>Nhà cung cấp: <strong><?= e($detail['header']['supplier_name']) ?></strong>
                    <?= $detail['header']['note'] ? ' · Ghi chú: ' . e($detail['header']['note']) : '' ?>. Duyệt yêu cầu chỉ đổi trạng thái thành "Đã duyệt", không đổi tồn kho.</p></div>
                <div class="table-wrap"><table class="table table--fit">
                    <thead><tr><th>Nguyên liệu</th><th class="num">Tồn hiện tại</th><th class="num">Ngưỡng cảnh báo</th><th class="num">Số lượng dự kiến</th>
                        <th class="num">Đơn giá dự kiến</th><th class="num">Thành tiền</th></tr></thead>
                    <tbody>
                    <?php foreach ($detail['lines'] as $line): ?>
                        <tr>
                            <td><?= e($line['name']) ?> <small><?= e($line['unit']) ?></small></td>
                            <td class="num"><?= e(Inv::qty($line['stock'])) ?><?= $line['stock'] < 0 ? ' <span class="badge badge--red">Âm kho</span>' : ($line['stock'] <= $line['min'] ? ' <span class="badge badge--amber">Sắp hết</span>' : '') ?></td>
                            <td class="num"><?= e(Inv::qty($line['min'])) ?></td>
                            <td class="num"><strong><?= e(Inv::qty($line['qty'])) ?></strong></td>
                            <td class="num"><?= e(money($line['unit_cost'])) ?></td>
                            <td class="num"><?= e(money($line['amount'])) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                    <tfoot><tr><th colspan="5" scope="row">Tổng dự kiến</th><td class="num"><strong><?= e(money((int) $detail['header']['total'])) ?></strong></td></tr></tfoot>
                </table></div>

            <?php elseif ($detail['kind'] === 'purchase' && !$missing): ?>
                <div class="card__body"><p>Nhà cung cấp: <strong><?= e($detail['header']['supplier_name']) ?></strong>
                    <?php if ($detail['request'] !== null): ?> · theo yêu cầu nhập hàng
                        <a href="/admin/kho/yeu-cau-nhap/<?= e($detail['request']['id']) ?>"><?= e($detail['request']['code']) ?></a>
                        (<?= e(\App\Services\Catalog\StockRequestService::STATUSES[$detail['request']['status']] ?? $detail['request']['status']) ?>)
                    <?php else: ?> · không gắn yêu cầu nhập hàng<?php endif ?>
                    <?= $detail['header']['note'] ? ' · Ghi chú: ' . e($detail['header']['note']) : '' ?>.
                    Duyệt thì cộng tồn, tính lại giá vốn bình quân, ghi sổ kho<?= $detail['request'] !== null ? ' và đóng yêu cầu thành "Đã nhập hàng" (kể cả thực nhận ít hơn dự kiến)' : '' ?>.</p></div>
                <div class="table-wrap"><table class="table table--fit">
                    <thead><tr><th>Nguyên liệu</th><th class="num">Dự kiến</th><th class="num">Thực nhận</th><th class="num">Chênh lệch</th><th class="num">Đơn giá nhập</th>
                        <th class="num">Thành tiền</th><th class="num">Tồn trước → sau</th><th class="num">Giá vốn trước → sau</th></tr></thead>
                    <tbody>
                    <?php foreach ($detail['lines'] as $line): ?>
                        <?php $gap = $line['expected'] === null ? null : $line['qty'] - $line['expected']; ?>
                        <tr>
                            <td><?= e($line['name']) ?> <small><?= e($line['unit']) ?></small></td>
                            <td class="num"><?= $line['expected'] === null ? ($detail['request'] !== null ? '<span class="badge badge--amber">Ngoài yêu cầu</span>' : '—') : e(Inv::qty($line['expected'])) ?></td>
                            <td class="num"><strong><?= e(Inv::qty($line['qty'])) ?></strong></td>
                            <td class="num"><?= $gap === null ? '—' : ($gap === 0 ? '0' : '<span class="badge badge--amber">' . e($signed($gap)) . '</span>') ?></td>
                            <td class="num"><?= e(money($line['unit_cost'])) ?></td>
                            <td class="num"><?= e(money($line['amount'])) ?></td>
                            <td class="num"><?= e(Inv::qty($line['stock'])) ?> → <strong><?= e(Inv::qty($line['stock_after'])) ?></strong></td>
                            <td class="num"><?= e(money($line['avg'])) ?> → <strong><?= e(money($line['avg_after'])) ?></strong></td>
                        </tr>
                    <?php endforeach ?>
                    <?php foreach ($detail['not_received'] as $line): ?>
                        <tr>
                            <td><?= e($line['name']) ?> <small><?= e($line['unit']) ?></small></td>
                            <td class="num"><?= e(Inv::qty($line['expected'])) ?></td>
                            <td class="num"><strong>0</strong></td>
                            <td class="num"><span class="badge badge--amber"><?= e($signed(-$line['expected'])) ?></span></td>
                            <td class="num" colspan="4">Không nhập trong phiếu này</td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                    <tfoot><tr><th colspan="5" scope="row">Tổng tiền phiếu<?= $detail['request'] !== null ? ' (yêu cầu dự kiến ' . e(money((int) $detail['request']['total'])) . ')' : '' ?></th>
                        <td class="num"><strong><?= e(money((int) $detail['header']['total'])) ?></strong></td><td colspan="2"></td></tr></tfoot>
                </table></div>

            <?php elseif ($detail['kind'] === 'stock_count' && !$missing): ?>
                <div class="card__body"><p><?= $detail['header']['note'] ? 'Ghi chú: ' . e($detail['header']['note']) . '. ' : '' ?>Duyệt thì tồn hiện tại được cộng / trừ đúng phần chênh lệch (không ghi đè), ghi sổ kho "Điều chỉnh"; giá vốn không đổi.</p></div>
                <div class="table-wrap"><table class="table table--fit">
                    <thead><tr><th>Nguyên liệu</th><th class="num">Tồn lúc kiểm</th><th class="num">Số đếm</th><th class="num">Chênh lệch</th>
                        <th class="num">Tồn hiện tại → sau duyệt</th><th>Lý do</th></tr></thead>
                    <tbody>
                    <?php foreach ($detail['lines'] as $line): ?>
                        <tr>
                            <td><?= e($line['name']) ?> <small><?= e($line['unit']) ?></small></td>
                            <td class="num"><?= e(Inv::qty($line['system'])) ?></td>
                            <td class="num"><?= e(Inv::qty($line['actual'])) ?></td>
                            <td class="num"><?= $line['diff'] === 0 ? '0' : '<strong>' . e($signed($line['diff'])) . '</strong>' ?></td>
                            <td class="num"><?= $line['diff'] === 0 ? e(Inv::qty($line['stock'])) : e(Inv::qty($line['stock'])) . ' → <strong>' . e(Inv::qty($line['stock_after'])) . '</strong>' ?></td>
                            <td><?= e($line['reason']) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table></div>

            <?php elseif ($detail['kind'] === 'fields'): ?>
                <div class="table-wrap"><table class="table table--fit">
                    <thead><tr><th>Thông tin</th><th>Trước</th><th>Sau</th></tr></thead>
                    <tbody>
                    <?php foreach ($detail['rows'] as $row): ?>
                        <?php $changed = $row['before'] !== $row['after']; ?>
                        <tr>
                            <td><?= e($row['label']) ?></td>
                            <td><?= $row['before'] === null ? '<span class="muted">(chưa có)</span>' : ($row['before'] === '' ? '—' : e($row['before'])) ?></td>
                            <td><?php if ($row['after'] === null): ?><span class="badge badge--red">Xoá</span>
                                <?php elseif ($changed): ?><strong><?= $row['after'] === '' ? '(để trống)' : e($row['after']) ?></strong>
                                <?php else: ?><?= $row['after'] === '' ? '—' : e($row['after']) ?><?php endif ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table></div>

            <?php elseif ($detail['kind'] === 'recipe'): ?>
                <div class="card__body"><p>Định mức cho <strong>một phần</strong> của món <strong><?= e($detail['product'] ?? '(món đã bị xoá)') ?></strong>.
                    Duyệt thì đơn hoàn tất từ lúc đó trừ kho theo định mức mới và trạng thái bán của món được cập nhật theo tồn.</p></div>
                <div class="table-wrap"><table class="table table--fit">
                    <thead><tr><th>Nguyên liệu</th><th class="num">Trước</th><th class="num">Sau</th></tr></thead>
                    <tbody>
                    <?php if (!$detail['rows']): ?><tr><td colspan="3" class="muted">Định mức trống trước và sau.</td></tr><?php endif ?>
                    <?php foreach ($detail['rows'] as $row): ?>
                        <tr>
                            <td><?= e($row['name']) ?></td>
                            <td class="num"><?= $row['before'] === null ? '<span class="muted">(chưa có)</span>' : e(Inv::qty($row['before'])) ?></td>
                            <td class="num"><?php if ($row['after'] === null): ?><span class="badge badge--red">Bỏ</span>
                                <?php elseif ($row['before'] !== $row['after']): ?><strong><?= e(Inv::qty($row['after'])) ?></strong>
                                <?php else: ?><?= e(Inv::qty($row['after'])) ?><?php endif ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table></div>
            <?php endif ?>

            <div class="card__foot approval-actions">
                <form method="post" action="/admin/kho/duyet/<?= e($request['id']) ?>/duyet" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-check"></i> Duyệt</button>
                </form>
                <details class="cancel-box"<?= $oldRejectId === (int) $request['id'] ? ' open' : '' ?>>
                    <summary class="btn btn--danger"><i class="fa-solid fa-xmark"></i> Từ chối</summary>
                    <form method="post" action="/admin/kho/duyet/<?= e($request['id']) ?>/tu-choi" class="stack-form">
                        <?= csrf_field() ?>
                        <label class="field__label" for="rejectReason<?= e($request['id']) ?>">Lý do từ chối <span class="req">*</span></label>
                        <textarea class="textarea" id="rejectReason<?= e($request['id']) ?>" name="reason" rows="2" minlength="<?= e($reasonMin) ?>" maxlength="<?= e($reasonMax) ?>" required
                                  placeholder="Ví dụ: số lượng nhiều quá, đợi tuần sau"><?= $oldRejectId === (int) $request['id'] ? e($oldReason) : '' ?></textarea>
                        <span class="field__hint">Từ <?= e($reasonMin) ?> đến <?= e($reasonMax) ?> ký tự. Người lập đọc được lý do này. Từ chối thì số liệu kho không đổi.</span>
                        <button type="submit" class="btn btn--danger">Từ chối</button>
                    </form>
                </details>
            </div>
        </div>
    <?php endforeach ?>
<?php endforeach ?>

<?php if ($recent): ?>
    <h3 class="section-title">Vừa xử lý gần đây</h3>
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Yêu cầu</th><th>Loại</th><th>Người lập</th><th>Kết quả</th><th>Người duyệt</th><th>Thời gian</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $r): ?>
                    <?php $link = $docLink($r); ?>
                    <tr>
                        <td><?php if ($link !== null): ?><a href="<?= e($link) ?>"><?= e($r['summary']) ?></a><?php else: ?><?= e($r['summary']) ?><?php endif ?></td>
                        <td><?= e($labels[$r['type']] ?? $r['type']) ?></td>
                        <td><?= e($r['requester_name'] ?? '—') ?></td>
                        <td><span class="badge <?= $r['status'] === 'approved' ? 'badge--green' : 'badge--red' ?>"><?= e($statuses[$r['status']] ?? $r['status']) ?></span>
                            <?php if ($r['status'] === 'rejected' && $r['reject_reason']): ?><br><small>Lý do: <?= e($r['reject_reason']) ?></small><?php endif ?></td>
                        <td><?= e($r['decider_name'] ?? '—') ?></td>
                        <td class="nowrap"><?= $r['decided_at'] ? e(date('H:i d/m/Y', strtotime($r['decided_at']))) : '—' ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif ?>
