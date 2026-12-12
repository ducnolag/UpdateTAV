<?php
/**
 * Trang Khoá API (UC-7.8) kèm tài liệu Web API (UC-7.9).
 *
 * @var array[]               $keys     xem ApiKeyService::all(): id, name, key_prefix, scope_label, created_at, expires_at, last_used_at, revoked_at, state
 * @var array<string, string> $scopes   mã quyền => nhãn
 * @var array|null            $created  ['name', 'key']: khoá vừa tạo, chỉ có ở lần mở trang ngay sau khi tạo
 * @var int    $ttlDays       số ngày khoá có hiệu lực
 * @var int    $expiringDays  còn dưới số ngày này thì đánh dấu "Sắp hết hạn"
 * @var int    $rateLimit     số yêu cầu tối đa mỗi phút của một khoá
 * @var int    $pageSize      số dòng mỗi trang mặc định của API
 * @var int    $pageSizeMax   số dòng mỗi trang tối đa của API
 * @var string $apiBase       địa chỉ gốc của API, ví dụ https://tiem.vn/api/v1
 */
$time   = function (?string $value): string { return $value === null ? '' : date('d/m/Y H:i', strtotime($value)); };
$states = [
    'active'   => ['badge--green', 'Đang dùng'],
    'expiring' => ['badge--amber', 'Sắp hết hạn'],
    'expired'  => ['badge--red', 'Hết hạn'],
    'revoked'  => ['', 'Đã thu hồi'],
];
$orderStatuses = implode(', ', array_keys(App\Models\Order::STATUS_LABELS));
?>
<div class="page-head">
    <div>
        <h2>Khoá API</h2>
        <p>Cấp khoá cho ứng dụng ngoài đọc dữ liệu của tiệm qua Web API. Hệ thống chỉ lưu bản băm và 6 ký tự đầu để nhận diện, không lưu khoá gốc.</p>
    </div>
</div>

<?php if ($created !== null): ?>
    <div class="card key-once" id="khoa-moi">
        <div class="card__head">
            <div>
                <h3>Khoá của "<?= e($created['name']) ?>"</h3>
                <p><strong>Khoá chỉ hiện một lần duy nhất.</strong> Hãy chép ngay và đưa cho ứng dụng; rời trang này là không xem lại được, mất khoá thì phải tạo khoá mới.</p>
            </div>
        </div>
        <div class="card__body">
            <div class="key-once__row">
                <input class="input key-once__value" type="text" id="apiKeyValue" readonly value="<?= e($created['key']) ?>" aria-label="Khoá API vừa tạo">
                <button type="button" class="btn btn--primary" data-copy="#apiKeyValue"><i class="fa-solid fa-copy"></i> Chép khoá</button>
            </div>
        </div>
    </div>
<?php endif ?>

