<?php
namespace App\Models;

/** Địa chỉ nhận hàng đã lưu của thành viên (bảng addresses). */
class Address
{
    public int $id;
    public int $userId;
    public string $receiverName;
    public string $phone;
    public string $addressLine;
    public int $zoneId;
    public string $zoneName;
    /** false: khu vực của địa chỉ này tiệm đã ngừng giao, không chọn được nữa. */
    public bool $zoneActive;
    public bool $isDefault;

    public static function fromRow(array $row): self
    {
        $a = new self();
        $a->id           = (int) $row['id'];
        $a->userId       = (int) $row['user_id'];
        $a->receiverName = $row['receiver_name'];
        $a->phone        = $row['phone'];
        $a->addressLine  = $row['address_line'];
        $a->zoneId       = (int) $row['zone_id'];
        $a->zoneName     = (string) ($row['zone_name'] ?? '');
        $a->zoneActive   = (bool) ($row['zone_active'] ?? true);
        $a->isDefault    = (bool) $row['is_default'];
        return $a;
    }

    public function oneLine(): string
    {
        return $this->receiverName . ' · ' . $this->phone . ' · ' . $this->addressLine . ', ' . $this->zoneName;
    }
}
