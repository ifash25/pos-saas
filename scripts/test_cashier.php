<?php
// Uji alur kasir end-to-end: buka shift -> checkout -> cek stok & order.
require __DIR__ . '/../app/bootstrap.php';
use App\Core\Database;
use App\Core\OrderService;

$db = Database::getInstance();
$tid = 1;
$userId = 3; // kasir

// Login simulasi
$_SESSION['user_id'] = $userId;
$_SESSION['role'] = 'kasir';
$_SESSION['tenant_id'] = $tid;

// Bersihkan shift terbuka lama untuk kasir ini
db_close($db, $tid, $userId);

// Buka shift
$shiftId = $db->insert("INSERT INTO shifts (tenant_id, user_id, opening_cash, status) VALUES (:t,:u,:c,'open')", [':t'=>$tid,':u'=>$userId,':c'=>100000]);
echo "Shift dibuka id={$shiftId}, modal=100000\n";

// Stok sebelum
$stockBefore = [];
$rows = $db->select("SELECT id, name, stock_qty FROM ingredients WHERE tenant_id = :t AND id IN (1,3,4,6,7)", [':t'=>$tid]);
foreach ($rows as $r) $stockBefore[(int)$r['id']] = (float)$r['stock_qty'];
echo "Stok sebelum: " . json_encode($stockBefore) . "\n";

// Checkout: 2x Kopi Susu Gula Aren (id 3) â€” resep pakai ingredient 1,3,4,6,7
try {
    $result = OrderService::checkout([
        'channel' => 'dine_in',
        'payment_method' => 'cash',
        'paid_amount' => 100000,
        'items' => [ ['product_id' => 3, 'qty' => 2] ],
    ]);
    echo "CHECKOUT OK: {$result['order_number']} total=" . rupiah($result['total']) . " kembalian=" . rupiah($result['change']) . "\n";
} catch (Throwable $e) {
    echo "CHECKOUT GAGAL: " . $e->getMessage() . "\n";
    exit(1);
}

// Stok sesudah
$rows = $db->select("SELECT id, stock_qty FROM ingredients WHERE tenant_id = :t AND id IN (1,3,4,6,7)", [':t'=>$tid]);
foreach ($rows as $r) {
    $id = (int)$r['id'];
    $after = (float)$r['stock_qty'];
    $delta = $stockBefore[$id] - $after;
    echo "  ing#{$id}: {$stockBefore[$id]} -> {$after} (potong {$delta})\n";
}

// Cek order & item
$order = $db->selectOne("SELECT * FROM orders WHERE id = :id", [':id'=>$result['order_id']]);
echo "Order status={$order['status']}, shift_id={$order['shift_id']}, user_id={$order['user_id']}\n";
$items = $db->select("SELECT name_snapshot, qty, subtotal FROM order_items WHERE order_id = :o", [':o'=>$result['order_id']]);
foreach ($items as $it) echo "  item: {$it['name_snapshot']} x{$it['qty']} = " . rupiah($it['subtotal']) . "\n";

// Cek stock_movements tercatat
$mov = (int)$db->scalar("SELECT COUNT(*) FROM stock_movements WHERE tenant_id = :t AND note LIKE :n", [':t'=>$tid, ':n'=>'Order '.$result['order_number']]);
echo "Stock movements tercatat: {$mov}\n";

// Uji tutup shift
$summary = $db->selectOne("SELECT COALESCE(SUM(total),0) AS cash FROM orders WHERE tenant_id=:t AND shift_id=:s AND payment_method='cash' AND status='paid'", [':t'=>$tid,':s'=>$shiftId]);
$expected = 100000 + (float)$summary['cash'];
echo "Kas seharusnya: " . rupiah($expected) . "\n";
$db->execute("UPDATE shifts SET closed_at=NOW(), closing_cash=:c, expected_cash=:e, difference=:d, status='closed' WHERE id=:id", [':c'=>$expected, ':e'=>$expected, ':d'=>0, ':id'=>$shiftId]);
echo "Shift ditutup (uang fisik = seharusnya, selisih 0)\n";

// Cleanup order uji
db_cleanup($db, $tid, $result['order_id']);
echo "Cleanup order uji selesai.\n";

function db_close($db, $tid, $u) {
    $db->execute("UPDATE shifts SET status='closed', closed_at=NOW() WHERE tenant_id=:t AND user_id=:u AND status='open'", [':t'=>$tid,':u'=>$u]);
}
function db_cleanup($db, $tid, $orderId) {
    $db->execute("DELETE FROM stock_movements WHERE tenant_id=:t AND note LIKE :n", [':t'=>$tid, ':n'=>'Order %']);
    $db->execute("DELETE FROM orders WHERE tenant_id=:t AND id=:id", [':t'=>$tid,':id'=>$orderId]);
    $db->execute("UPDATE shifts SET status='closed' WHERE tenant_id=:t AND status='open'", [':t'=>$tid]);
}
