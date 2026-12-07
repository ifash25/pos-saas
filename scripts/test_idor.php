<?php
// Uji isolasi tenant: buat tenant kedua + produk, lalu pastikan owner tenant 1
// tidak bisa mengakses data tenant 2 via TenantScope.
require __DIR__ . '/../app/bootstrap.php';

$db = App\Core\Database::getInstance();

// Buat tenant 2 sementara
$db->execute("DELETE FROM tenants WHERE slug = 'tenant-uji-idor'");
$t2 = $db->insert(
    "INSERT INTO tenants (name, slug, owner_name, owner_email, plan_id, subscription_status, is_active)
     VALUES ('Tenant Uji IDOR','tenant-uji-idor','X','x@x.test',1,'active',1)"
);
$p2 = $db->insert(
    "INSERT INTO products (tenant_id, name, base_price, hpp) VALUES (:t, 'PRODUK RAHASIA TENANT 2', 99999, 0)",
    [':t' => $t2]
);
fwrite(STDOUT, "Tenant 2 dibuat (id={$t2}), produk rahasia id={$p2}\n");

// Simulasi login owner tenant 1
$_SESSION['user_id'] = 2;
$_SESSION['role'] = 'owner';
$_SESSION['tenant_id'] = 1;

fwrite(STDOUT, "TenantScope::tenantId() = " . App\Core\TenantScope::tenantId() . "\n");

// 1) findOne produk tenant 2 via scope tenant 1 -> harus NULL
$leak = App\Core\TenantScope::findOne('products', $p2);
fwrite(STDOUT, "findOne produk tenant 2 => " . ($leak === null ? 'NULL (AMAN)' : 'BOCOR: ' . $leak['name']) . "\n");

// 2) update produk tenant 2 -> 0 affected
$upd = App\Core\TenantScope::update('products', $p2, ['name' => 'HACKED']);
fwrite(STDOUT, "update produk tenant 2 => affected={$upd} " . ($upd === 0 ? '(AMAN)' : '(BOCOR!)') . "\n");

// 3) delete produk tenant 2 -> 0 affected
$del = App\Core\TenantScope::delete('products', $p2);
fwrite(STDOUT, "delete produk tenant 2 => affected={$del} " . ($del === 0 ? '(AMAN)' : '(BOCOR!)') . "\n");

// 4) select tidak memuat produk tenant 2
$rows = App\Core\TenantScope::select('products');
$found = array_filter($rows, fn($r) => (int) $r['id'] === $p2);
fwrite(STDOUT, "select produk tenant 1 => " . count($rows) . " baris, produk tenant 2 ikut? " . ($found ? 'YA (BOCOR!)' : 'TIDAK (AMAN)') . "\n");

// 5) pastikan produk tenant 2 masih utuh
$still = $db->selectOne("SELECT name FROM products WHERE id = :id", [':id' => $p2]);
fwrite(STDOUT, "Produk tenant 2 utuh? " . ($still && $still['name'] === 'PRODUK RAHASIA TENANT 2' ? 'YA (AMAN)' : 'RUSAK!') . "\n");

// Cleanup
$db->execute("DELETE FROM tenants WHERE id = :t", [':t' => $t2]);
fwrite(STDOUT, "Cleanup tenant 2 selesai.\n");
