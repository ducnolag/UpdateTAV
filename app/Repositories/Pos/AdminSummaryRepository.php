<?php
namespace App\Repositories\Pos;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\SalesChannel;

/** SQL của màn hình Tổng kết sàn: bảng channel_daily_summaries (mỗi sàn mỗi ngày một dòng do chủ tiệm nhập). */
class AdminSummaryRepository extends AdminRepository
{
    /** @return SalesChannel[] Các sàn, kể cả sàn đã tắt (số liệu cũ của sàn đó vẫn xem và sửa được). */
    public function platformChannels(): array
    {
        $rows = Database::run("SELECT * FROM sales_channels WHERE type = 'platform' ORDER BY id")->fetchAll();
        return array_map([SalesChannel::class, 'fromRow'], $rows);
    }

    /**
     * Các tổng kết trong khoảng ngày [from, to].
     *
     * @return array<int, array<string, array>> [id kênh => ['Y-m-d' => dòng tổng kết]]
     */
    public function between(string $from, string $to): array
    {
        $rows = Database::run(
            'SELECT s.*, u.full_name AS created_by_name
               FROM channel_daily_summaries s LEFT JOIN users u ON u.id = s.created_by
              WHERE s.summary_date BETWEEN ? AND ?',
            [$from, $to]
        )->fetchAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['channel_id']][$row['summary_date']] = $this->cast($row);
        }
        return $map;
    }

    public function find(int $channelId, string $date): ?array
    {
        $row = Database::run(
            'SELECT * FROM channel_daily_summaries WHERE channel_id = ? AND summary_date = ?',
            [$channelId, $date]
        )->fetch();
        return $row ? $this->cast($row) : null;
    }

    public function findById(int $id): ?array
    {
        $row = Database::run('SELECT * FROM channel_daily_summaries WHERE id = ?', [$id])->fetch();
        return $row ? $this->cast($row) : null;
    }

    /** Thêm tổng kết của (sàn, ngày), hoặc ghi đè nếu đã có (khoá duy nhất channel_id + summary_date). */
    public function save(int $channelId, string $date, int $orderCount, int $gross, int $fee, ?int $received, ?string $note, ?int $userId): void
    {
        Database::run(
            'INSERT INTO channel_daily_summaries
                    (channel_id, summary_date, order_count, gross_revenue, channel_fee, received_amount, note, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE order_count = VALUES(order_count), gross_revenue = VALUES(gross_revenue),
                    channel_fee = VALUES(channel_fee), received_amount = VALUES(received_amount), note = VALUES(note)',
            [$channelId, $date, $orderCount, $gross, $fee, $received, $note, $userId]
        );
    }

    public function delete(int $id): void
    {
        Database::run('DELETE FROM channel_daily_summaries WHERE id = ?', [$id]);
    }

    /**
     * Ngày đầu tiên tiệm có dữ liệu bán hàng (đơn đầu tiên hoặc tổng kết sớm nhất); null nếu chưa có gì.
     * Dùng để không nhắc nhập tổng kết cho những ngày tiệm chưa dùng hệ thống.
     */
    public function firstActivityDate(): ?string
    {
        $date = Database::run(
            'SELECT MIN(d) FROM (
                 SELECT DATE(MIN(created_at)) AS d FROM orders
                 UNION ALL
                 SELECT MIN(summary_date) FROM channel_daily_summaries
             ) t'
        )->fetchColumn();
        return $date ?: null;
    }

    private function cast(array $row): array
    {
        return [
            'id'              => (int) $row['id'],
            'channel_id'      => (int) $row['channel_id'],
            'summary_date'    => $row['summary_date'],
            'order_count'     => (int) $row['order_count'],
            'gross_revenue'   => (int) $row['gross_revenue'],
            'channel_fee'     => (int) $row['channel_fee'],
            'received_amount' => $row['received_amount'] === null ? null : (int) $row['received_amount'],
            'note'            => $row['note'],
            'created_by_name' => $row['created_by_name'] ?? null,
        ];
    }
}
