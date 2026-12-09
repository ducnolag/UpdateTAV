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
            'SELECT s.*, u.full_name AS created_by_name
               FROM channel_daily_summaries s LEFT JOIN users u ON u.id = s.created_by
              WHERE s.channel_id = ? AND s.summary_date = ?',
            [$channelId, $date]
        )->fetch();
        return $row ? $this->cast($row) : null;
    }

    public function findById(int $id): ?array
    {
        $row = Database::run('SELECT * FROM channel_daily_summaries WHERE id = ?', [$id])->fetch();
        return $row ? $this->cast($row) : null;
    }

    /**
     * Thêm tổng kết của (sàn, ngày), hoặc ghi đè nếu đã có (khoá duy nhất channel_id + summary_date).
     * Ghi đè thì người nhập (created_by) và thời điểm (updated_at) là của lần nhập sau cùng (UC-3.2 bước 7).
     */
    public function save(
        int $channelId, string $date, int $orderCount, int $gross, int $fee, int $otherDeduction,
        ?int $received, ?string $note, ?int $userId, string $now
    ): void {
        Database::run(
            'INSERT INTO channel_daily_summaries
                    (channel_id, summary_date, order_count, gross_revenue, channel_fee, other_deduction, received_amount, note,
                     created_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE order_count = VALUES(order_count), gross_revenue = VALUES(gross_revenue),
                    channel_fee = VALUES(channel_fee), other_deduction = VALUES(other_deduction),
                    received_amount = VALUES(received_amount), note = VALUES(note),
                    created_by = VALUES(created_by), updated_at = VALUES(updated_at)',
            [$channelId, $date, $orderCount, $gross, $fee, $otherDeduction, $received, $note, $userId, $now, $now]
        );
    }

    /**
     * Số đơn và doanh thu của các đơn sàn ĐÃ GHI trong hệ thống theo (sàn, ngày tạo đơn), không tính đơn đã huỷ:
     * đơn nhận qua API (UC-3.3) và đơn ghi tay (UC-3.1). Dùng để so với số tổng kết chủ tiệm nhập (UC-3.2 bước 8).
     *
     * @return array<int, array<string, array{count: int, revenue: int}>> [id kênh => ['Y-m-d' => ...]]
     */
    public function recordedBetween(string $from, string $to): array
    {
        $rows = Database::run(
            "SELECT o.channel_id, DATE(o.created_at) AS day, COUNT(*) AS order_count, COALESCE(SUM(o.total), 0) AS revenue
               FROM orders o JOIN sales_channels c ON c.id = o.channel_id
              WHERE c.type = 'platform' AND o.status <> 'cancelled'
                AND o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)
              GROUP BY o.channel_id, DATE(o.created_at)",
            [$from . ' 00:00:00', $to]
        )->fetchAll();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['channel_id']][$row['day']] = ['count' => (int) $row['order_count'], 'revenue' => (int) $row['revenue']];
        }
        return $map;
    }

    /**
     * Danh sách đơn của một sàn đã ghi trong một ngày (kể cả đơn đã huỷ, để chủ tiệm thấy vì sao không được tính).
     *
     * @return array[] id, code, external_code, via_api, status, total, channel_fee, created_at
     */
    public function recordedOrders(int $channelId, string $date): array
    {
        return Database::run(
            'SELECT id, code, external_code, via_api, status, total, channel_fee, created_at
               FROM orders
              WHERE channel_id = ? AND created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
              ORDER BY created_at, id',
            [$channelId, $date . ' 00:00:00', $date]
        )->fetchAll();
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
            'other_deduction' => (int) ($row['other_deduction'] ?? 0),
            'received_amount' => $row['received_amount'] === null ? null : (int) $row['received_amount'],
            'note'            => $row['note'],
            'created_by_name' => $row['created_by_name'] ?? null,
            // Thời điểm nhập sau cùng: updated_at của lần ghi đè; dòng nhập trước khi có cột này thì lấy created_at
            'entered_at'      => $row['updated_at'] ?? ($row['created_at'] ?? null),
        ];
    }
}
