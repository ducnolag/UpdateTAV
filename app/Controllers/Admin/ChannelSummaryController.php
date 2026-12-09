<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Pos\AdminSummaryService;

/**
 * Tổng kết sàn theo ngày (UC-3.2, chỉ chủ tiệm): bảng đã nhập / còn thiếu / lệch, form nhập - sửa,
 * đối soát tiền sàn trả và so với các đơn sàn đã ghi trong ngày.
 */
class ChannelSummaryController extends AdminController
{
    private const BASE = '/admin/tong-ket-san';

    private AdminSummaryService $summaries;

    public function __construct()
    {
        $this->summaries = new AdminSummaryService();
    }

    public function index(): void
    {
        $days = (int) $this->query('ngay');
        $grid = $this->summaries->grid($days);

        // ?kenh=<id>&ngay-tk=<Y-m-d>: mở sẵn form cho ô vừa bấm trong bảng (điền số đã lưu nếu có)
        $channelId = $this->query('kenh');
        $date      = $this->query('ngay-tk');

        $this->admin('admin/summaries/index', $grid + [
            'title'       => 'Tổng kết sàn',
            'active'      => 'summaries',
            'dayOptions'  => AdminSummaryService::DAY_OPTIONS,
            'maxOrders'   => AdminSummaryService::maxOrders(),
            'editing'     => $this->summaries->find($channelId, $date),
            // Các đơn của sàn đã ghi trong ngày của ô đang mở, để đối chiếu với số tổng kết
            'recorded'    => $this->summaries->recordedOrders($channelId, $date),
            'pickChannel' => ctype_digit($channelId) ? (int) $channelId : 0,
            'pickDate'    => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '',
        ]);
    }

    public function store(): void
    {
        $back = $this->backTo(self::BASE);
        $cell = self::BASE . '?' . http_build_query(array_filter([
            'ngay'    => $this->input('days'),
            'kenh'    => $this->input('channel_id'),
            'ngay-tk' => $this->input('summary_date'),
        ], static function (string $v): bool { return $v !== ''; })) . '#nhap';
        try {
            $result = $this->summaries->save($_POST, (int) Auth::id());
        } catch (ValidationException $e) {
            // Quay lại đúng ô đang nhập, giữ các số vừa gõ
            $this->fail($cell, $e->getMessage(), $this->oldInput());
        }

        // Báo đủ ba ý (UC-3.2 bước 9): tiền tiệm thực nhận, chênh lệch đối soát, chênh lệch với đơn đã ghi
        $summary = $result['summary'];
        $message = ($result['created'] ? 'Đã lưu tổng kết ' : 'Đã cập nhật tổng kết ')
            . $result['channel']->name . ' ngày ' . date('d/m/Y', strtotime($summary['summary_date']))
            . ': tiệm thực nhận ' . money($summary['net']) . ' (doanh thu trừ phí sàn và khấu trừ khác).';
        if ($summary['diff'] === null) {
            $message .= ' Chưa đối soát vì chưa nhập số tiền sàn thực trả.';
        } elseif ($summary['diff'] === 0) {
            $message .= ' Đối soát: sàn trả đủ.';
        } else {
            $message .= ' Chênh lệch đối soát: sàn trả ' . ($summary['diff'] > 0 ? 'thừa ' : 'thiếu ') . money(abs($summary['diff'])) . '.';
        }
        if (!$summary['compared']) {
            // Ngày đó tiệm chưa ghi đơn chi tiết nào của sàn: không có gì để so, không coi là lệch
            $this->done($back, $message . ' Chưa ghi đơn chi tiết của sàn này trong ngày nên không so với đơn đã ghi.');
        }
        if (!$summary['mismatch']) {
            $this->done($back, $message . ' Khớp với ' . $summary['recorded']['count'] . ' đơn đã ghi trong ngày.');
        }

        // Lệch với đơn đã ghi: chỉ cảnh báo, không chặn lưu; mở lại đúng ô để chủ tiệm xem danh sách đơn đã ghi
        flash('success', $message);
        flash('info', 'Lệch với đơn đã ghi: tổng kết nhập ' . $summary['order_count'] . ' đơn, ' . money($summary['gross_revenue'])
            . '; hệ thống đã ghi ' . $summary['recorded']['count'] . ' đơn, ' . money($summary['recorded']['revenue'])
            . ' (chênh ' . self::signed($summary['order_diff']) . ' đơn, ' . self::signed($summary['revenue_diff'], true) . ').'
            . ' Kiểm tra danh sách đơn bên dưới: sửa lại số tổng kết nếu nhập nhầm, hoặc ghi tay đơn còn thiếu ở màn Bán hàng.');
        redirect($cell);
    }

    public function destroy(string $id): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $this->summaries->delete($this->id($id));
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->done($back, 'Đã xoá tổng kết.');
    }

    /** "+2", "-1", "0"; với tiền: "+200.000₫", "-50.000₫". */
    private static function signed(int $value, bool $asMoney = false): string
    {
        $sign = $value > 0 ? '+' : ($value < 0 ? '-' : '');
        return $sign . ($asMoney ? money(abs($value)) : (string) abs($value));
    }
}
