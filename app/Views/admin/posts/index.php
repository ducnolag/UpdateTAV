<?php
use App\Core\View;

/**
 * @var App\Models\Post[] $posts
 * @var int    $total
 * @var int    $page
 * @var int    $totalPages
 * @var string $keyword
 * @var string $status '' | 'da-dang' | 'nhap'
 * @var string $now
 */
$query = array_filter(['q' => $keyword, 'trang-thai' => $status]);
$back  = '/admin/tin-tuc' . (($query || $page > 1) ? '?' . http_build_query($query + ($page > 1 ? ['trang' => $page] : [])) : '');
$tabs  = ['' => 'Tất cả', 'da-dang' => 'Đã đăng', 'hen-gio' => 'Hẹn giờ đăng', 'nhap' => 'Bản nháp'];
?>
<?php App\Core\View::partial('admin/partials/theme_tabs', ['themeTab' => 'posts']) ?>
<div class="page-head">
    <div>
        <h2>Tin tức</h2>
        <p>Bài viết hiện ở trang Tin tức và cuối trang chủ. Bài "Bản nháp" hoặc có thời điểm đăng trong tương lai thì khách chưa thấy.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/tin-tuc/them"><i class="fa-solid fa-plus"></i> Thêm bài viết</a>
    </div>
</div>

<nav class="tabs" aria-label="Lọc theo trạng thái">
    <?php foreach ($tabs as $code => $label): ?>
        <?php $tabQuery = array_filter(['q' => $keyword, 'trang-thai' => $code]); ?>
        <a class="tabs__item<?= $status === $code ? ' is-active' : '' ?>" href="/admin/tin-tuc<?= $tabQuery ? '?' . e(http_build_query($tabQuery)) : '' ?>"><?= e($label) ?></a>
    <?php endforeach ?>
</nav>

<form class="toolbar" method="get" action="/admin/tin-tuc">
    <?php if ($status !== ''): ?><input type="hidden" name="trang-thai" value="<?= e($status) ?>"><?php endif ?>
    <div class="field field--grow">
        <label for="q">Tìm kiếm</label>
        <input class="input" type="search" id="q" name="q" maxlength="100" placeholder="Tiêu đề hoặc chuyên mục" value="<?= e($keyword) ?>">
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-magnifying-glass"></i> Tìm</button>
    <?php if ($keyword !== ''): ?><a class="btn" href="/admin/tin-tuc<?= $status !== '' ? '?' . e(http_build_query(['trang-thai' => $status])) : '' ?>">Bỏ lọc</a><?php endif ?>
</form>

<div class="card">
    <?php if (!$posts): ?>
        <div class="empty">
            <i class="fa-solid fa-newspaper"></i>
            <p><?= $keyword !== '' || $status !== '' ? 'Không có bài viết nào khớp bộ lọc.' : 'Chưa có bài viết nào.' ?></p>
            <a class="btn btn--primary" href="/admin/tin-tuc/them">Thêm bài viết</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Bài viết</th>
                    <th>Chuyên mục</th>
                    <th>Thời điểm đăng</th>
                    <th class="num">Bình luận</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($posts as $post): ?>
                    <?php
                    if (!$post->isPublished) {
                        [$label, $class] = ['Bản nháp', ''];
                    } elseif ($post->publishedAt > $now) {
                        [$label, $class] = ['Hẹn giờ · ' . date('H:i d/m', strtotime($post->publishedAt)), 'badge--blue'];
                    } else {
                        [$label, $class] = ['Đã đăng', 'badge--green'];
                    }
                    ?>
                    <tr>
                        <td>
                            <a class="table__title" href="/admin/tin-tuc/<?= e($post->id) ?>/sua"><?= e($post->title) ?></a>
                            <br><small class="muted">/tin-tuc/<?= e($post->slug) ?></small>
                        </td>
                        <td><?= e($post->category) ?></td>
                        <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($post->publishedAt))) ?></td>
                        <td class="num"><a href="/admin/binh-luan?<?= e(http_build_query(['loc' => 'tat-ca', 'q' => $post->title])) ?>"><?= e($post->commentCount) ?></a></td>
                        <td><span class="badge <?= e($class) ?>"><?= e($label) ?></span></td>
                        <td class="actions">
                            <?php if ($post->isPublished && $post->publishedAt <= $now): ?>
                                <a class="btn btn--sm" href="<?= e($post->url()) ?>" target="_blank" rel="noopener" title="Xem trên website"><i class="fa-solid fa-eye"></i></a>
                            <?php endif ?>
                            <form class="inline-form" method="post" action="/admin/tin-tuc/<?= e($post->id) ?>/dang"
                                  data-confirm="<?= $post->isPublished ? 'Ẩn' : 'Đăng' ?> bài &quot;<?= e($post->title) ?>&quot;?<?= $post->isPublished ? ' Khách mở bài sẽ thấy trang Không tìm thấy bài viết; bình luận vẫn được giữ.' : ($post->publishedAt > $now ? ' Bài sẽ tự hiện lúc ' . e(date('H:i d/m/Y', strtotime($post->publishedAt))) . '.' : ' Khách thấy bài ngay.') ?>" data-confirm-label="<?= $post->isPublished ? 'Ẩn bài' : 'Đăng bài' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <input type="hidden" name="published" value="<?= $post->isPublished ? '0' : '1' ?>">
                                <button type="submit" class="btn btn--sm"><?= $post->isPublished ? 'Ẩn' : 'Đăng' ?></button>
                            </form>
                            <a class="btn btn--sm" href="/admin/tin-tuc/<?= e($post->id) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                            <form class="inline-form" method="post" action="/admin/tin-tuc/<?= e($post->id) ?>/xoa"
                                  data-confirm="Xoá bài &quot;<?= e($post->title) ?>&quot; và toàn bộ bình luận của bài? Thao tác này không hoàn tác được."
                                  data-confirm-label="Xoá">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <button type="submit" class="btn btn--sm btn--danger" title="Xoá"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/tin-tuc', 'query' => $query, 'unit' => 'bài viết',
        ]) ?>
    </div>
</div>
