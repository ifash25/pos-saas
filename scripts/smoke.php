<?php
// Smoke test satu request per proses. Pakai: php scripts/smoke.php "/path"

$uri = $argv[1] ?? '/';
$method = $argv[2] ?? 'GET';

$_SERVER['REQUEST_METHOD'] = $method;
$_SERVER['REQUEST_URI'] = $uri;
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_PORT'] = '80';
$_SERVER['SCRIPT_NAME'] = '/index.php';

ob_start();

register_shutdown_function(function () use ($uri) {
    $out = ob_get_clean();
    $headers = headers_list();
    $location = null;
    $code = http_response_code();
    foreach ($headers as $h) {
        if (stripos($h, 'Location:') === 0) $location = trim(substr($h, 9));
    }

    if ($location !== null) {
        fwrite(STDOUT, str_pad($uri, 20) . " [REDIRECT {$code}] -> {$location}\n");
        return;
    }

    $hasError = preg_match('/(EXCEPTION|Fatal error|Warning:|Notice:|Parse error)/i', $out);
    $status = $hasError ? 'ERROR' : 'OK';
    $title = '';
    if (preg_match('/<title>(.*?)<\/title>/si', $out, $m)) $title = trim($m[1]);

    fwrite(STDOUT, str_pad($uri, 20) . " [{$status} {$code}] len=" . strlen($out) . ($title ? " title=\"{$title}\"" : '') . "\n");

    if ($hasError && preg_match('/.{0,150}(EXCEPTION|Fatal error|Warning:|Notice:|Parse error).{0,350}/si', $out, $mm)) {
        fwrite(STDOUT, '   -> ' . trim(preg_replace('/\s+/', ' ', $mm[0])) . "\n");
    }
});

try {
    require __DIR__ . '/../app/bootstrap.php';
    $router = new App\Core\Router();
    require __DIR__ . '/../app/routes.php';
    $router->dispatch($method, $uri);
} catch (Throwable $e) {
    echo 'EXCEPTION: ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
}
