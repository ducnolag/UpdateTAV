<?php
namespace App\Services\Pos;


use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;
use App\Core\ValidationException;
use App\Models\SalesChannel;
use App\Repositories\Pos\AdminSummaryRepository;

/**
 * Tổng kết doanh thu các sàn theo ngày (UC-3.2). Cuối ngày chủ tiệm lấy báo cáo trên ứng dụng của sàn và nhập một dòng
 * cho mỗi sàn: số đơn, doanh thu bán hàng, phí sàn, khoản khấu trừ khác và số tiền sàn thực trả.
 * Hệ thống gợi ý phí sàn theo % của kênh, tính tiền tiệm thực nhận và chênh lệch đối soát, rồi so số vừa nhập với các đơn
 * của sàn đó ĐÃ GHI trong ngày (đơn nhận tự động ở UC-3.3 và đơn ghi tay ở UC-3.1) để đánh dấu ô "lệch";
 * ngày đã qua mà chưa có tổng kết thì nhắc ở trang Tổng quan. Tổng kết không tạo đơn, không trừ kho.
 */
class AdminSummaryService
{
    public const DAY_OPTIONS  = [7, 14, 30, 60];
    public const DEFAULT_DAYS = 14;
    /** Mặc định của tham số "summary_remind_days"; mã dùng remindDays(). */
    public const REMIND_DAYS  = 7;

    private AdminSummaryRepository $repo;

    public function __construct(?AdminSummaryRepository $repo = null)
    {
        $this->repo = $repo ?? new AdminSummaryRepository();
    }

    /** Số đơn tối đa của một dòng tổng kết (tham số "summary_max_orders", mặc định 10.000). */
    public static function maxOrders(): int
    {
        return max(1, Settings::int('summary_max_orders'));
    }

    /** Số ngày đã qua còn được nhắc nhập tổng kết ở trang Tổng quan (tham số "summary_remind_days", mặc định 7; D-27). */
    public static function remindDays(): int
    {
        return max(1, Settings::int('summary_remind_days'));
    }

    /** @return SalesChannel[] */
    public function channels(): array
    {
        return $this->repo->platformChannels();
    }

    /**
     * Bảng "N ngày gần nhất x các sàn". Mỗi ô có 'state':
     *  - 'entered': đã nhập. Kèm 'summary' (dòng tổng kết), 'net' = doanh thu - phí sàn - khấu trừ khác,
     *               'diff' = thực trả - net (null nếu chưa đối soát), và phần so với đơn đã ghi:
     *               'recorded' {count, revenue}, 'compared' (false: ngày đó chưa ghi đơn chi tiết nào của sàn nên không so),
     *               'order_diff', 'revenue_diff', 'mismatch' (true: ô "lệch"; chỉ có khi 'compared')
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
        $recorded = $this->repo->recordedBetween($from, $today);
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
                    $cell = ['state' => 'entered', 'summary' => $summary]
                        + $this->reconcile($summary)
                        + $this->compare($summary, $recorded[$channel->id][$date] ?? null);
                    $t = $totals[$channel->id] ?? ['order_count' => 0, 'gross' => 0, 'fee' => 0, 'other' => 0, 'net' => 0];
                    $t['order_count'] += $summary['order_count'];
                    $t['gross']       += $summary['gross_revenue'];
                    $t['fee']         += $summary['channel_fee'];
                    $t['other']       += $summary['other_deduction'];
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
     * Các cặp (ngày, sàn) trong remindDays() ngày đã qua chưa có tổng kết - cho ô nhắc ở trang Tổng quan.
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
        $from  = date('Y-m-d', strtotime($today . ' -' . self::remindDays() . ' days'));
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

    /**
     * Tổng kết đã lưu của (sàn, ngày) để điền sẵn vào form sửa, kèm đối soát và phần so với đơn đã ghi;
     * null nếu chưa nhập hoặc tham số sai.
     */
    public function find(string $channelId, string $date): ?array
    {
        if (!$this->validCell($channelId, $date)) {
            return null;
        }
        $summary = $this->repo->find((int) $channelId, $date);
        if ($summary === null) {
            return null;
        }
        $recorded = $this->repo->recordedBetween($date, $date)[(int) $channelId][$date] ?? null;
        return $summary + $this->reconcile($summary) + $this->compare($summary, $recorded);
    }

    /**
     * Các đơn của sàn đã ghi trong ngày (đơn nhận tự động và đơn ghi tay), để chủ tiệm kiểm tra khi ô bị "lệch".
     *
     * @return array[] id, code, external_code, via_api (bool), status, total, channel_fee, created_at; tham số sai thì mảng rỗng
     */
    public function recordedOrders(string $channelId, string $date): array
    {
        if (!$this->validCell($channelId, $date)) {
            return [];
        }
        $orders = [];
        foreach ($this->repo->recordedOrders((int) $channelId, $date) as $row) {
            $orders[] = [
                'id'            => (int) $row['id'],
                'code'          => $row['code'],
                'external_code' => $row['external_code'],
                'via_api'       => (int) $row['via_api'] === 1,
                'status'        => $row['status'],
                'total'         => (int) $row['total'],
                'channel_fee'   => (int) $row['channel_fee'],
                'created_at'    => $row['created_at'],
            ];
        }
        return $orders;
    }

