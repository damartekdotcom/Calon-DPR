<?php
// Khusus uji coba di komputer pengembang: ubah database.sql menjadi SQLite. Tidak dipakai di hosting.
$sql = file_get_contents(__DIR__ . '/../database.sql');
$sql = preg_replace(['/^SET NAMES.*$/m', '/(BIG)?INT UNSIGNED AUTO_INCREMENT PRIMARY KEY/', '/ENUM\([^)]*\)/', '/\) ENGINE=[^;]*;/', '/,\s*INDEX \([^)]*\)(, INDEX \([^)]*\))*/', '/ UNSIGNED/', '/TINYINT\(1\)/'],
    ['', 'INTEGER PRIMARY KEY AUTOINCREMENT', 'TEXT', ');', '', '', 'INTEGER'], $sql);
$db = $argv[1] ?? '/tmp/caleg.db';
@unlink($db);
$p = new PDO('sqlite:' . $db);
$p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$p->exec($sql);
echo "ok $db\n";
