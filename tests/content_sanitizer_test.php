<?php
// Kiểm thử nội dung trang thông tin được lọc nhưng vẫn giữ chữ và liên kết hợp lệ.
require dirname(__DIR__) . '/app/Services/Shared/HtmlSanitizer.php';
use App\Services\Shared\HtmlSanitizer;

$html = '<h1>Thông tin tiệm</h1><p onclick="alert(1)">Xin chào <strong>bạn</strong>.</p>'
    . '<script>alert(2)</script><a href="javascript:alert(3)">Liên kết xấu</a>'
    . '<a href="/lien-he">Liên hệ</a><a href="https://example.com">Trang ngoài</a>';
$clean = HtmlSanitizer::clean($html);
foreach (['<h2>Thông tin tiệm</h2>', '<strong>bạn</strong>', 'Liên kết xấu', 'href="/lien-he"', 'rel="noopener"'] as $expected) {
    if (strpos($clean, $expected) === false) { throw new RuntimeException('Thiếu nội dung an toàn: ' . $expected); }
}
foreach (['<script', 'onclick', 'javascript:', 'alert(2)'] as $forbidden) {
    if (stripos($clean, $forbidden) !== false) { throw new RuntimeException('Nội dung nguy hiểm chưa được lọc.'); }
}
if (HtmlSanitizer::text(HtmlSanitizer::clean('<p>&nbsp;</p>')) !== '') {
    throw new RuntimeException('Nội dung chỉ có khoảng trắng phải được coi là rỗng.');
}
echo "Kiểm thử nội dung trang thông tin thành công.\n";
