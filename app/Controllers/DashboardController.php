<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

class DashboardController
{
    public function index(): void
    {
        $db = Database::getInstance();

        if (Auth::isSuperadmin()) {
            $this->superadminDashboard($db);
            return;
        }

        $tenantId = (int) ($_SESSION['tenant_id'] ?? 0);

        // ---- Omzet hari ini ----
        $today = $db->selectOne(
            "SELECT COALESCE(SUM(total),0) AS omzet, COALESCE(SUM(discount),0) AS diskon, COUNT(*) AS trx
             FROM orders
             WHERE tenant_id = :t AND status = 'paid' AND DATE(created_at) = CURDATE()",
            [':t' => $tenantId]
        );

        // ---- HPP hari ini (dari order_items join orders) ----
        $hppToday = (float) $db->scalar(
            "SELECT COALESCE(SUM(oi.hpp * oi.qty),0)
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id AND o.tenant_id = oi.tenant_id
             WHERE oi.tenant_id = :t AND o.status = 'paid' AND DATE(o.created_at) = CURDATE()",
            [':t' => $tenantId]
        );

        $omzetToday = (float) $today['omzet'];
        $labaKotor  = $omzetToday - $hppToday;

        // ---- Kemarin (untuk tren) ----
        $yesterday = $db->selectOne(
            "SELECT COALESCE(SUM(total),0) AS omzet
             FROM orders
             WHERE tenant_id = :t AND status = 'paid' AND DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)",
            [':t' => $tenantId]
        );
        $omzetYesterday = (float) $yesterday['omzet'];
        $trendOmzet = $omzetYesterday > 0 ? (($omzetToday - $omzetYesterday) / $omzetYesterday) * 100 : 0;

        $hppYesterday = (float) $db->scalar(
            "SELECT COALESCE(SUM(oi.hpp * oi.qty),0)
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id AND o.tenant_id = oi.tenant_id
             WHERE oi.tenant_id = :t AND o.status = 'paid' AND DATE(o.created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)",
            [':t' => $tenantId]
        );
        $labaYesterday = $omzetYesterday - $hppYesterday;
        $trendLaba = $labaYesterday > 0 ? (($labaKotor - $labaYesterday) / $labaYesterday) * 100 : 0;

        // ---- Transaksi Terakhir ----
        $recentOrders = $db->select(
            "SELECT o.id, o.order_number, o.total, o.status, o.created_at, u.name AS cashier_name
             FROM orders o
             LEFT JOIN users u ON u.id = o.user_id
             WHERE o.tenant_id = :t
             ORDER BY o.id DESC LIMIT 5",
            [':t' => $tenantId]
        );

        // ---- Top Produk Hari Ini ----
        $topProducts = $db->select(
            "SELECT oi.name_snapshot, SUM(oi.qty) AS total_qty, SUM(oi.subtotal) AS total_revenue
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id AND o.tenant_id = oi.tenant_id
             WHERE oi.tenant_id = :t AND o.status = 'paid' AND DATE(o.created_at) = CURDATE()
             GROUP BY oi.product_id, oi.name_snapshot
             ORDER BY total_qty DESC LIMIT 5",
            [':t' => $tenantId]
        );

        // ---- Grafik 7 hari terakhir ----
        $chartRows = $db->select(
            "SELECT DATE(created_at) AS d, COALESCE(SUM(total),0) AS total
             FROM orders
             WHERE tenant_id = :t AND status = 'paid'
               AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at)
             ORDER BY d ASC",
            [':t' => $tenantId]
        );
        $chartMap = [];
        foreach ($chartRows as $r) $chartMap[$r['d']] = (float) $r['total'];

        $chart = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i day"));
            $chart[] = [
                'date'  => $d,
                'label' => date('D', strtotime($d)),
                'total' => $chartMap[$d] ?? 0.0,
            ];
        }

        // ---- Stok menipis ----
        $lowStock = $db->select(
            "SELECT id, name, unit, stock_qty, min_stock
             FROM ingredients
             WHERE tenant_id = :t AND stock_qty <= min_stock
             ORDER BY (stock_qty - min_stock) ASC
             LIMIT 10",
            [':t' => $tenantId]
        );

        // ---- Info paket & kuota ----
        $tenant = $db->selectOne(
            "SELECT t.*, p.name AS plan_name, p.max_users, p.max_devices, p.max_products
             FROM tenants t LEFT JOIN subscription_plans p ON p.id = t.plan_id
             WHERE t.id = :t LIMIT 1",
            [':t' => $tenantId]
        );

        $userCount    = (int) $db->scalar("SELECT COUNT(*) FROM users WHERE tenant_id = :t", [':t' => $tenantId]);
        $deviceCount  = (int) $db->scalar("SELECT COUNT(*) FROM tenant_devices WHERE tenant_id = :t", [':t' => $tenantId]);
        $productCount = (int) $db->scalar("SELECT COUNT(*) FROM products WHERE tenant_id = :t", [':t' => $tenantId]);

        $quota = [
            'users'    => ['used' => $userCount,    'max' => (int) ($tenant['max_users'] ?? 0)],
            'devices'  => ['used' => $deviceCount,  'max' => (int) ($tenant['max_devices'] ?? 0)],
            'products' => ['used' => $productCount, 'max' => (int) ($tenant['max_products'] ?? 0)],
        ];

        view('dashboard.index', [
            'title'      => 'Dashboard',
            'omzetToday' => $omzetToday,
            'hppToday'   => $hppToday,
            'labaKotor'  => $labaKotor,
            'trxCount'   => (int) $today['trx'],
            'trendOmzet' => $trendOmzet,
            'trendLaba'  => $trendLaba,
            'chart'      => $chart,
            'lowStock'   => $lowStock,
            'tenant'     => $tenant,
            'quota'      => $quota,
            'recentOrders' => $recentOrders,
            'topProducts'  => $topProducts,
        ]);
    }

    private function superadminDashboard(Database $db): void
    {
        $tenantCount = (int) $db->scalar("SELECT COUNT(*) FROM tenants");
        $activeCount = (int) $db->scalar("SELECT COUNT(*) FROM tenants WHERE subscription_status = 'active'");
        $trialCount  = (int) $db->scalar("SELECT COUNT(*) FROM tenants WHERE subscription_status = 'trial'");
        $userCount   = (int) $db->scalar("SELECT COUNT(*) FROM users WHERE role <> 'superadmin'");

        redirect('/admin/tenants');
    }
}
