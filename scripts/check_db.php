<?php
// Skrip uji koneksi DB (read-only). Jalankan: php scripts/check_db.php
$config = require __DIR__ . '/../config/database.php';
$db = $config['db'];

try {
    $dsn = sprintf('mysql:host=%s;port=%s;charset=%s', $db['host'], $db['port'], $db['charset']);
    $pdo = new PDO($dsn, $db['user'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    echo "Koneksi server: OK\n";

    $exists = $pdo->query("SHOW DATABASES LIKE '" . str_replace("'", "''", $db['name']) . "'")->fetchColumn();
    if ($exists) {
        echo "Database '{$db['name']}': ADA\n";
        $pdo->exec("USE `{$db['name']}`");
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        echo 'Jumlah tabel: ' . count($tables) . "\n";
        if ($tables) echo 'Tabel: ' . implode(', ', $tables) . "\n";
    } else {
        echo "Database '{$db['name']}': BELUM ADA (perlu import schema.sql)\n";
    }
} catch (Throwable $e) {
    echo 'GAGAL: ' . $e->getMessage() . "\n";
    exit(1);
}
