<?php
namespace App\Models;

/**
 * Một dòng trong giỏ hàng đã được tính giá từ CSDL.
 * Giỏ hàng chỉ lưu món, lựa chọn, số lượng, ghi chú; tên, ảnh và giá luôn lấy mới từ CSDL.
 */
class CartLine
{
    /** Khoá của dòng, giống nhau cho giỏ của khách và của thành viên: "<id món>:<id các lựa chọn>". */
    public string $key;
    public int $productId;
    /** Id các lựa chọn, sắp tăng dần, cách nhau dấu phẩy ("3,17"); chuỗi rỗng nếu món không có lựa chọn. */
    public string $choiceIds = '';
    public int $quantity = 1;
    public ?string $note = null;

    public string $name = '';
    public string $slug = '';
    public ?string $imageUrl = null;
    /** @var array<int, array{name: string, value: string}> Ví dụ [['name' => 'Độ cay', 'value' => 'Cấp 3']] */
    public array $options = [];
    /** Giá một phần = giá món + phụ thu của các lựa chọn. */
    public int $unitPrice = 0;
    /** false: món tạm hết hoặc lựa chọn không còn hợp lệ - vẫn hiển thị nhưng không tính tiền. */
    public bool $available = true;
    public ?string $unavailableReason = null;

    public static function makeKey(int $productId, string $choiceIds): string
    {
        return $productId . ':' . $choiceIds;
    }

    public function lineTotal(): int
    {
        return $this->available ? $this->unitPrice * $this->quantity : 0;
    }

    /** Các lựa chọn dạng chữ, ví dụ "Độ cay: Cấp 3; Size: Lớn" (dùng lại khi lưu đơn hàng). */
    public function optionsText(): string
    {
        $parts = [];
        foreach ($this->options as $option) {
            $parts[] = $option['name'] . ': ' . $option['value'];
        }
        return implode('; ', $parts);
    }
}
