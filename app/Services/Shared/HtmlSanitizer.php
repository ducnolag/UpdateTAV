<?php
namespace App\Services\Shared;

/**
 * Lọc HTML do người quản trị nhập (nội dung trang thông tin) trước khi lưu và trước khi in ra trang khách.
 *
 * Chỉ giữ một danh sách thẻ trình bày văn bản và vài thuộc tính đã kiểm tra; mọi thứ khác bị bỏ:
 *  - thẻ chạy được mã hoặc nhúng nội dung ngoài (script, style, iframe, form, svg, img...): bỏ cả thẻ lẫn nội dung bên trong;
 *  - thẻ lạ khác (div, span, font...): bỏ thẻ, giữ chữ bên trong;
 *  - mọi thuộc tính ngoài danh sách (onclick, style, id, class tự do...): bỏ;
 *  - liên kết chỉ nhận đường dẫn trong website ("/..."), "#...", http(s)://, mailto:, tel:; dạng khác (javascript:...) thì bỏ liên kết, giữ chữ.
 *
 * Kết quả được DỰNG LẠI từ cây DOM (không in lại chuỗi gốc), chữ và giá trị thuộc tính luôn được escape,
 * nên đầu ra chỉ chứa đúng những thẻ trong ALLOWED.
 */
final class HtmlSanitizer
{
    /** Thẻ được giữ => các thuộc tính được xét (mỗi thuộc tính còn phải qua attribute()). */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [],
        'h2' => [], 'h3' => [], 'h4' => [],
        'ul' => [], 'ol' => ['class'], 'li' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'blockquote' => [],
        'a' => ['href'],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [],
        'th' => ['scope', 'colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
    ];

    /** Thẻ không có nội dung (không in thẻ đóng). */
    private const VOID = ['br' => true, 'hr' => true];

