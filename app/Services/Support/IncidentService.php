<?php
namespace App\Services\Support;

use App\Core\ValidationException;
use App\Models\Incident;
use App\Models\Refund;
use App\Repositories\Order\OrderRepository;
use App\Repositories\Support\ContactRepository;
use App\Repositories\Support\IncidentRepository;
use App\Services\Order\RefundService;
use App\Services\System\ActivityLog;
use App\Services\System\Notifier;
use App\Services\System\Settings;

/**
 * Sổ sự cố (UC-4.10): ticket sự cố của đơn web, đơn quầy, đơn sàn; khách không cần tài khoản.
 *
 * Vòng đời: Mới -> (kiểm tra đúng / sai) -> Đang xử lý -> (Chờ chuyển tiền) -> Đã giải quyết / Từ chối; đóng rồi không mở lại.
 * - Tạo: nhân viên bấm "Tạo ticket" ở đơn hoặc tin liên hệ; hệ thống tự mở khi giao thất bại (delivery.failed), khi tiền về cho
 *   đơn đã huỷ / quá hạn (payment.orphan_transfer) và khi người giao nộp tiền COD lệch (cod.handed_over). Đã có ticket đang mở
 *   cho cùng sự cố (cùng đơn, cùng loại) thì ghi tiếp vào ticket đó, không tạo trùng (D-83).
 * - Hoàn tiền: luôn đi qua App\Services\Order\RefundService (sổ chung với UC-2.16, D-86) với nguồn 'incident': chuyển khoản /
 *   MoMo / tiền mặt thì GIỮ khoản (ticket "Chờ chuyển tiền", chủ tiệm chi và xác nhận ở Sổ hoàn tiền); điểm / mã thì ghi
 *   "Đã hoàn" cùng lúc cấp điểm / mã, chỉ cho khách có tài khoản. Đơn sàn không hoàn tại tiệm.
 * - Giao lại / giao bù: ticket giữ "Đang xử lý" đến khi khách nhận được món. Chỉ đóng "Đã giải quyết" khi không còn việc
 *   giao lại / giao bù dở và không còn khoản hoàn chưa có kết quả.
 * - Việc ghi bom hàng nằm ở OrderService::endFailedDelivery (UC-2.19, lỗi do khách); ticket chỉ ghi lại kết quả đó.
 */
class IncidentService
{
    public const DESCRIPTION_MIN = 5;
    public const DESCRIPTION_MAX = 2000;
    public const NOTE_MAX        = 1000;
    public const TEXT_MIN        = 3;
    public const TEXT_MAX        = 500;
    public const CONCLUSION_MAX  = 1000;

    /** Hình thức hoàn ở ticket: nhãn hiện cho nhân viên. */
    public const REFUND_METHODS = [
        'bank'   => 'Chuyển khoản ngân hàng',
        'momo'   => 'MoMo',
        'cash'   => 'Tiền mặt',
        'points' => 'Hoàn bằng điểm',
        'coupon' => 'Hoàn bằng mã giảm giá',
    ];

    private IncidentRepository $repo;
    private OrderRepository $orders;

    public function __construct(?IncidentRepository $repo = null, ?OrderRepository $orders = null)
    {
        $this->repo   = $repo ?? new IncidentRepository();
        $this->orders = $orders ?? new OrderRepository();
    }

    // ------------------------------------------------------------------
    // Xem
    // ------------------------------------------------------------------

