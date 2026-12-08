<?php
namespace App\Repositories\Pos;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\SalesChannel;

/** SQL của màn hình Bán tại quầy: kênh bán được chọn, thực đơn và giá riêng theo kênh. */
class AdminPosRepository extends AdminRepository
{
    /**
     * Các kênh nhân viên được ghi đơn: "Tại quầy" và các sàn, chỉ kênh đang bật.
     * Kênh "web" không có ở đây vì đơn website do khách tự đặt.
     *
     * @return SalesChannel[]
     */
    public function sellableChannels(): array
    {
        $rows = Database::run(
            "SELECT * FROM sales_channels WHERE is_active = 1 AND code <> 'web' ORDER BY (type = 'platform'), id"
        )->fetchAll();
        return array_map([SalesChannel::class, 'fromRow'], $rows);
    }

    /**
     * Thực đơn để chọn món: mọi món không ẩn thuộc danh mục đang bật (món tạm hết vẫn hiện nhưng không chọn được).
     *
     * @return array[] id, name, price, image_url, status, category_id, category_name
     */
    public function menu(): array
    {
        return Database::run(
            "SELECT p.id, p.name, p.price, p.image_url, p.status, c.id AS category_id, c.name AS category_name
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE c.is_active = 1 AND p.status <> 'hidden'
              ORDER BY c.sort_order, c.id, TRIM(p.name), p.id"
        )->fetchAll();
    }

    /** @return array<int, array<int, int>> [id kênh => [id món => giá riêng trên kênh đó]] */
    public function channelPrices(): array
    {
        $prices = [];
        foreach (Database::run('SELECT product_id, channel_id, price FROM product_channel_prices')->fetchAll() as $row) {
            $prices[(int) $row['channel_id']][(int) $row['product_id']] = (int) $row['price'];
        }
        return $prices;
    }

    /**
     * Giá riêng của các món trên một kênh (món không có dòng nào thì bán theo giá website).
     *
     * @param int[] $productIds
     * @return array<int, int> id món => giá
     */
    public function channelPricesOf(int $channelId, array $productIds): array
    {
        if (!$productIds) {
            return [];
        }
        $rows = Database::run(
            'SELECT product_id, price FROM product_channel_prices
              WHERE channel_id = ? AND product_id IN (' . $this->placeholders($productIds) . ')',
            array_merge([$channelId], array_values($productIds))
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    }
}
