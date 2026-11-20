<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Đã có lỗi xảy ra | <?= e(shop_info()['name']) ?></title>
<link rel="icon" href="<?= e(theme_img('brand.favicon')) ?>" type="<?= e(theme_img_type('brand.favicon')) ?>">
<link rel="stylesheet" href="/css/base.css">
<link rel="stylesheet" href="/css/content.css">
</head>
<body>
<main class="wrap error-page">
  <img src="<?= e(theme_img('brand.logo')) ?>" alt="<?= e(shop_info()['name']) ?>" <?= theme_img_attrs('brand.logo', 160, 55) ?>>
  <h1 class="h1">Đã có lỗi xảy ra</h1>
  <p class="lead">Hệ thống đang gặp sự cố, bạn thử lại sau ít phút nhé. Cần đặt gấp, bạn gọi tiệm.</p>
  <p class="error-page__links"><a class="btn" href="/">Về trang chủ</a></p>
</main>
</body>
</html>
