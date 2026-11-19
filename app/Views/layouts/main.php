<?php
use App\Core\View;

/** @var string $content  HTML của view, đã chạy xong trước layout */

// Các trang chưa chuyển sang bộ icon SVG (thanh toán, đơn hàng...) vẫn viết <i class="fa-...">:
// chỉ những trang đó mới phải tải Font Awesome, và chỉ một phiên bản.
$needsLegacyIcons = (bool) preg_match('/<i\s[^>]*class="[^"]*\bfa[srb]?\b/', $content);
$meta = page_meta();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<?php View::partial('partials/head', ['title' => $title ?? null, 'needsLegacyIcons' => $needsLegacyIcons]) ?>
</head>
<body class="<?= e($meta['bodyClass'] ?? '') ?>">
<?php View::partial('partials/header') ?>
<main id="main" tabindex="-1">
<?= $content ?>
</main>
<?php View::partial('partials/footer') ?>
</body>
</html>
