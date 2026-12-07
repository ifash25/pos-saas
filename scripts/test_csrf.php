<?php
// Uji CSRF: POST tanpa token harus 419; dengan token valid harus lanjut.
$mode = $argv[1] ?? 'without';

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/ingredients';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_PORT'] = '80';
$_SERVER['SCRIPT_NAME'] = '/index.php';

ob_start();
register_shutdown_function(function () use ($mode) {
    $out = ob_get_clean();
    $code = http_response_code();
    $headers = headers_list();
    $location = null;
    foreach ($headers as $h) if (stripos($h, 'Location:') === 0) $location = trim(substr($h, 9));
    $hasError = preg_match('/(EXCEPTION|Fatal error|Warning:|Notice:|Parse error)/i', $out);
    fwrite(STDOUT, "CSRF test ({$mode}): code={$code} len=" . strlen($out) . ($location ? " redirect={$location}" : '') . ($hasError ? ' [PHP ERROR]' : '') . "\n");
});

try {
    require __DIR__ . '/../app/bootstrap.php';
    $_SESSION['user_id'] = 2;
    $_SESSION['role'] = 'owner';
    $_SESSION['tenant_id'] = 1;

    $_POST = ['name' => 'TEST CSRF', 'unit' => 'gram', 'stock_qty' => '10', 'min_stock' => '1', 'cost_per_unit' => '100'];
    if ($mode === 'with') {
        $_POST['_csrf'] = App\Core\Security::csrfToken();
    }

    $router = new App\Core\Router();
    require __DIR__ . '/../app/routes.php';
    $router->dispatch('POST', '/ingredients');
} catch (Throwable $e) {
    echo 'EXCEPTION: ' . $e->getMessage();
}
