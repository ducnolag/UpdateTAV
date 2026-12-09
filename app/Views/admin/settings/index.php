<?php
/**
 * @var array<string, string>     $values       giá trị hiện tại của các khoá trong Settings::DEFAULTS
 * @var array<string, array<string, array>> $params  tham số vận hành theo nhóm: tên nhóm => khoá => định nghĩa + 'value'
 *                                                   (sổ đăng ký config/settings/*.php, xem AdminSettingsService::params())
 * @var App\Models\DeliveryZone[] $zones
 * @var App\Models\SalesChannel[] $channels
 * @var string                    $imageDriver  'cloudinary' hoặc 'local'
 * @var bool                      $vietQrReady  tiệm đã khai đủ tài khoản ngân hàng để sinh mã VietQR (PaymentService::vietQrConfigured())
 * @var int                       $zoneDefaultFee phí giao điền sẵn cho khu vực mới (tham số zone_default_shipping_fee)
 * @var string                    $dineInUrl    địa chỉ in trong mã QR gọi món tại quán
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$v = function (string $key) use ($val, $values): string { return $val($key, $values[$key] ?? ''); };
// Hai phương thức chuyển khoản độc lập (PaymentService): VietQR cần đủ tài khoản ngân hàng, mã QR của tiệm cần ảnh payment_qr_image
$qrReady = $vietQrReady;
$qrImage = $values['payment_qr_image'];
// Giá trị của một ô tham số vận hành: vừa gửi lỗi thì lấy lại ô người dùng nhập, không thì lấy giá trị đang lưu
$paramsSubmitted = old('_params_submitted') === '1';
$pv = function (string $key, string $current) use ($paramsSubmitted): string {
    return $paramsSubmitted ? old('params.' . $key, $current) : $current;
};
?>
<div class="page-head">
    <div>
        <h2>Cấu hình cửa hàng</h2>
        <p>Các thay đổi có hiệu lực ngay trên website.</p>
    </div>
</div>

<form method="post" action="/admin/cau-hinh">
    <?= csrf_field() ?>

    <div class="card">
        <div class="card__head"><h3>Thông tin cửa hàng</h3></div>
        <div class="card__body">
            <div class="form-grid">
                <div class="field">
                    <label for="store_name">Tên cửa hàng <span class="req">*</span></label>
                    <input class="input" type="text" id="store_name" name="store_name" maxlength="100" required value="<?= e($v('store_name')) ?>">
                </div>
                <div class="field">
                    <label for="store_phone">Số điện thoại</label>
                    <input class="input" type="tel" id="store_phone" name="store_phone" maxlength="11" value="<?= e($v('store_phone')) ?>">
                </div>
                <div class="field">
                    <label for="store_email">Email</label>
                    <input class="input" type="email" id="store_email" name="store_email" maxlength="150" value="<?= e($v('store_email')) ?>">
                </div>
                <div class="field">
                    <label for="store_address">Địa chỉ</label>
                    <input class="input" type="text" id="store_address" name="store_address" maxlength="255" value="<?= e($v('store_address')) ?>">
                </div>
                <div class="field">
                    <label for="open_time">Giờ bắt đầu nhận đơn online <span class="req">*</span></label>
                    <input class="input" type="time" id="open_time" name="open_time" required value="<?= e($v('open_time')) ?>">
                </div>
                <div class="field">
                    <label for="close_time">Giờ ngừng nhận đơn <span class="req">*</span></label>
                    <input class="input" type="time" id="close_time" name="close_time" required value="<?= e($v('close_time')) ?>">
                    <span class="field__hint">Giờ ngừng nhỏ hơn giờ bắt đầu nghĩa là mở qua nửa đêm (ví dụ 10:30 - 04:00).</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <div>
                <h3>Phương thức "Chuyển khoản ngân hàng (VietQR)"</h3>
                <p>Mỗi đơn có một mã VietQR riêng, điền sẵn số tiền và nội dung; khi tiền về, dịch vụ SePay báo cho website và
                    <strong>đơn tự được xác nhận</strong>. Cần nhập đủ 4 ô ở dưới (tên ngân hàng, mã BIN, số tài khoản, tên chủ tài khoản), cùng webhook SePay
                    trỏ tới <code>/webhook/ngan-hang/sepay</code> với khoá <code>SEPAY_WEBHOOK_KEY</code> trong .env
                    (thiếu webhook thì nhân viên phải tự xác nhận). Để trống cả 4 ô để tắt phương thức.
                    Phương thức này độc lập với "Quét mã QR của tiệm" ở mục bên dưới: cấu hình cả hai thì khách được chọn một trong hai.</p>
            </div>
            <?php if ($qrReady): ?>
                <span class="badge badge--green">Đang bật VietQR</span>
            <?php else: ?>
                <span class="badge">Chưa bật VietQR</span>
            <?php endif ?>
        </div>
        <div class="card__body">
            <div class="form-grid">
                <div class="field">
                    <label for="bank_name">Tên ngân hàng</label>
                    <input class="input" type="text" id="bank_name" name="bank_name" maxlength="100" placeholder="Ví dụ: MB Bank" value="<?= e($v('bank_name')) ?>">
                </div>
                <div class="field">
                    <label for="bank_bin">Mã BIN ngân hàng</label>
                    <input class="input" type="text" id="bank_bin" name="bank_bin" maxlength="6" inputmode="numeric" pattern="[0-9]{6}"
                           placeholder="6 chữ số, ví dụ 970422" value="<?= e($v('bank_bin')) ?>">
                    <span class="field__hint">Mã 6 số của ngân hàng theo NAPAS (tra trên trang VietQR).</span>
                </div>
                <div class="field">
                    <label for="bank_account_no">Số tài khoản</label>
                    <input class="input" type="text" id="bank_account_no" name="bank_account_no" maxlength="19" inputmode="numeric" pattern="[0-9]{6,19}"
                           value="<?= e($v('bank_account_no')) ?>">
                </div>
                <div class="field">
                    <label for="bank_account_name">Tên chủ tài khoản</label>
                    <input class="input" type="text" id="bank_account_name" name="bank_account_name" maxlength="100" style="text-transform:uppercase"
                           placeholder="VIẾT HOA KHÔNG DẤU, ví dụ NGUYEN VAN A" value="<?= e($v('bank_account_name')) ?>">
                </div>
                <div class="field">
                    <label for="payment_expire_minutes">Thời gian chờ chuyển khoản <span class="req">*</span></label>
                    <div class="input-group">
                        <input class="input input--num" type="number" id="payment_expire_minutes" name="payment_expire_minutes" min="5" max="60" step="1" required
                               value="<?= e($v('payment_expire_minutes')) ?>">
                        <span class="input-group__addon">phút</span>
                    </div>
                    <span class="field__hint">Từ 5 đến 60 phút. Quá thời gian này mà chưa nhận được tiền thì yêu cầu thanh toán hết hạn.</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card__head"><h3>Tích điểm</h3></div>
        <div class="card__body">
            <div class="form-grid">
                <div class="field">
                    <label for="loyalty_spend_per_point">Số tiền cho mỗi điểm <span class="req">*</span></label>
                    <div class="input-group">
                        <input class="input input--num" type="number" id="loyalty_spend_per_point" name="loyalty_spend_per_point" min="0" max="10000000" step="1" required
                               value="<?= e($v('loyalty_spend_per_point')) ?>">
                        <span class="input-group__addon">đ = 1 điểm</span>
                    </div>
                    <span class="field__hint">Mỗi đơn hoàn tất được 1 điểm cho mỗi mức tiền này. Nhập 0 để tắt tích điểm; nếu bật thì từ 1.000đ trở lên.</span>
                </div>
            </div>
        </div>
        <div class="card__foot">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu cấu hình</button>
        </div>
    </div>
</form>

<div class="card" id="ma-qr">
    <div class="card__head">
        <div>
            <h3>Phương thức "Quét mã QR của tiệm (MoMo)"</h3>
            <p>Ảnh mã QR có sẵn của tiệm (ví dụ mã QR MoMo hoặc mã QR ngân hàng in sẵn). Có ảnh thì khách thấy phương thức này ở trang thanh toán.</p>
        </div>
        <?php if ($qrImage !== ''): ?>
            <span class="badge badge--green">Đang dùng ảnh mã QR</span>
        <?php else: ?>
            <span class="badge">Chưa có ảnh mã QR</span>
        <?php endif ?>
    </div>
    <form method="post" action="/admin/cau-hinh/ma-qr" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="card__body">
            <div class="alert alert--info">
                <i class="fa-solid fa-circle-info"></i>
                <span>
                    Khách chọn "Quét mã QR của tiệm" sẽ thấy <strong>đúng ảnh này</strong>, tự nhập số tiền và lời nhắn (mã đơn) rồi bấm
                    "Tôi đã chuyển khoản"; <strong>nhân viên phải tự kiểm tra tiền về rồi bấm "Xác nhận đã nhận tiền"</strong> ở màn hình
                    Đơn hàng (không tự xác nhận). Gỡ ảnh thì tắt phương thức này; phương thức VietQR ở trên không bị ảnh hưởng.
                </span>
            </div>
            <div class="form-grid">
                <div class="field field--full">
                    <span class="field__label">Ảnh mã QR</span>
                    <div class="image-box">
                        <img class="image-box__preview image-box__preview--qr" id="qrPreview" <?= $qrImage === '' ? '' : 'src="' . e($qrImage) . '"' ?> alt="Ảnh mã QR nhận tiền hiện tại" <?= $qrImage === '' ? 'hidden' : '' ?>>
                        <div class="image-box__body">
                            <input class="input" type="file" id="qr_image" name="qr_image" accept="image/jpeg,image/png,image/webp" data-image-input="#qrPreview">
                            <span class="field__hint">JPG, PNG hoặc WebP, tối đa 3 MB. Chọn ảnh mới để thay ảnh đang dùng.</span>
                            <?php if ($qrImage !== ''): ?>
                                <label class="check" style="margin-top:8px"><input type="checkbox" name="remove_image" value="1"> Gỡ ảnh mã QR (ngừng dùng ảnh này)</label>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
                <div class="field">
                    <label for="payment_qr_title">Tiêu đề phía trên mã QR</label>
                    <input class="input" type="text" id="payment_qr_title" name="payment_qr_title" maxlength="60" value="<?= e($values['payment_qr_title']) ?>">
                </div>
                <div class="field">
                    <label for="payment_qr_caption">Chú thích phía dưới mã QR</label>
                    <input class="input" type="text" id="payment_qr_caption" name="payment_qr_caption" maxlength="120" value="<?= e($values['payment_qr_caption']) ?>">
                    <span class="field__hint">Ví dụ tên chủ tài khoản, để khách đối chiếu trước khi chuyển.</span>
                </div>
            </div>
        </div>
        <div class="card__foot">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu mã QR nhận tiền</button>
        </div>
    </form>
</div>

<div class="card" id="qr-goi-mon">
    <div class="card__head">
        <div>
            <h3>Mã QR gọi món tại quán</h3>
            <p>In mã này đặt ở quầy hoặc trên bàn. Khách quét mã sẽ mở thực đơn và đặt món với hình thức nhận "Tại quán".</p>
        </div>
    </div>
    <div class="card__body">
        <div class="qr-card">
            <div class="qr-card__code" id="dineInQr" data-qr="<?= e($dineInUrl) ?>" role="img" aria-label="Mã QR gọi món tại quán"></div>
            <div class="qr-card__info">
                <p>Địa chỉ trong mã:</p>
                <p><a href="<?= e($dineInUrl) ?>" target="_blank" rel="noopener"><?= e($dineInUrl) ?></a></p>
                <p><button type="button" class="btn" data-print-qr="#dineInQr" data-print-title="Quét mã để gọi món tại quán"><i class="fa-solid fa-print"></i> In mã QR</button></p>
                <p class="muted">Mã dẫn tới địa chỉ website khai ở APP_URL: đổi tên miền thì in lại mã.</p>
            </div>
        </div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
</div>

<div class="card" id="lien-he">
    <div class="card__head">
        <div>
            <h3>Liên hệ và mạng xã hội</h3>
            <p>Hiện ở trang Liên hệ, chân trang và câu trả lời của trợ lý tự động. Để trống ô nào thì mục đó không hiện.</p>
        </div>
    </div>
    <form method="post" action="/admin/cau-hinh/lien-he">
        <?= csrf_field() ?>
        <div class="card__body">
            <div class="form-grid">
                <div class="field">
                    <label for="store_phone_2">Số điện thoại thứ hai / tổng đài</label>
                    <input class="input" type="tel" id="store_phone_2" name="store_phone_2" maxlength="15" value="<?= e($values['store_phone_2']) ?>">
                    <span class="field__hint">Ví dụ: 19001533 hoặc một số di động khác.</span>
                </div>
                <div class="field field--full">
                    <label for="store_map_embed_url">Bản đồ nhúng (Google Maps)</label>
                    <input class="input" type="url" id="store_map_embed_url" name="store_map_embed_url" maxlength="1000" value="<?= e($values['store_map_embed_url']) ?>">
                    <span class="field__hint">Mở Google Maps &gt; Chia sẻ &gt; Nhúng bản đồ, chép địa chỉ trong src="...". Phải bắt đầu bằng https://www.google.com/maps</span>
                </div>
                <div class="field">
                    <label for="social_facebook">Trang Facebook</label>
                    <input class="input" type="url" id="social_facebook" name="social_facebook" maxlength="255" placeholder="https://www.facebook.com/..." value="<?= e($values['social_facebook']) ?>">
                </div>
                <div class="field">
                    <label for="social_instagram">Trang Instagram</label>
                    <input class="input" type="url" id="social_instagram" name="social_instagram" maxlength="255" placeholder="https://www.instagram.com/..." value="<?= e($values['social_instagram']) ?>">
                </div>
                <div class="field">
                    <label for="social_tiktok">Trang TikTok</label>
                    <input class="input" type="url" id="social_tiktok" name="social_tiktok" maxlength="255" placeholder="https://www.tiktok.com/@..." value="<?= e($values['social_tiktok']) ?>">
                </div>
            </div>
        </div>
        <div class="card__foot">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu thông tin liên hệ</button>
        </div>
    </form>
</div>

<div class="card" id="hoa-don">
    <div class="card__head">
        <div>
            <h3>Hoá đơn in</h3>
            <p>Thông tin in trên hoá đơn khổ 80mm (nút "In hoá đơn" ở trang đơn hàng và màn hình Bán tại quầy).</p>
        </div>
    </div>
    <form method="post" action="/admin/cau-hinh/hoa-don">
        <?= csrf_field() ?>
        <div class="card__body">
            <div class="form-grid">
                <div class="field">
                    <label for="receipt_title">Tên tiệm ở đầu hoá đơn <span class="req">*</span></label>
                    <input class="input" type="text" id="receipt_title" name="receipt_title" maxlength="60" required value="<?= e($values['receipt_title']) ?>">
                    <span class="field__hint">In đậm, chữ hoa. Máy in nhiệt đời cũ có thể không in được dấu tiếng Việt.</span>
                </div>
                <div class="field">
                    <label for="receipt_phones">Số điện thoại</label>
                    <input class="input" type="text" id="receipt_phones" name="receipt_phones" maxlength="60" value="<?= e($values['receipt_phones']) ?>">
                    <span class="field__hint">In sau chữ "SĐT:". Có thể ghi nhiều số.</span>
                </div>
                <div class="field field--full">
                    <label for="receipt_footer">Lời chào cuối hoá đơn</label>
                    <input class="input" type="text" id="receipt_footer" name="receipt_footer" maxlength="150" value="<?= e($values['receipt_footer']) ?>">
                </div>
            </div>
        </div>
        <div class="card__foot">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu thông tin hoá đơn</button>
        </div>
    </form>
</div>

<?php if ($params): ?>
<div class="card" id="tham-so">
    <div class="card__head">
        <div>
            <h3>Tham số vận hành</h3>
            <p>Các con số chính sách của tiệm. Chỉ những ô thật sự đổi mới được lưu; giá trị mới áp dụng cho giao dịch mới, đơn cũ giữ nguyên.</p>
        </div>
    </div>
    <form method="post" action="/admin/cau-hinh/tham-so">
        <?= csrf_field() ?>
        <div class="card__body">
            <?php foreach ($params as $group => $items): ?>
                <h4 class="form-section"><?= e($group) ?></h4>
                <div class="form-grid">
                    <?php foreach ($items as $key => $param): ?>
                        <?php
                        $id    = 'param_' . $key;
                        $name  = 'params[' . $key . ']';
                        $value = $pv($key, $param['value']);
                        $range = '';
                        if ($param['type'] === 'int' && $param['min'] !== null && $param['max'] !== null) {
                            $range = 'Từ ' . number_format($param['min'], 0, ',', '.') . ' đến ' . number_format($param['max'], 0, ',', '.') . '.';
                        } elseif ($param['type'] === 'text' && $param['max'] !== null) {
                            $range = 'Tối đa ' . $param['max'] . ' ký tự.';
                        }
                        $hint = trim($param['help'] . ' ' . $range . ' Mặc định: '
                            . ($param['type'] === 'bool' ? ($param['default'] === '1' ? 'bật' : 'tắt') : ($param['default'] === '' ? '(trống)' : $param['default'])) . '.');
                        ?>
                        <div class="field">
                            <?php if ($param['type'] === 'bool'): ?>
                                <span class="field__label"><?= e($param['label']) ?></span>
                                <!-- Ô ẩn để ô đánh dấu bỏ tích vẫn gửi "0" -->
                                <input type="hidden" name="<?= e($name) ?>" value="0">
                                <label class="check">
                                    <input type="checkbox" id="<?= e($id) ?>" name="<?= e($name) ?>" value="1" <?= $value !== '' && $value !== '0' ? 'checked' : '' ?>> Bật
                                </label>
                            <?php elseif ($param['type'] === 'int'): ?>
                                <label for="<?= e($id) ?>"><?= e($param['label']) ?> <span class="req">*</span></label>
                                <div class="input-group">
                                    <input class="input input--num" type="number" id="<?= e($id) ?>" name="<?= e($name) ?>" step="1" required
                                           <?= $param['min'] !== null ? 'min="' . e($param['min']) . '"' : '' ?>
                                           <?= $param['max'] !== null ? 'max="' . e($param['max']) . '"' : '' ?>
                                           value="<?= e($value) ?>">
                                    <?php if ($param['unit'] !== ''): ?><span class="input-group__addon"><?= e($param['unit']) ?></span><?php endif ?>
                                </div>
                            <?php else: ?>
                                <label for="<?= e($id) ?>"><?= e($param['label']) ?><?= ($param['min'] ?? 0) > 0 ? ' <span class="req">*</span>' : '' ?></label>
                                <input class="input" type="text" id="<?= e($id) ?>" name="<?= e($name) ?>"
                                       <?= $param['max'] !== null ? 'maxlength="' . e($param['max']) . '"' : '' ?>
                                       <?= ($param['min'] ?? 0) > 0 ? 'required' : '' ?>
                                       value="<?= e($value) ?>">
                            <?php endif ?>
                            <span class="field__hint"><?= e($hint) ?></span>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endforeach ?>
        </div>
        <div class="card__foot">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu tham số vận hành</button>
        </div>
    </form>
</div>
<?php endif ?>

<div class="card" id="khu-vuc">
    <div class="card__head">
        <div>
            <h3>Khu vực giao hàng</h3>
            <p>Tiệm chỉ giao tới các khu vực đang bật. Khu vực đã có đơn hàng không xoá được, chỉ ngừng giao.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Tên khu vực</th>
                <th style="width:190px">Phí giao hàng (đ)</th>
                <th style="width:120px">Nhận giao</th>
                <th class="actions">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($zones as $zone): ?>
                <?php $formId = 'zone-' . $zone->id; ?>
                <tr>
                    <td><input class="input input--sm" type="text" name="name" form="<?= e($formId) ?>" maxlength="100" required
                               aria-label="Tên khu vực" value="<?= e($zone->name) ?>"></td>
                    <td><input class="input input--sm input--num" type="number" name="shipping_fee" form="<?= e($formId) ?>" min="0" max="1000000" step="1" required
                               aria-label="Phí giao hàng" value="<?= e($zone->shippingFee) ?>"></td>
                    <td>
                        <label class="check">
                            <input type="checkbox" name="is_active" value="1" form="<?= e($formId) ?>" <?= $zone->isActive ? 'checked' : '' ?>> Bật
                        </label>
                    </td>
                    <td class="actions">
                        <form class="inline-form" id="<?= e($formId) ?>" method="post" action="/admin/cau-hinh/khu-vuc/<?= e($zone->id) ?>/sua">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--sm"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
                        </form>
                        <form class="inline-form" method="post" action="/admin/cau-hinh/khu-vuc/<?= e($zone->id) ?>/xoa"
                              data-confirm="Xoá khu vực &quot;<?= e($zone->name) ?>&quot;? Nếu khu vực đã có đơn hàng hoặc địa chỉ của khách thì chỉ chuyển sang ngừng giao."
                              data-confirm-label="Xoá">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--sm btn--danger" title="Xoá"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
            <tr>
                <td><input class="input input--sm" type="text" name="name" form="zone-new" maxlength="100" required
                           placeholder="Thêm khu vực mới, ví dụ: Ba Đình" aria-label="Tên khu vực mới"></td>
                <td><input class="input input--sm input--num" type="number" name="shipping_fee" form="zone-new" min="0" max="1000000" step="1" required
                           value="<?= e($zoneDefaultFee) ?>" aria-label="Phí giao hàng của khu vực mới"></td>
                <td>
                    <label class="check"><input type="checkbox" name="is_active" value="1" form="zone-new" checked> Bật</label>
                </td>
                <td class="actions">
                    <form class="inline-form" id="zone-new" method="post" action="/admin/cau-hinh/khu-vuc/them">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--sm btn--primary"><i class="fa-solid fa-plus"></i> Thêm</button>
                    </form>
                </td>
            </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="kenh-ban">
    <div class="card__head">
        <div>
            <h3>Kênh bán</h3>
            <p>Phí sàn (%) dùng để tính tiền sàn thu của tiệm. Mã kênh và loại kênh là cố định.</p>
        </div>
        <!-- UC-3.3: kết nối nhận đơn tự động của từng sàn và bảng ghép mã món -->
        <div class="page-head__actions">
            <a class="btn btn--sm" href="/admin/ket-noi-san"><i class="fa-solid fa-plug"></i> Kết nối sàn</a>
            <a class="btn btn--sm" href="/admin/ghep-mon-san"><i class="fa-solid fa-link"></i> Ghép món sàn</a>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th style="width:130px">Mã kênh</th>
                <th style="width:110px">Loại</th>
                <th>Tên hiển thị</th>
                <th style="width:150px">Phí sàn (%)</th>
                <th style="width:110px">Đang dùng</th>
                <th class="actions">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($channels as $channel): ?>
                <?php $formId = 'channel-' . $channel->id; ?>
                <tr>
                    <td><code><?= e($channel->code) ?></code></td>
                    <td><span class="badge <?= $channel->isPlatform() ? 'badge--blue' : '' ?>"><?= $channel->isPlatform() ? 'Sàn' : 'Của tiệm' ?></span></td>
                    <td><input class="input input--sm" type="text" name="name" form="<?= e($formId) ?>" maxlength="100" required
                               aria-label="Tên kênh" value="<?= e($channel->name) ?>"></td>
                    <td><input class="input input--sm input--num" type="number" name="commission_rate" form="<?= e($formId) ?>" min="0" max="100" step="0.01" required
                               aria-label="Phí sàn" value="<?= e($channel->commissionRate) ?>"></td>
                    <td>
                        <label class="check">
                            <input type="checkbox" name="is_active" value="1" form="<?= e($formId) ?>" <?= $channel->isActive ? 'checked' : '' ?>> Bật
                        </label>
                    </td>
                    <td class="actions">
                        <form class="inline-form" id="<?= e($formId) ?>" method="post" action="/admin/cau-hinh/kenh-ban/<?= e($channel->id) ?>/sua">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--sm"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

<div class="alert alert--info">
    <i class="fa-solid fa-image"></i>
    <span>
        Ảnh sản phẩm đang được lưu
        <?php if ($imageDriver === 'cloudinary'): ?>
            trên <strong>Cloudinary</strong>.
        <?php else: ?>
            trên <strong>máy chủ</strong> (thư mục /uploads). Muốn lưu trên Cloudinary, hãy điền các khoá CLOUDINARY_* trong file .env.
        <?php endif ?>
    </span>
</div>
