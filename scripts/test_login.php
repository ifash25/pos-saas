<?php
// Uji login end-to-end via HTTP request ke fungsi Auth::attempt.
require __DIR__ . '/../app/bootstrap.php';

$email = $argv[1] ?? 'owner@kopisenja.test';
$password = $argv[2] ?? 'password';

$result = App\Core\Auth::attempt($email, $password, 5, 300);

if (!$result['success']) {
    fwrite(STDOUT, "LOGIN GAGAL: " . ($result['error'] ?? 'unknown') . "\n");
    exit(1);
}

fwrite(STDOUT, "LOGIN OK: {$email}\n");
fwrite(STDOUT, "  user_id  = {$_SESSION['user_id']}\n");
fwrite(STDOUT, "  role     = {$_SESSION['role']}\n");
fwrite(STDOUT, "  tenant_id= " . var_export($_SESSION['tenant_id'], true) . "\n");

// Uji TenantScope setelah login
try {
    $tid = App\Core\TenantScope::tenantId();
    fwrite(STDOUT, "  TenantScope::tenantId() = {$tid}\n");
    $count = App\Core\TenantScope::count('products');
    fwrite(STDOUT, "  jumlah produk tenant = {$count}\n");
} catch (Throwable $e) {
    fwrite(STDOUT, "  TenantScope ERROR: " . $e->getMessage() . "\n");
}
