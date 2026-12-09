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
    /** Số phần còn bán của món lúc đọc giỏ (D-14); null: món không giới hạn số phần. */
    public ?int $portionLeft = null;
    /** Giá gốc của món (products.price hoặc giá riêng của kênh), chưa cộng phụ thu lựa chọn. */
    public int $basePrice = 0;

    // ----- Flash sale (UC-6.4): do FlashSaleService::applyToLines() điền cho giỏ hàng trên website -----
    /** Dòng đang tính giá flash: id dòng flash_sale_items; null: dòng giá thường. */
    public ?int $flashItemId = null;
    /** Giá thường của một phần (để hiện gạch ngang cạnh giá flash); null khi dòng không có giá flash. */
    public ?int $regularUnitPrice = null;
    /** Số suất giá flash còn lại của món lúc đọc giỏ. */
    public ?int $flashRemaining = null;
    /** Giờ kết thúc đợt flash ('Y-m-d H:i:s'). */
    public ?string $flashEndsAt = null;
    /** Điều khách cần biết về giá flash của dòng này (chỉ còn N suất, quá giới hạn mỗi khách, đã mua đủ suất...). */
    public ?string $flashNote = null;

    public function isFlash(): bool
    {
        return $this->flashItemId !== null;
    }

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
