<?php /** @var string $form tên form: login | register | forgot */ ?>
<div class="captcha-box">
    <button type="button" class="captcha-img-btn" title="Bấm để đổi mã khác" aria-label="Đổi mã xác nhận khác"
            onclick="this.firstElementChild.src='/captcha/<?= e($form) ?>?t='+Date.now()">
        <img src="/captcha/<?= e($form) ?>?t=<?= time() ?>" alt="Mã xác nhận" width="105" height="35">
        <i class="fas fa-rotate-right"></i>
    </button>
    <input type="text" name="captcha" placeholder="Mã xác nhận" required maxlength="5"
           autocomplete="off" autocapitalize="characters" spellcheck="false" aria-label="Nhập mã trong ảnh" />
</div>
