<?php
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ValidationException;
use App\Models\User;
use App\Services\Catalog\InventoryService;
use App\Services\Catalog\StockRequestService;

/**
 * UC-5.8 Yêu cầu nhập hàng: nhân viên kho lập và "Gửi duyệt"; chủ tiệm tự lập thì coi như đã duyệt.
 * Yêu cầu bị từ chối: người lập sửa rồi gửi lại. Yêu cầu đã duyệt là căn cứ lập phiếu nhập (UC-5.5).
 */
class StockRequestController extends AdminController
{
    private const BASE = '/admin/kho/yeu-cau-nhap';

    private StockRequestService $requests;

    public function __construct()
    {
        $this->requests = new StockRequestService();
    }

    private function isOwner(): bool
    {
        return Auth::role() === User::ROLE_OWNER;
    }

    public function index(): void
    {
        $this->admin('admin/inventory/requests', $this->requests->page((int) $this->query('trang')) + [
            'title'    => 'Yêu cầu nhập hàng',
            'active'   => 'stockrequests',
            'statuses' => StockRequestService::STATUSES,
            'isOwner'  => $this->isOwner(),
        ]);
    }

    public function create(): void
    {
        // Mở form lần đầu: điền sẵn các nguyên liệu âm kho hoặc bằng / dưới ngưỡng (UC-5.8 bước 3)
        $this->form(null, ['supplier_id' => '', 'note' => ''], $this->oldLines() ?? $this->requests->suggestedLines());
    }

    public function store(): void
    {
        try {
            $request = $this->requests->create($_POST, (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/them', $e->getMessage(), $this->oldInput(['lines_json' => $this->postedLines()]));
        }
        $this->done(self::BASE . '/' . $request['id'], $request['result'] === InventoryService::SAVED
            ? 'Đã lưu yêu cầu nhập hàng ' . $request['code'] . ' (chủ tiệm tự lập: đã duyệt).'
            : 'Đã gửi duyệt yêu cầu nhập hàng ' . $request['code']);
    }

    public function show(string $id): void
    {
        $data = $this->requests->find($this->id($id));
        if ($data === null) {
            $this->notFound();
            return;
        }
        $this->admin('admin/inventory/request_show', $data + [
            'title'    => 'Yêu cầu nhập hàng ' . $data['request']['code'],
            'active'   => 'stockrequests',
            'statuses' => StockRequestService::STATUSES,
            'isOwner'  => $this->isOwner(),
            'canEdit'  => $this->canResubmit($data['request']),
        ]);
    }

    /** Người lập mở lại yêu cầu bị từ chối để sửa rồi gửi lại. */
    public function edit(string $id): void
    {
        $data = $this->requests->find($this->id($id));
        if ($data === null) {
            $this->notFound();
            return;
        }
        if (!$this->canResubmit($data['request'])) {
            $this->fail(self::BASE . '/' . $data['request']['id'], 'Chỉ người lập mới sửa được yêu cầu nhập hàng bị từ chối.');
        }
        $lines = $this->oldLines();
        if ($lines === null) {
            $lines = [];
            foreach ($data['items'] as $item) {
                $lines[] = [
                    'ingredient_id' => (string) $item['ingredient_id'],
                    'quantity'      => InventoryService::qtyInput($item['quantity']),
                    'unit_cost'     => (string) (int) $item['unit_cost'],
                ];
            }
        }
        $this->form($data['request'], [
            'supplier_id' => (string) $data['request']['supplier_id'],
            'note'        => (string) ($data['request']['note'] ?? ''),
        ], $lines);
    }

    public function update(string $id): void
    {
        $id = $this->id($id);
        try {
            $request = $this->requests->resubmit($id, $_POST, (int) Auth::id(), $this->isOwner());
        } catch (ValidationException $e) {
            $this->fail(self::BASE . '/' . $id . '/sua', $e->getMessage(), $this->oldInput(['lines_json' => $this->postedLines()]));
        }
        $this->done(self::BASE . '/' . $request['id'], $request['result'] === InventoryService::SAVED
            ? 'Đã lưu yêu cầu nhập hàng ' . $request['code'] . ' (chủ tiệm tự lập: đã duyệt).'
            : 'Đã gửi duyệt yêu cầu nhập hàng ' . $request['code']);
    }

    // ------------------------------------------------------------------

    private function form(?array $editing, array $prefill, array $lines): void
    {
        $inventory = new InventoryService();
        $this->admin('admin/inventory/request_form', [
            'title'       => $editing === null ? 'Tạo yêu cầu nhập hàng' : 'Sửa yêu cầu nhập hàng ' . $editing['code'],
            'active'      => 'stockrequests',
            'suppliers'   => $inventory->suppliers(),
            'ingredients' => $inventory->ingredients(),
            'rows'        => InventoryService::FORM_ROWS,
            'editing'     => $editing,
            'prefill'     => $prefill,
            'lines'       => $lines,
            'isOwner'     => $this->isOwner(),
        ]);
    }

    private function canResubmit(array $request): bool
    {
        return $request['status'] === 'rejected' && (int) $request['created_by'] === (int) Auth::id();
    }

    private function postedLines(): string
    {
        $ids   = is_array($_POST['ingredient_id'] ?? null) ? array_values($_POST['ingredient_id']) : [];
        $qtys  = is_array($_POST['quantity'] ?? null) ? array_values($_POST['quantity']) : [];
        $costs = is_array($_POST['unit_cost'] ?? null) ? array_values($_POST['unit_cost']) : [];
        $lines = [];
        foreach (array_slice($ids, 0, 400) as $i => $id) {
            $line = [
                'ingredient_id' => is_string($id) ? mb_substr($id, 0, 12) : '',
                'quantity'      => is_string($qtys[$i] ?? null) ? mb_substr($qtys[$i], 0, 20) : '',
                'unit_cost'     => is_string($costs[$i] ?? null) ? mb_substr($costs[$i], 0, 20) : '',
            ];
            if (implode('', $line) !== '') {
                $lines[] = $line;
            }
        }
        return (string) json_encode($lines, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    private function oldLines(): ?array
    {
        if (old('_submitted') !== '1') {
            return null;
        }
        $lines = json_decode(old('lines_json'), true);
        return is_array($lines) ? array_values(array_filter($lines, 'is_array')) : [];
    }
}
