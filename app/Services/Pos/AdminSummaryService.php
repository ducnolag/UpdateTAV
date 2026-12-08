<?php
namespace App\Services\Pos;


use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Core\ValidationException;
use App\Models\SalesChannel;
use App\Repositories\Pos\AdminSummaryRepository;

/**
 * Tổng kết doanh thu các sàn theo ngày. Các sàn (ShopeeFood, GrabFood, Xanh SM) không cho lấy đơn tự động,
 * nên cuối ngày chủ tiệm nhập một dòng cho mỗi sàn: số đơn và doanh thu trước phí. Hệ thống gợi ý phí sàn theo %
 * của kênh, lưu số tiền sàn thực trả để đối soát và nhắc khi một ngày đã qua chưa có tổng kết.
 */
class AdminSummaryService
{
    public const DAY_OPTIONS  = [7, 14, 30, 60];
    public const DEFAULT_DAYS = 14;
    public const REMIND_DAYS  = 7;
    private const MAX_ORDERS  = 10000;

    private AdminSummaryRepository $repo;

    public function __construct(?AdminSummaryRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminSummaryRepository();
    }

    /** @return SalesChannel[] */
    public function channels(): array
    {
        return $this->repo->platformChannels();
    }

    /**
     * Bảng "N ngày gần nhất x các sàn". Mỗi ô có 'state':
     *  - 'entered': đã nhập ('summary' là dòng tổng kết, kèm 'net' = doanh thu - phí và 'diff' = thực nhận - net, null nếu chưa đối soát)
     *  - 'missing': ngày đã qua, sàn đang bật, chưa nhập
     *  - 'today':   hôm nay chưa nhập (ngày chưa kết thúc nên chưa tính là thiếu)
     *  - 'none':    không cần nhập (sàn đã tắt, hoặc ngày trước khi tiệm có dữ liệu đầu tiên)
     *
     * @return array{days: int, dates: string[], channels: SalesChannel[], cells: array<string, array<int, array>>, totals: array<int, array>}
     */
    public function grid(int $days): array
    {
        $days  = in_array($days, self::DAY_OPTIONS, true) ? $days : self::DEFAULT_DAYS;
        $today = date('Y-m-d');
        $from  = date('Y-m-d', strtotime($today . ' -' . ($days - 1) . ' days'));

        $channels = $this->repo->platformChannels();
        $saved    = $this->repo->between($from, $today);
        $first    = $this->repo->firstActivityDate();

        $dates  = [];
        $cells  = [];
        $totals = [];
        for ($i = 0; $i < $days; $i++) {
            $date    = date('Y-m-d', strtotime($today . ' -' . $i . ' days'));
            $dates[] = $date;
            foreach ($channels as $channel) {
                $summary = $saved[$channel->id][$date] ?? null;
                if ($summary !== null) {
                    $cell = ['state' => 'entered', 'summary' => $summary] + $this->reconcile($summary);
                    $t = $totals[$channel->id] ?? ['order_count' => 0, 'gross' => 0, 'fee' => 0, 'net' => 0];
                    $t['order_count'] += $summary['order_count'];
                    $t['gross']       += $summary['gross_revenue'];
                    $t['fee']         += $summary['channel_fee'];
                    $t['net']         += $cell['net'];
                    $totals[$channel->id] = $t;
                } elseif (!$channel->isActive || $first === null || $date < $first) {
                    $cell = ['state' => 'none'];
                } else {
                    $cell = ['state' => $date === $today ? 'today' : 'missing'];
                }
                $cells[$date][$channel->id] = $cell;
            }
        }

        return ['days' => $days, 'dates' => $dates, 'channels' => $channels, 'cells' => $cells, 'totals' => $totals];
    }

    /**
     * Các cặp (ngày, sàn) trong REMIND_DAYS ngày đã qua chưa có tổng kết - cho ô nhắc ở trang Tổng quan.
     * Chỉ xét sàn đang bật, và không xét những ngày trước khi tiệm có đơn hàng hay tổng kết đầu tiên
     * (tiệm chưa dùng hệ thống thì không có gì để nhắc).
     *
     * @return array<int, array{date: string, channel: SalesChannel}> mới nhất trước
     */
    public function missing(): array
    {
        $first = $this->repo->firstActivityDate();
        if ($first === null) {
            return [];
        }
        $today = date('Y-m-d');
        $from  = date('Y-m-d', strtotime($today . ' -' . self::REMIND_DAYS . ' days'));
        $to    = date('Y-m-d', strtotime($today . ' -1 day'));
        $saved = $this->repo->between($from, $to);

        $missing = [];
        for ($date = $to; $date >= $from && $date >= $first; $date = date('Y-m-d', strtotime($date . ' -1 day'))) {
            foreach ($this->repo->platformChannels() as $channel) {
                if ($channel->isActive && !isset($saved[$channel->id][$date])) {
                    $missing[] = ['date' => $date, 'channel' => $channel];
                }
            }
        }
        return $missing;
    }

