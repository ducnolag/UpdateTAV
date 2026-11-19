<?php
namespace App\Models;

/** Một lựa chọn trong nhóm, có thể cộng thêm tiền vào giá món. */
class ProductOptionChoice
{
    public int $id;
    public string $name;
    public int $priceDelta;
    public bool $isAvailable;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id          = (int) $row['id'];
        $c->name        = $row['name'];
        $c->priceDelta  = (int) $row['price_delta'];
        $c->isAvailable = (bool) $row['is_available'];
        return $c;
    }
}
