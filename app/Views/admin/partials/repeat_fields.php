<?php
/**
 * Các ô lịch lặp dùng chung cho form mã giảm giá, khuyến mãi tự động và flash sale. Nạp sau form_helpers.php.
 *
 * @var array|null $schedule    lịch đang lưu (RecurringPromotionService::present()), null: không lặp
 * @var string     $repeatNote  câu giải thích lượt / suất của từng loại chương trình khi sang đợt mới
 */
$schedule   = $schedule ?? null;
$repeatUnit = $val('repeat_unit', $schedule['unit'] ?? '');
$missingDay = $val('repeat_missing_day', $schedule['missing_day'] ?? 'last');
?>
<div class="field field--full">
    <h3>Lịch lặp</h3>
    <p class="field__hint">Khung giờ bắt đầu – kết thúc ở trên là đợt đầu tiên. Hết đợt, chương trình tự mở đợt kế tiếp với cùng thời lượng. <?= e($repeatNote) ?></p>
    <?php if ($schedule !== null): ?>
        <p class="alert alert--info">
            Đang <?= e(mb_strtolower(mb_substr($schedule['text'], 0, 1)) . mb_substr($schedule['text'], 1)) ?>; đang ở đợt thứ <?= e($schedule['index'] + 1) ?>.
            <?php if ($schedule['upcoming']): ?>
                Các đợt sắp tới: <?= e(implode('; ', $schedule['upcoming'])) ?>.
            <?php endif ?>
            Lưu form này thì đợt đang hiện ở trên trở thành đợt đầu tiên của lịch.
        </p>
    <?php endif ?>
</div>
<div class="field">
    <label for="repeat_unit">Lặp lại</label>
    <select class="select" id="repeat_unit" name="repeat_unit" data-toggle-group="repeat">
        <option value="" <?= $repeatUnit === '' ? 'selected' : '' ?>>Không lặp</option>
        <option value="day" <?= $repeatUnit === 'day' ? 'selected' : '' ?>>Theo ngày</option>
        <option value="week" <?= $repeatUnit === 'week' ? 'selected' : '' ?>>Theo tuần (cùng thứ trong tuần)</option>
        <option value="month" <?= $repeatUnit === 'month' ? 'selected' : '' ?>>Theo tháng (cùng ngày trong tháng)</option>
    </select>
</div>
<div class="field" data-toggle-for="repeat" data-toggle-values="day,week,month">
    <label for="repeat_interval" data-label-for="repeat"
           data-label-day="Lặp sau mỗi bao nhiêu ngày" data-label-week="Lặp sau mỗi bao nhiêu tuần"
           data-label-month="Lặp sau mỗi bao nhiêu tháng">Khoảng lặp</label>
    <input class="input input--num" type="number" id="repeat_interval" name="repeat_interval" min="1"
           max="<?= e(App\Services\Promotion\RecurringSchedule::MAX_INTERVAL) ?>" step="1"
           value="<?= e($val('repeat_interval', $schedule['interval'] ?? 1)) ?>">
    <span class="field__hint">1 là hằng ngày / hằng tuần / hằng tháng. Mỗi đợt không được dài hơn khoảng cách giữa hai đợt.</span>
</div>
<div class="field" data-toggle-for="repeat" data-toggle-values="month">
    <label for="repeat_missing_day">Tháng không có ngày đó</label>
    <select class="select" id="repeat_missing_day" name="repeat_missing_day">
        <option value="last" <?= $missingDay !== 'skip' ? 'selected' : '' ?>>Chạy vào ngày cuối tháng</option>
        <option value="skip" <?= $missingDay === 'skip' ? 'selected' : '' ?>>Bỏ qua tháng đó</option>
    </select>
    <span class="field__hint">Ví dụ đợt đầu ngày 31: tháng 4 chỉ có 30 ngày.</span>
</div>
<div class="field" data-toggle-for="repeat" data-toggle-values="day,week,month">
    <label for="repeat_until">Dừng lặp sau ngày</label>
    <input class="input" type="date" id="repeat_until" name="repeat_until"
           value="<?= e($val('repeat_until', $schedule['until'] ?? '')) ?>">
    <span class="field__hint">Không mở đợt nào bắt đầu sau ngày này. Để trống: lặp đến khi tắt lịch.</span>
</div>
