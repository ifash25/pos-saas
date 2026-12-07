<?php
/**
 * Script migrasi: Riwayat Transaksi & Void
 * Jalankan: php scripts/migrate_transaction_history.php
 */
require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;

$db = Database::getInstance();

echo "=== Migrasi: Riwayat Transaksi & Void ===\n";

// Cek apakah kolom void_reason sudah ada
$columns = $db->select("SHOW COLUMNS FROM orders LIKE 'void_reason'");
if (empty($columns)) {
    echo "Menambah kolom void_reason, voided_by, voided_at ke tabel orders...\n";
    $db->execute("
        ALTER TABLE orders
        ADD COLUMN void_reason VARCHAR(255) NULL AFTER status,
        ADD COLUMN voided_by INT UNSIGNED NULL AFTER void_reason,
        ADD COLUMN voided_at DATETIME NULL AFTER voided_by
    ");
    echo "âœ“ Kolom void berhasil ditambahkan.\n";
} else {
    echo "âœ“ Kolom void sudah ada.\n";
}

// Cek foreign key voided_by
$fks = $db->select("SHOW CREATE TABLE orders");
if (!empty($fks) && strpos($fks[0]['Create Table'], 'fk_orders_voided_by') === false) {
    echo "Menambah foreign key fk_orders_voided_by...\n";
    try {
        $db->execute("ALTER TABLE orders ADD CONSTRAINT fk_orders_voided_by FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL");
        echo "âœ“ Foreign key berhasil ditambahkan.\n";
    } catch (\Throwable $e) {
        echo "! Foreign key gagal (mungkin sudah ada): " . $e->getMessage() . "\n";
    }
} else {
    echo "âœ“ Foreign key voided_by sudah ada.\n";
}

// Index untuk performa query
$indexes = $db->select("SHOW INDEX FROM orders WHERE Key_name = 'idx_orders_shift'");
if (empty($indexes)) {
    echo "Menambah index idx_orders_shift...\n";
    try {
        $db->execute("CREATE INDEX idx_orders_shift ON orders(tenant_id, shift_id, created_at DESC)");
        echo "âœ“ Index idx_orders_shift berhasil ditambahkan.\n";
    } catch (\Throwable $e) {
        echo "! Index gagal: " . $e->getMessage() . "\n";
    }
} else {
    echo "âœ“ Index idx_orders_shift sudah ada.\n";
}

$indexes2 = $db->select("SHOW INDEX FROM orders WHERE Key_name = 'idx_orders_status'");
if (empty($indexes2)) {
    echo "Menambah index idx_orders_status...\n";
    try {
        $db->execute("CREATE INDEX idx_orders_status ON orders(tenant_id, status)");
        echo "âœ“ Index idx_orders_status berhasil ditambahkan.\n";
    } catch (\Throwable $e) {
        echo "! Index gagal: " . $e->getMessage() . "\n";
    }
} else {
    echo "âœ“ Index idx_orders_status sudah ada.\n";
}

echo "\n=== Migrasi selesai. ===\n";
