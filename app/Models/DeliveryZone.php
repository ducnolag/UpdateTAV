<?php
namespace App\Models;

/** Khu vực nhận giao hàng và phí ship (bảng delivery_zones). */
class DeliveryZone
{
    public int $id;
    public string $name;
    public int $shippingFee;
    public bool $isActive;

    public static function fromRow(array $row): self
    {
        $z = new self();
        $z->id          = (int) $row['id'];
        $z->name        = $row['name'];
        $z->shippingFee = (int) $row['shipping_fee'];
        $z->isActive    = (bool) $row['is_active'];
        return $z;
    }
}
