<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Security;

/**
 * Middleware: pastikan user sudah login & punya role yang diizinkan.
 * Pakai: new AuthMiddleware(['owner','kasir'])
 */
class AuthMiddleware
{
    private array $allowedRoles;

    public function __construct(array $allowedRoles = [])
    {
        $this->allowedRoles = $allowedRoles;
    }

    public function handle(array $params = []): bool
    {
        if (!Auth::check()) {
            $_SESSION['flash_error'] = 'Silakan login terlebih dahulu.';
            Security::redirect('/login');
            return false;
        }

        if (!empty($this->allowedRoles) && !Auth::hasRole($this->allowedRoles)) {
            http_response_code(403);
            $view = __DIR__ . '/../Views/errors/403.php';
            if (file_exists($view)) require $view;
            else echo '<h1>403</h1><p>Akses ditolak.</p>';
            return false;
        }

        return true;
    }
}
