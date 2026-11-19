<?php
// Xuất cấu trúc CSDL hiện tại (bảng, cột, khoá) ra schema.json để chèn vào báo cáo.
// Chạy: php docs/report/export_schema.php

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Database;

$db = env('DB_NAME', 'tiem_an_vat');

$columns = Database::run(
    'SELECT TABLE_NAME t, COLUMN_NAME c, COLUMN_TYPE type, IS_NULLABLE nullable, COLUMN_KEY k, COLUMN_DEFAULT def, EXTRA extra
       FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME, ORDINAL_POSITION',
    [$db]
)->fetchAll();

$fks = Database::run(
    'SELECT TABLE_NAME t, COLUMN_NAME c, REFERENCED_TABLE_NAME rt, REFERENCED_COLUMN_NAME rc
       FROM information_schema.KEY_COLUMN_USAGE
      WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
    [$db]
)->fetchAll();

$fkMap = [];
foreach ($fks as $f) {
    $fkMap[$f['t']][$f['c']] = $f['rt'] . '.' . $f['rc'];
}

$tables = [];
foreach ($columns as $col) {
    $tables[$col['t']][] = [
        'name'     => $col['c'],
        'type'     => $col['type'],
        'nullable' => $col['nullable'] === 'YES',
        'key'      => $col['k'],
        'default'  => $col['def'],
        'extra'    => $col['extra'],
        'fk'       => $fkMap[$col['t']][$col['c']] ?? null,
    ];
}

file_put_contents(__DIR__ . '/schema.json', json_encode($tables, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo count($tables) . " bảng -> docs/report/schema.json\n";
