<?php
$themeTabGroups = App\Services\Promotion\ThemeRegistry::groups();
?>
<nav class="tabs" aria-label="Các phần giao diện website">
    <?php foreach ($themeTabGroups as $slug => $info): ?>
        <a class="tabs__item<?= $themeTab === $slug ? ' is-active' : '' ?>" href="/admin/giao-dien?<?= e(http_build_query(['nhom' => $slug])) ?>"<?= $themeTab === $slug ? ' aria-current="page"' : '' ?>><i class="fa-solid <?= e($info['icon']) ?>"></i> <?= e($info['label']) ?></a>
    <?php endforeach ?>
    <a class="tabs__item<?= $themeTab === 'posts' ? ' is-active' : '' ?>" href="/admin/tin-tuc"<?= $themeTab === 'posts' ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-newspaper"></i> Tin tức</a>
    <a class="tabs__item<?= $themeTab === 'pages' ? ' is-active' : '' ?>" href="/admin/trang-thong-tin"<?= $themeTab === 'pages' ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-file-lines"></i> Trang thông tin</a>
</nav>
