<?php
// Jalankan migrasi KDS secara idempotent (aman diulang).
require __DIR__ . '/../app/bootstrap.php';
$db = App\Core\Database::getInstance();
$pdo = $db->pdo();

function hasColumn(PDO $pdo, string $table, string $col): bool {
    $rows = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll();
    foreach ($rows as $r) if ($r['Field'] === $col) return true;
    return false;
}

if (!hasColumn($pdo, 'categories', 'station')) {
    $pdo->exec("ALTER TABLE categories ADD COLUMN station ENUM('kitchen','bar','none') NOT NULL DEFAULT 'none' AFTER sort_order");
    echo "+ categories.station ditambahkan\n";
} else echo "= categories.station sudah ada\n";

if (!hasColumn($pdo, 'order_items', 'station')) {
    $pdo->exec("ALTER TABLE order_items
        ADD COLUMN station ENUM('kitchen','bar','none') NOT NULL DEFAULT 'none' AFTER note,
        ADD COLUMN kds_status ENUM('pending','cooking','done','served') NOT NULL DEFAULT 'pending' AFTER station,
        ADD COLUMN kds_updated_at DATETIME NULL AFTER kds_status,
        ADD INDEX idx_oi_kds (tenant_id, station, kds_status)");
    echo "+ order_items.station/kds_status/kds_updated_at ditambahkan\n";
} else echo "= order_items KDS sudah ada\n";

$n1 = $db->execute("UPDATE categories SET station='bar' WHERE tenant_id=1 AND name IN ('Coffee','Non-Coffee')");
$n2 = $db->execute("UPDATE categories SET station='kitchen' WHERE tenant_id=1 AND name IN ('Food','Snack')");
echo "Update stasiun kategori: bar={$n1}, kitchen={$n2}\n";

echo "Selesai.\n";
