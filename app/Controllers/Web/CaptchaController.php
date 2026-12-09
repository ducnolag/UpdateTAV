<?php
namespace App\Controllers\Web;

use App\Core\Controller;
use App\Services\Shared\Captcha;

/** Ảnh captcha của một form: mỗi lần tải là một mã mới (xem App\Services\Shared\Captcha). */
class CaptchaController extends Controller
{
    public function image(string $key): void
    {
        if (!Captcha::validKey($key)) {
            http_response_code(404);
            return;
        }
        $svg = Captcha::image($key);
        header('Content-Type: image/svg+xml; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');
        echo $svg;
    }
}
