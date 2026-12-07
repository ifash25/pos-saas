<?php
// Uji KDS: checkout campuran -> cek station -> update status -> cleanup.
require __DIR__ . '/../app/bootstrap.php';
use App\Core\Database;
use App\Core\OrderService;

$db = Database::getInstance();
$tid = 1; $userId = 3;
$_SESSION['user_id'] = $userId;
$_SESSION['role'] = 'kasir';
$_SESSION['tenant_id'] = $tid;

// Pastikan shift terbuka
$db->execute("UPDATE shifts SET status='closed', closed_at=NOW() WHERE tenant_id=:t AND user_id=:u AND status='open'", [':t'=>$tid,':u'=>$userId]);
$shiftId = $db->insert("INSERT INTO shifts (tenant_id,user_id,opening_cash,status) VALUES (:t,:u,:c,'open')", [':t'=>$tid,':u'=>$userId,':c'=>100000]);

// Checkout: 1x Kopi Susu (bar, produk 3) + 1x Nasi Goreng (kitchen, produk 8)
$res = OrderService::checkout([
    'channel'=>'dine_in','payment_method'=>'cash','paid_amount'=>100000, 'table_number'=>'A5',
    'items'=>[ ['product_id'=>3,'qty'=>1], ['product_id'=>8,'qty'=>1] ],
]);
echo "Order: {$res['order_number']} id={$res['order_id']}\n";

// Cek station tiap item
$items = $db->select("SELECT id, name_snapshot, station, kds_status FROM order_items WHERE tenant_id=:t AND order_id=:o ORDER BY id", [':t'=>$tid,':o'=>$res['order_id']]);
foreach ($items as $it) echo "  item#{$it['id']} '{$it['name_snapshot']}' station={$it['station']} status={$it['kds_status']}\n";

// Simulasi update status via query tenant-scoped (seperti KdsController)
$barItem = null;
foreach ($items as $it) if ($it['station'] === 'bar') { $barItem = $it; break; }
if ($barItem) {
    $db->execute("UPDATE order_items SET kds_status='cooking', kds_updated_at=NOW() WHERE id=:id AND tenant_id=:t AND station IN ('kitchen','bar')", [':id'=>$barItem['id'],':t'=>$tid]);
    $st = $db->scalar("SELECT kds_status FROM order_items WHERE id=:id AND tenant_id=:t", [':id'=>$barItem['id'],':t'=>$tid]);
    echo "Update bar item -> {$st}\n";
    $db->execute("UPDATE order_items SET kds_status='done', kds_updated_at=NOW() WHERE id=:id AND tenant_id=:t", [':id'=>$barItem['id'],':t'=>$tid]);
}

// Hitung item aktif per station (seperti feed)
$kitchen = (int)$db->scalar("SELECT COUNT(*) FROM order_items oi JOIN orders o ON o.id=oi.order_id AND o.tenant_id=oi.tenant_id WHERE oi.tenant_id=:t AND oi.station='kitchen' AND oi.kds_status IN ('pending','cooking') AND o.status='paid'", [':t'=>$tid]);
$bar = (int)$db->scalar("SELECT COUNT(*) FROM order_items oi JOIN orders o ON o.id=oi.order_id AND o.tenant_id=oi.tenant_id WHERE oi.tenant_id=:t AND oi.station='bar' AND oi.kds_status IN ('pending','cooking') AND o.status='paid'", [':t'=>$tid]);
echo "Item aktif kitchen={$kitchen}, bar={$bar}\n";

// Cleanup
$db->execute("DELETE FROM stock_movements WHERE tenant_id=:t AND note LIKE :n", [':t'=>$tid, ':n'=>'Order '.$res['order_number']]);
$db->execute("DELETE FROM orders WHERE tenant_id=:t AND id=:id", [':t'=>$tid,':id'=>$res['order_id']]);
$db->execute("UPDATE shifts SET status='closed', closed_at=NOW() WHERE tenant_id=:t", [':t'=>$tid]);
foreach ([1=>5000,3=>10000,4=>2000,6=>300,7=>500] as $id=>$q) $db->execute("UPDATE ingredients SET stock_qty=:q WHERE id=:id AND tenant_id=:t", [':q'=>$q,':id'=>$id,':t'=>$tid]);
echo "Cleanup selesai.\n";
