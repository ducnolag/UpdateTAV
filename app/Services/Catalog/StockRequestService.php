<?php
namespace App\Services\Catalog;

use App\Core\ValidationException;
use App\Repositories\Catalog\StockRequestRepository;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * Yêu cầu nhập hàng (UC-5.8, D-43, D-79, D-87): nhân viên kho lập khi nguyên liệu âm kho hoặc bằng / dưới ngưỡng,
 * chủ tiệm duyệt hoặc từ chối (UC-5.9). Yêu cầu KHÔNG làm đổi tồn kho, không ghi sổ kho.
 *
 * Trạng thái: Chờ duyệt -> Đã duyệt | Từ chối (sửa rồi gửi lại được). Yêu cầu "Đã duyệt" là căn cứ để lập phiếu nhập (UC-5.5);
 * khi phiếu nhập liên kết được áp thì yêu cầu thành "Đã nhập hàng" (InventoryService::applyPurchase).
 * Chủ tiệm tự lập yêu cầu: coi như đã duyệt.
 */
class StockRequestService
{
    public const STATUSES = [
        'pending'  => 'Chờ duyệt',
        'approved' => 'Đã duyệt',
        'rejected' => 'Từ chối',
        'received' => 'Đã nhập hàng',
    ];

    private StockRequestRepository $repo;
    private InventoryService $inventory;

    public function __construct(?StockRequestRepository $repo = null, ?InventoryService $inventory = null)
    {
        $this->repo      = $repo ?? new StockRequestRepository();
        $this->inventory = $inventory ?? new InventoryService();
    }

    // ------------------------------------------------------------------
    // Đọc
    // ------------------------------------------------------------------

