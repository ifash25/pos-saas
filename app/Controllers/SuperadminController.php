<?php
namespace App\Controllers;

use App\Core\Database;

class SuperadminController
{
    /** Daftar semua tenant (kafe penyewa). */
    public function tenants(): void
    {
        $db = Database::getInstance();
        $tenants = $db->select(
            "SELECT t.*, p.name AS plan_name, p.price AS plan_price,
                    (SELECT COUNT(*) FROM users u WHERE u.tenant_id = t.id) AS user_count,
                    (SELECT COUNT(*) FROM tenant_devices d WHERE d.tenant_id = t.id) AS device_count
             FROM tenants t
             LEFT JOIN subscription_plans p ON p.id = t.plan_id
             ORDER BY t.created_at DESC"
        );

        $plans = $db->select("SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY price ASC");

        view('tenants.index', ['title' => 'Kelola Tenant', 'tenants' => $tenants, 'plans' => $plans]);
    }

    /** Aktifkan / perpanjang langganan tenant. */
    public function activateTenant(string $id): void
    {
        $tenantId = (int) $id;
        $db = Database::getInstance();

        $tenant = $db->selectOne("SELECT * FROM tenants WHERE id = :id LIMIT 1", [':id' => $tenantId]);
        if (!$tenant) { flash('error', 'Tenant tidak ditemukan.'); redirect('/admin/tenants'); return; }

        $planId = (int) post('plan_id');
        $plan = $db->selectOne("SELECT * FROM subscription_plans WHERE id = :id LIMIT 1", [':id' => $planId]);
        if (!$plan) { flash('error', 'Paket tidak valid.'); redirect('/admin/tenants'); return; }

        $days = (int) $plan['duration_days'];
        $endsAt = date('Y-m-d H:i:s', time() + $days * 86400);

        $db->execute(
            "UPDATE tenants
             SET plan_id = :plan, subscription_status = 'active', subscription_ends_at = :ends, is_active = 1
             WHERE id = :id",
            [':plan' => $planId, ':ends' => $endsAt, ':id' => $tenantId]
        );

        flash('success', 'Langganan ' . $tenant['name'] . ' diaktifkan (' . $plan['name'] . ', ' . $days . ' hari).');
        redirect('/admin/tenants');
    }

    /** Tangguhkan tenant. */
    public function suspendTenant(string $id): void
    {
        $tenantId = (int) $id;
        $db = Database::getInstance();

        $tenant = $db->selectOne("SELECT * FROM tenants WHERE id = :id LIMIT 1", [':id' => $tenantId]);
        if (!$tenant) { flash('error', 'Tenant tidak ditemukan.'); redirect('/admin/tenants'); return; }

        $db->execute(
            "UPDATE tenants SET subscription_status = 'suspended' WHERE id = :id",
            [':id' => $tenantId]
        );

        flash('success', 'Tenant ' . $tenant['name'] . ' ditangguhkan.');
        redirect('/admin/tenants');
    }
}
