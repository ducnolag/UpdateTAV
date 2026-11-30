<?php
// Ảnh nội dung (ảnh món, banner, tin tức...) nằm trong public/uploads/ và KHÔNG đưa lên Git.
// Script này đóng gói thư mục đó thành một file zip để chia sẻ cho thành viên khác hoặc chép lên hosting.
//
//   php bin/media.php pack                 -> tạo storage/media-<ngày>.zip
//   php bin/media.php unpack <file.zip>    -> giải nén vào public/uploads/ (không ghi đè file đã có)

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root   = dirname(__DIR__);
$uploads = $root . '/public/uploads';
$command = $argv[1] ?? '';

if (!class_exists('ZipArchive')) {
    fwrite(STDERR, "PHP chưa bật extension zip.\n");
    exit(1);
}

if ($command === 'pack') {
    $target = $root . '/storage/media-' . date('Ymd-His') . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($target, ZipArchive::CREATE) !== true) {
        fwrite(STDERR, "Không tạo được $target\n");
        exit(1);
    }
    $count = 0;
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploads, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($uploads) + 1));
        if ($relative === '.htaccess') {
            continue;     // file này nằm trong Git
        }
        $zip->addFile($file->getPathname(), $relative);
        $count++;
    }
    $zip->close();
    printf("Đã đóng gói %d file -> %s (%.1f MB)\n", $count, $target, filesize($target) / 1048576);
    exit(0);
}

if ($command === 'unpack' && isset($argv[2])) {
    $zip = new ZipArchive();
    if ($zip->open($argv[2]) !== true) {
        fwrite(STDERR, "Không mở được {$argv[2]}\n");
        exit(1);
    }
    $added = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        // Chặn đường dẫn thoát ra ngoài thư mục uploads
        if ($name === false || strpos($name, '..') !== false || $name[0] === '/' || substr($name, -1) === '/') {
            continue;
        }
        $dest = $uploads . '/' . $name;
        if (is_file($dest)) {
            continue;
        }
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0775, true);
        }
        file_put_contents($dest, $zip->getFromIndex($i));
        $added++;
    }
    $zip->close();
    echo "Đã giải nén $added file mới vào public/uploads/\n";
    exit(0);
}

fwrite(STDERR, "Cách dùng: php bin/media.php pack | php bin/media.php unpack <file.zip>\n");
exit(1);
