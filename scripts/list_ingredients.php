<?php
require __DIR__ . '/../app/bootstrap.php';
$db = App\Core\Database::getInstance();
$rows = $db->select("SELECT id, name, unit, stock_qty FROM ingredients WHERE tenant_id = 1 ORDER BY id");
foreach ($rows as $r) echo "{$r['id']}\t{$r['name']}\t{$r['unit']}\t{$r['stock_qty']}\n";
echo 'Total: ' . count($rows) . "\n";
