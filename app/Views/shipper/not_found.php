<?php
/**
 * Người giao mở đơn không được phân công cho mình (UC-2.18): "Không tìm thấy đơn."
 *
 * @var string $message
 */
?>
<div class="card">
    <div class="empty">
        <i class="fa-regular fa-circle-question"></i>
        <p><?= e($message) ?></p>
        <a class="btn" href="/giao-hang">Về trang Giao hàng</a>
    </div>
</div>
