<?php
namespace App\Services\Shared;

/**
 * Đọc số nguyên thành chữ tiếng Việt, dùng cho dòng "số tiền bằng chữ" trên hoá đơn.
 * Ví dụ: 37000 -> "ba mươi bảy nghìn", 1005 -> "một nghìn không trăm linh năm".
 */
final class VietnameseNumber
{
    private const DIGITS = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];
    /** Tên của từng lớp ba chữ số trong phạm vi dưới một tỷ. */
    private const UNITS = ['', 'nghìn', 'triệu'];

    /** Số tiền bằng chữ, viết hoa chữ đầu và thêm "đồng": 37000 -> "Ba mươi bảy nghìn đồng". */
    public static function money(int $amount): string
    {
        $words = self::toWords($amount) . ' đồng';
        return mb_strtoupper(mb_substr($words, 0, 1)) . mb_substr($words, 1);
    }

    /** Đọc một số nguyên (âm thì thêm "âm" ở đầu). */
    public static function toWords(int $number): string
    {
        if ($number === 0) {
            return self::DIGITS[0];
        }
        if ($number < 0) {
            return 'âm ' . self::toWords(-$number);
        }

        // Từ một tỷ trở lên: đọc phần tỷ như một số riêng rồi tới phần còn lại ("hai tỷ ba trăm triệu")
        $billions = intdiv($number, 1000000000);
        $rest     = $number % 1000000000;
        $parts    = [];
        if ($billions > 0) {
            $parts[] = self::toWords($billions) . ' tỷ';
        }

        // Tách phần dưới một tỷ thành các lớp ba chữ số: [đơn vị, nghìn, triệu]
        $groups = [$rest % 1000, intdiv($rest, 1000) % 1000, intdiv($rest, 1000000)];
        $higher = $billions > 0;            // phía trước đã có lớp khác 0 -> lớp sau phải đọc đủ hàng trăm
        for ($i = 2; $i >= 0; $i--) {
            if ($groups[$i] === 0) {
                continue;
            }
            $parts[] = trim(self::readTriple($groups[$i], $higher) . ' ' . self::UNITS[$i]);
            $higher  = true;
        }
        return implode(' ', $parts);
    }

    /**
     * Đọc một lớp ba chữ số (1..999).
     *
     * @param bool $full true khi phía trước còn lớp lớn hơn: phải đọc cả "không trăm" (1005 -> "... không trăm linh năm")
     */
    private static function readTriple(int $n, bool $full): string
    {
        $hundreds = intdiv($n, 100);
        $tens     = intdiv($n, 10) % 10;
        $ones     = $n % 10;
        $words    = [];

        if ($hundreds > 0 || $full) {
            $words[] = self::DIGITS[$hundreds] . ' trăm';
        }

        if ($tens === 0) {
            if ($ones > 0) {
                // Hàng chục bằng 0 và phía trước có hàng trăm: chèn "linh" (một trăm linh năm)
                $words[] = ($words ? 'linh ' : '') . self::DIGITS[$ones];
            }
        } elseif ($tens === 1) {
            // 10..19: "mười", riêng 15 đọc "mười lăm"
            $words[] = 'mười' . ($ones === 0 ? '' : ' ' . ($ones === 5 ? 'lăm' : self::DIGITS[$ones]));
        } else {
            // 20..99: "mươi"; hàng đơn vị 1 đọc "mốt", 5 đọc "lăm"
            $unit = '';
            if ($ones === 1) {
                $unit = ' mốt';
            } elseif ($ones === 5) {
                $unit = ' lăm';
            } elseif ($ones > 0) {
                $unit = ' ' . self::DIGITS[$ones];
            }
            $words[] = self::DIGITS[$tens] . ' mươi' . $unit;
        }
        return implode(' ', $words);
    }
}
