<?php
namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;
use App\Models\Order;
use App\Repositories\AdminProductRepository;

/**
 * Đọc / ghi file CSV (mở được bằng Excel, Google Sheets):
 *  - Xuất danh sách đơn hàng theo bộ lọc đang xem (fopen php://output + fputcsv).
 *  - Xuất danh sách sản phẩm và giá.
 *  - Nhập file CSV để cập nhật giá hàng loạt (fopen + fgetcsv), có kiểm tra từng dòng và chạy trong giao dịch:
 *    một dòng sai thì không dòng nào được ghi, kèm báo cáo dòng nào sai vì sao.
 */
class CsvService
{
    /** BOM UTF-8: để Excel trên Windows đọc đúng tiếng Việt có dấu. */
    private const BOM = "\xEF\xBB\xBF";
    private const MAX_IMPORT_BYTES = 1048576;   // 1 MB
    private const MAX_IMPORT_ROWS  = 2000;

    // ------------------------------------------------------------------
    // Xuất
    // ------------------------------------------------------------------

    /** Ghi CSV đơn hàng thẳng ra phản hồi (không tạo file tạm trên máy chủ). */
    public function writeOrders(array $query): void
    {
        $out = fopen('php://output', 'wb');
        fwrite($out, self::BOM);
        fputcsv($out, [
            'Mã đơn', 'Thời gian', 'Kênh', 'Người nhận', 'Điện thoại', 'Địa chỉ', 'Trạng thái',
            'Thanh toán', 'Tình trạng TT', 'Tiền hàng', 'Giảm giá', 'Phí giao', 'Tổng cộng', 'Nhân viên',
        ]);
        foreach ((new AdminOrderService())->rowsForExport($query) as $row) {
            /** @var Order $o */
            $o = $row['order'];
            fputcsv($out, [
                $o->code,
                date('d/m/Y H:i', strtotime($o->createdAt)),
                $o->channelName,
                $o->receiverName,
                $this->asText($o->phone),
                $o->isDelivery() ? $o->address : 'Nhận tại tiệm',
                $o->statusLabel(),
                $o->paymentMethodLabel(),
                Order::PAYMENT_STATUS_LABELS[$o->paymentStatus] ?? $o->paymentStatus,
                $o->subtotal,
                $o->promotionDiscount + $o->couponDiscount + $o->shippingDiscount,
                $o->shippingFee,
                $o->total,
                $o->staffName,
            ]);
        }
        fclose($out);
    }

    public function writeProducts(): void
    {
        $out = fopen('php://output', 'wb');
        fwrite($out, self::BOM);
        // Cột id, slug, gia, gia_cu: đúng định dạng nhập lại (sửa giá trong Excel rồi tải lên)
        fputcsv($out, ['id', 'slug', 'ten', 'danh_muc', 'gia', 'gia_cu', 'trang_thai']);
        foreach ((new AdminProductRepository())->allForExport() as $p) {
            fputcsv($out, [$p['id'], $p['slug'], $p['name'], $p['category'], $p['price'], $p['price_old'], $p['status']]);
        }
        fclose($out);
    }

    /** Số điện thoại bắt đầu bằng 0: thêm dấu ' để Excel không tự bỏ số 0 đầu. */
    private function asText(?string $value): string
    {
        return $value === null || $value === '' ? '' : "'" . $value;
    }

    // ------------------------------------------------------------------
    // Nhập
    // ------------------------------------------------------------------

    /**
     * Cập nhật giá từ file CSV có dòng tiêu đề, cần cột "gia" và một trong hai cột "id" / "slug";
     * cột "gia_cu" (giá gạch ngang) không bắt buộc - để trống nghĩa là bỏ giá cũ.
     *
     * @param array $file phần tử của $_FILES
     * @return array{updated: int, unchanged: int}
     * @throws ValidationException kèm danh sách dòng lỗi (không dòng nào được ghi)
     */
    public function importPrices(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            throw new ValidationException('Vui lòng chọn file CSV để tải lên.');
        }
        if ((int) $file['size'] > self::MAX_IMPORT_BYTES) {
            throw new ValidationException('File CSV tối đa 1 MB.');
        }
        if (strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'csv') {
            throw new ValidationException('Chỉ nhận file .csv (trong Excel: Lưu thành > CSV UTF-8).');
        }

        $handle = fopen($file['tmp_name'], 'rb');
        if ($handle === false) {
            throw new ValidationException('Không đọc được file vừa tải lên.');
        }
        try {
            [$changes, $errors] = $this->readPriceRows($handle);
        } finally {
            fclose($handle);
        }
        if ($errors) {
            throw new ValidationException("File có lỗi, chưa cập nhật giá nào:\n- " . implode("\n- ", array_slice($errors, 0, 10))
                . (count($errors) > 10 ? "\n- ... và " . (count($errors) - 10) . ' lỗi khác' : ''));
        }
        if (!$changes) {
            throw new ValidationException('File không có dòng dữ liệu nào.');
        }

