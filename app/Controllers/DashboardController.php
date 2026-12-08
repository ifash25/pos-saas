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

        // ---- Logika Filter Tanggal ----
        $range = $_GET['range'] ?? 'today';
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d');
        $periodLabel = 'Hari Ini';

        if ($range === '7_days') {
            $startDate = date('Y-m-d', strtotime('-6 days'));
            $endDate = date('Y-m-d');
            $periodLabel = '7 Hari Terakhir';
        } elseif ($range === 'this_month') {
            $startDate = date('Y-m-01');
            $endDate = date('Y-m-d');
            $periodLabel = 'Bulan Ini';
        } elseif ($range === 'custom') {
            $startDate = $_GET['start_date'] ?? date('Y-m-d');
            $endDate = $_GET['end_date'] ?? date('Y-m-d');
            if ($startDate > $endDate) {
                $tmp = $startDate;
                $startDate = $endDate;
                $endDate = $tmp;
            }
            $periodLabel = date('d M', strtotime($startDate)) . ' - ' . date('d M', strtotime($endDate));
        }

        // Hitung periode sebelumnya (untuk tren)
        $diffDays = (strtotime($endDate) - strtotime($startDate)) / 86400 + 1;
        $prevStartDate = date('Y-m-d', strtotime("$startDate -$diffDays days"));
        $prevEndDate = date('Y-m-d', strtotime("$startDate -1 day"));

        // ---- Omzet periode ini ----
        $currentPeriod = $db->selectOne(
            "SELECT COALESCE(SUM(total),0) AS omzet, COUNT(*) AS trx
             FROM orders
             WHERE tenant_id = :t AND status = 'paid' AND DATE(created_at) BETWEEN :start AND :end",
            [':t' => $tenantId, ':start' => $startDate, ':end' => $endDate]
        );
        $omzetToday = (float) $currentPeriod['omzet'];
        $trxCount = (int) $currentPeriod['trx'];

        // ---- HPP periode ini ----
        $hppToday = (float) $db->scalar(
            "SELECT COALESCE(SUM(oi.hpp * oi.qty),0)
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id AND o.tenant_id = oi.tenant_id
             WHERE oi.tenant_id = :t AND o.status = 'paid' AND DATE(o.created_at) BETWEEN :start AND :end",
            [':t' => $tenantId, ':start' => $startDate, ':end' => $endDate]
        );
        $labaKotor = $omzetToday - $hppToday;

        // ---- Omzet periode sebelumnya (Tren) ----
        $prevPeriod = $db->selectOne(
            "SELECT COALESCE(SUM(total),0) AS omzet
             FROM orders
             WHERE tenant_id = :t AND status = 'paid' AND DATE(created_at) BETWEEN :start AND :end",
            [':t' => $tenantId, ':start' => $prevStartDate, ':end' => $prevEndDate]
        );
        $omzetPrev = (float) $prevPeriod['omzet'];
        $trendOmzet = $omzetPrev > 0 ? (($omzetToday - $omzetPrev) / $omzetPrev) * 100 : 0;

        $hppPrev = (float) $db->scalar(
            "SELECT COALESCE(SUM(oi.hpp * oi.qty),0)
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id AND o.tenant_id = oi.tenant_id
             WHERE oi.tenant_id = :t AND o.status = 'paid' AND DATE(o.created_at) BETWEEN :start AND :end",
            [':t' => $tenantId, ':start' => $prevStartDate, ':end' => $prevEndDate]
        );
        $labaPrev = $omzetPrev - $hppPrev;
        $trendLaba = $labaPrev > 0 ? (($labaKotor - $labaPrev) / $labaPrev) * 100 : 0;

        // ---- Grafik sesuai Rentang Tanggal ----
        $chartRows = $db->select(
            "SELECT DATE(created_at) AS d, COALESCE(SUM(total),0) AS total
             FROM orders
             WHERE tenant_id = :t AND status = 'paid'
               AND DATE(created_at) BETWEEN :start AND :end
             GROUP BY DATE(created_at)
             ORDER BY d ASC",
            [':t' => $tenantId, ':start' => $startDate, ':end' => $endDate]
        );
        $chartMap = [];
        foreach ($chartRows as $r) {
            $chartMap[$r['d']] = (float) $r['total'];
        }

        $chart = [];
        $current = strtotime($startDate);
        $last = strtotime($endDate);
        while ($current <= $last) {
            $d = date('Y-m-d', $current);
            $chart[] = [
                'date'  => $d,
                'label' => $diffDays <= 7 ? date('D', $current) : date('d M', $current),
                'total' => $chartMap[$d] ?? 0.0,
            ];
            $current = strtotime('+1 day', $current);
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

        // ---- Transaksi Terakhir ----
        $recentOrders = $db->select(
            "SELECT o.id, o.order_number, o.total, o.status, o.created_at, u.name AS cashier_name
             FROM orders o
             LEFT JOIN users u ON u.id = o.user_id
             WHERE o.tenant_id = :t
             ORDER BY o.id DESC LIMIT 5",
            [':t' => $tenantId]
        );

        // ---- Top Produk ----
        $topProducts = $db->select(
            "SELECT oi.name_snapshot, SUM(oi.qty) AS total_qty, SUM(oi.subtotal) AS total_revenue
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id AND o.tenant_id = oi.tenant_id
             WHERE oi.tenant_id = :t AND o.status = 'paid' AND DATE(o.created_at) BETWEEN :start AND :end
             GROUP BY oi.product_id, oi.name_snapshot
             ORDER BY total_qty DESC LIMIT 5",
            [':t' => $tenantId, ':start' => $startDate, ':end' => $endDate]
        );

        view('dashboard.index', [
            'title'      => 'Dashboard',
            'omzetToday' => $omzetToday,
            'hppToday'   => $hppToday,
            'labaKotor'  => $labaKotor,
            'trxCount'   => $trxCount,
            'trendOmzet' => $trendOmzet,
            'trendLaba'  => $trendLaba,
            'chart'      => $chart,
            'lowStock'   => $lowStock,
            'tenant'     => $tenant,
            'quota'      => $quota,
            'recentOrders' => $recentOrders,
            'topProducts'  => $topProducts,
            'range'        => $range,
            'periodLabel'  => $periodLabel,
            'startDate'    => $startDate,
            'endDate'      => $endDate,
        ]);
    }

    private function superadminDashboard(Database $db): void
    {
        redirect('/admin/tenants');
    }
}
