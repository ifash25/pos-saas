<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Security;

/**
 * Middleware fitur per paket.
 * Cek apakah fitur (keyword di kolom features JSON plan) tersedia untuk tenant.
 * Pakai: new FeatureMiddleware('KDS')
 */
class FeatureMiddleware
{
    private string $feature;

    public function __construct(string $feature)
    {
        $this->feature = $feature;
    }

    public function handle(array $params = []): bool
    {
        if (Auth::isSuperadmin()) return true;

        $tenantId = (int) ($_SESSION['tenant_id'] ?? 0);
        if ($tenantId <= 0) { Security::redirect('/login'); return false; }

        if (self::tenantHasFeature($tenantId, $this->feature)) return true;

        $_SESSION['flash_error'] = "Fitur '{$this->feature}' tidak tersedia di paket Anda. Silakan upgrade.";
        http_response_code(402);
        $view = __DIR__ . '/../Views/errors/402.php';
        if (file_exists($view)) require $view;
        else echo '<h1>402</h1><p>Fitur tidak tersedia di paket Anda.</p>';
        return false;
    }

    /** Cek fitur untuk tenant tertentu (dipakai middleware & view). */
    public static function tenantHasFeature(int $tenantId, string $feature): bool
    {
        $db = Database::getInstance();
        $featuresJson = $db->scalar(
            "SELECT p.features FROM tenants t JOIN subscription_plans p ON p.id = t.plan_id WHERE t.id = :t LIMIT 1",
            [':t' => $tenantId]
        );
        if ($featuresJson === null) return false;
        $features = json_decode((string) $featuresJson, true);
        if (!is_array($features)) return false;
        foreach ($features as $f) {
            if (is_string($f) && stripos($f, $feature) !== false) return true;
        }
        return false;
    }
}
