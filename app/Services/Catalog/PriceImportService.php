<?php
namespace App\Services\Catalog;

use App\Core\ValidationException;
use App\Repositories\Catalog\PriceImportRepository;
use App\Services\Shared\AdminInput;
use App\Services\System\ActivityLog;
use App\Services\System\Settings;

/**
 * UC-5.7 Nhập bảng giá từ file CSV (chỉ chủ tiệm, không qua duyệt).
 * Luôn qua hai bước: tải file lên để xem trước (đọc, kiểm tra từng dòng, lưu bản xem trước kèm giá cũ lúc xem, CHƯA đổi giá)
 * rồi "Áp dụng" trong một giao dịch. Có một dòng lỗi thì không áp dụng dòng nào; giá đổi sau lúc xem trước thì phải xem lại.
 *
 * File mẫu: 4 cột "Mã món", "Tên món", "Giá hiện tại", "Giá mới". "Mã món" là mã riêng của món (SKU, cột products.sku,
 * ví dụ MC001; không phân biệt hoa thường); hệ thống tìm món theo cột này và chỉ đọc cột "Giá mới" để đổi giá.
 * File tải lên: UTF-8 (có hoặc không có BOM), ngăn cột bằng dấu phẩy hoặc chấm phẩy (Excel tiếng Việt lưu CSV bằng chấm phẩy).
 */
class PriceImportService
{
    public const HEADERS  = ['Mã món', 'Tên món', 'Giá hiện tại', 'Giá mới'];
    public const STATUSES = ['preview' => 'Chưa áp dụng', 'applied' => 'Đã áp dụng'];
    public const HISTORY  = 20;

    private const MAX_ROWS    = 5000;
    private const WRONG_FILE  = 'File không đúng mẫu.';

    private PriceImportRepository $repo;

    public function __construct(?PriceImportRepository $repo = null)
    {
        $this->repo = $repo ?? new PriceImportRepository();
    }

    /** Dung lượng tối đa của file tải lên, tính bằng byte (tham số price_import_max_kb, mặc định 1 MB). */
    public static function maxBytes(): int
    {
        return max(1, Settings::int('price_import_max_kb')) * 1024;
    }

    // ------------------------------------------------------------------
    // File mẫu
    // ------------------------------------------------------------------