    /** Thẻ bị bỏ cùng toàn bộ nội dung bên trong. */
    private const DROP = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input', 'button',
        'textarea', 'select', 'option', 'svg', 'math', 'template', 'noscript', 'link', 'meta', 'base', 'head', 'title',
        'audio', 'video', 'source', 'track', 'img', 'picture', 'canvas', 'map', 'area', 'dialog', 'xml',
    ];

    /** Thẻ được đổi sang thẻ tương đương trong ALLOWED (trang đã có sẵn một H1 là tiêu đề trang). */
    private const RENAME = ['h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'strike' => 's', 'del' => 's'];

    /** Lớp CSS được giữ trên từng thẻ (kiểu trình bày có sẵn của trang hướng dẫn). */
    private const CLASSES = ['ol' => ['doc-steps']];

    private const MAX_DEPTH = 40;

    public static function clean(string $html): string
    {
        if (trim($html) === '' || !mb_check_encoding($html, 'UTF-8')) {
            return '';
        }
        // Bỏ ký tự điều khiển (giữ tab, xuống dòng); đổi ký tự ngoài ASCII thành thực thể số để libxml đọc đúng UTF-8
        $html = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $html);
        $html = mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');

        $doc      = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $loaded   = $doc->loadHTML(
            '<div id="sanitizer-root">' . $html . '</div>',
            LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) {
            return '';
        }

        $out = '';
        foreach ($doc->childNodes as $node) {
            $out .= self::render($node, 0);
        }
        return trim($out);
    }

    /** Chữ thuần của một đoạn HTML (để kiểm tra nội dung có trống không, đếm ký tự). */
    public static function text(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    /**
     * Dạng so sánh của một đoạn HTML đã lọc: bỏ khác biệt chỉ do khoảng trắng, xuống dòng giữa các thẻ
     * (trình duyệt và trình soạn thảo có thể ghi lại HTML với cách thụt dòng khác).
     */
    public static function canonical(string $html): string
    {
        $html = (string) preg_replace('/[\s\x{00A0}]+/u', ' ', self::clean($html));
        $html = (string) preg_replace('/\s*(<\/?(?:p|br|hr|h[2-4]|ul|ol|li|blockquote|table|thead|tbody|tr|th|td)\b[^>]*>)\s*/', '$1', $html);
        return trim($html);
    }

    // ------------------------------------------------------------------

    private static function render(\DOMNode $node, int $depth): string
    {
        if ($node instanceof \DOMText) {      // gồm cả CDATA
            return self::escape($node->nodeValue ?? '');
        }
        if (!$node instanceof \DOMElement) {
            return '';                         // chú thích, chỉ thị xử lý...
        }
        $tag = strtolower($node->nodeName);
        if (in_array($tag, self::DROP, true)) {
            return '';
        }
        $tag = self::RENAME[$tag] ?? $tag;

        $inner = '';
        if ($depth < self::MAX_DEPTH) {
            foreach ($node->childNodes as $child) {
                $inner .= self::render($child, $depth + 1);
            }
        } else {
            $inner = self::escape($node->textContent);
        }
        if (!isset(self::ALLOWED[$tag])) {
            return $inner;                     // thẻ lạ: chỉ giữ nội dung
        }

        $attributes = '';
        foreach (self::ALLOWED[$tag] as $name) {
            if ($node->hasAttribute($name)) {
                $attributes .= self::attribute($tag, $name, $node->getAttribute($name));
            }
        }
        if ($tag === 'a') {
            if ($attributes === '') {
                return $inner;                 // liên kết không hợp lệ: giữ chữ, bỏ thẻ
            }
            if (preg_match('#^https?://#i', $node->getAttribute('href'))) {
                $attributes .= ' target="_blank" rel="noopener"';
            }
        }
        if (isset(self::VOID[$tag])) {
            return '<' . $tag . '>';
        }
        return '<' . $tag . $attributes . '>' . $inner . '</' . $tag . '>';
    }

    /** Chuỗi ' ten="gia-tri"' của một thuộc tính hợp lệ, hoặc '' khi giá trị không được phép. */
    private static function attribute(string $tag, string $name, string $value): string
    {
        $value = trim($value);
        switch ($name) {
            case 'href':
                $value = self::link($value);
                break;
            case 'class':
                $kept = array_intersect(preg_split('/\s+/', $value) ?: [], self::CLASSES[$tag] ?? []);
                $value = implode(' ', $kept);
                break;
            case 'scope':
                $value = in_array(strtolower($value), ['col', 'row'], true) ? strtolower($value) : '';
                break;
            case 'colspan':
            case 'rowspan':
                $value = ctype_digit($value) && (int) $value >= 2 && (int) $value <= 20 ? (string) (int) $value : '';
                break;
            default:
                $value = '';
        }
        return $value === '' ? '' : ' ' . $name . '="' . self::escape($value) . '"';
    }

    /** Địa chỉ liên kết được phép, '' nếu không. */
    private static function link(string $href): string
    {
        if ($href === '' || strlen($href) > 500 || preg_match('/[\s\x00-\x1F\x7F<>"\'\\\\]/', $href)) {
            return '';
        }
        if ($href[0] === '#') {
            return preg_match('/^#[A-Za-z0-9_-]{1,80}$/', $href) ? $href : '';
        }
        if ($href[0] === '/') {
            return ($href[1] ?? '') === '/' ? '' : $href;      // "//ten-mien" là trang ngoài
        }
        if (preg_match('#^https?://#i', $href)) {
            $parts = parse_url($href);
            return filter_var($href, FILTER_VALIDATE_URL) && is_array($parts) && !empty($parts['host'])
                && !isset($parts['user']) && !isset($parts['pass']) ? $href : '';
        }
        if (preg_match('/^tel:\+?[0-9.\-]{3,20}$/i', $href)) {
            return $href;
        }
        if (stripos($href, 'mailto:') === 0) {
            return filter_var(substr($href, 7), FILTER_VALIDATE_EMAIL) ? $href : '';
        }
        return '';
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
