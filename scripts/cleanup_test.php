<?php
// Bersihkan data uji yang dibuat oleh scripts test.
require __DIR__ . '/../app/bootstrap.php';
$db = App\Core\Database::getInstance();

$n1 = $db->execute("DELETE FROM ingredients WHERE name = 'TEST CSRF'");
echo "Hapus ingredient 'TEST CSRF': {$n1} baris\n";

$n2 = $db->execute("DELETE FROM tenants WHERE slug = 'tenant-uji-idor'");
echo "Hapus tenant uji IDOR: {$n2} baris\n";

$n3 = $db->execute("DELETE FROM tenants WHERE slug LIKE 'tenant-uji-%'");
echo "Sisa tenant uji: {$n3} baris\n";

// Pastikan data asli utuh
$ing = (int) $db->scalar("SELECT COUNT(*) FROM ingredients WHERE tenant_id = 1");
$prod = (int) $db->scalar("SELECT COUNT(*) FROM products WHERE tenant_id = 1");
echo "Data asli: ingredients={$ing}, products={$prod}\n";
