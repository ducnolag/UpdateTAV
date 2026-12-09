<?php
namespace App\Services\System;

/**
 * Ghi file CSV cho Excel (UC-7.10):
 *  - UTF-8 có BOM để Excel đọc đúng tiếng Việt; ô cách nhau bằng dấu phẩy, dòng kết thúc bằng CRLF;
 *  - chống CSV Injection (D-69): ô VĂN BẢN bắt đầu bằng = + - @ (hoặc ký tự tab, xuống dòng) được thêm dấu ' phía trước
 *    để Excel không chạy như công thức; ô có dấu phẩy, dấu nháy kép, xuống dòng được bọc trong nháy kép.
 * Ô truyền vào dạng số nguyên / số thực (tiền, số lượng) được ghi nguyên là số, không coi là văn bản.
 */
final class CsvFile
{
    public const BOM = "\xEF\xBB\xBF";

    /** Ký tự đầu ô khiến Excel hiểu ô là công thức. */
    private const FORMULA_STARTS = ['=', '+', '-', '@', "\t", "\r", "\n"];

    /**
     * Nội dung file: BOM, dòng tiêu đề rồi các dòng dữ liệu.
     *
     * @param string[]         $header
     * @param iterable<array>  $rows
     */
    public static function build(array $header, iterable $rows): string
    {
        $csv = self::BOM . self::line($header);
        foreach ($rows as $row) {
            $csv .= self::line($row);
        }
        return $csv;
    }

    /** Một dòng CSV (kèm CRLF). */
    public static function line(array $cells): string
    {
        return implode(',', array_map([self::class, 'cell'], $cells)) . "\r\n";
    }

    /** Một ô: null thành ô trống, số ghi nguyên, văn bản thì chống công thức rồi bọc nháy kép khi cần. */
    public static function cell($value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        $text = (string) $value;
        if ($text !== '' && in_array($text[0], self::FORMULA_STARTS, true)) {
            $text = "'" . $text;
        }
        if (strpbrk($text, ",\"\r\n") !== false) {
            $text = '"' . str_replace('"', '""', $text) . '"';
        }
        return $text;
    }
}
