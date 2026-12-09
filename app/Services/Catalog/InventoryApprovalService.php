<?php
namespace App\Services\Catalog;

use App\Core\Events;
use App\Core\ValidationException;
use App\Repositories\Catalog\ChangeRequestRepository;
use App\Repositories\Catalog\InventoryRepository;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Services\System\Notifier;
use App\Services\System\Settings;

/**
 * Duyệt yêu cầu thay đổi kho (UC-5.9, D-43): chủ tiệm duyệt hoặc từ chối (kèm lý do) từng yêu cầu do nhân viên kho lập.
 * CHỈ KHI DUYỆT hệ thống mới đổi số liệu kho:
 *  - yêu cầu nhập hàng: chỉ chuyển "Đã duyệt", không đổi tồn, không ghi sổ kho;
 *  - phiếu nhập: cộng tồn, tính lại giá vốn, ghi sổ kho, đóng yêu cầu nhập hàng liên kết (D-87);
 *  - phiếu kiểm kho có lệch: cộng / trừ phần chênh lệch, ghi sổ kho "Điều chỉnh";
 *  - thêm / sửa / xoá nhà cung cấp, nguyên liệu, định mức: cập nhật dữ liệu kho nền.
 * Áp thay đổi, sổ kho, trạng thái bán của món và nhật ký nằm trong MỘT giao dịch; lỗi thì huỷ toàn bộ.
 * Mỗi yêu cầu chỉ duyệt hoặc từ chối một lần (khoá dòng): lần bấm sau nhận "Yêu cầu này đã được xử lý.".
 */
class InventoryApprovalService
{
    public const TYPES = [
        'stock_request' => 'Yêu cầu nhập hàng',
        'purchase'      => 'Phiếu nhập',
        'base'          => 'Nhà cung cấp, nguyên liệu, định mức',
        'stock_count'   => 'Phiếu kiểm kho có lệch',
    ];

    public const TYPE_LABELS = [
        'stock_request' => 'Yêu cầu nhập hàng',
        'purchase'      => 'Phiếu nhập',
        'stock_count'   => 'Phiếu kiểm kho',
        'supplier'      => 'Nhà cung cấp',
        'ingredient'    => 'Nguyên liệu',
        'recipe'        => 'Định mức món',
    ];

    public const STATUSES = ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối'];

    public const RECENT = 20;

    /** Loại thông báo nội bộ (Notifier) báo người lập kết quả duyệt / từ chối. */
    public const NOTIFICATION_TYPE = 'stock.change_decided';

    private ChangeRequestRepository $requests;
    private InventoryRepository $inventoryRepo;
    private InventoryService $inventory;
    private StockRequestService $stockRequests;

    public function __construct(
        ?ChangeRequestRepository $requests = null,
        ?InventoryService $inventory = null,
        ?StockRequestService $stockRequests = null
    ) {
        $this->requests      = $requests ?? new ChangeRequestRepository();
        $this->inventoryRepo = new InventoryRepository();
        $this->inventory     = $inventory ?? new InventoryService();
        $this->stockRequests = $stockRequests ?? new StockRequestService(null, $this->inventory);
    }

    // ------------------------------------------------------------------
    // Đọc
    // ------------------------------------------------------------------

    public function pendingCount(): int
    {
        return $this->requests->pendingCount();
    }

    /**
     * Các yêu cầu đang chờ duyệt, gom theo loại (thứ tự của TYPES), mỗi yêu cầu kèm chi tiết và so sánh trước / sau.
     *
     * @return array<string, array[]> khoá nhóm => các yêu cầu (dòng change_requests + 'detail')
     */
    public function pending(): array
    {
        $groups = array_fill_keys(array_keys(self::TYPES), []);
        foreach ($this->requests->pending() as $request) {
            $group = isset($groups[$request['type']]) ? $request['type'] : 'base';
            $groups[$group][] = $request + ['detail' => $this->detail($request)];
        }
        return $groups;
    }

    /** @return array[] Yêu cầu vừa duyệt / từ chối gần đây. */
    public function recentDecided(): array
    {
        return $this->requests->recentDecided(self::RECENT);
    }