<form method="post" action="/admin/khoa-api" class="card" autocomplete="off" id="tao-khoa">
    <?= csrf_field() ?>
    <div class="card__head">
        <div>
            <h3>Tạo khoá</h3>
            <p>Khoá hết hạn sau <?= e($ttlDays) ?> ngày và không gia hạn được: muốn dùng tiếp thì tạo khoá mới, đưa cho ứng dụng rồi thu hồi khoá cũ.</p>
        </div>
    </div>
    <div class="card__body">
        <div class="form-grid">
            <div class="field">
                <label for="apiKeyName">Tên ứng dụng <span class="req">*</span></label>
                <input class="input" type="text" id="apiKeyName" name="name" minlength="2" maxlength="100" required
                       placeholder="Ví dụ: Màn hình bếp, Ứng dụng báo cáo" value="<?= e(old('name')) ?>">
            </div>
            <div class="field">
                <label for="apiKeyScope">Quyền <span class="req">*</span></label>
                <select class="select" id="apiKeyScope" name="scope" required>
                    <?php foreach ($scopes as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= old('scope') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
                <span class="field__hint">"Chỉ đọc thực đơn": chỉ gọi được các địa chỉ thực đơn. "Đọc đơn hàng": gọi được thực đơn, đơn hàng (không kèm thông tin cá nhân của khách) và thống kê doanh thu.</span>
            </div>
        </div>
    </div>
    <div class="card__foot">
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-key"></i> Tạo khoá</button>
    </div>
</form>

<div class="card">
    <div class="card__head"><h3>Danh sách khoá</h3></div>
    <?php if (!$keys): ?>
        <div class="empty">
            <i class="fa-solid fa-key"></i>
            <p>Chưa có khoá API nào.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Tên ứng dụng</th>
                    <th>Quyền</th>
                    <th>Ngày tạo</th>
                    <th>Lần dùng gần nhất</th>
                    <th>Ngày hết hạn</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($keys as $key): ?>
                    <?php [$badgeClass, $badgeLabel] = $states[$key['state']]; ?>
                    <tr>
                        <td>
                            <span class="table__title"><?= e($key['name']) ?></span>
                            <?php if ($key['key_prefix'] !== null): ?><br><small>Nhận diện: <code><?= e($key['key_prefix']) ?></code>...</small><?php else: ?><br><small class="muted">Khoá cũ, chưa có phần nhận diện</small><?php endif ?>
                            <?php if ($key['created_by_name'] !== null): ?><br><small>Người tạo: <?= e($key['created_by_name']) ?></small><?php endif ?>
                        </td>
                        <td><?= e($key['scope_label']) ?></td>
                        <td class="nowrap"><?= e($time($key['created_at'])) ?></td>
                        <td class="nowrap"><?= $key['last_used_at'] !== null ? e($time($key['last_used_at'])) : '<span class="muted">Chưa dùng</span>' ?></td>
                        <td class="nowrap"><?= e($time($key['expires_at'])) ?></td>
                        <td>
                            <span class="badge <?= e($badgeClass) ?>"><?= e($badgeLabel) ?></span>
                            <?php if ($key['state'] === 'revoked'): ?><br><small><?= e($time($key['revoked_at'])) ?></small><?php endif ?>
                        </td>
                        <td class="actions">
                            <?php if ($key['state'] !== 'revoked'): ?>
                                <form class="inline-form" method="post" action="/admin/khoa-api/<?= e($key['id']) ?>/thu-hoi"
                                      data-confirm="Thu hồi khoá của &quot;<?= e($key['name']) ?>&quot;? Khoá hết tác dụng ngay, ứng dụng đang dùng khoá này sẽ nhận lỗi 401."
                                      data-confirm-label="Thu hồi">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn--sm btn--danger"><i class="fa-solid fa-ban"></i> Thu hồi</button>
                                </form>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <small class="muted">Khoá còn dưới <?= e($expiringDays) ?> ngày được đánh dấu "Sắp hết hạn". Khoá "Hết hạn" hoặc "Đã thu hồi" gọi API sẽ nhận lỗi 401.</small>
    </div>
</div>

<div class="card" id="tai-lieu-api">
    <div class="card__head">
        <div>
            <h3>Tài liệu API</h3>
            <p>Gửi cho người viết ứng dụng ngoài. API chỉ đọc, chỉ nhận phương thức GET, trả JSON (UTF-8).</p>
        </div>
    </div>
    <div class="card__body api-doc">
        <h4 class="form-section">Cách gọi</h4>
        <p>Địa chỉ gốc: <code><?= e($apiBase) ?></code>. Mỗi yêu cầu gửi kèm header <code>Authorization: Bearer &lt;khoá&gt;</code>.
            Mỗi khoá gửi tối đa <strong><?= e($rateLimit) ?> yêu cầu mỗi phút</strong>.</p>
        <pre class="api-doc__code">curl -H "Authorization: Bearer &lt;khoá&gt;" "<?= e($apiBase) ?>/thuc-don?trang=1"</pre>
        <pre class="api-doc__code">curl -H "Authorization: Bearer &lt;khoá&gt;" "<?= e($apiBase) ?>/thong-ke/doanh-thu?tu=2026-12-01&amp;den=2026-12-31"</pre>

        <h4 class="form-section">Các địa chỉ</h4>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Địa chỉ</th><th>Quyền cần có</th><th>Tham số</th><th>Trả về</th></tr></thead>
                <tbody>
                <tr>
                    <td><code>GET /api/v1/thuc-don</code></td>
                    <td>Chỉ đọc thực đơn</td>
                    <td><code>trang</code> (mặc định 1), <code>moi-trang</code> (mặc định <?= e($pageSize) ?>, tối đa <?= e($pageSizeMax) ?>), <code>danh-muc</code> (mã danh mục, tuỳ chọn)</td>
                    <td>Các món đang bán (kể cả món tạm hết): mã, tên, danh mục, giá, giá cũ, trạng thái, lượt bán, điểm đánh giá, ảnh, đường dẫn</td>
                </tr>
                <tr>
                    <td><code>GET /api/v1/mon/{mã món}</code></td>
                    <td>Chỉ đọc thực đơn</td>
                    <td>Mã món trên đường dẫn</td>
                    <td>Chi tiết một món: như trên, thêm mô tả và các nhóm lựa chọn (tên, số lựa chọn tối thiểu / tối đa, giá cộng thêm)</td>
                </tr>
                <tr>
                    <td><code>GET /api/v1/don-hang</code></td>
                    <td>Đọc đơn hàng</td>
                    <td><code>ngay</code> (YYYY-MM-DD, mặc định hôm nay), <code>trang-thai</code> (<?= e($orderStatuses) ?>; tuỳ chọn), <code>trang</code>, <code>moi-trang</code></td>
                    <td>Các đơn đặt trong ngày: mã đơn, thời điểm, kênh, hình thức nhận, khu vực giao, trạng thái, thanh toán, các khoản tiền, danh sách món</td>
                </tr>
                <tr>
                    <td><code>GET /api/v1/don-hang/{mã đơn}</code></td>
                    <td>Đọc đơn hàng</td>
                    <td>Mã đơn trên đường dẫn</td>
                    <td>Trạng thái và nội dung một đơn (cùng các trường như danh sách đơn)</td>
                </tr>
                <tr>
                    <td><code>GET /api/v1/thong-ke/doanh-thu</code></td>
                    <td>Đọc đơn hàng</td>
                    <td><code>tu</code>, <code>den</code> (YYYY-MM-DD, tuỳ chọn; nếu bỏ trống thì dùng khoảng mặc định của Thống kê)</td>
                    <td>Tổng quan và số liệu theo ngày/kênh; chỉ gồm đơn hoàn tất đã thanh toán. Khoảng dài hơn 366 ngày được cắt từ đầu còn 366 ngày và đánh dấu <code>clamped: true</code>.</td>
                </tr>
                </tbody>
            </table>
        </div>
        <p>Danh sách có phân trang: câu trả lời gồm <code>data</code> (mảng dòng) và <code>pagination</code> (<code>page</code>, <code>per_page</code>, <code>total</code>, <code>total_pages</code>).
            Một món hoặc một đơn trả về trong <code>data</code>. Tiền là số nguyên đồng; thời điểm theo ISO 8601.</p>
        <p>Với <code>/thong-ke/doanh-thu</code>, <code>data</code> gồm <code>from</code>, <code>to</code>, <code>clamped</code>, <code>total</code> (số đơn, doanh thu trước hoàn, phí và thực nhận),
            <code>refunds</code> (số tiền đã hoàn và doanh thu sau hoàn) và <code>days</code> (tổng theo ngày, kèm số liệu từng kênh). Mọi số liệu doanh thu chỉ tính đơn hoàn tất đã thanh toán; sàn ưu tiên tổng kết ngày, nếu chưa có mới lấy đơn chi tiết đã thanh toán.</p>
        <p><strong>Dữ liệu đơn không có thông tin cá nhân của khách:</strong> không tên, số điện thoại, email, địa chỉ chi tiết, ghi chú.</p>

        <h4 class="form-section">Mã lỗi</h4>
        <p>Lỗi trả JSON dạng <code>{"error": {"status": 401, "code": "invalid_key", "message": "..."}}</code>.</p>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>HTTP</th><th>Mã lỗi (<code>code</code>)</th><th>Khi nào</th></tr></thead>
                <tbody>
                <tr><td>400</td><td><code>invalid_parameter</code></td><td>Tham số sai: <code>tu</code>/<code>den</code> không phải ngày hợp lệ YYYY-MM-DD, số trang âm hoặc không phải số, trạng thái lạ…</td></tr>
                <tr><td>401</td><td><code>missing_key</code>, <code>invalid_key</code>, <code>key_expired</code>, <code>key_revoked</code></td><td>Thiếu khoá, khoá sai, khoá đã hết hạn hoặc đã bị thu hồi</td></tr>
                <tr><td>403</td><td><code>forbidden</code></td><td>Khoá không đủ quyền với địa chỉ (ví dụ khoá "Chỉ đọc thực đơn" gọi địa chỉ đơn hàng)</td></tr>
                <tr><td>404</td><td><code>not_found</code></td><td>Không có món / đơn mang mã đó, hoặc địa chỉ không có trong API</td></tr>
                <tr><td>405</td><td><code>method_not_allowed</code></td><td>Dùng phương thức khác GET</td></tr>
                <tr><td>429</td><td><code>rate_limited</code></td><td>Khoá gửi quá <?= e($rateLimit) ?> yêu cầu trong một phút; chờ theo header <code>Retry-After</code></td></tr>
                <tr><td>500, 503</td><td><code>server_error</code>, <code>maintenance</code></td><td>Máy chủ lỗi hoặc đang bảo trì; thử lại sau</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
