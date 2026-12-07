<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Security;

/**
 * Middleware: pastikan tenant punya langganan aktif/trial dan kuota belum habis.
 * Superadmin dilewatkan (tidak terikat tenant).
 *
 * Mode:
 *  - 'subscription' : cek status & masa aktif
 *  - 'quota:users'  : cek jumlah user < max_users
 *  - 'quota:devices': cek jumlah device < max_devices
 *  - 'quota:products': cek jumlah produk < max_products
 */
class SubscriptionMiddleware
{
    private string $mode;

    public function __construct(string $mode = 'subscription')
    {
        $this->mode = $mode;
    }

    public function handle(array $params = []): bool
    {
        if (Auth::isSuperadmin()) return true;

        $tenantId = (int) ($_SESSION['tenant_id'] ?? 0);
        if ($tenantId <= 0) {
            Security::redirect('/login');
            return false;
        }

        $db = Database::getInstance();
        $tenant = $db->selectOne(
            "SELECT t.*, p.max_users, p.max_devices, p.max_products, p.code AS plan_code
             FROM tenants t LEFT JOIN subscription_plans p ON p.id = t.plan_id
             WHERE t.id = :id LIMIT 1",
            [':id' => $tenantId]
        );

        if (!$tenant) {
            Security::redirect('/login');
            return false;
        }

        // 1) Cek status langganan
        if ($this->mode === 'subscription') {
            $status = $tenant['subscription_status'];
            $now = time();

            $expired = false;
            if ($status === 'trial' && !empty($tenant['trial_ends_at'])) {
                $expired = strtotime($tenant['trial_ends_at']) < $now;
            } elseif ($status === 'active' && !empty($tenant['subscription_ends_at'])) {
                $expired = strtotime($tenant['subscription_ends_at']) < $now;
            } elseif (in_array($status, ['expired', 'suspended'], true)) {
                $expired = true;
            }

            if ($expired) {
                $_SESSION['flash_error'] = 'Masa langganan/trial Anda telah berakhir. Silakan hubungi admin.';
                http_response_code(402);
                $view = __DIR__ . '/../Views/errors/402.php';
                if (file_exists($view)) require $view;
                else echo '<h1>402</h1><p>Langganan berakhir.</p>';
                return false;
            }
            return true;
        }

        // 2) Cek kuota
        if (str_starts_with($this->mode, 'quota:')) {
            $what = substr($this->mode, 6);
            $count = 0;
            $limit = 0;
            switch ($what) {
                case 'users':
                    $count = (int) $db->scalar("SELECT COUNT(*) FROM users WHERE tenant_id = :t", [':t' => $tenantId]);
                    $limit = (int) ($tenant['max_users'] ?? 0);
                    break;
                case 'devices':
                    $count = (int) $db->scalar("SELECT COUNT(*) FROM tenant_devices WHERE tenant_id = :t", [':t' => $tenantId]);
                    $limit = (int) ($tenant['max_devices'] ?? 0);
                    break;
                case 'products':
                    $count = (int) $db->scalar("SELECT COUNT(*) FROM products WHERE tenant_id = :t", [':t' => $tenantId]);
                    $limit = (int) ($tenant['max_products'] ?? 0);
                    break;
            }

            if ($limit > 0 && $count >= $limit) {
                $_SESSION['flash_error'] = "Kuota $what telah habis ($count/$limit). Upgrade paket untuk menambah.";
                Security::redirect('/dashboard');
                return false;
            }
        }

        return true;
    }
}
