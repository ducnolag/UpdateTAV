<?php
/**
 * Trang Khuyến mãi: chương trình tự áp dụng và mã giảm giá ĐANG CHẠY, đọc từ CSDL (OfferService),
 * nên luôn khớp với cách tính tiền lúc đặt hàng. Ảnh minh hoạ là ảnh có sẵn của trang khuyến mãi cũ.
 *
 * @var array  $coupons    OfferService::coupons()
 * @var array  $promotions OfferService::promotions()
 * @var string $phone
 */
use App\Core\View;

$dateLabel = function (string $value): string { return date('d/m/Y', strtotime($value)); };
?>
<link rel="stylesheet" href="/src/css/layouts/breadcrumb.css">
<link rel="stylesheet" href="<?= e(asset('/css/content/promotion.css')) ?>">

<div class="promo-banner-area">
    <img src="/uploads/promotions/banner/Design2.png" alt="Săn deal hời - Ăn thả ga" class="promo-banner-img">
</div>

<div class="container">
    <?php View::partial('partials/breadcrumb', ['items' => [['name' => 'Chương trình khuyến mãi']]]) ?>

    <!-- --- HEAD--- -->
    <div class="page-header">
        <h1 class="page-title">Săn Deal Hời - Ăn Thả Ga</h1>
        <p class="page-desc">Tổng hợp tất cả chương trình khuyến mãi và mã giảm giá đang hoạt động.</p>
    </div>

    <?php if (!$promotions && !$coupons): ?>
        <p class="page-desc" style="text-align:center; margin-bottom:40px;">
            Hiện tiệm chưa có chương trình khuyến mãi nào đang chạy. Bạn quay lại sau nhé, hoặc gọi
            <a href="tel:<?= e($phone) ?>"><?= e($phone) ?></a> để được tư vấn.
        </p>
    <?php endif ?>

    <?php if ($promotions): ?>
    <!-- --- Chương Trình Tự Động --- -->
    <h2 class="section-title"><i class="fas fa-bolt"></i> Chương Trình Tự Động</h2>
    <div class="promo-grid" id="program-container">
        <?php foreach ($promotions as $p): ?>
            <?php
            $terms = ($p['window'] !== null ? '- Khung giờ: ' . $p['window'] . ' hằng ngày.' : '- Áp dụng toàn thời gian.')
                . "\n- Tự động giảm khi đặt hàng trên website, không cần nhập mã."
                . "\n- Hạn chương trình: đến " . $dateLabel($p['endsAt']) . '.';
            ?>
            <div class="common-card type-program <?= $p['isNow'] ? 'active' : 'wait' ?>"
                 data-title="<?= e($p['name']) ?>"
                 data-detail="<?= e($p['summary']) ?>"
                 data-terms="<?= e($terms) ?>"
                 tabindex="0" role="button">

                <div class="cc-thumb">
                    <div class="cc-badge"><?= $p['isNow'] ? 'ĐANG DIỄN RA' : 'SẮP DIỄN RA' ?></div>
                    <?php if ($p['image'] !== null): ?>
                        <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
                    <?php endif ?>
                </div>
                <div class="cc-body">
                    <div class="cc-title"><?= e($p['name']) ?></div>
                    <div class="cc-desc"><?= e($p['summary']) ?></div>

                    <div class="cc-time"><i class="fas fa-clock"></i> <?= $p['window'] !== null ? e($p['window']) : 'Luôn hoạt động' ?></div>

                    <div class="card-footer">
                        <?php foreach ($p['links'] as $link): ?>
                            <a href="<?= e($link['url']) ?>" class="btn-action no-modal"><?= e(mb_strtoupper($link['label'])) ?></a>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
    <?php endif ?>

    <?php if ($coupons): ?>
    <!-- --- Kho Mã Giảm Giá --- -->
    <h2 class="section-title"><i class="fas fa-ticket-alt"></i> Kho Mã Giảm Giá</h2>
    <div class="promo-grid" id="voucher-container">
        <?php foreach ($coupons as $c): ?>
            <?php $terms = '- Mã: ' . $c['code'] . "\n- " . implode("\n- ", $c['conditions']) . '.'; ?>
            <div class="common-card type-voucher"
                 data-title="Mã <?= e($c['code']) ?>"
                 data-detail="<?= e($c['description'] !== '' ? $c['description'] : $c['title']) ?>"
                 data-terms="<?= e($terms) ?>"
                 tabindex="0" role="button">

                <div class="cc-thumb">
                    <div class="cc-badge"><?= e(mb_strtoupper($c['title'])) ?></div>
                    <?php if ($c['image'] !== null): ?>
                        <img src="<?= e($c['image']) ?>" alt="<?= e($c['code']) ?>" loading="lazy">
                    <?php endif ?>
                </div>
                <div class="cc-body">
                    <div class="cc-title"><?= e($c['description'] !== '' ? $c['description'] : $c['title']) ?></div>
                    <div class="cc-desc">
                        <?php foreach ($c['conditions'] as $condition): ?>
                            <?= e($condition) ?>.<br>
                        <?php endforeach ?>
                    </div>
                    <div class="card-footer">
                        <div class="code-row">
                            <span class="code-val"><?= e($c['code']) ?></span>
                            <button type="button" class="btn-copy no-modal" data-copy-code="<?= e($c['code']) ?>">Lấy Mã</button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
    <?php endif ?>

    <p class="page-desc" style="text-align:center; margin:30px auto 40px;">
        Nhập mã ở bước thanh toán. <a href="/san-pham">Xem thực đơn và đặt món ngay</a>.
    </p>
</div>

<!-- --- popup chi tiet --- -->
<div class="modal-overlay" id="detailModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Chi Tiết Ưu Đãi</h3>
            <button type="button" class="modal-close" data-modal-close aria-label="Đóng" style="background:none;border:0;color:inherit"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">

            <div class="modal-banner" data-lightbox-open>
                <img id="modalImg" src="" alt="">
            </div>

            <div class="modal-desc-block">
                <h4>Nội dung chương trình</h4>
                <p id="modalDetailContent"></p>
            </div>
            <div class="modal-desc-block">
                <h4>Điều kiện áp dụng</h4>
                <p id="modalTermsContent" style="white-space: pre-line;"></p>
            </div>
        </div>
    </div>
</div>

<!-- --- Noi de xuat hien anh --- -->
<div class="lightbox-overlay" id="lightbox">
    <img src="" alt="" class="lightbox-img" id="lightboxImg">
</div>

<script src="<?= e(asset('/js/content/promotions.js')) ?>" defer></script>
