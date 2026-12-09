<?php
namespace App\Services\Support;

use App\Services\System\Settings;

/**
 * Từ cấm dùng chung cho đánh giá (UC-4.1, UC-4.2) và bình luận tin tức (UC-4.5) - D-30, D-62.
 * Danh sách do chủ tiệm nhập ở Cấu hình (tham số moderation_banned_words, các từ / cụm từ cách nhau bằng dấu phẩy,
 * chấm phẩy hoặc xuống dòng). So khớp theo NGUYÊN TỪ, không phân biệt chữ hoa, chữ thường: "ngu" không chặn "nguyên".
 * Chỉ trả về đúng các từ bị vướng trong nội dung của khách; không có hàm nào trả cả danh sách ra giao diện khách.
 */
class BannedWords
{
    /** @return string[] danh sách từ cấm đã chuẩn hoá (chữ thường, không trùng, từ dài trước) */
    public static function words(): array
    {
        $raw   = Settings::get('moderation_banned_words');
        $words = [];
        foreach (preg_split('/[,;\r\n]+/u', $raw) ?: [] as $word) {
            $word = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $word)));
            if ($word !== '') {
                $words[$word] = true;
            }
        }
        $words = array_keys($words);
        usort($words, static function (string $a, string $b): int {
            return mb_strlen($b) <=> mb_strlen($a);
        });
        return $words;
    }

    /**
     * Các từ cấm xuất hiện trong nội dung (mỗi từ một lần, theo thứ tự trong danh sách).
     *
     * @return string[]
     */
    public static function find(?string $text): array
    {
        $text = (string) $text;
        if ($text === '') {
            return [];
        }
        $found = [];
        foreach (self::words() as $word) {
            if (preg_match(self::pattern($word), $text) === 1) {
                $found[] = $word;
            }
        }
        return $found;
    }

    /**
     * Nội dung đã escape để in vào HTML, các từ bị vướng bọc trong <mark> (tô sáng cho khách thấy chỗ cần sửa).
     *
     * @param string[] $words các từ cần tô sáng (kết quả của find())
     */
    public static function highlight(string $text, array $words): string
    {
        if (!$words) {
            return nl2br(e($text));
        }
        $parts = [];
        foreach ($words as $word) {
            $parts[] = self::wordRegex($word);
        }
        $pattern = '/(?<![\p{L}\p{N}_])(?:' . implode('|', $parts) . ')(?![\p{L}\p{N}_])/iu';
        $out     = '';
        $offset  = 0;
        if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as [$match, $at]) {
                $out   .= e(substr($text, $offset, $at - $offset)) . '<mark>' . e($match) . '</mark>';
                $offset = $at + strlen($match);
            }
        }
        return nl2br($out . e(substr($text, $offset)));
    }

    private static function pattern(string $word): string
    {
        return '/(?<![\p{L}\p{N}_])' . self::wordRegex($word) . '(?![\p{L}\p{N}_])/iu';
    }

    /** Cụm nhiều chữ: khoảng trắng giữa các chữ khớp với một hay nhiều khoảng trắng bất kỳ. */
    private static function wordRegex(string $word): string
    {
        return implode('\s+', array_map(static function (string $piece): string {
            return preg_quote($piece, '/');
        }, explode(' ', $word)));
    }
}
