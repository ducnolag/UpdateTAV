<?php
/**
 * Khung chung của trang Chính sách / Hướng dẫn (UC-6.6): tiêu đề, mục lục, nội dung, hộp liên hệ.
 * Tiêu đề, mô tả và nội dung do App\Services\Promotion\ContentPageService::display() cấp: bản chủ tiệm đã sửa ở
 * Quản trị > Trang thông tin, hoặc mặc định của mã nguồn.
 *
 * @var array{path: string, section: string, title: string, description: string, body: string, custom: bool} $page
 */
use App\Core\View;

View::partial('pages/_doc_open', [
    'heading' => $page['title'],
    'lead'    => $page['description'],
    'section' => $page['section'],
    'current' => $page['path'],
]);
// HTML: nội dung mặc định (view trong mã nguồn, đã tự escape) hoặc bản chủ tiệm sửa đã lọc qua HtmlSanitizer
echo $page['body'], "\n";
View::partial('pages/_doc_close');