    /** Một trang ticket cho màn hình quản trị; mặc định lọc ticket đang mở. */
    public function adminList(array $query, int $page): array
    {
        $text   = static function ($v): string { return is_string($v) ? trim($v) : ''; };
        $state  = $text($query['trang-thai'] ?? 'dang-mo');
        $map    = ['dang-mo' => 'open', 'tat-ca' => '', 'moi' => 'new', 'dang-xu-ly' => 'processing', 'cho-chuyen-tien' => 'awaiting_transfer',
                   'da-giai-quyet' => 'resolved', 'tu-choi' => 'rejected'];
        $state  = isset($map[$state]) ? $state : 'dang-mo';
        $type   = isset(Incident::TYPES[$text($query['loai'] ?? '')]) ? $text($query['loai']) : '';
        $filter = ['state' => $map[$state], 'type' => $type, 'keyword' => mb_substr($text($query['q'] ?? ''), 0, 100)];

        $perPage    = max(5, min(100, Settings::int('incidents_per_page')));
        $total      = $this->repo->count($filter);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, $page), $totalPages);
        return [
            'incidents'  => $total === 0 ? [] : $this->repo->search($filter, $perPage, ($page - 1) * $perPage),
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'state'      => $state,
            'type'       => $type,
            'keyword'    => $filter['keyword'],
            'openCount'  => $this->repo->openCount(),
        ];
    }

    public function openCount(): int
    {
        return $this->repo->openCount();
    }

    public function newCount(): int
    {
        return $this->repo->newCount();
    }

    public function find(int $id): ?Incident
    {
        return $id > 0 ? $this->repo->find($id) : null;
    }

    /**
     * Chi tiết một ticket cho màn hình xử lý.
     *
     * @return array{incident: Incident, events: array[], order: ?array, refunds: Refund[], refundSummary: ?array,
     *               bankTransaction: ?array, pointValue: int, canRefund: bool}|null
     */
    public function detail(int $id): ?array
    {
        $incident = $this->find($id);
        if ($incident === null) {
            return null;
        }
        $order   = $incident->orderId !== null ? $this->repo->orderBrief($incident->orderId) : null;
        $summary = null;
        if ($incident->orderId !== null) {
            $model = $this->orders->findById($incident->orderId);
            if ($model !== null) {
                $summary = (new RefundService())->summary($model);
            }
        }
        return [
            'incident'        => $incident,
            'events'          => $this->repo->eventsOf($id),
            'order'           => $order,
            'refunds'         => $this->repo->refundsOf($id),
            'refundSummary'   => $summary,
            'bankTransaction' => $incident->bankTransactionId !== null ? $this->repo->bankTransaction($incident->bankTransactionId) : null,
            'pointValue'      => max(1, Settings::int('incident_refund_point_value')),
            'canRefund'       => $order !== null && $incident->isOpen() && $incident->status !== Incident::STATUS_NEW,
        ];
    }

    /** @return Incident[] mọi ticket của một đơn (trang chi tiết đơn ở quản trị) */
    public function ofOrder(int $orderId): array
    {
        try {
            return $this->repo->ofOrder($orderId);
        } catch (\Throwable $e) {
            error_log('[qt4-incident] Không đọc được ticket của đơn: ' . $e->getMessage());
            return [];
        }
    }

    /** @return Incident[] "Sự cố của tôi" của khách có tài khoản */
    public function ofCustomer(int $userId): array
    {
        return $this->repo->ofUser($userId);
    }

    /**
     * Ticket của chính khách này kèm diễn biến công khai; null nếu không phải của họ.
     *
     * @return array{incident: Incident, events: array[]}|null
     */
    public function customerDetail(int $id, int $userId): ?array
    {
        $incident = $this->find($id);
        if ($incident === null || $incident->userId !== $userId) {
            return null;
        }
        return ['incident' => $incident, 'events' => $this->repo->eventsOf($id, true)];
    }

    /**
     * Dữ liệu điền sẵn cho form "Tạo ticket" mở từ một đơn hoặc một tin liên hệ.
     *
     * @return array{order: ?array, contact: ?\App\Models\ContactMessage, open: Incident[], needsContact: bool, prefill: array}
     */
    public function createForm(int $orderId, int $contactId, string $orderCode = ''): array
    {
        $contact = $contactId > 0 ? (new ContactRepository())->find($contactId) : null;
        if ($orderId <= 0 && $orderCode === '' && $contact !== null && $contact->orderCode !== null) {
            $orderCode = $contact->orderCode;
        }
        if ($orderId <= 0 && $orderCode !== '') {
            $orderId = (int) $this->repo->orderIdByCode(strtoupper($orderCode));
        }
        $order  = $orderId > 0 ? $this->repo->orderBrief($orderId) : null;
        $userId = $order !== null && $order['user_id'] !== null ? $order['user_id'] : ($contact !== null ? $contact->userId : null);
        return [
            'order'        => $order,
            'contact'      => $contact,
            'open'         => $order !== null ? $this->repo->openOfOrder($order['id']) : [],
            'needsContact' => $userId === null,
            'prefill'      => [
                'contact_name'  => $contact !== null ? $contact->name : ($order !== null ? (string) $order['receiver_name'] : ''),
                'contact_phone' => $contact !== null ? (string) $contact->phone : ($order !== null ? (string) $order['phone'] : ''),
                'contact_email' => $contact !== null ? $contact->email : '',
                'source'        => $contact !== null ? 'contact' : 'staff',
                'description'   => $contact !== null ? $contact->message : '',
            ],
        ];
    }

    // ------------------------------------------------------------------
    // Tạo ticket
    // ------------------------------------------------------------------

    /**
     * Nhân viên tạo ticket (UC-4.10 bước 2-3). Đã có ticket đang mở cùng đơn, cùng loại thì ghi bổ sung vào ticket đó.
     *
     * @param array $input order_id | order_code, contact_id, type, source, description, contact_name, contact_phone, contact_email
     * @return array{incident: Incident, existing: bool, message: string}
     * @throws ValidationException
     */
    public function create(array $input, int $actorId): array
    {
        $text = static function ($v): string { return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim($v) : ''; };
        $type = $text($input['type'] ?? '');
        if (!in_array($type, Incident::MANUAL_TYPES, true)) {
            throw new ValidationException('Vui lòng chọn loại sự cố.');
        }
        $source = $text($input['source'] ?? '');
        if (!isset(Incident::SOURCES[$source]) || $source === 'system') {
            throw new ValidationException('Vui lòng chọn nguồn báo sự cố.');
        }
        $description = $this->multiline($input['description'] ?? null);
        if (mb_strlen($description) < self::DESCRIPTION_MIN || mb_strlen($description) > self::DESCRIPTION_MAX) {
            throw new ValidationException(
                'Mô tả sự cố phải từ ' . self::DESCRIPTION_MIN . ' đến ' . number_format(self::DESCRIPTION_MAX, 0, ',', '.') . ' ký tự.'
            );
        }

        $orderId   = ctype_digit($text($input['order_id'] ?? '')) ? (int) $input['order_id'] : 0;
        $orderCode = strtoupper($text($input['order_code'] ?? ''));
        if ($orderId <= 0 && $orderCode !== '') {
            $orderId = (int) $this->repo->orderIdByCode($orderCode);
            if ($orderId <= 0) {
                throw new ValidationException('Không tìm thấy đơn ' . $orderCode . '.');
            }
        }
        $order = $orderId > 0 ? $this->repo->orderBrief($orderId) : null;
        if ($orderId > 0 && $order === null) {
            throw new ValidationException('Không tìm thấy đơn hàng.');
        }
        $contactId = ctype_digit($text($input['contact_id'] ?? '')) ? (int) $input['contact_id'] : 0;
        $contact   = $contactId > 0 ? (new ContactRepository())->find($contactId) : null;
        if ($order === null && $contact === null) {
            throw new ValidationException('Ticket phải mở từ một đơn hàng hoặc một tin liên hệ. Vui lòng nhập mã đơn.');
        }

        $userId = $order !== null && $order['user_id'] !== null ? $order['user_id'] : ($contact !== null ? $contact->userId : null);
        if ($userId !== null) {
            $user = $this->repo->userBrief($userId);
            if ($user === null || $user['role'] !== 'customer') {
                $userId = null;
            }
        }
        $name  = mb_substr($text($input['contact_name'] ?? ''), 0, 100);
        $phone = $text($input['contact_phone'] ?? '');
        $email = mb_strtolower($text($input['contact_email'] ?? ''));
        if ($phone !== '' && !preg_match('/^0\d{9}$/', $phone)) {
            throw new ValidationException('Số điện thoại liên hệ phải gồm 10 chữ số và bắt đầu bằng số 0.');
        }
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150)) {
            throw new ValidationException('Email liên hệ không hợp lệ.');
        }
        if ($userId === null && ($name === '' || ($phone === '' && $email === ''))) {
            throw new ValidationException('Đơn không gắn tài khoản: vui lòng nhập tên và số điện thoại hoặc email của khách để báo kết quả.');
        }

        [$incident, $existing] = $this->repo->transaction(function () use ($order, $userId, $name, $phone, $email, $type, $source, $description, $contact, $actorId): array {
            return $this->open([
                'order_id' => $order['id'] ?? null, 'user_id' => $userId, 'contact_name' => $name !== '' ? $name : null,
                'contact_phone' => $phone !== '' ? $phone : null, 'contact_email' => $email !== '' ? $email : null,
                'type' => $type, 'source' => $source, 'description' => $description, 'contact_id' => $contact !== null ? $contact->id : null,
            ], $actorId);
        });

        ActivityLog::record(
            $existing ? 'incident.note' : 'incident.create', 'incident', $incident->id,
            $incident->code . ($order !== null ? ' - đơn ' . $order['code'] : '') . ': ' . $incident->typeLabel()
        );
        return [
            'incident' => $incident,
            'existing' => $existing,
            'message'  => $existing
                ? 'Đơn này đã có ticket ' . $incident->code . ' đang mở cho cùng sự cố. Thông tin vừa nhập đã được ghi bổ sung vào ticket đó.'
                : 'Đã tạo ticket ' . $incident->code . ' ở trạng thái "Mới".',
        ];
    }

    /**
     * Mở ticket trong giao dịch đang chạy: ghi tiếp vào ticket đang mở cùng đơn - cùng loại nếu có, không thì tạo mới
     * kèm dòng lịch sử đơn và diễn biến đầu tiên.
     *
     * @param array $data order_id, user_id, contact_*, type, source, description, contact_id, bank_transaction_id, cod_handover_id, dedupe_key
     * @return array{0: Incident, 1: bool} ticket và cờ "đã có sẵn"
     */
    private function open(array $data, ?int $actorId): array
    {
        $now     = date('Y-m-d H:i:s');
        $orderId = $data['order_id'] ?? null;
        if ($orderId !== null) {
            // Khoá đơn: hai nơi cùng mở ticket cho một đơn chạy lần lượt nên không sinh hai ticket trùng
            $this->orders->findByIdForUpdate((int) $orderId);
            $existing = $this->repo->findOpenByOrderType((int) $orderId, $data['type']);
            if ($existing !== null) {
                $this->repo->addEvent($existing->id, 'note', 'Bổ sung: ' . $data['description'], false, $actorId, $now);
                $this->repo->update($existing->id, [], $now);
                return [$existing, true];
            }
        }
        $data['created_by'] = $actorId;
        $data['created_at'] = $now;
        $id = $this->repo->insert($data);
        if ($id === null) {
            // Hệ thống báo lặp cùng sự kiện (cùng khoá chống trùng): dùng lại ticket đã có, không tạo mới
            return [$this->repo->findByDedupe((string) $data['dedupe_key']), true];
        }
        $incident = $this->repo->find($id);
        $this->repo->addEvent(
            $id, 'created',
            'Tiệm đã ghi nhận sự cố "' . $incident->typeLabel() . '" (' . mb_strtolower($incident->sourceLabel()) . ').', true, $actorId, $now
        );
        if ($orderId !== null) {
            $order = $this->repo->orderBrief((int) $orderId);
            if ($order !== null) {
                $this->orders->addHistory((int) $orderId, $order['status'], $actorId, 'Mở ticket sự cố ' . $incident->code . ': ' . $incident->typeLabel(), $now);
            }
        }
        return [$incident, false];
    }

    // ------------------------------------------------------------------
    // Xử lý ticket
    // ------------------------------------------------------------------

    /** Ghi thêm thông tin vào ticket đang mở; $public = true thì khách thấy dòng này. */
    public function addNote(int $id, $note, bool $public, int $actorId): string
    {
        $note = $this->multiline($note);
        if (mb_strlen($note) < self::TEXT_MIN || mb_strlen($note) > self::NOTE_MAX) {
            throw new ValidationException('Ghi chú phải từ ' . self::TEXT_MIN . ' đến ' . number_format(self::NOTE_MAX, 0, ',', '.') . ' ký tự.');
        }
        $incident = $this->repo->transaction(function () use ($id, $note, $public, $actorId): Incident {
            $incident = $this->lockOpen($id);
            $now      = date('Y-m-d H:i:s');
            $this->repo->addEvent($id, 'note', $note, $public, $actorId, $now);
            $this->repo->update($id, [], $now);
            return $incident;
        });
        ActivityLog::record('incident.note', 'incident', $id, $incident->code . ': ' . mb_substr($note, 0, 120));
        return 'Đã ghi bổ sung vào ticket ' . $incident->code . '.';
    }

    /**
     * Kiểm tra sự cố đúng / sai (bước 4): đúng thì ghi nguyên nhân, bên chịu lỗi và chuyển "Đang xử lý";
     * sai thì đóng "Từ chối" kèm lý do (khách thấy lý do).
     *
     * @param array $input valid ('1' | '0'), cause, fault, reject_reason
     */
    public function verify(int $id, array $input, int $actorId): string
    {
        $valid = ($input['valid'] ?? '') === '1';
        if (!$valid && ($input['valid'] ?? '') !== '0') {
            throw new ValidationException('Vui lòng chọn kết quả kiểm tra: sự cố đúng hay không đúng.');
        }
        $cause  = $this->line($input['cause'] ?? null);
        $fault  = is_string($input['fault'] ?? null) ? $input['fault'] : '';
        $reason = $this->line($input['reject_reason'] ?? null);
        if ($valid) {
            if (mb_strlen($cause) < self::TEXT_MIN || mb_strlen($cause) > self::TEXT_MAX) {
                throw new ValidationException('Vui lòng ghi nguyên nhân sự cố (' . self::TEXT_MIN . '–' . self::TEXT_MAX . ' ký tự).');
            }
            if (!isset(Incident::FAULTS[$fault])) {
                throw new ValidationException('Vui lòng chọn bên chịu lỗi.');
            }
        } elseif (mb_strlen($reason) < self::TEXT_MIN || mb_strlen($reason) > self::TEXT_MAX) {
            throw new ValidationException('Vui lòng ghi lý do từ chối (' . self::TEXT_MIN . '–' . self::TEXT_MAX . ' ký tự).');
        }

        $incident = $this->repo->transaction(function () use ($id, $valid, $cause, $fault, $reason, $actorId): Incident {
            $incident = $this->lockOpen($id);
            if ($incident->status !== Incident::STATUS_NEW) {
                throw new ValidationException('Ticket ' . $incident->code . ' đã được kiểm tra rồi.');
            }
            $now = date('Y-m-d H:i:s');
            if ($valid) {
                $this->repo->update($id, [
                    'status' => Incident::STATUS_PROCESSING, 'cause' => $cause, 'fault' => $fault, 'verified_by' => $actorId, 'verified_at' => $now,
                ], $now);
                $this->repo->addEvent($id, 'verified', 'Tiệm đã kiểm tra: sự cố đúng, đang xử lý.', true, $actorId, $now);
                $this->repo->addEvent($id, 'note', 'Nguyên nhân: ' . $cause . ' · Bên chịu lỗi: ' . Incident::FAULTS[$fault], false, $actorId, $now);
            } else {
                $this->repo->update($id, [
                    'status' => Incident::STATUS_REJECTED, 'reject_reason' => $reason, 'verified_by' => $actorId, 'verified_at' => $now,
                    'closed_by' => $actorId, 'closed_at' => $now,
                ], $now);
                $this->repo->addEvent($id, 'rejected', 'Tiệm từ chối sự cố. Lý do: ' . $reason, true, $actorId, $now);
            }
            return $incident;
        });
        ActivityLog::record(
            $valid ? 'incident.verify' : 'incident.reject', 'incident', $id,
            $incident->code . ($valid ? ': sự cố đúng - ' . $cause . ' (lỗi: ' . Incident::FAULTS[$fault] . ')' : ': từ chối - ' . $reason)
        );
        if (!$valid) {
            $this->markContactHandled($incident, $actorId);
            $this->mailResult($incident, 'Tiệm đã kiểm tra và từ chối sự cố ' . $incident->code . ".\n\nLý do: " . $reason, $actorId);
        }
        return $valid ? 'Đã xác nhận sự cố đúng, ticket chuyển "Đang xử lý".' : 'Đã đóng ticket ' . $incident->code . ' ở trạng thái "Từ chối".';
    }

    /** Bắt đầu giao lại đơn / giao bù món: ticket giữ "Đang xử lý" đến khi khách nhận được món (bước 7). */
    public function startAction(int $id, string $action, $note, int $actorId): string
    {
        if (!isset(Incident::ACTIONS[$action])) {
            throw new ValidationException('Vui lòng chọn cách khắc phục: giao lại đơn hoặc giao bù món.');
        }
        $note     = $this->line($note);
        $incident = $this->repo->transaction(function () use ($id, $action, $note, $actorId): Incident {
            $incident = $this->lockProcessing($id);
            if ($incident->pendingAction !== 'none') {
                throw new ValidationException('Ticket đang có việc "' . Incident::ACTIONS[$incident->pendingAction] . '" chưa xong.');
            }
            $now = date('Y-m-d H:i:s');
            $this->repo->update($id, ['pending_action' => $action], $now);
            $this->repo->addEvent($id, 'action', 'Tiệm ' . mb_strtolower(Incident::ACTIONS[$action]) . ($note !== '' ? ': ' . $note : '') . '.', true, $actorId, $now);
            return $incident;
        });
        ActivityLog::record('incident.action', 'incident', $id, $incident->code . ': ' . Incident::ACTIONS[$action] . ($note !== '' ? ' - ' . $note : ''));
        return 'Đã ghi "' . Incident::ACTIONS[$action] . '". Ticket giữ "Đang xử lý" đến khi khách nhận được món.';
    }

    /** Kết quả giao lại / giao bù: khách đã nhận, hoặc thất bại (ticket vẫn "Đang xử lý" để giao bù lại hoặc chuyển sang hoàn tiền). */
    public function finishAction(int $id, bool $received, $note, int $actorId): string
    {
        $note     = $this->line($note);
        $incident = $this->repo->transaction(function () use ($id, $received, $note, $actorId): Incident {
            $incident = $this->lockProcessing($id);
            if ($incident->pendingAction === 'none') {
                throw new ValidationException('Ticket không có việc giao lại / giao bù nào đang chờ.');
            }
            $now   = date('Y-m-d H:i:s');
            $label = Incident::ACTIONS[$incident->pendingAction];
            $this->repo->update($id, ['pending_action' => 'none'], $now);
            $this->repo->addEvent(
                $id, 'delivery',
                $received ? $label . ': khách đã nhận món' . ($note !== '' ? ' (' . $note . ')' : '') . '.'
                          : $label . ' thất bại' . ($note !== '' ? ': ' . $note : '') . '. Tiệm sẽ xử lý tiếp.',
                true, $actorId, $now
            );
            return $incident;
        });
        ActivityLog::record('incident.action', 'incident', $id, $incident->code . ': ' . ($received ? 'khách đã nhận món' : 'giao lại / giao bù thất bại'));
        return $received
            ? 'Đã ghi khách nhận được món. Bạn có thể nhập kết luận và đóng ticket.'
            : 'Đã ghi giao lại / giao bù thất bại. Ticket vẫn "Đang xử lý": giao bù lại hoặc chuyển sang hoàn tiền.';
    }

    /**
     * Hoàn tiền từ ticket (bước 6) qua sổ hoàn tiền chung.
     *
     * @param mixed  $amount số tiền hoàn
     * @param string $method khoá của REFUND_METHODS
     * @return string thông báo cho nhân viên
     * @throws ValidationException vượt số còn được hoàn, đơn sàn, khách không có tài khoản mà chọn điểm / mã...
     */
    public function refund(int $id, $amount, string $method, $note, int $actorId): string
    {
        if (!isset(self::REFUND_METHODS[$method])) {
            throw new ValidationException('Vui lòng chọn hình thức hoàn.');
        }
        $note = $this->line($note);
        $note = $note === '' ? null : mb_substr($note, 0, RefundService::NOTE_MAX_LENGTH);

        $out = $this->repo->transaction(function () use ($id, $amount, $method, $note, $actorId): array {
            $incident = $this->lockOpen($id);
            if ($incident->status === Incident::STATUS_NEW) {
                throw new ValidationException('Cần kiểm tra sự cố đúng / sai trước khi hoàn tiền.');
            }
            if ($incident->orderId === null) {
                throw new ValidationException('Ticket không gắn đơn hàng nên không lập được khoản hoàn.');
            }
            $refunds = new RefundService();
            $order   = $this->orders->findByIdForUpdate($incident->orderId);
            if ($order === null) {
                throw new ValidationException('Không tìm thấy đơn hàng của ticket.');
            }
            if ($refunds->isPlatformOrder($order)) {
                throw new ValidationException('Đơn sàn hoàn tiền qua sàn, tiệm không hoàn thêm. Hãy ghi kết quả sàn đã xử lý cho khách vào kết luận.');
            }
            $instant = in_array($method, RefundService::INSTANT_METHODS, true);
            if ($instant && $incident->userId === null) {
                throw new ValidationException('Khách không có tài khoản nên không hoàn bằng điểm hoặc mã được. Hãy chọn chuyển khoản hoặc giao bù.');
            }
            $now       = date('Y-m-d H:i:s');
            $rowNote   = trim('Sự cố ' . $incident->code . ($note !== null ? ': ' . $note : ''));
            $rowNote   = mb_substr($rowNote, 0, RefundService::NOTE_MAX_LENGTH);

            if (!$instant) {
                // Chuyển khoản / MoMo / tiền mặt: giữ khoản trước khi chi, ticket sang "Chờ chuyển tiền"
                $refund = $refunds->hold($incident->orderId, $amount, $method, $rowNote, $actorId, Refund::SOURCE_INCIDENT, $incident->id);
                $this->repo->update($id, ['status' => Incident::STATUS_AWAITING], $now);
                $this->repo->addEvent(
                    $id, 'refund',
                    'Tiệm đã lập khoản hoàn ' . money($refund->amount) . ' (' . mb_strtolower(self::REFUND_METHODS[$method]) . '), đang chờ chuyển tiền.',
                    true, $actorId, $now
                );
                return ['incident' => $incident, 'refund' => $refund, 'extra' => '', 'instant' => false];
            }

            // Hoàn điểm / mã: ghi "Đã hoàn" cùng lúc cấp điểm / mã, trong cùng giao dịch (D-86)
            $refund = $refunds->recordDone($incident->orderId, $amount, $method, $rowNote, $actorId, Refund::SOURCE_INCIDENT, $incident->id);
            if ($method === 'points') {
                $points = (int) ceil($refund->amount / max(1, Settings::int('incident_refund_point_value')));
                (new LoyaltyService())->award($incident->userId, $points, 'Hoàn tiền sự cố ' . $incident->code . ' bằng điểm', $incident->orderId);
                $extra = number_format($points, 0, ',', '.') . ' điểm';
            } else {
                $days    = max(1, Settings::int('incident_refund_coupon_days'));
                $granted = (new CouponGiftService())->grantPersonal($incident->userId, [
                    'type' => 'fixed', 'value' => $refund->amount, 'min_order' => 0, 'max_discount' => null,
                    'description' => 'Hoàn tiền sự cố ' . $incident->code,
                    'ends_at' => date('Y-m-d 23:59:59', time() + $days * 86400),
                ], 'refund', 'Hoàn tiền sự cố ' . $incident->code);
                $extra = 'mã ' . $granted['coupon']->code . ' (' . $granted['coupon']->valueLabel() . ')';
            }
            // Sự kiện refund.changed của RefundService (lắng nghe ở config/listeners/qt4_sau_ban.php) đã ghi diễn biến "Đã hoàn";
            // ở đây ghi thêm khách nhận được gì
            $this->repo->addEvent($id, 'refund', 'Khách nhận ' . $extra . ' cho khoản hoàn ' . money($refund->amount) . '.', true, $actorId, $now);
            return ['incident' => $incident, 'refund' => $refund, 'extra' => $extra, 'instant' => true];
        });

        $incident = $out['incident'];
        ActivityLog::record(
            'incident.refund', 'incident', $id,
            $incident->code . ': hoàn ' . money($out['refund']->amount) . ' (' . self::REFUND_METHODS[$method] . ')' . ($out['extra'] !== '' ? ' - ' . $out['extra'] : '')
        );
        if (!$out['instant']) {
            foreach ($this->repo->staffIds(['owner']) as $ownerId) {
                Notifier::notify(
                    $ownerId, 'incident.refund_waiting', 'Sự cố ' . $incident->code . ' chờ chuyển tiền hoàn ' . money($out['refund']->amount),
                    'Mã khoản hoàn ' . $out['refund']->code . ' · ' . self::REFUND_METHODS[$method], '/admin/su-co/' . $id
                );
            }
            return 'Đã giữ khoản hoàn ' . $out['refund']->code . ' ' . money($out['refund']->amount)
                . '. Ticket ở "Chờ chuyển tiền": chủ tiệm chi theo mã khoản rồi xác nhận kết quả ở Sổ hoàn tiền.';
        }
        return 'Đã hoàn ' . money($out['refund']->amount) . ' cho khách bằng ' . $out['extra'] . '.';
    }

    /**
     * Đóng ticket "Đã giải quyết" (bước 8-9): cần kết luận; còn giao lại / giao bù hoặc chuyển tiền chưa xong thì chưa đóng được.
     *
     * @param bool $sendEmail gửi email kết quả cho khách (UC-4.7)
     */
    public function close(int $id, $conclusion, bool $sendEmail, int $actorId): string
    {
        $conclusion = $this->multiline($conclusion);
        if ($conclusion === '') {
            throw new ValidationException('Vui lòng ghi kết quả xử lý.');
        }
        if (mb_strlen($conclusion) > self::CONCLUSION_MAX) {
            throw new ValidationException('Kết luận tối đa ' . number_format(self::CONCLUSION_MAX, 0, ',', '.') . ' ký tự.');
        }
        $incident = $this->repo->transaction(function () use ($id, $conclusion, $actorId): Incident {
            $incident = $this->lockOpen($id);
            if ($incident->status === Incident::STATUS_NEW) {
                throw new ValidationException('Cần kiểm tra sự cố đúng / sai trước khi đóng ticket.');
            }
            if ($incident->status === Incident::STATUS_AWAITING || $incident->pendingAction !== 'none' || $this->repo->openRefundCount($id) > 0) {
                throw new ValidationException('Sự cố chưa khắc phục xong, chưa đóng được.');
            }
            $now = date('Y-m-d H:i:s');
            $this->repo->update($id, [
                'status' => Incident::STATUS_RESOLVED, 'conclusion' => $conclusion, 'closed_by' => $actorId, 'closed_at' => $now,
            ], $now);
            $this->repo->addEvent($id, 'closed', 'Tiệm đã giải quyết xong. Kết quả: ' . $conclusion, true, $actorId, $now);
            if ($incident->orderId !== null && $incident->orderStatus !== null) {
                $this->orders->addHistory($incident->orderId, $incident->orderStatus, $actorId, 'Đóng ticket sự cố ' . $incident->code . ': đã giải quyết', $now);
            }
            return $incident;
        });
        ActivityLog::record('incident.close', 'incident', $id, $incident->code . ': đã giải quyết - ' . mb_substr($conclusion, 0, 200));
        $this->markContactHandled($incident, $actorId);
        $mailed = $sendEmail && $this->mailResult(
            $incident, 'Tiệm đã giải quyết xong sự cố ' . $incident->code . ".\n\nKết quả xử lý: " . $conclusion, $actorId
        );
        return 'Đã đóng ticket ' . $incident->code . ' ở trạng thái "Đã giải quyết".'
            . ($sendEmail ? ($mailed ? ' Đã gửi email kết quả cho khách.' : ' Khách không có email nên chưa gửi được thư; hãy báo qua điện thoại.') : '');
    }

    /**
     * Ticket mở từ một tin liên hệ (UC-4.6 -> UC-4.10) được đóng (đã giải quyết / từ chối) thì tin liên hệ đó tự thành
     * "Đã xử lý" (D-111); tin đã được đánh dấu rồi thì giữ nguyên. Lỗi ở bước phụ này không làm hỏng việc đóng ticket.
     */
    private function markContactHandled(Incident $incident, int $actorId): void
    {
        if ($incident->contactId === null) {
            return;
        }
        try {
            (new ContactService())->setHandled($incident->contactId, true, $actorId);
        } catch (\Throwable $e) {
            error_log('[su-co] Không đánh dấu được tin liên hệ #' . $incident->contactId . ' của ticket ' . $incident->code . ': ' . $e->getMessage());
        }
    }

    // ------------------------------------------------------------------
    // Hệ thống tự mở / tự ghi (gọi từ config/listeners/qt4_sau_ban.php, bên trong giao dịch của bên phát sự kiện)
    // ------------------------------------------------------------------

    /** payment.orphan_transfer: tiền về cho đơn đã huỷ / quá hạn thanh toán -> tự mở ticket; báo lặp cùng giao dịch thì bỏ qua. */
    public function onOrphanTransfer(array $payload): void
    {
        $orderId = isset($payload['order_id']) ? (int) $payload['order_id'] : 0;
        $txnId   = (int) ($payload['bank_transaction_id'] ?? 0);
        if ($orderId <= 0 || $txnId <= 0 || !in_array($payload['reason'] ?? '', ['cancelled', 'late'], true)) {
            return;
        }
        $key = 'orphan:' . $txnId;
        if ($this->repo->findByDedupe($key) !== null) {
            return;
        }
        $order = $this->repo->orderBrief($orderId);
        if ($order === null) {
            return;
        }
        $marker      = 'giao dịch #' . $txnId;
        $description = 'Tiền về cho đơn ' . $order['code'] . ' đã huỷ'
            . (($payload['reason'] ?? '') === 'late' ? ' (quá hạn thanh toán)' : '') . ': ' . $marker . ', số tiền '
            . money((int) ($payload['amount'] ?? 0)) . '. Cần kiểm tra và hoàn tiền cho khách.';

        $existing = $this->repo->findOpenByOrderType($orderId, Incident::TYPE_ORPHAN_PAYMENT);
        if ($existing !== null) {
            foreach ($this->repo->eventsOf($existing->id) as $event) {
                if (strpos($event['note'], $marker) !== false) {
                    return;
                }
            }
            if (strpos($existing->description, $marker) !== false) {
                return;
            }
        }
        [$incident, $wasOpen] = $this->open([
            'order_id' => $orderId, 'user_id' => $this->customerOf($order['user_id']), 'contact_name' => $order['receiver_name'] ?: null,
            'contact_phone' => $order['phone'] ?: null, 'type' => Incident::TYPE_ORPHAN_PAYMENT, 'source' => 'system',
            'description' => $description, 'bank_transaction_id' => $txnId, 'dedupe_key' => $existing === null ? $key : null,
        ], null);
        if (!$wasOpen) {
            $this->notifyStaff($incident, 'Tiền về cho đơn đã huỷ ' . $order['code'], money((int) ($payload['amount'] ?? 0)) . ' · cần hoàn cho khách');
        }
    }

    /** delivery.failed: đơn giao thất bại -> tự mở ticket "Giao thất bại"; ticket đang mở thì ghi tiếp lần thất bại mới. */
    public function onDeliveryFailed(array $payload): void
    {
        $orderId = (int) ($payload['order_id'] ?? 0);
        $order   = $orderId > 0 ? $this->repo->orderBrief($orderId) : null;
        if ($order === null) {
            return;
        }
        $description = 'Giao thất bại lần ' . (int) ($payload['attempt'] ?? 1) . ': ' . (string) ($payload['reason_label'] ?? 'không rõ lý do')
            . (!empty($payload['note']) ? ' - ' . $payload['note'] : '') . '.';
        [$incident, $wasOpen] = $this->open([
            'order_id' => $orderId, 'user_id' => $this->customerOf($order['user_id']), 'contact_name' => $order['receiver_name'] ?: null,
            'contact_phone' => $order['phone'] ?: null, 'type' => Incident::TYPE_DELIVERY_FAILED, 'source' => 'system',
            'description' => $description,
        ], isset($payload['actor_id']) ? (int) $payload['actor_id'] : null);
        $now = date('Y-m-d H:i:s');
        if ($wasOpen) {
            if ($incident->pendingAction === 'redelivery') {
                $this->repo->update($incident->id, ['pending_action' => 'none'], $now);
            }
            $this->repo->addEvent($incident->id, 'delivery', 'Giao lại thất bại. Tiệm sẽ liên hệ bạn để xử lý tiếp.', true, null, $now);
        } else {
            $this->notifyStaff($incident, 'Đơn ' . $order['code'] . ' giao thất bại', (string) ($payload['reason_label'] ?? ''));
        }
    }

    /** delivery.redelivery: nhân viên cho giao lại ở trang đơn (UC-2.19) -> ticket giao thất bại ghi việc đang giao lại. */
    public function onRedelivery(array $payload): void
    {
        $incident = $this->openTicket((int) ($payload['order_id'] ?? 0), Incident::TYPE_DELIVERY_FAILED);
        if ($incident === null) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->repo->update($incident->id, ['pending_action' => 'redelivery'], $now);
        $this->repo->addEvent(
            $incident->id, 'action', 'Tiệm giao lại đơn (lần ' . (int) ($payload['redelivery_count'] ?? 1) . ')'
            . (!empty($payload['address_changed']) ? ', đã đổi địa chỉ giao' : '') . '.', true, isset($payload['actor_id']) ? (int) $payload['actor_id'] : null, $now
        );
    }

    /** order.delivery_ended: nhân viên kết thúc đơn giao thất bại (huỷ đơn; lỗi do khách thì đã ghi bom hàng ở UC-2.19). */
    public function onDeliveryEnded(array $payload): void
    {
        $incident = $this->openTicket((int) ($payload['order_id'] ?? 0), Incident::TYPE_DELIVERY_FAILED);
        if ($incident === null) {
            return;
        }
        $now   = date('Y-m-d H:i:s');
        $actor = isset($payload['actor_id']) ? (int) $payload['actor_id'] : null;
        $this->repo->update($incident->id, ['pending_action' => 'none'], $now);
        $this->repo->addEvent($incident->id, 'delivery', 'Đơn đã được huỷ sau khi giao thất bại.', true, $actor, $now);
        $this->repo->addEvent(
            $incident->id, 'system',
            'Kết thúc đơn: ' . (string) ($payload['reason'] ?? '') . ' · '
            . (!empty($payload['customer_fault'])
                ? 'lỗi do khách' . (!empty($payload['no_show_recorded']) ? ', đã ghi 1 lần bom hàng' : ', không ghi thêm bom hàng (đơn không gắn tài khoản hoặc đã ghi trước đó)')
                : 'không do khách, không ghi bom hàng')
            . (!empty($payload['was_paid']) ? ' · Khách ĐÃ TRẢ TIỀN: cần hoàn tiền trước khi đóng ticket.' : ' · Khách chưa trả tiền.'),
            false, $actor, $now
        );
    }

    /** order.status_changed sang "Hoàn tất": khách đã nhận món của đơn đang giao lại -> xong việc giao lại. */
    public function onOrderCompleted(array $payload): void
    {
        if (($payload['to'] ?? '') !== 'completed') {
            return;
        }
        $incident = $this->openTicket((int) ($payload['order_id'] ?? 0), Incident::TYPE_DELIVERY_FAILED);
        if ($incident === null || $incident->pendingAction !== 'redelivery') {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->repo->update($incident->id, ['pending_action' => 'none'], $now);
        $this->repo->addEvent($incident->id, 'delivery', 'Giao lại đơn: khách đã nhận món.', true, isset($payload['actor_id']) ? (int) $payload['actor_id'] : null, $now);
    }

    /** cod.handed_over: người giao nộp tiền COD lệch so với số phải nộp -> tự mở ticket để tiệm đối chiếu. */
    public function onCodHandedOver(array $payload): void
    {
        $difference = (int) ($payload['difference'] ?? 0);
        $handoverId = (int) ($payload['handover_id'] ?? 0);
        if ($difference === 0 || $handoverId <= 0) {
            return;
        }
        $key = 'cod:' . $handoverId;
        if ($this->repo->findByDedupe($key) !== null) {
            return;
        }
        $shipper = $this->repo->userBrief((int) ($payload['shipper_id'] ?? 0));
        $description = 'Người giao ' . ($shipper['full_name'] ?? '#' . (int) ($payload['shipper_id'] ?? 0)) . ' nộp tiền COD '
            . ($difference < 0 ? 'THIẾU ' : 'THỪA ') . money(abs($difference)) . ' (phải nộp ' . money((int) ($payload['expected'] ?? 0))
            . ', thực nộp ' . money((int) ($payload['received'] ?? 0)) . ', ' . count((array) ($payload['order_ids'] ?? [])) . ' đơn; lần nộp #' . $handoverId . ').'
            . (!empty($payload['note']) ? ' Ghi chú: ' . $payload['note'] : '');
        [$incident, $wasOpen] = $this->open([
            'order_id' => null, 'user_id' => null, 'contact_name' => $shipper['full_name'] ?? null, 'type' => Incident::TYPE_COD_MISMATCH,
            'source' => 'system', 'description' => $description, 'cod_handover_id' => $handoverId, 'dedupe_key' => $key,
        ], isset($payload['received_by']) ? (int) $payload['received_by'] : null);
        if (!$wasOpen) {
            $this->notifyStaff($incident, 'Lệch tiền COD ' . money(abs($difference)), $shipper['full_name'] ?? '');
        }
    }

    /**
     * refund.changed (nguồn 'incident'): khoản hoàn của ticket có kết quả -> ghi diễn biến, đồng bộ trạng thái ticket
     * ("Chờ chuyển tiền" khi còn khoản chưa có kết quả, "Đang xử lý" khi đã hết).
     */
    public function onRefundChanged(array $payload): void
    {
        if (($payload['source'] ?? '') !== Refund::SOURCE_INCIDENT || empty($payload['source_id'])) {
            return;
        }
        $id       = (int) $payload['source_id'];
        $incident = $this->repo->find($id, true);
        if ($incident === null) {
            return;
        }
        $now    = date('Y-m-d H:i:s');
        $actor  = isset($payload['actor_id']) ? (int) $payload['actor_id'] : null;
        $amount = money((int) ($payload['amount'] ?? 0));
        $status = (string) ($payload['status'] ?? '');
        $notes  = [
            Refund::STATUS_REFUNDED  => 'Tiệm đã hoàn ' . $amount . ' cho bạn.',
            Refund::STATUS_RELEASED  => 'Khoản hoàn ' . $amount . ' chưa chi nên đã được huỷ; tiệm sẽ xử lý lại.',
            Refund::STATUS_RECONCILE => 'Khoản hoàn ' . $amount . ' đang được tiệm đối soát với ngân hàng.',
        ];
        if (isset($notes[$status])) {
            $this->repo->addEvent($id, 'refund', $notes[$status], true, $actor, $now);
        }
        if (!$incident->isOpen()) {
            return;
        }
        $open = $this->repo->openRefundCount($id);
        if ($open > 0 && $incident->status === Incident::STATUS_PROCESSING) {
            $this->repo->update($id, ['status' => Incident::STATUS_AWAITING], $now);
        } elseif ($open === 0 && $incident->status === Incident::STATUS_AWAITING) {
            $this->repo->update($id, ['status' => Incident::STATUS_PROCESSING], $now);
        }
    }

    // ------------------------------------------------------------------

    private function openTicket(int $orderId, string $type): ?Incident
    {
        return $orderId > 0 ? $this->repo->findOpenByOrderType($orderId, $type) : null;
    }

    /** Chỉ tài khoản KHÁCH mới gắn vào ticket (đơn quầy có thể do nhân viên đứng tên). */
    private function customerOf(?int $userId): ?int
    {
        if ($userId === null) {
            return null;
        }
        $user = $this->repo->userBrief($userId);
        return $user !== null && $user['role'] === 'customer' ? $userId : null;
    }

    private function lockOpen(int $id): Incident
    {
        $incident = $id > 0 ? $this->repo->find($id, true) : null;
        if ($incident === null) {
            throw new ValidationException('Không tìm thấy ticket sự cố.');
        }
        if (!$incident->isOpen()) {
            throw new ValidationException('Ticket ' . $incident->code . ' đã đóng, không mở lại được.');
        }
        return $incident;
    }

    private function lockProcessing(int $id): Incident
    {
        $incident = $this->lockOpen($id);
        if ($incident->status === Incident::STATUS_NEW) {
            throw new ValidationException('Cần kiểm tra sự cố đúng / sai trước khi xử lý.');
        }
        return $incident;
    }

    private function notifyStaff(Incident $incident, string $title, string $body): void
    {
        try {
            foreach ($this->repo->staffIds(['owner', 'staff']) as $userId) {
                Notifier::notify($userId, 'incident.opened', 'Sự cố ' . $incident->code . ': ' . $title, $body, '/admin/su-co/' . $incident->id);
            }
        } catch (\Throwable $e) {
            error_log('[qt4-incident] Không gửi được thông báo nội bộ: ' . $e->getMessage());
        }
    }

    /** Gửi email kết quả cho khách: email tài khoản, không có thì email liên hệ ghi trên ticket. @return bool đã xếp được thư */
    private function mailResult(Incident $incident, string $body, int $actorId): bool
    {
        $fresh = $this->repo->find($incident->id) ?? $incident;
        $email = (string) ($fresh->userEmail ?? '') !== '' ? (string) $fresh->userEmail : (string) $fresh->contactEmail;
        if ($email === '') {
            return false;
        }
        $name = $fresh->customerName() !== '' ? $fresh->customerName() : 'bạn';
        return (new CustomerMailService())->sendSystem(
            'incident', $fresh->id, $fresh->userId, $email, $fresh->customerName(), 'Kết quả xử lý sự cố ' . $fresh->code,
            'Chào ' . $name . ",\n\n" . $body . ($fresh->userId !== null ? "\n\nXem ticket của bạn: " . app_url('/tai-khoan/su-co/' . $fresh->id) : ''),
            $actorId, $fresh->orderId
        );
    }

    private function line($value): string
    {
        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value)) : '';
    }

    private function multiline($value): string
    {
        $text = is_string($value) && mb_check_encoding($value, 'UTF-8') ? $value : '';
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', $text));
        return (string) preg_replace("/\n{3,}/", "\n\n", $text);
    }
}
