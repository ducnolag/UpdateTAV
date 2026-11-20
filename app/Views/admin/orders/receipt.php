<?php
/**
 * Hoá đơn in khổ giấy nhiệt 80mm, bố cục theo mẫu hoá đơn giấy của tiệm. Trang đứng riêng (không có khung quản trị)
 * và tự mở hộp thoại in khi tải xong; thêm ?xem=1 vào URL để chỉ xem trên màn hình.
 *
 * @var App\Models\Order       $order  kèm tên nhân viên
 * @var App\Models\OrderItem[] $items
 * @var string $title   tên tiệm in đầu hoá đơn (Settings 'receipt_title')
 * @var string $phones  các số điện thoại (Settings 'receipt_phones')
 * @var string $footer  lời chào cuối hoá đơn (Settings 'receipt_footer')
 * @var string $words   tổng tiền viết bằng chữ
 */
// Số tiền trên hoá đơn: phân cách hàng nghìn bằng dấu phẩy, không kèm ký hiệu tiền (37,000)
$num = function (int $amount): string { return number_format($amount, 0, '.', ','); };

// Chỉ in các dòng giảm giá / phí khác 0
$adjustments = array_filter([
    'Giảm giá'           => -$order->discountTotal(),
    'Phí giao hàng'      => $order->shippingFee,
    'Giảm phí giao hàng' => -$order->shippingDiscount,
]);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Hoá đơn <?= e($order->code) ?></title>
    <link rel="icon" href="/assets/logo.svg">
    <link rel="stylesheet" href="/css/receipt.css">
</head>
<body>
<div class="rc-tools">
    <button type="button" onclick="window.print()">In hoá đơn</button>
    <a href="/admin/don-hang/<?= e($order->id) ?>">Xem đơn <?= e($order->code) ?></a>
</div>

<main class="rc">
    <header class="rc-head">
        <img class="rc-logo" src="/assets/logo.svg" alt="">
        <div class="rc-shop"><?= e(mb_strtoupper($title)) ?></div>
        <?php if ($phones !== ''): ?><div class="rc-phones">SĐT: <?= e($phones) ?></div><?php endif ?>
    </header>

    <h1 class="rc-title">ĐƠN BÁN HÀNG</h1>

    <div class="rc-info">
        <p><strong>Khách hàng:</strong> <?= e($order->receiverName ?: 'Khách lẻ') ?></p>
        <p><strong>Nhân viên:</strong> <?= e($order->staffName ?: 'Nhân viên') ?></p>
        <p><strong>Ngày bán:</strong> <?= e(date('d/m/Y H:i', strtotime($order->createdAt))) ?></p>
        <p><strong>Thanh toán:</strong> <?= e($order->paymentMethodLabel()) ?></p>
    </div>

    <table class="rc-items">
        <thead>
        <tr>
            <th class="rc-name">Tên hàng hóa</th>
            <th>SL</th>
            <th>Đvt</th>
            <th>Giá</th>
            <th>T.Tiền</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $index => $item): ?>
            <tr>
                <td class="rc-name">
                    <?= e(($index + 1) . '. ' . $item->productName) ?>
                    <?php if ($item->detailText() !== ''): ?><span class="rc-opt"><?= e($item->detailText()) ?></span><?php endif ?>
                </td>
                <td class="rc-num"><?= e($item->quantity) ?></td>
                <td></td>
                <td class="rc-num"><?= e($num($item->unitPrice)) ?></td>
                <td class="rc-num"><?= e($num($item->lineTotal)) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>

    <table class="rc-totals">
        <tr>
            <td>Tổng tiền đơn hàng</td>
            <td class="rc-num"><?= e($num($order->subtotal)) ?></td>
        </tr>
        <?php foreach ($adjustments as $label => $amount): ?>
            <tr>
                <td><?= e($label) ?></td>
                <td class="rc-num"><?= $amount < 0 ? '-' : '' ?><?= e($num(abs($amount))) ?></td>
            </tr>
        <?php endforeach ?>
        <tr class="rc-grand">
            <td>Tổng phải trả</td>
            <td class="rc-num"><?= e($num($order->total)) ?></td>
        </tr>
    </table>

    <p class="rc-words"><?= e($words) ?></p>

    <?php if ($footer !== ''): ?><footer class="rc-foot"><?= e($footer) ?></footer><?php endif ?>
</main>

<script>
  // Tự mở hộp thoại in sau khi logo đã tải; ?xem=1 thì chỉ hiển thị
  if (!/[?&]xem=1/.test(location.search)) {
    window.addEventListener('load', function () { window.print(); });
  }
</script>
</body>
</html>
