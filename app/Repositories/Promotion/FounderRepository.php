<?php
namespace App\Repositories\Promotion;

use App\Core\Database;

class FounderRepository
{
    public function all(): array { return Database::run('SELECT * FROM shop_founders ORDER BY sort_order, id')->fetchAll(); }
    public function find(int $id): ?array { return Database::run('SELECT * FROM shop_founders WHERE id = ?', [$id])->fetch() ?: null; }
    public function create(string $name, ?string $url, ?string $publicId, int $order): void
    {
        Database::run('INSERT INTO shop_founders (name, image_url, image_public_id, image_owned, sort_order) VALUES (?, ?, ?, ?, ?)', [$name, $url, $publicId, $url === null ? 0 : 1, $order]);
    }
    public function update(int $id, string $name, ?string $url, ?string $publicId, int $owned, int $order): void
    {
        Database::run('UPDATE shop_founders SET name=?, image_url=?, image_public_id=?, image_owned=?, sort_order=? WHERE id=?', [$name, $url, $publicId, $owned, $order, $id]);
    }
    public function delete(int $id): void { Database::run('DELETE FROM shop_founders WHERE id = ?', [$id]); }
}