    /** Nội dung file CSV mẫu: mọi món với mã món, tên món, giá hiện tại; cột "Giá mới" điền sẵn giá hiện tại để sửa. */
    public function template(): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // BOM để Excel đọc đúng tiếng Việt
        fputcsv($out, self::HEADERS, ',', '"', '\\');
        foreach ($this->repo->productsForTemplate() as $product) {
            fputcsv($out, [(string) $product['sku'], $product['name'], (int) $product['price'], (int) $product['price']], ',', '"', '\\');
        }
        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);
        return $csv;
    }

    // ------------------------------------------------------------------
    // Xem trước
    // ------------------------------------------------------------------

    /**
     * Đọc file tải lên, kiểm tra từng dòng và lưu bản xem trước.
     *
     * @param array|null $file $_FILES['file']
     * @return int id bản xem trước
     * @throws ValidationException "File không đúng mẫu." khi sai cột, không phải file CSV, không phải UTF-8 hoặc quá dung lượng
     */
    public function preview(?array $file, int $actorId): int
    {
        if (!is_array($file) || !isset($file['error']) || is_array($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            throw new ValidationException('Vui lòng chọn file CSV bảng giá.');
        }
        $name  = is_string($file['name'] ?? null) ? $file['name'] : '';
        $error = (int) $file['error'];
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw $this->wrongFile(self::tooLarge(null));
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_file($file['tmp_name'])) {
            throw new ValidationException('Tải file lên không thành công. Vui lòng chọn lại file và thử lại.');
        }
        $size = max((int) ($file['size'] ?? 0), (int) filesize($file['tmp_name']));
        if ($size > self::maxBytes()) {
            throw $this->wrongFile(self::tooLarge($size));
        }
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($extension !== 'csv') {
            throw $this->wrongFile('File phải có đuôi .csv' . ($extension !== '' ? ' (file đang chọn là .' . $extension . ')' : '')
                . '. Trong Excel chọn "Lưu thành" > "CSV UTF-8".');
        }
        return $this->previewContent((string) file_get_contents($file['tmp_name']), $name, $actorId);
    }

    /** "File không đúng mẫu." kèm lý do cụ thể để chủ tiệm biết sửa chỗ nào. */
    private function wrongFile(string $reason): ValidationException
    {
        return new ValidationException(self::WRONG_FILE . ' ' . $reason);
    }

    private static function tooLarge(?int $size): string
    {
        $max = intdiv(self::maxBytes(), 1024);
        return 'File quá dung lượng' . ($size !== null ? ' (' . number_format((int) ceil($size / 1024), 0, ',', '.') . ' KB)' : '')
            . ', tối đa ' . number_format($max, 0, ',', '.') . ' KB' . ($max === 1024 ? ' (1 MB)' : '') . '.';
    }

    /**
     * Phần đọc nội dung CSV (tách riêng để kiểm thử không cần file tải lên thật).
     *
     * @throws ValidationException
     */
    public function previewContent(string $content, string $fileName, int $actorId): int
    {
        if (strlen($content) > self::maxBytes()) {
            throw $this->wrongFile(self::tooLarge(strlen($content)));
        }
        $lines = $this->parse($content);
        $rows  = $this->check($lines);

        $errors  = count(array_filter($rows, static fn (array $row): bool => $row['error'] !== null));
        $changed = count(array_filter($rows, static fn (array $row): bool => $row['error'] === null && $row['changed']));

        $fileName = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', mb_check_encoding($fileName, 'UTF-8') ? $fileName : 'bang-gia.csv')), 0, 190);
        return $this->repo->insert(
            $fileName === '' ? 'bang-gia.csv' : $fileName,
            count($rows), $changed, $errors,
            (string) json_encode($rows, JSON_UNESCAPED_UNICODE),
            $actorId > 0 ? $actorId : null,
            date('Y-m-d H:i:s')
        );
    }

    /**
     * Tách nội dung CSV thành các dòng dữ liệu (đã bỏ dòng tiêu đề và dòng trống).
     *
     * @return array<int, array{line: int, cells: string[]}>
     * @throws ValidationException "File không đúng mẫu."
     */
    private function parse(string $content): array
    {
        if (strncmp($content, "\xEF\xBB\xBF", 3) === 0) {
            $content = substr($content, 3);
        }
        // Phải là văn bản UTF-8: file Excel (.xlsx) đổi đuôi, file mã hoá khác đều bị từ chối
        if (trim($content) === '') {
            throw $this->wrongFile('File rỗng, không có dòng tiêu đề và dòng dữ liệu nào.');
        }
        if (!mb_check_encoding($content, 'UTF-8') || strpos($content, "\0") !== false) {
            throw $this->wrongFile('File không phải văn bản mã hoá UTF-8 (có thể là file Excel đổi đuôi hoặc CSV lưu bằng mã hoá khác). '
                . 'Trong Excel chọn "Lưu thành" > "CSV UTF-8".');
        }
        $firstLine = strtok(str_replace(["\r\n", "\r"], "\n", $content), "\n");
        $delimiter = substr_count((string) $firstLine, ';') > substr_count((string) $firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);
        $lines  = [];
        $number = 0;
        $header = null;
        while (($cells = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            $number++;
            $cells = array_map(static fn ($cell): string => trim((string) $cell), $cells);
            if (implode('', $cells) === '') {
                continue; // dòng trống
            }
            if ($header === null) {
                $header = $cells;
                continue;
            }
            $lines[] = ['line' => $number, 'cells' => $cells];
            if (count($lines) > self::MAX_ROWS) {
                fclose($stream);
                throw $this->wrongFile('File có quá ' . number_format(self::MAX_ROWS, 0, ',', '.') . ' dòng dữ liệu. Hãy chia thành nhiều file nhỏ hơn.');
            }
        }
        fclose($stream);

        // Đúng cột: 4 cột theo thứ tự của file mẫu (không phân biệt hoa thường, bỏ cột trống thừa ở cuối do Excel thêm)
        $normalize = static fn (string $text): string => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)));
        $header    = $header === null ? [] : array_map($normalize, $header);
        while ($header && end($header) === '') {
            array_pop($header);
        }
        if ($header !== array_map($normalize, self::HEADERS)) {
            $found = $header ? '"' . implode('", "', array_slice($header, 0, 8)) . '"' . (count($header) > 8 ? ', ...' : '') : '(trống)';
            throw $this->wrongFile('Sai tiêu đề cột: dòng đầu phải gồm đúng ' . count(self::HEADERS) . ' cột theo thứ tự "'
                . implode('", "', self::HEADERS) . '"; file đang có ' . $found . '. Hãy tải file mẫu và giữ nguyên dòng tiêu đề.');
        }
        if (!$lines) {
            throw $this->wrongFile('File không có dòng dữ liệu nào dưới dòng tiêu đề.');
        }
        return $lines;
    }

    /**
     * Kiểm tra từng dòng: mã món (SKU) có tồn tại, giá mới là số nguyên dương, mã món không lặp.
     *
     * @param array<int, array{line: int, cells: string[]}> $lines
     * @return array[] line, product_id, code (mã món), name, old, new, old_price_old, new_price_old, changed, error
     */
    private function check(array $lines): array
    {
        $skus = [];
        foreach ($lines as $line) {
            $sku = ProductSkuService::normalize($line['cells'][0] ?? '');
            if ($sku !== '' && mb_strlen($sku) <= ProductSkuService::MAX_LENGTH) {
                $skus[$sku] = $sku;
            }
        }
        $products = $this->repo->pricesBySku(array_values($skus));

        $rows = [];
        $seen = [];
        foreach ($lines as $line) {
            $code    = $line['cells'][0] ?? '';
            $product = $products[ProductSkuService::normalize($code)] ?? null;
            $id      = $product['id'] ?? 0;
            $new     = $this->price($line['cells'][3] ?? '');
            $error   = null;

            $extraCells = array_filter(array_slice($line['cells'], count(self::HEADERS)), static fn (string $cell): bool => $cell !== '');
            if (count($line['cells']) < count(self::HEADERS) || $extraCells) {
                $error = 'Dòng không đúng 4 cột của file mẫu';
            } elseif ($product === null) {
                $error = $code === '' ? 'Thiếu mã món' : 'Mã món không tồn tại';
            } elseif (isset($seen[$id])) {
                $error = 'Mã món bị lặp (đã có ở dòng ' . $seen[$id] . ')';
            } elseif ($new === null) {
                $error = 'Giá mới phải là số nguyên dương';
            } elseif ($new > AdminInput::MAX_MONEY) {
                $error = 'Giá mới vượt mức cho phép (' . money(AdminInput::MAX_MONEY) . ')';
            }
            if ($product !== null && !isset($seen[$id])) {
                $seen[$id] = $line['line'];
            }

            $old         = $product['price'] ?? null;
            $oldPriceOld = $product['price_old'] ?? null;
            // Chỉ món có giá mới khác giá cũ mới bị đụng tới. Khi đổi giá: giá cũ (gạch ngang) chỉ có nghĩa khi lớn hơn giá bán,
            // không còn lớn hơn thì bỏ (cùng luật với đổi giá hàng loạt)
            $changed     = $error === null && $new !== $old;
            $newPriceOld = $changed && !($oldPriceOld !== null && $oldPriceOld > $new) ? null : $oldPriceOld;
            $rows[] = [
                'line'          => $line['line'],
                'product_id'    => $product === null ? null : $id,
                'code'          => $product['sku'] ?? mb_substr($code, 0, 40),
                'name'          => $product['name'] ?? mb_substr($line['cells'][1] ?? '', 0, 150),
                'old'           => $old,
                'new'           => $error === null ? $new : null,
                'new_text'      => mb_substr($line['cells'][3] ?? '', 0, 40),
                'old_price_old' => $oldPriceOld,
                'new_price_old' => $newPriceOld,
                'changed'       => $changed,
                'error'         => $error,
            ];
        }
        return $rows;
    }

    /** Ô "Giá mới" -> số nguyên dương; chấp nhận dấu ngăn cách hàng nghìn ("25.000", "25,000") và chữ "đ" ở cuối; sai dạng trả về null. */
    private function price(string $text): ?int
    {
        $text = str_replace([' ', "\u{00A0}"], '', $text);
        $text = (string) preg_replace('/(đ|₫|vnd)$/iu', '', $text);
        if (preg_match('/^\d{1,3}(?:[.,]\d{3})+$/', $text)) {
            $text = str_replace(['.', ','], '', $text);
        }
        if (!ctype_digit($text) || strlen($text) > 12) {
            return null;
        }
        $value = (int) $text;
        return $value > 0 ? $value : null;
    }

    // ------------------------------------------------------------------
    // Đọc bản xem trước / lịch sử
    // ------------------------------------------------------------------

    /**
     * @return array{import: array, rows: array[], stale: bool}|null stale: bản xem trước chưa áp dụng nhưng giá món
     *                                                             đã đổi sau lúc xem (áp dụng sẽ bị từ chối, phải tải file lại)
     */
    public function find(int $id): ?array
    {
        $import = $id > 0 ? $this->repo->find($id) : null;
        if ($import === null) {
            return null;
        }
        $rows = json_decode((string) $import['rows_json'], true);
        $rows = is_array($rows) ? $rows : [];
        unset($import['rows_json']);
        $stale = $import['status'] === 'preview' && (int) $import['error_count'] === 0 && $this->isStale($rows, false);
        return ['import' => $import, 'rows' => $rows, 'stale' => $stale];
    }

    /** Giá hiện tại (giá bán hoặc giá gạch ngang) của một món trong bản xem trước đã khác giá lúc xem, hoặc món đã bị xoá. */
    private function isStale(array $rows, bool $lock): bool
    {
        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int) ($row['product_id'] ?? 0);
        }
        $current = $ids ? $this->repo->prices($ids, $lock) : [];
        foreach ($rows as $row) {
            $product = $current[(int) ($row['product_id'] ?? 0)] ?? null;
            if ($product === null || $product['price'] !== $row['old'] || $product['price_old'] !== $row['old_price_old']) {
                return true;
            }
        }
        return false;
    }

    /** @return array[] các lần tải file gần đây */
    public function history(): array
    {
        return $this->repo->recent(self::HISTORY);
    }

    // ------------------------------------------------------------------
    // Áp dụng
    // ------------------------------------------------------------------

    /**
     * Áp dụng bản xem trước: khoá các món, so giá hiện tại với giá lúc xem; khớp thì đổi giá tất cả trong một giao dịch
     * và ghi nhật ký từng món.
     *
     * @return int số món đã đổi giá
     * @throws ValidationException
     */
    public function apply(int $id): int
    {
        return $this->repo->transaction(function () use ($id): int {
            $import = $id > 0 ? $this->repo->lock($id) : null;
            if ($import === null) {
                throw new ValidationException('Không tìm thấy bảng giá đã tải lên.');
            }
            if ($import['status'] !== 'preview') {
                throw new ValidationException('Bảng giá này đã được áp dụng.');
            }
            if ((int) $import['error_count'] > 0) {
                throw new ValidationException('Bảng giá có ' . (int) $import['error_count'] . ' dòng lỗi nên không áp dụng được dòng nào. Sửa file rồi tải lên lại.');
            }
            if ((int) $import['changed_count'] === 0) {
                throw new ValidationException('Không có món nào đổi giá. Mọi giá mới trong file trùng giá hiện tại.');
            }
            $rows = json_decode((string) $import['rows_json'], true);
            $rows = is_array($rows) ? $rows : [];

            if ($this->isStale($rows, true)) {
                throw new ValidationException('Giá sản phẩm đã thay đổi sau khi xem trước. Vui lòng tải file lên để xem trước lại rồi áp dụng.');
            }

            $changed = 0;
            foreach ($rows as $row) {
                if (empty($row['changed'])) {
                    continue;
                }
                $this->repo->updatePrice((int) $row['product_id'], (int) $row['new'], $row['new_price_old'] === null ? null : (int) $row['new_price_old']);
                ActivityLog::record(
                    'product.price_import', 'product', (int) $row['product_id'],
                    $row['name'] . ' - giá ' . money((int) $row['old']) . ' -> ' . money((int) $row['new']) . ' (file ' . $import['file_name'] . ')'
                );
                $changed++;
            }
            $this->repo->markApplied($id, date('Y-m-d H:i:s'));
            return $changed;
        });
    }
}