    /**
     * Nhập mới hoặc sửa tổng kết của một sàn trong một ngày (mỗi sàn mỗi ngày chỉ một dòng, nhập lại là ghi đè;
     * người nhập và thời điểm là của lần nhập sau cùng).
     *
     * @param array $input channel_id, summary_date, order_count, gross_revenue, channel_fee (trống: tự tính theo % phí sàn),
     *                     other_deduction (trống: 0), received_amount (trống: chưa đối soát), note
     * @return array{created: bool, summary: array, channel: SalesChannel}
     *         summary kèm net, diff và phần so với đơn đã ghi (recorded, compared, order_diff, revenue_diff, mismatch)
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

        $count = AdminInput::int($input['order_count'] ?? null, 'số đơn', 0, self::maxOrders());
        $gross = AdminInput::money($input['gross_revenue'] ?? null, 'doanh thu bán hàng');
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

        $other    = AdminInput::nullableMoney($input['other_deduction'] ?? null, 'khoản khấu trừ khác') ?? 0;
        if ($other > $gross - $fee) {
            // Tiền tiệm thực nhận = doanh thu - phí sàn - khấu trừ khác, không thể âm
            throw new ValidationException(
                'Khoản khấu trừ khác (' . money($other) . ') lớn hơn doanh thu trừ phí sàn (' . money($gross - $fee)
                . ') nên tiền tiệm thực nhận bị âm. Hãy kiểm tra lại doanh thu, phí sàn và khoản khấu trừ khác.'
            );
        }
        $received = AdminInput::nullableMoney($input['received_amount'] ?? null, 'số tiền sàn thực trả');
        $note     = AdminInput::text($input['note'] ?? null, 'ghi chú', 0, 255);

        $existing = $this->repo->find($channel->id, $date);
        $this->repo->save($channel->id, $date, $count, $gross, $fee, $other, $received, $note === '' ? null : $note, $userId, date('Y-m-d H:i:s'));
        $summary  = $this->repo->find($channel->id, $date);
        $recorded = $this->repo->recordedBetween($date, $date)[$channel->id][$date] ?? null;

        ActivityLog::record(
            'summary.save',
            'channel_summary',
            $summary['id'],
            $channel->name . ' ngày ' . date('d/m/Y', strtotime($date)) . ': ' . $count . ' đơn, ' . money($gross)
            . ', phí ' . money($fee) . ($other > 0 ? ', khấu trừ khác ' . money($other) : '')
            . ($received === null ? '' : ', thực nhận ' . money($received))
            . ($existing === null ? '' : ' (sửa)')
        );
        return [
            'created' => $existing === null,
            'summary' => $summary + $this->reconcile($summary) + $this->compare($summary, $recorded),
            'channel' => $channel,
        ];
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
     * Đối soát: tiền tiệm nhận (net) = doanh thu - phí sàn - khấu trừ khác, và chênh lệch so với tiền sàn thực trả.
     *
     * @return array{net: int, diff: ?int} diff âm: sàn trả thiếu; null: chưa nhập tiền sàn thực trả
     */
    private function reconcile(array $summary): array
    {
        $net = $summary['gross_revenue'] - $summary['channel_fee'] - $summary['other_deduction'];
        return [
            'net'  => $net,
            'diff' => $summary['received_amount'] === null ? null : $summary['received_amount'] - $net,
        ];
    }

    /**
     * Chênh lệch với đơn đã ghi = số đơn / doanh thu nhập - số đơn / doanh thu của các đơn sàn đã ghi trong ngày
     * (không tính đơn đã huỷ). Chỉ để cảnh báo, không chặn lưu.
     * Chỉ so khi ngày đó có ít nhất một đơn của sàn đã ghi: tiệm không ghi chi tiết đơn sàn (chỉ nhập tổng kết) thì
     * không có gì để so, ô ở trạng thái trung tính "Chưa ghi đơn chi tiết" chứ không bị đánh dấu lệch.
     *
     * @param array{count: int, revenue: int}|null $recorded null: ngày đó chưa ghi đơn nào của sàn
     * @return array{recorded: array{count: int, revenue: int}, compared: bool, order_diff: int, revenue_diff: int, mismatch: bool}
     */
    private function compare(array $summary, ?array $recorded): array
    {
        $recorded    = $recorded ?? ['count' => 0, 'revenue' => 0];
        $compared    = $recorded['count'] > 0;
        $orderDiff   = $summary['order_count'] - $recorded['count'];
        $revenueDiff = $summary['gross_revenue'] - $recorded['revenue'];
        return [
            'recorded'     => $recorded,
            'compared'     => $compared,
            'order_diff'   => $orderDiff,
            'revenue_diff' => $revenueDiff,
            'mismatch'     => $compared && ($orderDiff !== 0 || $revenueDiff !== 0),
        ];
    }

    private function validCell(string $channelId, string $date): bool
    {
        $parsed = \DateTime::createFromFormat('!Y-m-d', $date);
        return ctype_digit($channelId) && strlen($channelId) <= 9 && $parsed !== false && $parsed->format('Y-m-d') === $date;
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