        // Ghi tất cả trong một giao dịch, khoá các dòng sản phẩm để không lẫn với lần sửa giá khác cùng lúc
        $repo    = new AdminProductRepository();
        $current = [];
        foreach ($repo->pricesInCategory(null, false) as $row) {
            $current[(int) $row['id']] = $row;
        }
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        $updated = 0;
        try {
            foreach ($changes as $id => [$price, $priceOld]) {
                $old = $current[$id] ?? null;
                if ($old !== null && (int) $old['price'] === $price
                    && (($old['price_old'] ?? null) === null ? null : (int) $old['price_old']) === $priceOld) {
                    continue;   // không đổi
                }
                $repo->updatePrice($id, $price, $priceOld);
                $updated++;
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        ActivityLog::record('product.import_prices', 'product', null, 'Nhập giá từ CSV: ' . $updated . ' sản phẩm đổi giá');
        return ['updated' => $updated, 'unchanged' => count($changes) - $updated];
    }

    /**
     * Đọc và kiểm tra từng dòng.
     *
     * @param resource $handle
     * @return array{0: array<int, array{0: int, 1: ?int}>, 1: string[]} [id => [giá, giá cũ]], danh sách lỗi
     */
    private function readPriceRows($handle): array
    {
        $first = (string) fread($handle, 3);
        if ($first !== self::BOM) {
            rewind($handle);      // file không có BOM: đọc lại từ đầu
        }
        // Excel tiếng Việt thường lưu CSV ngăn cách bằng dấu chấm phẩy: đoán theo dòng tiêu đề
        $headerLine = (string) fgets($handle);
        $delimiter  = substr_count($headerLine, ';') > substr_count($headerLine, ',') ? ';' : ',';
        $header     = array_map(static function ($h): string {
            return strtolower(trim((string) $h));
        }, str_getcsv($headerLine, $delimiter));

        $col = array_flip($header);
        if (!isset($col['gia']) || (!isset($col['id']) && !isset($col['slug']))) {
            return [[], ['Dòng tiêu đề phải có cột "gia" và cột "id" hoặc "slug" (hãy xuất file mẫu rồi sửa).']];
        }

        $repo    = new AdminProductRepository();
        $bySlug  = isset($col['id']) ? [] : $repo->idsBySlug();
        $known   = isset($col['id']) ? array_flip(array_map('intval', array_column($repo->allForExport(), 'id'))) : null;
        $changes = [];
        $errors  = [];
        $line    = 1;

        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;
            if ($cells === [null] || implode('', $cells) === '') {
                continue;                                                  // dòng trống
            }
            if ($line - 1 > self::MAX_IMPORT_ROWS) {
                $errors[] = 'File quá ' . self::MAX_IMPORT_ROWS . ' dòng.';
                break;
            }
            $get = static function (string $name) use ($cells, $col): string {
                return isset($col[$name]) ? trim((string) ($cells[$col[$name]] ?? '')) : '';
            };

            if (isset($col['id'])) {
                $id = ctype_digit($get('id')) ? (int) $get('id') : 0;
                if ($id === 0 || !isset($known[$id])) {
                    $errors[] = "Dòng $line: không có sản phẩm id \"" . $get('id') . '"';
                    continue;
                }
            } else {
                $id = $bySlug[$get('slug')] ?? 0;
                if ($id === 0) {
                    $errors[] = "Dòng $line: không có sản phẩm slug \"" . $get('slug') . '"';
                    continue;
                }
            }

            $price = $this->money($get('gia'));
            if ($price === null || $price < 1000 || $price > 10000000) {
                $errors[] = "Dòng $line: giá \"" . $get('gia') . '" không hợp lệ (1.000đ - 10.000.000đ)';
                continue;
            }
            $priceOld = $get('gia_cu') === '' ? null : $this->money($get('gia_cu'));
            if ($get('gia_cu') !== '' && ($priceOld === null || $priceOld <= $price)) {
                $errors[] = "Dòng $line: giá cũ phải để trống hoặc lớn hơn giá bán";
                continue;
            }
            if (isset($changes[$id])) {
                $errors[] = "Dòng $line: sản phẩm bị lặp lại trong file";
                continue;
            }
            $changes[$id] = [$price, $priceOld];
        }
        return [$changes, $errors];
    }

    /** "35.000", "35000đ", "35,000" -> 35000; chuỗi không phải số tiền -> null. */
    private function money(string $value): ?int
    {
        $digits = preg_replace('/[\s.,đ₫]/u', '', $value);
        return $digits !== '' && ctype_digit($digits) ? (int) $digits : null;
    }
}
