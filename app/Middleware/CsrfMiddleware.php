<?php
namespace App\Middleware;

use App\Core\Security;

/**
 * Middleware CSRF: wajib untuk semua request POST.
 */
class CsrfMiddleware
{
    public function handle(array $params = []): bool
    {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        if (!Security::validateCsrf($token)) {
            http_response_code(419);
            $_SESSION['flash_error'] = 'Token CSRF tidak valid atau kedaluwarsa. Silakan coba lagi.';
            $view = __DIR__ . '/../Views/errors/419.php';
            if (file_exists($view)) require $view;
            else echo '<h1>419</h1><p>CSRF token tidak valid.</p>';
            return false;
        }

        return true;
    }
}
