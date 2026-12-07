<?php
/**
 * Bootstrap aplikasi: autoloader, config, session, helper global.
 * Dipanggil dari public/index.php.
 */

declare(strict_types=1);

// ---------- Autoloader (PSR-4 sederhana untuk namespace App\) ----------
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) return;
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) require $file;
});

// ---------- Config ----------
$config = require __DIR__ . '/../config/database.php';

// ---------- Timezone ----------
date_default_timezone_set($config['app']['timezone'] ?? 'Asia/Jakarta');

// ---------- Error display ----------
if (!empty($config['app']['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}

// ---------- Session ----------
\App\Core\Security::startSession(
    $config['app']['session_name'] ?? 'POSSAAS_SESSID',
    $config['app']['timezone'] ?? 'Asia/Jakarta'
);

// ---------- Database ----------
\App\Core\Database::init($config['db']);

// ============================================================
// Helper global
// ============================================================

/** Escape HTML (XSS). */
function e(?string $str): string
{
    return \App\Core\Security::e($str);
}

/** Ambil nilai config. */
function config(string $key, $default = null)
{
    global $config;
    $parts = explode('.', $key);
    $val = $config;
    foreach ($parts as $p) {
        if (!is_array($val) || !array_key_exists($p, $val)) return $default;
        $val = $val[$p];
    }
    return $val;
}

/** Base URL helper. */
function base_url(string $path = ''): string
{
    $base = config('app.base_url', '');
    if ($base === '') {
        // deteksi otomatis
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = $scheme . '://' . $host;
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/** URL asset. */
function asset(string $path): string
{
    return base_url('assets/' . ltrim($path, '/'));
}

/** Token CSRF untuk form. */
function csrf_field(): string
{
    $token = \App\Core\Security::csrfToken();
    return '<input type="hidden" name="_csrf" value="' . e($token) . '">';
}

/** Render view dengan layout. */
function view(string $view, array $data = [], ?string $layout = 'layouts/app'): void
{
    extract($data, EXTR_SKIP);
    $viewFile = __DIR__ . '/Views/' . str_replace('.', '/', $view) . '.php';
    if (!is_file($viewFile)) {
        http_response_code(500);
        echo 'View tidak ditemukan: ' . e($view);
        return;
    }

    if ($layout === null) {
        require $viewFile;
        return;
    }

    // Tangkap output view ke $content
    ob_start();
    require $viewFile;
    $content = ob_get_clean();

    $layoutFile = __DIR__ . '/Views/' . str_replace('.', '/', $layout) . '.php';
    if (is_file($layoutFile)) {
        require $layoutFile;
    } else {
        echo $content; // fallback tanpa layout
    }
}

/** Redirect. */
function redirect(string $path): void
{
    \App\Core\Security::redirect($path);
}

/** Set flash message. */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][$type] = $message;
}

/** Ambil & hapus flash message. */
function get_flash(string $type): ?string
{
    if (!isset($_SESSION['_flash'][$type])) return null;
    $msg = $_SESSION['_flash'][$type];
    unset($_SESSION['_flash'][$type]);
    return $msg;
}

/** Cek fitur paket tenant (mis. 'KDS', 'Self-Order'). */
function tenant_has_feature(string $feature): bool
{
    $tid = (int) ($_SESSION['tenant_id'] ?? 0);
    if ($tid <= 0) return false;
    return \App\Middleware\FeatureMiddleware::tenantHasFeature($tid, $feature);
}

/** Format rupiah. */
function rupiah($num): string
{
    return 'Rp ' . number_format((float) $num, 0, ',', '.');
}

/** Ambil input POST yang sudah di-trim. */
function post(string $key, $default = '')
{
    return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

/** Ambil input GET. */
function get(string $key, $default = '')
{
    return isset($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
}

/** Cek old input (untuk re-populate form). */
function old(string $key, $default = '')
{
    $v = $_SESSION['_old'][$key] ?? $default;
    return $v;
}

/** Simpan old input sebelum redirect. */
function set_old_input(array $data): void
{
    unset($data['_csrf'], $data['password']);
    $_SESSION['_old'] = $data;
}

/** Bersihkan old input. */
function clear_old_input(): void
{
    unset($_SESSION['_old']);
}
