<?php
// Uji struk: buka shift -> checkout -> render receipt -> cleanup + restore stok.
require __DIR__ . '/../app/bootstrap.php';
use App\Core\Database;
use App\Core\OrderService;

$db = Database::getInstance();
$tid = 1; $userId = 3;
$_SESSION['user_id'] = $userId;
$_SESSION['role'] = 'kasir';
$_SESSION['tenant_id'] = $tid;

// bersihkan shift terbuka
$db->execute("UPDATE shifts SET status='closed', closed_at=NOW() WHERE tenant_id=:t AND user_id=:u AND status='open'", [':t'=>$tid,':u'=>$userId]);
$shiftId = $db->insert("INSERT INTO shifts (tenant_id,user_id,opening_cash,status) VALUES (:t,:u,:c,'open')", [':t'=>$tid,':u'=>$userId,':c'=>100000]);

$res = OrderService::checkout([
    'channel'=>'dine_in','payment_method'=>'cash','paid_amount'=>100000,
    'items'=>[['product_id'=>3,'qty'=>1]],
]);
echo "Order: {$res['order_number']} id={$res['order_id']}\n";

// Render receipt view langsung
$_SERVER['REQUEST_METHOD']='GET';
$_SERVER['REQUEST_URI']='/cashier/receipt/'.$res['order_id'];
$_SERVER['HTTP_HOST']='localhost';
$_SERVER['SERVER_PORT']='80';
ob_start();
$router = new App\Core\Router();
require __DIR__ . '/../app/routes.php';
$router->dispatch('GET','/cashier/receipt/'.$res['order_id']);
$out = ob_get_clean();
$hasErr = preg_match('/(EXCEPTION|Fatal error|Warning:|Notice:)/i',$out);
$hasTitle = str_contains($out, $res['order_number']);
echo 'Receipt render: len=' . strlen($out) . ', error=' . ($hasErr?'YA':'tidak') . ', nomor order tampil=' . ($hasTitle?'YA':'tidak') . "\n";
if ($hasErr && preg_match('/.{0,100}(EXCEPTION|Fatal error|Warning:|Notice:).{0,300}/si',$out,$m)) echo '  -> '.trim(preg_replace('/\s+/',' ',$m[0]))."\n";

// cleanup order + restore stok
$db->execute("DELETE FROM stock_movements WHERE tenant_id=:t AND note LIKE :n", [':t'=>$tid, ':n'=>'Order '.$res['order_number']]);
$db->execute("DELETE FROM orders WHERE tenant_id=:t AND id=:id", [':t'=>$tid,':id'=>$res['order_id']]);
$db->execute("UPDATE shifts SET status='closed', closed_at=NOW() WHERE tenant_id=:t", [':t'=>$tid]);
foreach ([1=>5000,3=>10000,4=>2000,6=>300,7=>500] as $id=>$q) $db->execute("UPDATE ingredients SET stock_qty=:q WHERE id=:id AND tenant_id=:t", [':q'=>$q,':id'=>$id,':t'=>$tid]);
echo "Cleanup + restore stok selesai.\n";
