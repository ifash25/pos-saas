<?php
// Jalankan migrasi RBAC & PIN secara idempotent.
require __DIR__ . '/../app/bootstrap.php';
$db = App\Core\Database::getInstance();
$pdo = $db->pdo();

function hasCol($pdo, $t, $c) {
    $r = $pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll();
    foreach ($r as $x) if ($x['Field'] === $c) return true;
    return false;
}

if (!hasCol($pdo, 'users', 'pin_hash')) {
    $pdo->exec("ALTER TABLE users ADD COLUMN pin_hash VARCHAR(255) NULL AFTER password_hash");
    echo "+ users.pin_hash ditambahkan\n";
} else echo "= users.pin_hash sudah ada\n";

$pdo->exec("CREATE TABLE IF NOT EXISTS role_permissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  role VARCHAR(20) NOT NULL,
  permission VARCHAR(50) NOT NULL,
  is_allowed TINYINT(1) DEFAULT 0,
  UNIQUE KEY uk_role_perm (tenant_id, role, permission),
  INDEX idx_rp_tenant (tenant_id),
  CONSTRAINT fk_rp_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "+ tabel role_permissions siap\n";

// Seed default (hanya jika tenant 1 belum punya permission sama sekali)
$count = (int)$db->scalar("SELECT COUNT(*) FROM role_permissions WHERE tenant_id = 1");
if ($count === 0) {
    $db->execute("INSERT IGNORE INTO role_permissions (tenant_id, role, permission, is_allowed) VALUES
        (1, 'owner', 'pos.void', 1), (1, 'owner', 'pos.discount', 1), (1, 'owner', 'pos.reprint', 1), (1, 'owner', 'pos.drawer', 1),
        (1, 'kasir', 'pos.void', 0), (1, 'kasir', 'pos.discount', 1), (1, 'kasir', 'pos.reprint', 1), (1, 'kasir', 'pos.drawer', 1),
        (1, 'barista', 'pos.void', 0), (1, 'barista', 'pos.discount', 0), (1, 'barista', 'pos.reprint', 1), (1, 'barista', 'pos.drawer', 0)");
    echo "+ Seed default permissions (tenant 1)\n";
} else echo "= Permissions tenant 1 sudah ada\n";

// Set default PIN '123456' jika kosong (hash bcrypt)
$pinCount = $db->execute("UPDATE users SET pin_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE pin_hash IS NULL");
echo "+ Set default PIN untuk $pinCount user\n";

echo "Selesai.\n";
