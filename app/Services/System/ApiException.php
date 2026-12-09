<?php
namespace App\Services\System;

/**
 * Lỗi của Web API /api/v1 (UC-7.9): mã HTTP, mã lỗi cho máy đọc và câu giải thích.
 * Controller API đổi ngoại lệ này thành JSON {"error": {"status", "code", "message"}}.
 */
class ApiException extends \RuntimeException
{
    /** Mã lỗi và mã HTTP tương ứng. */
    public const ERRORS = [
        'invalid_parameter'  => 400,
        'missing_key'        => 401,
        'invalid_key'        => 401,
        'key_expired'        => 401,
        'key_revoked'        => 401,
        'forbidden'          => 403,
        'not_found'          => 404,
        'method_not_allowed' => 405,
        'rate_limited'       => 429,
        'server_error'       => 500,
        'maintenance'        => 503,
    ];

    private string $errorCode;

    public function __construct(string $errorCode, string $message)
    {
        parent::__construct($message);
        $this->errorCode = isset(self::ERRORS[$errorCode]) ? $errorCode : 'server_error';
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function status(): int
    {
        return self::ERRORS[$this->errorCode];
    }
}
