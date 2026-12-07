<?php
/**
 * Entry point aplikasi.
 * DocumentRoot harus mengarah ke folder public/.
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\Router;

$router = new Router();
require __DIR__ . '/../app/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
