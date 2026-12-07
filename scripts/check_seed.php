<?php
$config = require __DIR__ . '/../config/database.php';
$db = $config['db'];
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']),
    $db['user'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$checks = [
    'plans'     => 'SELECT COUNT(*) FROM subscription_plans',
    'tenants'   => 'SELECT COUNT(*) FROM tenants',
    'users'     => 'SELECT COUNT(*) FROM users',
    'categories'=> 'SELECT COUNT(*) FROM categories',
    'ingredients'=>'SELECT COUNT(*) FROM ingredients',
    'products'  => 'SELECT COUNT(*) FROM products',
    'variants'  => 'SELECT COUNT(*) FROM product_variants',
    'channels'  => 'SELECT COUNT(*) FROM product_channels',
    'recipes'   => 'SELECT COUNT(*) FROM recipes',
    'promotions'=> 'SELECT COUNT(*) FROM promotions',
    'members'   => 'SELECT COUNT(*) FROM members',
    'orders'    => 'SELECT COUNT(*) FROM orders',
    'order_items'=>'SELECT COUNT(*) FROM order_items',
];
foreach ($checks as $label => $sql) {
    echo str_pad($label, 12) . ': ' . $pdo->query($sql)->fetchColumn() . "\n";
}

$u = $pdo->query('SELECT email, role FROM users ORDER BY id')->fetchAll();
foreach ($u as $r) echo "user: {$r['email']} ({$r['role']})\n";
