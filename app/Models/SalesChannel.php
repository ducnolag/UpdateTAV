<?php
namespace App\Models;

/** Kênh bán hàng: website, tại quầy (own) và các sàn (platform). */
class SalesChannel
{
    public int $id;
    public string $code;
    public string $name;
    public string $type;
    /** % phí sàn, giữ dạng chuỗi thập phân "12.50" như trong CSDL để không sai số. */
    public string $commissionRate;
    public bool $isActive;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id             = (int) $row['id'];
        $c->code           = $row['code'];
        $c->name           = $row['name'];
        $c->type           = $row['type'];
        $c->commissionRate = (string) $row['commission_rate'];
        $c->isActive       = (bool) $row['is_active'];
        return $c;
    }

    public function isPlatform(): bool
    {
        return $this->type === 'platform';
    }
}
