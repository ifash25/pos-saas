<?php
/**
 * Script migrasi: Self-order QR Meja
 * Jalankan: php scripts/migrate_self_order.php
 */
require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;

$db = Database::getInstance();

echo "=== Migrasi: Self-order QR Meja ===\n";

// 1. Buat tabel tables
echo "Membuat tabel tables...\n";
try {
    $db->execute("
        CREATE TABLE IF NOT EXISTS tables (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          tenant_id INT UNSIGNED NOT NULL,
          number VARCHAR(20) NOT NULL,
          name VARCHAR(80) NULL,
          capacity INT UNSIGNED DEFAULT 4,
          is_active TINYINT(1) DEFAULT 1,
          created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
          UNIQUE KEY uk_table_number (tenant_id, number),
          INDEX idx_tables_tenant (tenant_id),
          CONSTRAINT fk_tables_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "âœ“ Tabel tables berhasil dibuat.\n";
} catch (\Throwable $e) {
    echo "âœ— Error: " . $e->getMessage() . "\n";
}

// 2. Buat tabel table_qr_codes
echo "Membuat tabel table_qr_codes...\n";
try {
    $db->execute("
        CREATE TABLE IF NOT EXISTS table_qr_codes (
          id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          tenant_id INT UNSIGNED NOT NULL,
          table_id INT UNSIGNED NOT NULL,
          token CHAR(64) NOT NULL,
          is_active TINYINT(1) DEFAULT 1,
          created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
          UNIQUE KEY uk_qr_token (token),
          INDEX idx_qr_table (table_id),
          INDEX idx_qr_tenant (tenant_id),
          CONSTRAINT fk_qr_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
          CONSTRAINT fk_qr_table FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "âœ“ Tabel table_qr_codes berhasil dibuat.\n";
} catch (\Throwable $e) {
    echo "âœ— Error: " . $e->getMessage() . "\n";
}

// 3. Tambah kolom table_id di orders
echo "Menambah kolom table_id di tabel orders...\n";
try {
    $db->execute("
        ALTER TABLE orders
        ADD COLUMN table_id INT UNSIGNED NULL AFTER table_number
    ");
    echo "âœ“ Kolom table_id berhasil ditambahkan.\n";
} catch (\Throwable $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "âœ“ Kolom table_id sudah ada.\n";
    } else {
        echo "âœ— Error: " . $e->getMessage() . "\n";
    }
}

try {
    $db->execute("ALTER TABLE orders ADD INDEX idx_orders_table (table_id)");
    echo "âœ“ Index idx_orders_table berhasil ditambahkan.\n";
} catch (\Throwable $e) {
    if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
        echo "âœ“ Index idx_orders_table sudah ada.\n";
    } else {
        echo "âœ— Error: " . $e->getMessage() . "\n";
    }
}

try {
    $db->execute("
        ALTER TABLE orders
        ADD CONSTRAINT fk_orders_table FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE SET NULL
    ");
    echo "âœ“ Foreign key fk_orders_table berhasil ditambahkan.\n";
} catch (\Throwable $e) {
    if (strpos($e->getMessage(), 'Duplicate key name') !== false || strpos($e->getMessage(), 'foreign key constraint') !== false) {
        echo "âœ“ Foreign key fk_orders_table sudah ada.\n";
    } else {
        echo "âœ— Error: " . $e->getMessage() . "\n";
    }
}

// 4. Seed demo meja untuk tenant Kopi Senja (tenant_id = 1)
echo "Menambahkan data demo meja...\n";
$existingTables = $db->select("SELECT COUNT(*) as cnt FROM tables WHERE tenant_id = 1");
if ($existingTables[0]['cnt'] == 0) {
    $db->execute("
        INSERT INTO tables (tenant_id, number, name, capacity) VALUES
        (1, '1', 'Meja 1', 4),
        (1, '2', 'Meja 2', 4),
        (1, '3', 'Meja 3', 2),
        (1, '4', 'Meja 4', 6),
        (1, '5', 'Meja 5', 2)
    ");
    echo "âœ“ Data demo meja berhasil ditambahkan.\n";
} else {
    echo "âœ“ Data demo meja sudah ada.\n";
}

// 5. Generate QR token untuk setiap meja yang belum punya
echo "Generate QR token untuk meja...\n";
$tables = $db->select("
    SELECT t.id, t.number
    FROM tables t
    LEFT JOIN table_qr_codes q ON q.table_id = t.id
    WHERE t.tenant_id = 1 AND q.id IS NULL
");

foreach ($tables as $table) {
    $token = hash('sha256', $table['id'] . '-' . bin2hex(random_bytes(16)) . '-' . microtime(true));
    $db->execute(
        "INSERT INTO table_qr_codes (tenant_id, table_id, token) VALUES (1, :tid, :token)",
        [':tid' => $table['id'], ':token' => $token]
    );
    echo "  - Meja {$table['number']}: token generated\n";
}

echo "âœ“ QR token berhasil di-generate.\n";

echo "\n=== Migrasi Self-order QR Meja selesai ===\n";
