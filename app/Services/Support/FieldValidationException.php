<?php
namespace App\Services\Support;

use App\Core\ValidationException;

/**
 * Lỗi nhập liệu theo TỪNG Ô của một form (UC-4.4: "báo lỗi từng ô, giữ nội dung đã nhập").
 * getMessage() là câu tóm tắt; fields() trả về tên ô => câu báo để view in ngay dưới ô đó.
 */
class FieldValidationException extends ValidationException
{
    /** @var array<string, string> */
    private array $fields;

    /** @param array<string, string> $fields tên ô => câu báo */
    public function __construct(array $fields, string $summary = 'Vui lòng kiểm tra lại các ô được đánh dấu.')
    {
        parent::__construct($summary);
        $this->fields = $fields;
    }

    /** @return array<string, string> */
    public function fields(): array
    {
        return $this->fields;
    }
}
