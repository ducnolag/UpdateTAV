<?php
/**
 * Thống kê doanh thu. Biểu đồ vẽ bằng SVG ngay trong trang (không dùng thư viện), kèm bảng số liệu để đọc thay biểu đồ.
 *
 * @var string $from
 * @var string $to
 * @var array<int, App\Models\SalesChannel> $channels
 * @var array<string, array> $days        'Y-m-d' => orders, revenue, fee, channels[id => orders, revenue, fee, source]
 * @var array<int, array>    $perChannel  id kênh => orders, revenue, fee, net, summary_days, detail_days
 * @var array $total          orders, revenue, fee, net
 * @var int   $average        giá trị đơn trung bình
 * @var array[] $topByQuantity name, quantity, revenue
 * @var array[] $topByRevenue
 * @var array[] $payments     label, orders, revenue
 * @var array $cancel         recorded, cancelled, rate
 * @var bool  $hasData
 * @var array $revenue      before, refunded, after: doanh thu trước hoàn, đã hoàn, sau hoàn (D-89)
 * @var array $cost         missing (số món chưa khai báo định mức), cogs (?int), gross (?int), summary_revenue
 * @var bool  $clamped      khoảng ngày đã chọn dài quá mức tối đa nên bị cắt bớt
 * @var int   $maxDays      số ngày tối đa của một khoảng
 * @var int   $topLimit     số món của bảng bán chạy
 * @var bool  $loadError    true: không tải được số liệu (khi đó chỉ có $from, $to)
 */
if (!empty($loadError)): ?>
<div class="page-head">
    <div>
        <h2>Thống kê</h2>
        <p>Từ <?= e(date('d/m/Y', strtotime($from))) ?> đến <?= e(date('d/m/Y', strtotime($to))) ?></p>
    </div>
</div>
<div class="alert alert--error" role="alert">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <span>Không tải được số liệu. Hãy thử lại.</span>
</div>
<p><a class="btn btn--primary" href="/admin/thong-ke?tu=<?= e($from) ?>&amp;den=<?= e($to) ?>"><i class="fa-solid fa-rotate-right"></i> Thử lại</a></p>
<?php return; endif;

$n    = function (int $value): string { return number_format($value, 0, ',', '.'); };
$date = function (string $d): string { return date('d/m/Y', strtotime($d)); };

// Màu theo kênh, gán cố định theo thứ tự kênh (không đổi khi lọc ngày): bảng màu phân loại đã kiểm tra cho người mù màu
$palette = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#6250d6', '#e34948'];
$colors  = [];
foreach (array_keys($channels) as $i => $id) {
    $colors[$id] = $palette[$i % count($palette)];
}
// Chỉ vẽ và chú thích các kênh có số liệu trong khoảng đang xem
$shown = array_filter($channels, function ($c) use ($perChannel): bool {
    return $perChannel[$c->id]['orders'] > 0 || $perChannel[$c->id]['revenue'] > 0;
});

// ----- Hình học của biểu đồ cột chồng: doanh thu theo ngày, chia theo kênh -----
$W = 960; $H = 300; $left = 58; $right = 10; $top = 14; $bottom = 30;
$plotW = $W - $left - $right;
$plotH = $H - $top - $bottom;
$count = count($days);
$band  = $plotW / max(1, $count);
$barW  = max(2, min(24, $band - 2));

