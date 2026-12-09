<?php
/**
 * Phiếu bàn giao tiền COD in khổ giấy nhiệt 80mm (UC-2.20). Trang đứng riêng (không có khung quản trị) và tự mở
 * hộp thoại in khi tải xong; thêm ?xem=1 vào URL để chỉ xem trên màn hình.
 *
 * @var array   $handover    phiếu: id, shipper_name, received_by_name, expected_amount, received_amount, difference, note, created_at
 * @var array[] $orders      các đơn của phiếu: code, receiver_name, amount, delivered_at
 * @var string  $shopTitle   tên tiệm in đầu phiếu (Settings 'receipt_title')
 * @var string  $shopPhones  các số điện thoại (Settings 'receipt_phones')
 */
// Số tiền trên phiếu: phân cách hàng nghìn bằng dấu phẩy, không kèm ký hiệu tiền (37,000)
$num = function (int $amount): string { return number_format($amount, 0, '.', ','); };
$difference = (int) $handover['difference'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Phiếu bàn giao COD #<?= e($handover['id']) ?></title>
    <link rel="icon" href="/assets/logo.svg">
    <link rel="stylesheet" href="/css/receipt.css">
</head>
<body>
<div class="rc-tools">
    <button type="button" onclick="window.print()">In phiếu</button>
    <a href="/admin/tien-cod?nguoi-giao=<?= e($handover['shipper_id']) ?>">Về trang Tiền COD</a>
</div>

<main class="rc">
    <header class="rc-head">
        <img class="rc-logo" src="/assets/logo.svg" alt="">
        <div class="rc-shop"><?= e(mb_strtoupper($shopTitle)) ?></div>
        <?php if ($shopPhones !== ''): ?><div class="rc-phones">SĐT: <?= e($shopPhones) ?></div><?php endif ?>
    </header>

    <h1 class="rc-title">PHIẾU BÀN GIAO TIỀN COD</h1>

    <div class="rc-info">
        <p><strong>Số phiếu:</strong> #<?= e($handover['id']) ?></p>
        <p><strong>Thời điểm:</strong> <?= e(date('d/m/Y H:i', strtotime($handover['created_at']))) ?></p>
        <p><strong>Người giao:</strong> <?= e($handover['shipper_name']) ?></p>
        <p><strong>Người nhận:</strong> <?= e($handover['received_by_name'] ?: 'Nhân viên') ?></p>
    </div>

    <table class="rc-totals">
        <?php foreach ($orders as $index => $row): ?>
            <tr>
                <td><?= e(($index + 1) . '. ' . $row['code']) ?></td>
                <td class="rc-num"><?= e($num((int) $row['amount'])) ?></td>
            </tr>
        <?php endforeach ?>
    </table>

    <table class="rc-totals">
        <tr>
            <td>Tổng phải nộp (<?= e(count($orders)) ?> đơn)</td>
            <td class="rc-num"><?= e($num((int) $handover['expected_amount'])) ?></td>
        </tr>
        <tr class="rc-grand">
            <td>Thực nhận</td>
            <td class="rc-num"><?= e($num((int) $handover['received_amount'])) ?></td>
        </tr>
        <tr>
            <td>Chênh lệch</td>
            <td class="rc-num"><?= $difference === 0 ? 'Đủ' : e(($difference < 0 ? 'Thiếu ' : 'Thừa ') . $num(abs($difference))) ?></td>
        </tr>
    </table>

    <?php if ($handover['note']): ?><p class="rc-words">Lý do chênh lệch: <?= e($handover['note']) ?></p><?php endif ?>

    <footer class="rc-foot">Người giao ký &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Người nhận ký<br><br><br></footer>
</main>

<script>
  // Tự mở hộp thoại in sau khi logo đã tải; ?xem=1 thì chỉ hiển thị
  if (!/[?&]xem=1/.test(location.search)) {
    window.addEventListener('load', function () { window.print(); });
  }
</script>
</body>
</html>
