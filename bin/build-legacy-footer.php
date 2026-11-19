<?php
// Sinh lại bản footer tĩnh cho các trang cũ trong public/page từ view partials/footer.php.
// Chạy sau mỗi lần sửa footer:  php bin/build-legacy-footer.php
require dirname(__DIR__) . '/app/bootstrap.php';

ob_start();
App\Core\View::partial('partials/footer');
$html = ob_get_clean();

$target = BASE_PATH . '/public/src/components/footer.html';
file_put_contents($target, "<!-- File sinh tự động từ app/Views/partials/footer.php (php bin/build-legacy-footer.php). Đừng sửa tay. -->\n" . $html);
echo "Đã ghi $target\n";