    /** Tổng kết đã lưu của (sàn, ngày) để điền sẵn vào form sửa; null nếu chưa nhập hoặc tham số sai. */
    public function find(string $channelId, string $date): ?array
    {
        $parsed = \DateTime::createFromFormat('!Y-m-d', $date);
        if (!ctype_digit($channelId) || strlen($channelId) > 9 || $parsed === false || $parsed->format('Y-m-d') !== $date) {
            return null;
        }
        $summary = $this->repo->find((int) $channelId, $date);
        return $summary === null ? null : $summary + $this->reconcile($summary);
    }

    /**
     * Nhập mới hoặc sửa tổng kết của một sàn trong một ngày (mỗi sàn mỗi ngày chỉ một dòng).
     *
     * @param array $input channel_id, summary_date, order_count, gross_revenue, channel_fee (trống: tự tính theo % phí sàn),
     *                     received_amount (trống: chưa đối soát), note
     * @return array{created: bool, summary: array, channel: SalesChannel}
     * @throws ValidationException
     */
    public function save(array $input, int $userId): array
    {
        $channel = $this->channel($input['channel_id'] ?? null);

        $date = AdminInput::nullableDate($input['summary_date'] ?? null, 'ngày tổng kết');
        if ($date === null) {
            throw new ValidationException('Vui lòng chọn ngày tổng kết.');
        }
        if ($date > date('Y-m-d')) {
            throw new ValidationException('Ngày tổng kết không được ở tương lai.');
        }
        if ($date < '2020-01-01') {
            throw new ValidationException('Ngày tổng kết không hợp lệ.');
        }

        $count = AdminInput::int($input['order_count'] ?? null, 'số đơn', 0, self::MAX_ORDERS);
        $gross = AdminInput::money($input['gross_revenue'] ?? null, 'doanh thu trước phí');
        if ($gross > 0 && $count === 0) {
            throw new ValidationException('Đã có doanh thu thì số đơn phải từ 1 trở lên.');
        }

        $fee = AdminInput::nullableMoney($input['channel_fee'] ?? null, 'phí sàn');
        if ($fee === null) {
            $fee = self::suggestFee($gross, $channel->commissionRate);
        }
        if ($fee > $gross) {
            throw new ValidationException('Phí sàn không được lớn hơn doanh thu.');
        }

        $received = AdminInput::nullableMoney($input['received_amount'] ?? null, 'số tiền sàn thực trả');
        $note     = AdminInput::text($input['note'] ?? null, 'ghi chú', 0, 255);

        $existing = $this->repo->find($channel->id, $date);
        $this->repo->save($channel->id, $date, $count, $gross, $fee, $received, $note === '' ? null : $note, $userId);
        $summary = $this->repo->find($channel->id, $date);

        ActivityLog::record(
            'summary.save',
            'channel_summary',
            $summary['id'],
            $channel->name . ' ngày ' . date('d/m/Y', strtotime($date)) . ': ' . $count . ' đơn, ' . money($gross)
            . ', phí ' . money($fee) . ($received === null ? '' : ', thực nhận ' . money($received))
            . ($existing === null ? '' : ' (sửa)')
        );
        return ['created' => $existing === null, 'summary' => $summary + $this->reconcile($summary), 'channel' => $channel];
    }

    /** Xoá một tổng kết nhập nhầm. */
    public function delete(int $id): void
    {
        $summary = $id < 1 ? null : $this->repo->findById($id);
        if ($summary === null) {
            throw new ValidationException('Tổng kết này không tồn tại hoặc đã bị xoá.');
        }
        $this->repo->delete($id);
        ActivityLog::record(
            'summary.delete',
            'channel_summary',
            $id,
            'Kênh #' . $summary['channel_id'] . ' ngày ' . date('d/m/Y', strtotime($summary['summary_date']))
            . ': ' . $summary['order_count'] . ' đơn, ' . money($summary['gross_revenue'])
        );
    }

    /** Phí sàn gợi ý = doanh thu x % phí của kênh, làm tròn tới đồng. */
    public static function suggestFee(int $gross, string $commissionRate): int
    {
        return (int) round($gross * (float) $commissionRate / 100);
    }

    // ------------------------------------------------------------------

    /**
     * Đối soát: tiền tiệm phải nhận (net) và chênh lệch so với tiền sàn thực trả.
     *
     * @return array{net: int, diff: ?int} diff âm: sàn trả thiếu; null: chưa nhập tiền thực nhận
     */
    private function reconcile(array $summary): array
    {
        $net = $summary['gross_revenue'] - $summary['channel_fee'];
        return [
            'net'  => $net,
            'diff' => $summary['received_amount'] === null ? null : $summary['received_amount'] - $net,
        ];
    }

    private function channel($value): SalesChannel
    {
        $id = is_string($value) && ctype_digit($value) ? (int) $value : 0;
        foreach ($this->repo->platformChannels() as $channel) {
            if ($channel->id === $id) {
                return $channel;
            }
        }
        throw new ValidationException('Vui lòng chọn sàn.');
    }
}
