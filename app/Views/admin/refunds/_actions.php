<?php
/**
 * Nút xác nhận kết quả chi của một khoản hoàn đang giữ / chờ đối soát (UC-2.16 bước 4): Đã chi / Chưa chi / Chưa rõ.
 * Dùng ở trang chi tiết đơn và sổ hoàn tiền.
 *
 * @var App\Models\Refund $refund
 * @var string            $back    trang quay về sau thao tác (trang đơn hoặc sổ hoàn tiền)
 * @var bool              $isOwner người đang xem là chủ tiệm
 */
$action    = '/admin/hoan-tien/' . $refund->id . '/ket-qua';
$label     = $refund->code . ' (' . money($refund->amount) . ', ' . $refund->methodLabel() . ')';
$ownerOnly = $refund->source === App\Models\Refund::SOURCE_INCIDENT && $refund->method !== 'cash';
?>
<?php if ($ownerOnly && !$isOwner): ?>
    <p class="field__hint">Khoản hoàn chuyển khoản của sự cố: chủ tiệm chi và xác nhận kết quả.</p>
<?php else: ?>
    <div class="refund-actions">
        <form method="post" action="<?= e($action) ?>" class="refund-actions__paid"
              data-confirm="Xác nhận ĐÃ CHI khoản hoàn <?= e($label) ?>? Chỉ bấm sau khi đã trả tiền cho khách đúng một lần."
              data-confirm-label="Đã chi">
            <?= csrf_field() ?>
            <input type="hidden" name="_back" value="<?= e($back) ?>">
            <input type="hidden" name="result" value="paid">
            <input class="input input--sm" type="text" name="reference" maxlength="255" placeholder="Chứng từ / mã tham chiếu (nếu có)" aria-label="Chứng từ hoặc mã tham chiếu của khoản <?= e($refund->code) ?>">
            <button type="submit" class="btn btn--sm btn--primary"><i class="fa-solid fa-circle-check"></i> Đã chi</button>
        </form>
        <form method="post" action="<?= e($action) ?>" class="inline-form"
              data-confirm="Xác nhận CHƯA CHI khoản hoàn <?= e($label) ?>? Khoản giữ sẽ bị huỷ và trả lại hạn mức hoàn của đơn."
              data-confirm-label="Chưa chi">
            <?= csrf_field() ?>
            <input type="hidden" name="_back" value="<?= e($back) ?>">
            <input type="hidden" name="result" value="unpaid">
            <button type="submit" class="btn btn--sm">Chưa chi</button>
        </form>
        <?php if ($refund->status === App\Models\Refund::STATUS_HELD): ?>
            <form method="post" action="<?= e($action) ?>" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="_back" value="<?= e($back) ?>">
                <input type="hidden" name="result" value="unknown">
                <button type="submit" class="btn btn--sm" title="Chưa rõ tiền đã tới khách chưa: chuyển sang Chờ đối soát, không chi lại">Chưa rõ</button>
            </form>
        <?php endif ?>
    </div>
    <?php if ($refund->status === App\Models\Refund::STATUS_RECONCILE): ?>
        <p class="field__hint">Đang chờ đối soát: không chi lại. Đối soát xong bấm "Đã chi" hoặc "Chưa chi".</p>
    <?php endif ?>
<?php endif ?>
