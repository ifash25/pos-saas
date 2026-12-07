<?php
// Uji FeatureMiddleware: tenant Basic -> KDS ditolak; tenant Advance -> diizinkan.
require __DIR__ . '/../app/bootstrap.php';
use App\Core\Database;
use App\Middleware\FeatureMiddleware;

$db = Database::getInstance();
$tid = 1;

$orig = $db->selectOne("SELECT plan_id, subscription_status, trial_ends_at FROM tenants WHERE id=:t", [':t'=>$tid]);
$basic = $db->selectOne("SELECT id FROM subscription_plans WHERE code='basic'");
$adv   = $db->selectOne("SELECT id FROM subscription_plans WHERE code='advance'");

// 1) Basic
$db->execute("UPDATE tenants SET plan_id=:p, subscription_status='active', subscription_ends_at=DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE id=:t", [':p'=>$basic['id'],':t'=>$tid]);
echo 'Basic   -> tenantHasFeature(KDS) = ' . (FeatureMiddleware::tenantHasFeature($tid, 'KDS') ? 'true' : 'false') . " (harus false)\n";

// 2) Advance
$db->execute("UPDATE tenants SET plan_id=:p WHERE id=:t", [':p'=>$adv['id'],':t'=>$tid]);
echo 'Advance -> tenantHasFeature(KDS) = ' . (FeatureMiddleware::tenantHasFeature($tid, 'KDS') ? 'true' : 'false') . " (harus true)\n";

// Restore
$db->execute("UPDATE tenants SET plan_id=:p, subscription_status=:s, trial_ends_at=:te, subscription_ends_at=NULL WHERE id=:t", [':p'=>$orig['plan_id'],':s'=>$orig['subscription_status'],':te'=>$orig['trial_ends_at'],':t'=>$tid]);
echo "Restore selesai (plan={$orig['plan_id']}, status={$orig['subscription_status']})\n";
