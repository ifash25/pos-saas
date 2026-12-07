<?php
// Buka shift sementara untuk kasir (user 3) lalu render /cashier.
require __DIR__ . '/../app/bootstrap.php';
$db = App\Core\Database::getInstance();
$db->execute("UPDATE shifts SET status='closed', closed_at=NOW() WHERE tenant_id=1 AND user_id=3 AND status='open'");
$sid = $db->insert("INSERT INTO shifts (tenant_id, user_id, opening_cash, status) VALUES (1,3,50000,'open')");
echo "Shift sementara id={$sid}\n";