$maxDay = 0;
foreach ($days as $row) {
    $maxDay = max($maxDay, $row['revenue']);
}
// Trục tung: 4 khoảng với bước tròn (1, 2, 2.5, 5 x 10^k)
$step = 1;
if ($maxDay > 0) {
    $raw   = $maxDay / 4;
    $power = pow(10, floor(log10($raw)));
    foreach ([1, 2, 2.5, 5, 10] as $m) {
        if ($m * $power >= $raw) {
            $step = (int) ceil($m * $power);
            break;
        }
    }
}
$axisMax = max(1, $step * 4);
$y       = function (float $value) use ($top, $plotH, $axisMax): float { return $top + $plotH - $value / $axisMax * $plotH; };
$short   = function (int $value): string {
    if ($value >= 1000000) {
        return rtrim(rtrim(number_format($value / 1000000, 1, ',', ''), '0'), ',') . ' tr';
    }
    return $value >= 1000 ? number_format($value / 1000, 0, ',', '.') . 'k' : (string) $value;
};
$labelEvery = max(1, (int) ceil($count / 12));
$f = function (float $v): string { return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'); };

$barMax = function (array $rows, string $key): int {
    $max = 0;
    foreach ($rows as $row) {
        $max = max($max, $row[$key]);
    }
    return max(1, $max);
};
?>
<div class="page-head">
    <div>
        <h2>Thống kê</h2>
        <p>Từ <?= e($date($from)) ?> đến <?= e($date($to)) ?> (<?= e($count) ?> ngày)</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/thong-ke/xuat-csv?tu=<?= e($from) ?>&amp;den=<?= e($to) ?>" data-export><i class="fa-solid fa-file-csv"></i> Xuất CSV</a>
    </div>
</div>

<form class="toolbar" method="get" action="/admin/thong-ke">
    <div class="field">
        <label for="statsFrom">Từ ngày</label>
        <input class="input" type="date" id="statsFrom" name="tu" value="<?= e($from) ?>" required>
    </div>
    <div class="field">
        <label for="statsTo">Đến ngày</label>
        <input class="input" type="date" id="statsTo" name="den" value="<?= e($to) ?>" required>
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-filter"></i> Xem</button>
    <?php
    $today = date('Y-m-d');
    $defaultDays = App\Services\System\AdminStatsService::defaultDays();
    $quick = [
        'Hôm nay'  => [$today, $today],
        '7 ngày'   => [date('Y-m-d', strtotime('-6 days')), $today],
        $defaultDays . ' ngày' => [date('Y-m-d', strtotime('-' . ($defaultDays - 1) . ' days')), $today],
        'Tháng này' => [date('Y-m-01'), $today],
    ];
    ?>
    <?php foreach ($quick as $label => [$qFrom, $qTo]): ?>
        <a class="btn<?= $qFrom === $from && $qTo === $to ? ' is-current' : '' ?>" href="/admin/thong-ke?tu=<?= e($qFrom) ?>&amp;den=<?= e($qTo) ?>"><?= e($label) ?></a>
    <?php endforeach ?>
</form>

<?php if ($clamped): ?>
    <div class="alert alert--warn" role="status">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span>Khoảng ngày tối đa là <?= e($maxDays) ?> ngày. Đang hiển thị <?= e($maxDays) ?> ngày gần nhất tính đến <?= e($date($to)) ?>.</span>
    </div>
<?php endif ?>

<?php if (!$hasData): ?>
    <div class="card">
        <div class="empty">
            <i class="fa-solid fa-chart-column"></i>
            <p>Chưa có đơn hàng hay tổng kết sàn nào trong khoảng ngày này.</p>
            <a class="btn" href="/admin/tong-ket-san">Nhập tổng kết sàn</a>
        </div>
    </div>
<?php else: ?>

<div class="stat-grid">
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-coins"></i></span>
        <span><span class="stat__value stat__value--money"><?= e(money($revenue['before'])) ?></span><span class="stat__label">Doanh thu trước hoàn</span>
            <span class="stat__sub"><?= e($n($total['orders'])) ?> đơn hoàn tất</span></span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-rotate-left"></i></span>
        <span><span class="stat__value stat__value--money"><?= e(money($revenue['refunded'])) ?></span><span class="stat__label">Đã hoàn</span>
            <span class="stat__sub">Khoản đã hoàn của chính các đơn hoàn tất này</span></span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-wallet"></i></span>
        <span><span class="stat__value stat__value--money"><?= e(money($revenue['after'])) ?></span><span class="stat__label">Doanh thu sau hoàn</span>
            <span class="stat__sub">Trước hoàn − đã hoàn</span></span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-boxes-stacked"></i></span>
        <?php if ($cost['cogs'] === null): ?>
            <span><span class="stat__value">Chưa đủ dữ liệu</span><span class="stat__label">Giá vốn</span>
                <span class="stat__sub"><?= e($n($cost['missing'])) ?> món chưa khai báo định mức</span></span>
        <?php else: ?>
            <span><span class="stat__value stat__value--money"><?= e(money($cost['cogs'])) ?></span><span class="stat__label">Giá vốn</span>
                <span class="stat__sub">Số lượng bán × giá vốn món lúc bán</span></span>
        <?php endif ?>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-scale-balanced"></i></span>
        <?php if ($cost['gross'] === null): ?>
            <span><span class="stat__value">Chưa đủ dữ liệu</span><span class="stat__label">Lãi gộp ước tính</span>
                <span class="stat__sub"><?= e($n($cost['missing'])) ?> món chưa khai báo định mức</span></span>
        <?php else: ?>
            <span><span class="stat__value stat__value--money"><?= ($cost['gross'] < 0 ? '−' : '') . e(money(abs($cost['gross']))) ?></span><span class="stat__label">Lãi gộp ước tính</span>
                <span class="stat__sub">Doanh thu sau hoàn − giá vốn</span></span>
        <?php endif ?>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-percent"></i></span>
        <span><span class="stat__value stat__value--money"><?= e(money($total['fee'])) ?></span><span class="stat__label">Phí sàn và khấu trừ</span>
            <span class="stat__sub"><?= $total['revenue'] > 0 ? e(number_format($total['fee'] * 100 / $total['revenue'], 1, ',', '.')) . '% doanh thu' : '—' ?></span></span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-sack-dollar"></i></span>
        <span><span class="stat__value stat__value--money"><?= e(money($total['net'])) ?></span><span class="stat__label">Tiền thực nhận</span>
            <span class="stat__sub">Sau khi trừ phí sàn</span></span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-receipt"></i></span>
        <span><span class="stat__value stat__value--money"><?= e(money($average)) ?></span><span class="stat__label">Giá trị đơn trung bình</span></span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-ban"></i></span>
        <span><span class="stat__value"><?= e($n($cancel['cancelled'])) ?></span><span class="stat__label">Đơn bị huỷ</span>
            <span class="stat__sub">Tỉ lệ huỷ <?= e(number_format($cancel['rate'], 1, ',', '.')) ?>% trên <?= e($n($cancel['recorded'])) ?> đơn đặt trong khoảng</span></span>
    </div>
</div>

<div class="card">
    <div class="card__head">
        <div>
            <h3>Doanh thu theo ngày, chia theo kênh</h3>
            <p>Mỗi cột là một ngày; rê chuột vào cột để xem số của từng kênh.</p>
        </div>
        <?php if ($shown): ?>
            <div class="legend">
                <?php foreach ($shown as $channel): ?>
                    <span><i class="swatch" style="background:<?= e($colors[$channel->id]) ?>"></i> <?= e($channel->name) ?></span>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
    <div class="card__body">
        <?php if ($maxDay === 0): ?>
            <p class="muted">Không có doanh thu trong khoảng ngày này.</p>
        <?php else: ?>
            <div class="chart" id="revenueChart">
                <svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-labelledby="revenueChartTitle" preserveAspectRatio="xMidYMid meet">
                    <title id="revenueChartTitle">Biểu đồ cột doanh thu theo ngày từ <?= e($date($from)) ?> đến <?= e($date($to)) ?>, chia theo kênh bán. Số liệu chi tiết có trong bảng bên dưới.</title>
                    <?php for ($i = 0; $i <= 4; $i++): ?>
                        <?php $gy = $f($y($step * $i)); ?>
                        <line class="chart__grid<?= $i === 0 ? ' chart__grid--base' : '' ?>" x1="<?= $left ?>" x2="<?= $W - $right ?>" y1="<?= $gy ?>" y2="<?= $gy ?>"/>
                        <text class="chart__tick" x="<?= $left - 8 ?>" y="<?= $gy ?>" dy="0.32em" text-anchor="end"><?= e($short($step * $i)) ?></text>
                    <?php endfor ?>

                    <?php $index = 0; ?>
                    <?php foreach ($days as $day => $row): ?>
                        <?php
                        $cx   = $left + $band * $index + $band / 2;
                        $x0   = $cx - $barW / 2;
                        $tip  = [date('d/m/Y', strtotime($day)) . ': ' . money($row['revenue']) . ' - ' . $row['orders'] . ' đơn'];
                        $base = 0;
                        $segments = [];
                        foreach ($shown as $channel) {
                            $part = $row['channels'][$channel->id] ?? null;
                            if ($part === null || $part['revenue'] <= 0) {
                                continue;
                            }
                            $segments[] = [$channel->id, $base, $base + $part['revenue']];
                            $base      += $part['revenue'];
                            $tip[]      = $channel->name . ': ' . money($part['revenue']) . ' (' . $part['orders'] . ' đơn)';
                        }
                        ?>
                        <g class="chart__day" data-tip="<?= e(implode("\n", $tip)) ?>" tabindex="<?= $row['revenue'] > 0 ? '0' : '-1' ?>"
                           aria-label="<?= e(implode('; ', $tip)) ?>">
                            <rect class="chart__hit" x="<?= $f($left + $band * $index) ?>" y="<?= $top ?>" width="<?= $f($band) ?>" height="<?= $plotH ?>"/>
                            <?php foreach ($segments as $k => [$channelId, $v0, $v1]): ?>
                                <?php
                                $yTop    = $y($v1);
                                $yBottom = $y($v0);
                                // Khe 2px giữa các đoạn chồng nhau (trừ đoạn sát trục) để phân biệt bằng khoảng trống thay vì viền
                                if ($k > 0 && $yBottom - $yTop > 4) {
                                    $yBottom -= 2;
                                }
                                $h      = max(1, $yBottom - $yTop);
                                $isTop  = $k === count($segments) - 1;
                                $r      = $isTop ? min(4, $barW / 2, $h) : 0;
                                ?>
                                <?php if ($r > 0): ?>
                                    <path fill="<?= e($colors[$channelId]) ?>" d="M<?= $f($x0) ?>,<?= $f($yTop + $h) ?> V<?= $f($yTop + $r) ?> Q<?= $f($x0) ?>,<?= $f($yTop) ?> <?= $f($x0 + $r) ?>,<?= $f($yTop) ?> H<?= $f($x0 + $barW - $r) ?> Q<?= $f($x0 + $barW) ?>,<?= $f($yTop) ?> <?= $f($x0 + $barW) ?>,<?= $f($yTop + $r) ?> V<?= $f($yTop + $h) ?> Z"/>
                                <?php else: ?>
                                    <rect fill="<?= e($colors[$channelId]) ?>" x="<?= $f($x0) ?>" y="<?= $f($yTop) ?>" width="<?= $f($barW) ?>" height="<?= $f($h) ?>"/>
                                <?php endif ?>
                            <?php endforeach ?>
                        </g>
                        <?php if ($index % $labelEvery === 0): ?>
                            <text class="chart__tick" x="<?= $f($cx) ?>" y="<?= $H - 10 ?>" text-anchor="middle"><?= e(date('d/m', strtotime($day))) ?></text>
                        <?php endif ?>
                        <?php $index++; ?>
                    <?php endforeach ?>
                </svg>
                <div class="chart__tip" id="chartTip" hidden></div>
            </div>
        <?php endif ?>

        <details class="data-table">
            <summary>Xem bảng số liệu theo ngày</summary>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Ngày</th>
                        <?php foreach ($shown as $channel): ?><th class="num"><?= e($channel->name) ?></th><?php endforeach ?>
                        <th class="num">Số đơn</th>
                        <th class="num">Doanh thu</th>
                        <th class="num">Phí sàn và khấu trừ</th>
                        <th class="num">Thực nhận</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach (array_reverse($days, true) as $day => $row): ?>
                        <tr>
                            <td class="nowrap"><?= e($date($day)) ?></td>
                            <?php foreach ($shown as $channel): ?>
                                <td class="num"><?= isset($row['channels'][$channel->id]) ? e($n($row['channels'][$channel->id]['revenue'])) : '—' ?></td>
                            <?php endforeach ?>
                            <td class="num"><?= e($n($row['orders'])) ?></td>
                            <td class="num"><?= e($n($row['revenue'])) ?></td>
                            <td class="num"><?= e($n($row['fee'])) ?></td>
                            <td class="num"><?= e($n($row['revenue'] - $row['fee'])) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </details>
    </div>
</div>

<div class="card">
    <div class="card__head"><h3>Theo kênh bán</h3></div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Kênh</th>
                <th class="num">Số đơn</th>
                <th class="num">Doanh thu</th>
                <th class="num">Phí sàn và khấu trừ</th>
                <th class="num">Thực nhận</th>
                <th class="num">Tỉ trọng</th>
                <th>Nguồn số liệu</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($channels as $channel): ?>
                <?php $c = $perChannel[$channel->id]; ?>
                <tr>
                    <td><i class="swatch" style="background:<?= e($colors[$channel->id]) ?>"></i> <?= e($channel->name) ?></td>
                    <td class="num"><?= e($n($c['orders'])) ?></td>
                    <td class="num"><?= e(money($c['revenue'])) ?></td>
                    <td class="num"><?= e(money($c['fee'])) ?></td>
                    <td class="num"><?= e(money($c['net'])) ?></td>
                    <td class="num"><?= $total['revenue'] > 0 ? e(number_format($c['revenue'] * 100 / $total['revenue'], 1, ',', '.')) . '%' : '—' ?></td>
                    <td>
                        <?php if (!$channel->isPlatform()): ?>
                            <small>Đơn hoàn tất</small>
                        <?php elseif ($c['summary_days'] + $c['detail_days'] === 0): ?>
                            <small>Chưa có số liệu</small>
                        <?php else: ?>
                            <?php
                            $sources = [];
                            if ($c['summary_days'] > 0) {
                                $sources[] = $c['summary_days'] . ' ngày theo tổng kết';
                            }
                            if ($c['detail_days'] > 0) {
                                $sources[] = $c['detail_days'] . ' ngày theo đơn ghi chi tiết';
                            }
                            ?>
                            <small><?= e(implode(', ', $sources)) ?></small>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
            <tfoot>
            <tr>
                <th scope="row">Tổng</th>
                <td class="num"><strong><?= e($n($total['orders'])) ?></strong></td>
                <td class="num"><strong><?= e(money($total['revenue'])) ?></strong></td>
                <td class="num"><strong><?= e(money($total['fee'])) ?></strong></td>
                <td class="num"><strong><?= e(money($total['net'])) ?></strong></td>
                <td class="num">100%</td>
                <td></td>
            </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="stats-two">
    <?php foreach ([['Món bán chạy theo số lượng', $topByQuantity, 'quantity'], ['Món có doanh thu cao nhất', $topByRevenue, 'revenue']] as [$heading, $list, $key]): ?>
        <div class="card">
            <div class="card__head"><h3><?= e($heading) ?></h3></div>
            <div class="card__body">
                <?php if (!$list): ?>
                    <p class="muted">Chưa có đơn hoàn tất nào được ghi chi tiết trong khoảng ngày này.</p>
                <?php else: ?>
                    <?php $max = $barMax($list, $key); ?>
                    <ol class="bar-list">
                        <?php foreach ($list as $item): ?>
                            <li>
                                <span class="bar-list__name"><?= e($item['name']) ?></span>
                                <span class="bar-list__value">
                                    <?= $key === 'quantity' ? e($n($item['quantity'])) . ' phần' : e(money($item['revenue'])) ?>
                                    <small><?= $key === 'quantity' ? e(money($item['revenue'])) : e($n($item['quantity'])) . ' phần' ?></small>
                                </span>
                                <span class="bar-list__track"><span class="bar-list__bar" style="width:<?= e($f(max(1, $item[$key] * 100 / $max))) ?>%"></span></span>
                            </li>
                        <?php endforeach ?>
                    </ol>
                <?php endif ?>
            </div>
        </div>
    <?php endforeach ?>
</div>

<div class="card">
    <div class="card__head"><h3>Theo phương thức thanh toán</h3></div>
    <div class="card__body">
        <?php if (!$payments): ?>
            <p class="muted">Chưa có đơn hoàn tất nào trong khoảng ngày này.</p>
        <?php else: ?>
            <?php $max = $barMax($payments, 'revenue'); ?>
            <ol class="bar-list bar-list--plain">
                <?php foreach ($payments as $item): ?>
                    <li>
                        <span class="bar-list__name"><?= e($item['label']) ?></span>
                        <span class="bar-list__value">
                            <?= e(money($item['revenue'])) ?>
                            <small><?= e($n($item['orders'])) ?> đơn · <?= $total['revenue'] > 0 ? e(number_format($item['revenue'] * 100 / $total['revenue'], 1, ',', '.')) : '0' ?>%</small>
                        </span>
                        <span class="bar-list__track"><span class="bar-list__bar" style="width:<?= e($f(max(1, $item['revenue'] * 100 / $max))) ?>%"></span></span>
                    </li>
                <?php endforeach ?>
            </ol>
        <?php endif ?>
    </div>
</div>
<?php if ($cost['missing'] > 0 || $cost['summary_revenue'] > 0): ?>
    <div class="alert alert--warn" id="costStats" role="status">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span>
            <?php if ($cost['missing'] > 0): ?>
                Giá vốn và lãi gộp <strong>chưa đủ dữ liệu</strong>: <?= e($n($cost['missing'])) ?> món đã bán trong khoảng này chưa khai báo định mức.
                <a href="/admin/kho/dinh-muc">Khai báo định mức món</a> để tính được giá vốn.
            <?php endif ?>
            <?php if ($cost['summary_revenue'] > 0): ?>
                Doanh thu sàn lấy từ tổng kết ngày (<?= e(money($cost['summary_revenue'])) ?>) không có danh sách món nên chưa có giá vốn tương ứng.
            <?php endif ?>
        </span>
    </div>
<?php endif ?>
<?php endif ?>

<div class="alert alert--info">
    <i class="fa-solid fa-circle-info"></i>
    <span>
        <strong>Cách tính.</strong> Doanh thu trước hoàn là số tiền khách đã trả của các đơn hoàn tất (sau giảm giá), tính theo ngày đặt đơn.
        Đã hoàn là khoản đã hoàn của chính các đơn đó; không trừ khoản đang chờ hoàn và khoản hoàn của đơn huỷ.
        Lãi gộp ước tính = doanh thu sau hoàn − giá vốn (số lượng bán × giá vốn món lúc bán).
        Website và tại quầy: cộng các đơn đã <em>hoàn tất</em>.
        Các sàn: lấy <a href="/admin/tong-ket-san">tổng kết ngày</a> do chủ tiệm nhập; ngày nào một sàn chưa có tổng kết thì mới cộng các đơn sàn
        được ghi chi tiết ở màn hình Bán tại quầy của ngày đó - mỗi sàn mỗi ngày chỉ lấy một nguồn nên không bị đếm trùng.
        Món bán chạy chỉ tính được từ các đơn ghi chi tiết (tổng kết sàn không có danh sách món).
        Tỉ lệ huỷ = số đơn huỷ / tổng số đơn đặt trong khoảng × 100% (không gồm đơn sàn chỉ nhập qua tổng kết).
    </span>
</div>
