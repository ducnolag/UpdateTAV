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

    // ------------------------------------------------------------------
    // Gắn tài khoản khách để tích điểm (UC-3.1, D-28, D-52)
    // ------------------------------------------------------------------

    /**
     * Các tài khoản KHÁCH HÀNG có số điện thoại $phone (số điện thoại không bắt buộc duy nhất nên có thể nhiều tài khoản).
     * Tài khoản đang hoạt động lên trước; tài khoản bị khoá vẫn trả về để nơi gọi báo đúng lý do không gắn được.
     *
     * @return array[] id, full_name, email, points, status
     */
    public function customersByPhone(string $phone, int $limit): array
    {
        return Database::run(
            "SELECT id, full_name, email, points, status
               FROM users
              WHERE phone = ? AND role = 'customer'
              ORDER BY (status <> 'active'), id
              LIMIT ?",
            [$phone, $limit]
        )->fetchAll();
    }

    /** @return array|null id, full_name, email, phone, points, role, status */
    public function findUser(int $id): ?array
    {
        $row = Database::run('SELECT id, full_name, email, phone, points, role, status FROM users WHERE id = ?', [$id])->fetch();
        return $row ?: null;
    }

    /**
     * Đơn TẠI QUẦY (kênh của tiệm, không phải website) để cộng điểm; khoá dòng đơn. null nếu không phải đơn quầy.
     *
     * @return array{id: int, code: string, user_id: ?int, total: int, points_earned: int, status: string}|null
     */
    public function counterOrderForPoints(int $orderId): ?array
    {
        $row = Database::run(
            "SELECT o.id, o.code, o.user_id, o.total, o.points_earned, o.status
               FROM orders o JOIN sales_channels ch ON ch.id = o.channel_id
              WHERE o.id = ? AND ch.type = 'own' AND ch.code <> 'web'
                FOR UPDATE",
            [$orderId]
        )->fetch();
        if (!$row) {
            return null;
        }
        return [
            'id'            => (int) $row['id'],
            'code'          => $row['code'],
            'user_id'       => $row['user_id'] === null ? null : (int) $row['user_id'],
            'total'         => (int) $row['total'],
            'points_earned' => (int) $row['points_earned'],
            'status'        => $row['status'],
        ];
    }

    public function orderHasPointTransaction(int $orderId): bool
    {
        return (bool) Database::run('SELECT 1 FROM point_transactions WHERE order_id = ? LIMIT 1', [$orderId])->fetchColumn();
    }

    /** Khoá dòng tài khoản và cho biết đó có phải tài khoản khách hàng đang hoạt động không. */
    public function lockActiveCustomer(int $userId): bool
    {
        return (bool) Database::run(
            "SELECT 1 FROM users WHERE id = ? AND role = 'customer' AND status = 'active' FOR UPDATE",
            [$userId]
        )->fetchColumn();
    }

    /** Cộng điểm cho tài khoản, ghi sổ điểm và ghi số điểm đã cộng lên đơn (cùng giao dịch lưu đơn, TT-3.1 bước 17-18). */
    public function addCounterPoints(int $userId, int $orderId, int $points, string $reason, string $now): void
    {
        Database::run('UPDATE users SET points = points + ? WHERE id = ?', [$points, $userId]);
        Database::run(
            'INSERT INTO point_transactions (user_id, order_id, points, reason, created_at) VALUES (?, ?, ?, ?, ?)',
            [$userId, $orderId, $points, mb_substr($reason, 0, 150), $now]
        );
        Database::run('UPDATE orders SET points_earned = ? WHERE id = ?', [$points, $orderId]);
    }
}
