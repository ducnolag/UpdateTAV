<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Services\Catalog\InventoryApprovalService;
use App\Services\System\Settings;

/**
 * UC-5.9 Duyệt yêu cầu thay đổi kho. Chủ tiệm: màn "Yêu cầu chờ duyệt", duyệt / từ chối kèm lý do.
 * Nhân viên kho: màn "Yêu cầu của tôi" để xem kết quả duyệt và lý do từ chối.
 */
class ApprovalController extends AdminController
{
    private const BASE = '/admin/kho/duyet';

    private InventoryApprovalService $approvals;

    public function __construct()
    {
        $this->approvals = new InventoryApprovalService();
    }

    public function index(): void
    {
        $this->admin('admin/inventory/approvals', [
            'title'     => 'Yêu cầu chờ duyệt',
            'active'    => 'approvals',
            'groups'    => $this->approvals->pending(),
            'types'     => InventoryApprovalService::TYPES,
            'labels'    => InventoryApprovalService::TYPE_LABELS,
            'statuses'  => InventoryApprovalService::STATUSES,
            'recent'    => $this->approvals->recentDecided(),
            'reasonMin' => max(1, Settings::int('approval_reject_reason_min_length')),
            'reasonMax' => min(200, max(1, Settings::int('approval_reject_reason_max_length'))),
            // Lý do vừa nhập bị lỗi: mở lại đúng ô từ chối của yêu cầu đó
            'oldRejectId' => (int) old('reject_id'),
            'oldReason'   => old('reason'),
        ]);
    }

    public function approve(string $id): void
    {
        try {
            $request = $this->approvals->decide($this->id($id), 'approve', '', (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage());
        }
        $this->done(self::BASE, 'Đã duyệt: ' . $request['summary'] . '.');
    }

    public function reject(string $id): void
    {
        try {
            $request = $this->approvals->decide($this->id($id), 'reject', $this->input('reason'), (int) Auth::id());
        } catch (ValidationException $e) {
            $this->fail(self::BASE, $e->getMessage(), [
                'reject_id' => (string) $this->id($id), 'reason' => mb_substr($this->input('reason'), 0, 500),
            ]);
        }
        $this->done(self::BASE, 'Đã từ chối: ' . $request['summary'] . '.');
    }

    /** "Yêu cầu của tôi": người lập xem kết quả duyệt / lý do từ chối; mở trang là đánh dấu đã xem. */
    public function mine(): void
    {
        $this->admin('admin/inventory/my_requests', $this->approvals->mine((int) Auth::id(), (int) $this->query('trang')) + [
            'title'    => 'Yêu cầu của tôi',
            'active'   => 'myrequests',
            'labels'   => InventoryApprovalService::TYPE_LABELS,
            'statuses' => InventoryApprovalService::STATUSES,
        ]);
    }
}
