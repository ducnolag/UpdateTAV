<?php
// Kiểm thử giữ nội dung đang soạn sau lỗi biểu mẫu, không dùng CSDL.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) { require $file; }
    }
});

$class = new ReflectionClass(App\Controllers\Admin\PostController::class);
$controller = $class->newInstanceWithoutConstructor();
$method = $class->getMethod('oldPostInput');
$method->setAccessible(true);
$content = str_repeat('à', 12000);
$_POST = ['content' => $content, 'title' => 'Bài thử', '_csrf' => 'secret'];
$old = $method->invoke($controller);
if (($old['content'] ?? '') !== $content || ($old['title'] ?? '') !== 'Bài thử' || isset($old['_csrf'])) {
    throw new RuntimeException('Phải giữ toàn bộ nội dung hợp lệ và không lưu CSRF token.');
}
$_POST['content'] = str_repeat('à', 61000);
$old = $method->invoke($controller);
if (mb_strlen($old['content']) !== App\Services\Support\AdminPostService::CONTENT_MAX_LENGTH) {
    throw new RuntimeException('Nội dung giữ lại phải giới hạn theo kích thước bài cho phép.');
}
echo "Kiểm thử giữ nội dung bài viết thành công.\n";
