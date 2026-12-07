<?php
require __DIR__ . '/../app/bootstrap.php';
$db = App\Core\Database::getInstance();
$t = $db->selectOne("SELECT t.id, t.name, t.subscription_status, t.trial_ends_at, t.subscription_ends_at, p.code AS plan FROM tenants t LEFT JOIN subscription_plans p ON p.id=t.plan_id WHERE t.id=1");
print_r($t);
