<?php
namespace App\Services\Shared;

/**
 * Tuỳ chọn cURL để kiểm chứng chỉ HTTPS khi gọi dịch vụ ngoài (Google, Cloudinary...).
 *
 * PHP cài trên Windows thường không kèm danh sách chứng chỉ gốc (php.ini để trống curl.cainfo), nên mọi cuộc gọi HTTPS
 * bằng cURL báo "unable to get local issuer certificate". Khi đó dùng kho chứng chỉ của chính Windows.
 * Vẫn kiểm chứng chỉ đầy đủ; không bao giờ tắt CURLOPT_SSL_VERIFYPEER.
 */
final class CurlTls
{
    /** Gộp vào mảng tuỳ chọn của curl_setopt_array(): [...các tuỳ chọn...] + CurlTls::options() */
    public static function options(): array
    {
        // php.ini đã khai danh sách chứng chỉ thì để PHP dùng danh sách đó
        if (ini_get('curl.cainfo') || ini_get('openssl.cafile')) {
            return [];
        }
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            return [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA];
        }
        return [];
    }
}
