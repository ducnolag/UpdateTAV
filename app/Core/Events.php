<?php
namespace App\Core;

/**
 * Sự kiện nội bộ: để các mô-đun móc vào vòng đời đơn hàng / thanh toán mà không phải sửa chung một hàm.
 *
 *   Events::listen('order.completed', function (array $payload): void { ... });
 *   Events::dispatch('order.completed', ['order_id' => 1, 'user_id' => 2, 'actor_id' => 3]);
 *
 * - Chạy ĐỒNG BỘ, theo thứ tự đăng ký. Listener nhận ($payload, $event).
 * - Ngoại lệ trong listener lan ra nơi gọi dispatch(). Các sự kiện bên dưới đều được phát BÊN TRONG giao dịch CSDL
 *   của thao tác, nên listener ném ngoại lệ (ví dụ ValidationException) sẽ huỷ cả giao dịch; listener đọc/ghi CSDL
 *   qua cùng kết nối là nằm trong giao dịch đó. Việc chậm hoặc không được phép làm hỏng thao tác (gửi thư, gọi dịch vụ ngoài)
 *   thì listener tự bọc try/catch hoặc dùng defer() để chạy sau khi đã trả phản hồi.
 * - Listener đăng ký trong config/listeners/*.php (mỗi mô-đun một file), được nạp ở app/bootstrap.php cho cả web lẫn lệnh bin/.
 *   Nên đăng ký bằng closure và chỉ tạo Service bên trong closure, để request không dùng tới sự kiện không tốn gì.
 *
 * DANH SÁCH SỰ KIỆN (thêm sự kiện mới thì ghi tiếp vào đây: tên, dữ liệu, thời điểm phát)
 *
 * order.placed          ['order_id' => int, 'user_id' => ?int, 'channel' => 'web'|'counter'|'platform']
 *     Ngay sau khi một đơn được tạo xong (đã ghi đơn, các dòng món, lịch sử, lượt dùng mã, yêu cầu chuyển khoản nếu có).
 *     Phát ở CheckoutService::createOrder() (đơn web, trạng thái 'pending') và OrderService::createCounterSale()
 *     (đơn tại quầy 'counter' / đơn sàn 'platform'; user_id là null khi đơn không gắn tài khoản khách).
 *     Việc tạo đơn KHÔNG phát order.status_changed.
 *
 * order.status_changed  ['order_id' => int, 'from' => string, 'to' => string, 'actor_id' => ?int]
 *     Mỗi lần đơn ĐÃ CÓ đổi trạng thái; actor_id là null khi hệ thống tự làm (hết hạn thanh toán, webhook).
 *     Phát ở OrderService::changeStatus() (sau khi đã xong các việc kéo theo, trước order.completed / order.cancelled)
 *     và PaymentService::settle() (đơn 'pending' -> 'confirmed' ngay khi tiền được ghi nhận: webhook ngân hàng khớp tiền,
 *     cổng VNPAY báo thành công - actor_id null - hoặc nhân viên xác nhận đã nhận tiền; D-15).
 *     Email báo trạng thái cho khách (UC-2.12) do listener ở config/listeners/qt2_thanh_toan.php xếp vào hàng chờ thư.
 *
 * order.completed       ['order_id' => int, 'user_id' => ?int, 'actor_id' => ?int]
 *     Khi đơn sang "Hoàn tất", sau khi đã cộng lượt bán, trừ kho, cộng chi tiêu / điểm / xét hạng.
 *     Phát ở OrderService::changeStatus() và OrderService::createCounterSale() (đơn quầy / sàn tạo ra đã hoàn tất).
 *
 * order.cancelled       ['order_id' => int, 'user_id' => ?int, 'by' => 'customer'|'staff'|'system', 'reason' => ?string, 'was_paid' => bool]
 *     Mọi đường huỷ đơn (khách huỷ, tiệm huỷ, tự huỷ khi quá hạn thanh toán), sau khi đã trả lượt dùng mã và
 *     vô hiệu yêu cầu chuyển khoản còn chờ. Phát ở OrderService::changeStatus().
 *     reason: đúng chuỗi lưu ở orders.cancel_reason (có tiền tố "Khách huỷ: " / "Tiệm huỷ: ", hoặc "Hết hạn thanh toán").
 *     was_paid: đơn đang "Đã thanh toán" lúc bị huỷ (cần hoàn tiền).
 *
 * payment.paid          ['order_id' => int, 'payment_id' => int, 'source' => 'webhook'|'vnpay'|'staff', 'amount' => int, 'excess' => int]
 *     Khi một lần thanh toán (bảng payments) được ghi đã trả, phát ở PaymentService::settle(): 'webhook' từ
 *     PaymentService::recordBankTransfer() (SePay báo tiền về khớp), 'vnpay' từ VnpayService::handleResult() (cổng báo thành công),
 *     'staff' từ PaymentService::confirmManually() / attachBankTransaction() (nhân viên xác nhận, gắn giao dịch chưa khớp).
 *     amount: số tiền thực nhận; excess: phần khách trả dư so với tiền đơn (0 nếu trả đúng).
 *     Lúc phát, đơn đã "Đã thanh toán", đơn đang "Chờ xác nhận" đã sang "Đã xác nhận" và thư biên nhận (UC-2.8) đã xếp vào hàng chờ.
 *     Phát trước order.status_changed của cùng thao tác. Đơn COD / đơn quầy không có dòng payments nên không phát sự kiện này.
 *
 * payment.orphan_transfer ['bank_transaction_id' => int, 'order_id' => ?int, 'amount' => int, 'reason' => string,
 *                          'source' => 'webhook'|'vnpay'|'staff']
 *     Tiền về (đã ghi vào bank_transactions, để "chưa khớp") nhưng không ghi cho đơn nào được. Mô-đun sự cố nghe sự kiện này để
 *     mở sự cố (UC-4.10). reason (cũng lưu ở bank_transactions.mismatch):
 *       'no_order'    không tìm ra yêu cầu thanh toán nào theo nội dung (order_id null);
 *       'cancelled'   đơn đã huỷ / đã tự huỷ (không xác nhận lại đơn);
 *       'late'        tiền về sau hạn thanh toán: đơn vừa bị tự huỷ trong cùng giao dịch;
 *       'not_pending' đơn đã được ghi nhận tiền trước đó (khoản thu dư) hoặc lần thanh toán không còn chờ.
 *     Phát ở PaymentService::recordBankTransfer() ('webhook'), VnpayService::handleResult() ('vnpay': cổng báo đã thu nhưng đơn
 *     đã huỷ / hết hạn) và PaymentService::attachBankTransaction() ('staff': nhân viên gắn giao dịch vào đơn đã huỷ - chỉ phát
 *     khi giao dịch chưa được ghi là của đơn đã huỷ đó). Chuyển THIẾU tiền cho đơn còn chờ thì không phát (khách còn chuyển bù được).
 *
 * refund.changed        ['refund_id' => int, 'code' => string, 'order_id' => int, 'source' => 'order'|'incident', 'source_id' => ?int,
 *                        'amount' => int, 'method' => string, 'status' => 'held'|'reconcile'|'refunded'|'released',
 *                        'total_refunded' => int, 'fully_refunded' => bool, 'actor_id' => int]
 *     Mỗi lần một khoản trong sổ hoàn tiền (bảng refunds, dùng chung UC-2.16 và UC-4.10, D-86) đổi trạng thái: vừa được giữ
 *     ('held'), chuyển chờ đối soát ('reconcile'), xác nhận đã chi ('refunded': đã ghi lịch sử đơn và cập nhật trạng thái tiền
 *     của đơn) hoặc huỷ khoản giữ ('released'). Phát ở RefundService::hold() / recordDone() / resolve(), trong giao dịch ghi sổ.
 *     source_id: id ticket sự cố khi source = 'incident'; total_refunded: tổng ĐÃ hoàn của đơn sau thao tác;
 *     fully_refunded: tổng đã hoàn đủ số khách thực trả (đơn ở "Đã hoàn toàn bộ").
 *
 * ----- Giao hàng QT-2 (UC-2.17 - UC-2.20). Các bước của đơn giao thất bại cũng phát order.status_changed:
 *       'shipping' -> 'failed' (OrderService::markDeliveryFailed), 'failed' -> 'preparing' (OrderService::redeliver),
 *       'failed' -> 'cancelled' (OrderService::endFailedDelivery, qua changeStatus nên có cả order.cancelled với by = 'staff'). -----
 *
 * delivery.assigned     ['order_id' => int, 'user_id' => ?int, 'shipper_id' => ?int, 'external' => bool,
 *                        'previous_shipper_id' => ?int, 'reassigned' => bool, 'attempt' => int, 'assigned_by' => int]
 *     Nhân viên phân công hoặc đổi người giao cho đơn giao tận nơi đang "Đang chuẩn bị" (UC-2.17), sau khi đã ghi người giao
 *     vào đơn và sổ phân công. Phát ở DeliveryService::assign() / assignExternal().
 *     shipper_id: người giao của quán (null khi external = true: chuyển cho tài xế ngoài); reassigned: đơn đã có người giao
 *     trước đó (previous_shipper_id là người cũ, null nếu trước đó là tài xế ngoài); attempt: lượt giao (1 = lần đầu, 2 = giao lại lần 1...).
 *
 * delivery.failed       ['order_id' => int, 'user_id' => ?int, 'shipper_id' => ?int, 'external' => bool, 'reason' => string,
 *                        'reason_label' => string, 'note' => ?string, 'attempt' => int, 'redelivery_count' => int, 'actor_id' => int]
 *     Người giao báo "Giao thất bại" kèm lý do (UC-2.18), sau khi đơn đã sang 'failed' (đã phát order.status_changed), đã ghi
 *     lý do lên đơn và sổ phân công. Phát ở DeliveryService::fail() (người giao) / failByStaff() (nhân viên ghi thay tài xế ngoài).
 *     Mô-đun sự cố nghe sự kiện này để mở sự cố "Giao thất bại" (UC-4.10, D-44).
 *     reason: 'unreachable' | 'refused' | 'wrong_address' | 'other' (DeliveryService::FAIL_REASONS), reason_label là nhãn tiếng Việt,
 *     note là phần người giao ghi rõ (bắt buộc với 'other'); attempt: lượt giao vừa thất bại; redelivery_count: số lần đã giao lại
 *     trước lượt này; actor_id: người bấm (người giao, hoặc nhân viên với tài xế ngoài).
 *
 * delivery.redelivery   ['order_id' => int, 'user_id' => ?int, 'redelivery_count' => int, 'address_changed' => bool, 'actor_id' => int]
 *     Nhân viên bấm "Giao lại" cho đơn giao thất bại (UC-2.19), sau khi đơn đã về 'preparing' (đã phát order.status_changed),
 *     đã ghi địa chỉ / phí giao mới nếu khách đổi địa chỉ. Phát ở OrderService::redeliver().
 *     redelivery_count: số lần giao lại tính cả lần này; address_changed: địa chỉ hoặc khu vực giao vừa được sửa.
 *
 * order.delivery_ended  ['order_id' => int, 'user_id' => ?int, 'reason' => string, 'contact_result' => string, 'customer_fault' => bool,
 *                        'no_show_recorded' => bool, 'was_paid' => bool, 'actor_id' => int]
 *     Nhân viên bấm "Kết thúc đơn" cho đơn giao thất bại (UC-2.19), sau khi đơn đã sang 'cancelled' (đã phát order.status_changed
 *     và order.cancelled: trả lượt mã, các mô-đun khác trả suất món / suất flash). Phát ở OrderService::endFailedDelivery().
 *     reason: lý do nhân viên nhập (không có tiền tố); contact_result: 'refused' | 'unreachable' | 'out_of_attempts'
 *     (OrderService::CONTACT_RESULTS); customer_fault: nhân viên xác định lỗi do khách; no_show_recorded: vừa ghi 1 lần bom hàng
 *     vào tài khoản user_id (false khi lỗi không do khách, đơn không gắn tài khoản, hoặc đơn đã được ghi trước đó);
 *     was_paid: đơn đang "Đã thanh toán" lúc kết thúc (cần hoàn tiền, UC-2.16).
 *
 * cod.handed_over       ['handover_id' => int, 'shipper_id' => int, 'received_by' => int, 'order_ids' => int[],
 *                        'expected' => int, 'received' => int, 'difference' => int, 'note' => ?string]
 *     Quầy bấm "Đã nhận" tiền COD của người giao (UC-2.20), sau khi đã ghi phiếu (cod_handovers) và các đơn của phiếu
 *     (cod_handover_orders). Phát ở CodHandoverService::handover().
 *     handover_id: mã phiếu; shipper_id: người giao nộp tiền; received_by: nhân viên nhận; order_ids: các đơn trong phiếu;
 *     expected: tổng tiền COD của các đơn trong phiếu (số phải nộp); received: số quầy thực nhận; difference = received - expected
 *     (âm: thiếu, dương: thừa); note: lý do lệch nhân viên ghi (bắt buộc khi difference khác 0, null khi nộp đủ).
 *     Phiếu nộp lệch được xử lý ở phần sự cố (UC-4.10): mô-đun đó nghe sự kiện này và tự mở sự cố khi difference khác 0.
 *
 * ----- Kho QT-5 (UC-5.4 - UC-5.9): yêu cầu thay đổi kho do nhân viên kho lập, chờ chủ tiệm duyệt (bảng change_requests) -----
 *
 * stock.change_requested ['request_id' => int, 'type' => 'stock_request'|'purchase'|'stock_count'|'supplier'|'ingredient'|'recipe',
 *                         'action' => 'create'|'update'|'delete', 'ref_id' => ?int, 'requested_by' => int]
 *     Nhân viên kho vừa "Gửi duyệt" một thay đổi kho (yêu cầu ở trạng thái "Chờ duyệt", số liệu kho chưa đổi).
 *     Phát ở InventoryService::submitChange(), trong giao dịch tạo yêu cầu. ref_id: id chứng từ (yêu cầu nhập hàng, phiếu nhập,
 *     phiếu kiểm kho) hoặc id nhà cung cấp / nguyên liệu / món (null khi là yêu cầu THÊM nhà cung cấp, nguyên liệu).
 *     Chủ tiệm tự làm thì áp dụng ngay, không phát sự kiện này.
 *
 * stock.change_decided  ['request_id' => int, 'type' => string, 'action' => string, 'ref_id' => ?int,
 *                        'status' => 'approved'|'rejected', 'reason' => ?string, 'requested_by' => ?int, 'decided_by' => int]
 *     Chủ tiệm vừa duyệt (đã áp thay đổi: cộng / trừ tồn, sổ kho, trạng thái bán của món) hoặc từ chối (kèm reason) một yêu cầu.
 *     Phát ở InventoryApprovalService::decide(), trong giao dịch duyệt. Người lập xem kết quả ở "Yêu cầu của tôi".
 *
 * ----- Quầy và kênh sàn QT-3 (UC-3.1, UC-3.3): không thêm tên sự kiện mới, chỉ thêm nơi phát và nghĩa của các sự kiện sẵn có -----
 *
 * order.placed (channel = 'counter', user_id KHÁC null)
 *     Đơn tại quầy có gắn tài khoản khách để tích điểm (UC-3.1, D-28). Phát ở OrderService::createCounterSale() như cũ.
 * order.completed của đơn tại quầy gắn tài khoản
 *     Mang user_id của tài khoản được gắn, nhưng createCounterSale() KHÔNG cộng chi tiêu / điểm / xét hạng theo cách của đơn website:
 *     điểm đơn quầy do listener ở config/listeners/qt3_quay_san.php cộng qua CounterPointsService::awardForOrder()
 *     (theo cách tính ở UC-7.4, ghi sổ điểm, mỗi đơn một lần). Listener khác đừng cộng điểm cho đơn kênh "Tại quầy".
 * order.placed (channel = 'platform', đơn ở 'pending')
 *     Đơn sàn nhận tự động qua API (UC-3.3), phát ở PlatformOrderService::receive(); user_id luôn null, orders.via_api = 1.
 *     Đơn sàn ghi tay (UC-3.1) vẫn phát từ createCounterSale() và tạo ra đã hoàn tất.
 *     Đơn nhận tự động sau đó đi qua OrderService::changeStatus() nên phát order.status_changed
 *     ('pending' -> 'confirmed' -> 'preparing' khi nhân viên "Nhận đơn", -> 'completed' khi "Đã giao tài xế") và order.completed.
 * order.cancelled (by = 'system', reason bắt đầu bằng "Sàn huỷ")
 *     Sàn báo huỷ một đơn nhận tự động chưa hoàn tất (PlatformOrderService::cancelByPlatform()); was_paid luôn false
 *     (sàn giữ tiền của khách, tiệm không hoàn). Đơn chưa trừ kho nên không trả kho (D-82).
 */
class Events
{
    /** @var array<string, callable[]> tên sự kiện => các listener theo thứ tự đăng ký */
    private static array $listeners = [];

    public static function listen(string $event, callable $listener): void
    {
        self::$listeners[$event][] = $listener;
    }

    /**
     * Gọi lần lượt mọi listener của sự kiện. Không có listener nào thì không làm gì.
     * Ngoại lệ của listener không bị bắt ở đây.
     */
    public static function dispatch(string $event, array $payload): void
    {
        foreach (self::$listeners[$event] ?? [] as $listener) {
            $listener($payload, $event);
        }
    }
}
