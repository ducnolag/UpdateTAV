<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Services\Captcha;

class CaptchaController extends Controller
{
    /** GET /captcha/{form}: ảnh captcha mới cho form; mỗi lần tải lại là một mã mới. */
    public function image(string $form): void
    {
        if (!Captcha::isValidForm($form)) {
            http_response_code(404);
            return;
        }
        $png = (new Captcha())->image($form);
        header('Content-Type: image/png');
        // Không cho lưu đệm: nếu dùng lại ảnh cũ, mã trên ảnh sẽ không khớp mã trong session
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        echo $png;
    }
}
