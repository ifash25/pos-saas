<?php
// Render halaman sebagai user tertentu. Pakai: php scripts/test_render.php <path> <role>
// role: owner | superadmin | guest

$uri = $argv[1] ?? '/';
$role = $argv[2] ?? 'guest';

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = $uri;
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_PORT'] = '80';
$_SERVER['SCRIPT_NAME'] = '/index.php';

ob_start();

register_shutdown_function(function () use ($uri, $role) {
    $out = ob_get_clean();
    $headers = headers_list();
    $location = null;
    $code = http_response_code();
    foreach ($headers as $h) {
        if (stripos($h, 'Location:') === 0) $location = trim(substr($h, 9));
    }
    if ($location !== null) {
        fwrite(STDOUT, str_pad($uri, 30) . " [{$role}] [REDIRECT {$code}] -> {$location}\n");
        return;
    }
    $hasError = preg_match('/(EXCEPTION|Fatal error|Warning:|Notice:|Parse error)/i', $out);
    $status = $hasError ? 'ERROR' : 'OK';
    $title = '';
    if (preg_match('/<title>(.*?)<\/title>/si', $out, $m)) $title = trim($m[1]);
    fwrite(STDOUT, str_pad($uri, 30) . " [{$role}] [{$status} {$code}] len=" . strlen($out) . ($title ? " title=\"{$title}\"" : '') . "\n");
    if ($hasError && preg_match('/.{0,150}(EXCEPTION|Fatal error|Warning:|Notice:|Parse error).{0,400}/si', $out, $mm)) {
        fwrite(STDOUT, '   -> ' . trim(preg_replace('/\s+/', ' ', $mm[0])) . "\n");
    }
});

try {
    require __DIR__ . '/../app/bootstrap.php';

    if ($role === 'owner') {
        $_SESSION['user_id'] = 2;
        $_SESSION['user_name'] = 'Budi Santoso';
        $_SESSION['user_email'] = 'owner@kopisenja.test';
        $_SESSION['role'] = 'owner';
        $_SESSION['tenant_id'] = 1;
    } elseif ($role === 'kasir') {
        $_SESSION['user_id'] = 3;
        $_SESSION['user_name'] = 'Siti Kasir';
        $_SESSION['user_email'] = 'kasir@kopisenja.test';
        $_SESSION['role'] = 'kasir';
        $_SESSION['tenant_id'] = 1;
    } elseif ($role === 'superadmin') {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Superadmin';
        $_SESSION['user_email'] = 'superadmin@pos.test';
        $_SESSION['role'] = 'superadmin';
        $_SESSION['tenant_id'] = null;
    }

    $router = new App\Core\Router();
    require __DIR__ . '/../app/routes.php';
    $router->dispatch('GET', $uri);
} catch (Throwable $e) {
    echo 'EXCEPTION: ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
}
