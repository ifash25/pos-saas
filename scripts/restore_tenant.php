<?php
// Kembalikan tenant 1 ke kondisi seed: trial Advance 14 hari.
require __DIR__ . '/../app/bootstrap.php';
$db = App\Core\Database::getInstance();
$adv = $db->selectOne("SELECT id FROM subscription_plans WHERE code='advance'");
$db->execute(
    "UPDATE tenants SET plan_id=:p, subscription_status='trial', trial_ends_at=DATE_ADD(NOW(), INTERVAL 14 DAY), subscription_ends_at=NULL, is_active=1 WHERE id=1",
    [':p'=>$adv['id']]
);
$t = $db->selectOne("SELECT t.id, t.subscription_status, t.trial_ends_at, p.code AS plan FROM tenants t JOIN subscription_plans p ON p.id=t.plan_id WHERE t.id=1");
echo "Tenant direstore: plan={$t['plan']}, status={$t['subscription_status']}, trial_ends={$t['trial_ends_at']}\n";
