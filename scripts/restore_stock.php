<?php
// Restore stok bahan baku ke nilai seed awal & bersihkan movements test.
require __DIR__ . '/../app/bootstrap.php';
$db = App\Core\Database::getInstance();
$tid = 1;

$seed = [
    1 => 5000, 3 => 10000, 4 => 2000, 6 => 300, 7 => 500,
];
foreach ($seed as $id => $qty) {
    $db->execute("UPDATE ingredients SET stock_qty = :q WHERE id = :id AND tenant_id = :t", [':q'=>$qty, ':id'=>$id, ':t'=>$tid]);
}

echo "Stok direstore:\n";
$rows = $db->select("SELECT id, name, stock_qty FROM ingredients WHERE tenant_id = :t ORDER BY id", [':t'=>$tid]);
foreach ($rows as $r) echo "  #{$r['id']} {$r['name']} = {$r['stock_qty']}\n";

// Bersihkan stock_movements & shifts test
db_run($db, $tid);
function db_run($db, $tid) {
    $m = $db->execute("DELETE FROM stock_movements WHERE tenant_id = :t", [':t'=>$tid]);
    $s = $db->execute("DELETE FROM shifts WHERE tenant_id = :t", [':t'=>$tid]);
    echo "Bersihkan stock_movements: {$m}, shifts: {$s}\n";
}
