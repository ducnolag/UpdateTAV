<?php
namespace App\Models;

/** Nhóm lựa chọn của món (Độ cay, Size...) cùng các lựa chọn bên trong. */
class ProductOption
{
    public int $id;
    public string $name;
    public int $minSelect;
    public int $maxSelect;
    /** @var ProductOptionChoice[] */
    public array $choices = [];

    public static function fromRow(array $row): self
    {
        $o = new self();
        $o->id        = (int) $row['id'];
        $o->name      = $row['name'];
        $o->minSelect = (int) $row['min_select'];
        $o->maxSelect = (int) $row['max_select'];
        return $o;
    }

    /** Chỉ được chọn một: hiển thị bằng nút radio thay vì ô đánh dấu. */
    public function isSingleChoice(): bool
    {
        return $this->maxSelect === 1;
    }

    public function isRequired(): bool
    {
        return $this->minSelect > 0;
    }
}
