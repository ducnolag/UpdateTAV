<?php
namespace App\Models;

/** Một dòng món của đơn: tên, lựa chọn và giá được chép lại lúc đặt nên không đổi khi sửa sản phẩm. */
class OrderItem
{
    /**
     * Đơn đặt trước khi có cột order_items.note: ghi chú của khách được nối vào cuối options_text sau nhãn này.
     * Chỉ còn dùng để nhận ra các dòng cũ; đơn mới lưu ghi chú ở cột note và options_text chỉ gồm lựa chọn.
     */
    public const NOTE_MARK = 'Ghi chú: ';

    public int $id;
    public int $orderId;
    public ?int $productId;
    public string $productName;
    public string $optionsText;
    /** Id các lựa chọn lúc đặt, sắp tăng dần ("3,17"); rỗng nếu món không có lựa chọn hoặc là đơn cũ chưa lưu id. */
    public string $choiceIds = '';
    public ?string $note = null;
    public int $unitPrice;
    public int $quantity;
    public int $lineTotal;
    /** Thông tin hiện tại của món (để dẫn link, hiện ảnh); null nếu món đã bị xoá. */
    public ?string $productSlug = null;
    public ?string $imageUrl = null;
    /** Mã món trên sàn của dòng món trong đơn nhận qua API (UC-3.3); có mã mà productId null là món sàn chưa ghép. */
    public ?string $externalItemCode = null;

    public static function fromRow(array $row): self
    {
        $i = new self();
        $i->id          = (int) $row['id'];
        $i->orderId     = (int) $row['order_id'];
        $i->productId   = isset($row['product_id']) ? (int) $row['product_id'] : null;
        $i->productName = $row['product_name'];
        $i->optionsText = (string) $row['options_text'];
        $i->choiceIds   = (string) ($row['choice_ids'] ?? '');
        $i->note        = isset($row['note']) && $row['note'] !== '' ? $row['note'] : null;
        $i->unitPrice   = (int) $row['unit_price'];
        $i->quantity    = (int) $row['quantity'];
        $i->lineTotal   = (int) $row['line_total'];
        $i->productSlug = $row['product_slug'] ?? null;
        $i->imageUrl    = $row['image_url'] ?? null;
        $i->externalItemCode = $row['external_item_code'] ?? null;
        return $i;
    }

    /** @return int[] id các lựa chọn đã lưu cùng dòng món (rỗng nếu không có). */
    public function choiceIdList(): array
    {
        return $this->choiceIds === '' ? [] : array_map('intval', explode(',', $this->choiceIds));
    }

    /** Lựa chọn và ghi chú gộp thành một dòng chữ để hiển thị gọn (danh sách, hoá đơn). */
    public function detailText(): string
    {
        $parts = [];
        if ($this->optionsText !== '') {
            $parts[] = $this->optionsText;
        }
        if ($this->note !== null) {
            $parts[] = self::NOTE_MARK . $this->note;
        }
        return implode(' • ', $parts);
    }

    /** Món này lúc đặt có chọn lựa chọn (độ cay, size...) hay không. */
    public function hasOptions(): bool
    {
        return $this->optionsText !== '' && strncmp($this->optionsText, self::NOTE_MARK, strlen(self::NOTE_MARK)) !== 0;
    }
}