    public function page(int $page): array
    {
        $perPage    = InventoryService::PER_PAGE;
        $total      = $this->repo->count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);
        return [
            'requests' => $total === 0 ? [] : $this->repo->page($perPage, ($page - 1) * $perPage),
            'total'    => $total, 'page' => $page, 'totalPages' => $totalPages,
        ];
    }

    /** @return array{request: array, items: array[]}|null */
    public function find(int $id): ?array
    {
        $request = $id > 0 ? $this->repo->find($id) : null;
        return $request === null ? null : ['request' => $request, 'items' => $this->repo->items($id)];
    }

    /** @return array[] Yêu cầu "Đã duyệt" chưa nhập hàng, cho ô chọn ở form phiếu nhập. */
    public function approved(): array
    {
        return $this->repo->approved();
    }

    /**
     * Các dòng điền sẵn cho form tạo yêu cầu: mọi nguyên liệu âm kho hoặc tồn bằng / dưới ngưỡng cảnh báo (UC-5.8 bước 3).
     * Số lượng để trống cho người lập nhập; đơn giá dự kiến gợi ý bằng giá vốn bình quân hiện tại.
     *
     * @return array[] ingredient_id, quantity, unit_cost (chuỗi để điền vào ô nhập)
     */
    public function suggestedLines(): array
    {
        $lines = [];
        foreach ($this->inventory->ingredients() as $ingredient) {
            if ($ingredient['low'] || $ingredient['negative']) {
                $lines[] = [
                    'ingredient_id' => (string) $ingredient['id'],
                    'quantity'      => '',
                    'unit_cost'     => $ingredient['avg_cost'] > 0 ? (string) $ingredient['avg_cost'] : '',
                ];
            }
        }
        return $lines;
    }

    // ------------------------------------------------------------------
    // Ghi
    // ------------------------------------------------------------------

    /**
     * Tạo yêu cầu nhập hàng. Nhân viên kho: "Chờ duyệt", báo chủ tiệm. Chủ tiệm tự lập: "Đã duyệt" ngay.
     *
     * @param array $input supplier_id, note, ingredient_id[], quantity[] (dự kiến), unit_cost[] (dự kiến)
     * @return array{id: int, code: string, result: string} result: InventoryService::SAVED | PENDING
     */
    public function create(array $input, int $actorId, bool $isOwner): array
    {
        $data = $this->validate($input);

        return $this->repo->transaction(function () use ($data, $actorId, $isOwner): array {
            $now = date('Y-m-d H:i:s');
            $id  = null;
            for ($try = 0; $id === null; $try++) {
                if ($try >= 5) {
                    throw new \RuntimeException('Không sinh được mã yêu cầu nhập hàng duy nhất.');
                }
                $id = $this->repo->insert(
                    InventoryService::newCode('YC'), $data['supplier_id'], $data['note'], $data['total'],
                    $isOwner ? 'approved' : 'pending', $actorId, $now, $isOwner ? $actorId : null
                );
            }
            $this->insertLines($id, $data['lines']);
            $request = $this->repo->find($id);
            $summary = $this->summary($request);
            ActivityLog::record('stockrequest.create', 'stock_request', $id, $summary . ($isOwner ? ' (chủ tiệm tự lập: đã duyệt)' : ' (chờ duyệt)'));
            if (!$isOwner) {
                $this->inventory->submitChange('stock_request', 'create', $id, $summary, null, $actorId, $now);
            }
            return ['id' => $id, 'code' => $request['code'], 'result' => $isOwner ? InventoryService::SAVED : InventoryService::PENDING];
        });
    }

    /**
     * Người lập sửa yêu cầu bị từ chối rồi gửi lại (UC-5.8 luồng phụ bước 6): yêu cầu về "Chờ duyệt" kèm một yêu cầu duyệt mới.
     *
     * @return array{id: int, code: string, result: string}
     */
    public function resubmit(int $id, array $input, int $actorId, bool $isOwner): array
    {
        $data = $this->validate($input);

        return $this->repo->transaction(function () use ($id, $data, $actorId, $isOwner): array {
            $request = $this->repo->lock($id);
            if ($request === null) {
                throw new ValidationException('Không tìm thấy yêu cầu nhập hàng.');
            }
            if ($request['status'] !== 'rejected') {
                throw new ValidationException('Chỉ sửa được yêu cầu nhập hàng bị từ chối.');
            }
            if ((int) $request['created_by'] !== $actorId) {
                throw new ValidationException('Chỉ người lập mới được sửa và gửi lại yêu cầu này.');
            }
            $now = date('Y-m-d H:i:s');
            $this->repo->resubmit($id, $data['supplier_id'], $data['note'], $data['total'], $now);
            $this->repo->deleteItems($id);
            $this->insertLines($id, $data['lines']);

            $fresh   = $this->repo->find($id);
            $summary = $this->summary($fresh);
            ActivityLog::record('stockrequest.resubmit', 'stock_request', $id, $summary);
            if ($isOwner) {
                $this->repo->decide($id, 'approved', $actorId, $now, null);
                return ['id' => $id, 'code' => $fresh['code'], 'result' => InventoryService::SAVED];
            }
            $this->inventory->submitChange('stock_request', 'update', $id, $summary . ' (gửi lại)', null, $actorId, $now);
            return ['id' => $id, 'code' => $fresh['code'], 'result' => InventoryService::PENDING];
        });
    }

    /**
     * Chủ tiệm duyệt: chỉ chuyển "Đã duyệt", không đổi tồn, không ghi sổ kho. Gọi BÊN TRONG giao dịch duyệt (UC-5.9).
     *
     * @throws ValidationException khi yêu cầu không còn chờ duyệt
     */
    public function approve(int $id, int $deciderId, string $now): void
    {
        $request = $this->repo->lock($id);
        if ($request === null) {
            throw new ValidationException('Yêu cầu nhập hàng không còn tồn tại.');
        }
        if ($request['status'] !== 'pending') {
            throw new ValidationException('Yêu cầu nhập hàng ' . $request['code'] . ' không còn ở trạng thái "Chờ duyệt".');
        }
        if (!$this->repo->items($id)) {
            throw new ValidationException('Yêu cầu nhập hàng ' . $request['code'] . ' không có dòng nào.');
        }
        $this->repo->decide($id, 'approved', $deciderId, $now, null);
    }

    /** Chủ tiệm từ chối kèm lý do; người lập sửa rồi gửi lại được. Gọi BÊN TRONG giao dịch duyệt. */
    public function reject(int $id, int $deciderId, string $now, string $reason): void
    {
        $request = $this->repo->lock($id);
        if ($request !== null && $request['status'] === 'pending') {
            $this->repo->decide($id, 'rejected', $deciderId, $now, $reason);
        }
    }

    // ------------------------------------------------------------------

    /** @return array{supplier_id: int, note: ?string, total: int, lines: array} */
    private function validate(array $input): array
    {
        $supplierId = is_string($input['supplier_id'] ?? null) && ctype_digit($input['supplier_id']) ? (int) $input['supplier_id'] : 0;
        if ($this->inventory->supplier($supplierId) === null) {
            throw new ValidationException('Vui lòng chọn nhà cung cấp.');
        }
        $note  = AdminInput::text($input['note'] ?? null, 'ghi chú', 0, 255);
        $lines = $this->inventory->documentLines(
            $input, 'số lượng dự kiến', 'đơn giá dự kiến', 'Yêu cầu nhập hàng chưa có dòng nào. Chọn nguyên liệu và số lượng dự kiến.'
        );
        $total = 0;
        foreach ($lines as $line) {
            $total += $line['amount'];
        }
        if ($total > Settings::int('purchase_max_total')) {
            throw new ValidationException(
                'Tổng tiền dự kiến vượt quá ' . money(Settings::int('purchase_max_total')) . '. Vui lòng kiểm tra lại số lượng và đơn giá.'
            );
        }
        return ['supplier_id' => $supplierId, 'note' => $note === '' ? null : $note, 'total' => $total, 'lines' => $lines];
    }

    private function insertLines(int $requestId, array $lines): void
    {
        foreach ($lines as $ingredientId => $line) {
            $this->repo->insertItem($requestId, $ingredientId, InventoryService::toDecimal($line['qty']), $line['unit_cost']);
        }
    }

    private function summary(array $request): string
    {
        return 'Yêu cầu nhập hàng ' . $request['code'] . ' - ' . $request['supplier_name'] . ' - dự kiến ' . money((int) $request['total']);
    }
}
