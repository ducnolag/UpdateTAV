<?php
namespace App\Services\System;

/**
 * Khôi phục CSDL thất bại (UC-7.7 bước 6).
 *  - databaseTouched() = false: lỗi trước khi nạp, CSDL còn nguyên, bảo trì đã tắt.
 *  - databaseTouched() = true: lỗi giữa chừng lúc nạp, CSDL có thể dở dang, bảo trì ĐƯỢC GIỮ;
 *    safetyBackup() là bản sao hiện trạng để quay lại.
 */
class RestoreFailedException extends \RuntimeException
{
    private ?string $safety;
    private bool $touched;

    public function __construct(string $message, ?string $safety, bool $touched, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->safety  = $safety;
        $this->touched = $touched;
    }

    public function safetyBackup(): ?string
    {
        return $this->safety;
    }

    public function databaseTouched(): bool
    {
        return $this->touched;
    }
}
