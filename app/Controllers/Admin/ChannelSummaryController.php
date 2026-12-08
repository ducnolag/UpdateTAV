<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Pos\AdminSummaryService;

/** Tổng kết sàn theo ngày (chỉ chủ tiệm): bảng đã nhập / còn thiếu, form nhập - sửa, đối soát tiền sàn trả. */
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
            'title'      => 'Tổng kết sàn',
            'active'     => 'summaries',
            'dayOptions' => AdminSummaryService::DAY_OPTIONS,
            'editing'    => $this->summaries->find($channelId, $date),
            'pickChannel' => ctype_digit($channelId) ? (int) $channelId : 0,
            'pickDate'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '',
        ]);
    }

    public function store(): void
    {
        $back = $this->backTo(self::BASE);
        try {
            $result = $this->summaries->save($_POST, (int) Auth::id());
        } catch (ValidationException $e) {
            // Quay lại đúng ô đang nhập, giữ các số vừa gõ
            $query = http_build_query(array_filter([
                'ngay'    => $this->input('days'),
                'kenh'    => $this->input('channel_id'),
                'ngay-tk' => $this->input('summary_date'),
            ], static function (string $v): bool { return $v !== ''; }));
            $this->fail(self::BASE . ($query === '' ? '' : '?' . $query) . '#nhap', $e->getMessage(), $this->oldInput());
        }

        $summary = $result['summary'];
        $message = ($result['created'] ? 'Đã lưu tổng kết ' : 'Đã cập nhật tổng kết ')
            . $result['channel']->name . ' ngày ' . date('d/m/Y', strtotime($summary['summary_date']))
            . ': tiệm thực nhận ' . money($summary['net']) . ' sau phí.';
        if ($summary['diff'] !== null && $summary['diff'] !== 0) {
            $message .= ' Chênh lệch đối soát: ' . ($summary['diff'] > 0 ? '+' : '-') . money(abs($summary['diff'])) . '.';
        }
        $this->done($back, $message);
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
}