    /**
     * Một trang "Yêu cầu của tôi" của người lập, và đánh dấu đã xem các kết quả duyệt / từ chối (báo người lập kết quả).
     *
     * @return array{requests: array[], total: int, page: int, totalPages: int}
     */
    public function mine(int $userId, int $page): array
    {
        $perPage    = InventoryService::PER_PAGE;
        $total      = $this->requests->countOfRequester($userId);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);
        $rows       = $total === 0 ? [] : $this->requests->ofRequester($userId, $perPage, ($page - 1) * $perPage);
        $this->requests->markSeen($userId, date('Y-m-d H:i:s'));
        // Đã xem kết quả ở đây thì chuông đầu trang không còn đếm các thông báo kết quả duyệt nữa
        Notifier::markTypeRead($userId, self::NOTIFICATION_TYPE);
        return ['requests' => $rows, 'total' => $total, 'page' => $page, 'totalPages' => $totalPages];
    }

    /** Số yêu cầu của người lập đã có kết quả mà chưa xem (dòng có chữ "Mới" ở màn "Yêu cầu của tôi"; số trên chuông do Notifier đếm). */
    public function unseenResults(int $userId): int
    {
        return $this->requests->unseenResultCount($userId);
    }

    /** Yêu cầu bị từ chối của chính người lập, để mở lại form "sửa rồi gửi lại" với nội dung đã nhập; null nếu không hợp lệ. */
    public function rejectedOf(int $requestId, int $userId, string $type): ?array
    {
        $request = $requestId > 0 ? $this->requests->find($requestId) : null;
        if ($request === null || $request['status'] !== 'rejected' || $request['type'] !== $type || (int) $request['requested_by'] !== $userId) {
            return null;
        }
        return $request;
    }

    // ------------------------------------------------------------------
    // Duyệt / từ chối
    // ------------------------------------------------------------------

    /**
     * @param string $decision 'approve' | 'reject'
     * @param string $reason   lý do từ chối (bắt buộc khi từ chối)
     * @return array dòng yêu cầu sau khi xử lý
     * @throws ValidationException
     */
    public function decide(int $requestId, string $decision, string $reason, int $deciderId): array
    {
        if ($decision !== 'approve' && $decision !== 'reject') {
            throw new ValidationException('Quyết định không hợp lệ.');
        }
        if ($decision === 'reject') {
            $min    = max(1, Settings::int('approval_reject_reason_min_length'));
            $max    = min(200, max($min, Settings::int('approval_reject_reason_max_length')));
            $reason = AdminInput::text($reason, 'lý do từ chối', $min, $max);
        }

        return $this->requests->transaction(function () use ($requestId, $decision, $reason, $deciderId): array {
            $request = $requestId > 0 ? $this->requests->lock($requestId) : null;
            if ($request === null) {
                throw new ValidationException('Không tìm thấy yêu cầu.');
            }
            if ($request['status'] !== 'pending') {
                throw new ValidationException('Yêu cầu này đã được xử lý.');
            }
            $now = date('Y-m-d H:i:s');

            if ($decision === 'reject') {
                $this->reject($request, $deciderId, $now, $reason);
                $this->requests->decide($requestId, 'rejected', $deciderId, $now, $reason);
                ActivityLog::record('stockchange.reject', 'change_request', $requestId, $request['summary'] . ' - lý do: ' . $reason);
            } else {
                try {
                    $this->apply($request, $deciderId, $now);
                } catch (ValidationException $e) {
                    // Món / nguyên liệu trong yêu cầu đã bị xoá, yêu cầu nhập hàng đã đóng...: không áp dụng, để chủ tiệm từ chối
                    throw new ValidationException('Không áp dụng được yêu cầu: ' . $e->getMessage() . ' Hãy từ chối yêu cầu này.');
                }
                $this->requests->decide($requestId, 'approved', $deciderId, $now, null);
                ActivityLog::record('stockchange.approve', 'change_request', $requestId, $request['summary']);
            }

            // Báo người lập kết quả (TT-5.9 bước 22): thông báo nội bộ ở chuông đầu trang, kèm lý do nếu từ chối, ghi cùng giao dịch.
            // Kết quả cũng hiện ở màn "Yêu cầu của tôi" và trên chứng từ.
            $this->notifyRequester($request, $decision === 'approve', $reason, $deciderId);
            Events::dispatch('stock.change_decided', [
                'request_id'   => $requestId,
                'type'         => $request['type'],
                'action'       => $request['action'],
                'ref_id'       => $request['ref_id'],
                'status'       => $decision === 'approve' ? 'approved' : 'rejected',
                'reason'       => $decision === 'approve' ? null : $reason,
                'requested_by' => $request['requested_by'] === null ? null : (int) $request['requested_by'],
                'decided_by'   => $deciderId,
            ]);
            return $this->requests->find($requestId);
        });
    }

    /** Ghi thông báo cho người lập yêu cầu; liên kết mở đúng chứng từ / yêu cầu vừa có kết quả. */
    private function notifyRequester(array $request, bool $approved, string $reason, int $deciderId): void
    {
        $requesterId = (int) ($request['requested_by'] ?? 0);
        if ($requesterId < 1 || $requesterId === $deciderId) {
            return;
        }
        Notifier::notify(
            $requesterId,
            self::NOTIFICATION_TYPE,
            ($approved ? 'Đã duyệt: ' : 'Bị từ chối: ') . $request['summary'],
            $approved ? '' : 'Lý do: ' . $reason,
            self::linkOf($request)
        );
    }

    /** Trang người lập xem lại yêu cầu: chứng từ (yêu cầu nhập hàng, phiếu nhập, phiếu kiểm kho) hoặc dòng ở "Yêu cầu của tôi". */
    public static function linkOf(array $request): string
    {
        $ref = (int) ($request['ref_id'] ?? 0);
        switch ($ref > 0 ? $request['type'] : '') {
            case 'stock_request':
                return '/admin/kho/yeu-cau-nhap/' . $ref;
            case 'purchase':
                return '/admin/kho/nhap-hang/' . $ref;
            case 'stock_count':
                return '/admin/kho/kiem-kho/' . $ref;
            default:
                return '/admin/kho/yeu-cau-cua-toi#yc-' . (int) $request['id'];
        }
    }

    private function apply(array $request, int $deciderId, string $now): void
    {
        switch ($request['type']) {
            case 'stock_request':
                $this->stockRequests->approve((int) $request['ref_id'], $deciderId, $now);
                return;
            case 'purchase':
                $this->inventory->applyPurchase((int) $request['ref_id'], $deciderId, $now);
                return;
            case 'stock_count':
                $this->inventory->applyCount((int) $request['ref_id'], $deciderId, $now);
                return;
            default:
                $this->inventory->applyChange($request);
        }
    }

    /** Từ chối: không đổi số liệu kho; chứng từ liên quan ghi "Từ chối" kèm lý do để người lập thấy. */
    private function reject(array $request, int $deciderId, string $now, string $reason): void
    {
        switch ($request['type']) {
            case 'stock_request':
                $this->stockRequests->reject((int) $request['ref_id'], $deciderId, $now, $reason);
                return;
            case 'purchase':
                $this->inventory->rejectPurchase((int) $request['ref_id'], $deciderId, $now, $reason);
                return;
            case 'stock_count':
                $this->inventory->rejectCount((int) $request['ref_id'], $deciderId, $now, $reason);
                return;
        }
    }

    // ------------------------------------------------------------------
    // Chi tiết và so sánh trước / sau cho màn "Yêu cầu chờ duyệt"
    // ------------------------------------------------------------------

    /**
     * @return array{kind: string, missing?: bool, ...}
     *   kind 'stock_request': header, lines[name, unit, qty, unit_cost, amount, stock, min]
     *   kind 'purchase':      header, request (yêu cầu liên kết hoặc null), lines[name, unit, expected (?int), qty, unit_cost, amount,
     *                         stock, stock_after, avg, avg_after]
     *   kind 'stock_count':   header, lines[name, unit, system, actual, diff, stock, stock_after, reason]
     *   kind 'fields':        rows[label, before, after] (nhà cung cấp, nguyên liệu)
     *   kind 'recipe':        product (tên món hoặc null), rows[name, before, after]
     */
    public function detail(array $request): array
    {
        $refId = (int) ($request['ref_id'] ?? 0);
        switch ($request['type']) {
            case 'stock_request':
                $data = $this->stockRequests->find($refId);
                if ($data === null) {
                    return ['kind' => 'stock_request', 'missing' => true];
                }
                $lines = [];
                foreach ($data['items'] as $item) {
                    $qty     = InventoryService::toMilli($item['quantity']);
                    $lines[] = [
                        'name'      => $item['name'],
                        'unit'      => $item['unit'],
                        'qty'       => $qty,
                        'unit_cost' => (int) $item['unit_cost'],
                        'amount'    => (int) round($qty * (int) $item['unit_cost'] / 1000),
                        'stock'     => InventoryService::toMilli($item['stock_qty']),
                        'min'       => InventoryService::toMilli($item['min_qty']),
                    ];
                }
                return ['kind' => 'stock_request', 'header' => $data['request'], 'lines' => $lines];

            case 'purchase':
                $data = $this->inventory->purchase($refId);
                if ($data === null) {
                    return ['kind' => 'purchase', 'missing' => true];
                }
                $linked   = $data['purchase']['stock_request_id'] === null ? null : $this->stockRequests->find((int) $data['purchase']['stock_request_id']);
                $expected = [];
                foreach ($linked['items'] ?? [] as $item) {
                    $expected[(int) $item['ingredient_id']] = InventoryService::toMilli($item['quantity']);
                }
                $lines = [];
                foreach ($data['items'] as $item) {
                    $qty      = InventoryService::toMilli($item['quantity']);
                    $stock    = InventoryService::toMilli($item['stock_qty']);
                    $base     = max(0, $stock);
                    $avg      = (int) $item['avg_cost'];
                    $lines[]  = [
                        'name'        => $item['name'],
                        'unit'        => $item['unit'],
                        'expected'    => $expected[(int) $item['ingredient_id']] ?? null,
                        'qty'         => $qty,
                        'unit_cost'   => (int) $item['unit_cost'],
                        'amount'      => (int) round($qty * (int) $item['unit_cost'] / 1000),
                        'stock'       => $stock,
                        'stock_after' => $stock + $qty,
                        'avg'         => $avg,
                        'avg_after'   => $base + $qty > 0 ? (int) round(($base * $avg + $qty * (int) $item['unit_cost']) / ($base + $qty)) : $avg,
                    ];
                    unset($expected[(int) $item['ingredient_id']]);
                }
                // Nguyên liệu có trong yêu cầu nhưng phiếu không nhập: chủ tiệm thấy chênh lệch trước khi duyệt (D-87)
                $notReceived = [];
                foreach ($linked['items'] ?? [] as $item) {
                    if (isset($expected[(int) $item['ingredient_id']])) {
                        $notReceived[] = ['name' => $item['name'], 'unit' => $item['unit'], 'expected' => $expected[(int) $item['ingredient_id']]];
                    }
                }
                return [
                    'kind' => 'purchase', 'header' => $data['purchase'], 'request' => $linked['request'] ?? null,
                    'lines' => $lines, 'not_received' => $notReceived,
                ];

            case 'stock_count':
                $data = $this->inventory->count($refId);
                if ($data === null) {
                    return ['kind' => 'stock_count', 'missing' => true];
                }
                $lines = [];
                foreach ($data['items'] as $item) {
                    $system  = InventoryService::toMilli($item['system_qty']);
                    $actual  = InventoryService::toMilli($item['actual_qty']);
                    $stock   = InventoryService::toMilli($item['stock_qty']);
                    $lines[] = [
                        'name'        => $item['name'],
                        'unit'        => $item['unit'],
                        'system'      => $system,
                        'actual'      => $actual,
                        'diff'        => $actual - $system,
                        'stock'       => $stock,
                        'stock_after' => $stock + ($actual - $system),
                        'reason'      => (string) ($item['reason'] ?? ''),
                    ];
                }
                return ['kind' => 'stock_count', 'header' => $data['count'], 'lines' => $lines];

            case 'recipe':
                $product = $this->inventoryRepo->findProduct($refId);
                $before  = is_array($request['payload']['before']['rows'] ?? null) ? $request['payload']['before']['rows'] : [];
                $after   = is_array($request['payload']['after']['rows'] ?? null) ? $request['payload']['after']['rows'] : [];
                $names   = is_array($request['payload']['names'] ?? null) ? $request['payload']['names'] : [];
                $rows    = [];
                foreach (array_keys($before + $after) as $ingredientId) {
                    $rows[] = [
                        'name'   => (string) ($names[$ingredientId] ?? ('#' . $ingredientId)),
                        'before' => isset($before[$ingredientId]) ? InventoryService::toMilli($before[$ingredientId]) : null,
                        'after'  => isset($after[$ingredientId]) ? InventoryService::toMilli($after[$ingredientId]) : null,
                    ];
                }
                return ['kind' => 'recipe', 'product' => $product['name'] ?? null, 'missing' => $product === null, 'rows' => $rows];

            default:
                $labels = $request['type'] === 'supplier'
                    ? ['name' => 'Tên', 'phone' => 'Điện thoại', 'address' => 'Địa chỉ', 'note' => 'Ghi chú']
                    : ['name' => 'Tên nguyên liệu', 'unit' => 'Đơn vị tính', 'min_qty' => 'Ngưỡng cảnh báo'];
                $before = is_array($request['payload']['before'] ?? null) ? $request['payload']['before'] : null;
                $after  = is_array($request['payload']['after'] ?? null) ? $request['payload']['after'] : null;
                $rows   = [];
                foreach ($labels as $key => $label) {
                    $format = static function (?array $side) use ($key): ?string {
                        if ($side === null) {
                            return null;
                        }
                        $value = (string) ($side[$key] ?? '');
                        return $key === 'min_qty' ? InventoryService::qty($value) : $value;
                    };
                    $rows[] = ['label' => $label, 'before' => $format($before), 'after' => $format($after)];
                }
                $exists = $request['action'] === 'create' || $refId === 0
                    || ($request['type'] === 'supplier' ? $this->inventory->supplier($refId) : $this->inventory->ingredient($refId)) !== null;
                return ['kind' => 'fields', 'rows' => $rows, 'missing' => !$exists];
        }
    }
}
