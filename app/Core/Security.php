<?php
namespace App\Core;

/**
 * Security helper: CSRF, session hardening, escaping, dsb.
 */
class Security
{
    /** Mulai session dengan konfigurasi aman. Panggil sekali di bootstrap. */
    public static function startSession(string $sessionName, string $timezone = 'Asia/Jakarta'): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Strict');

        // Secure flag jika HTTPS
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
              || (($_SERVER['SERVER_PORT'] ?? '') == 443);
        ini_set('session.cookie_secure', $https ? '1' : '0');

        session_name($sessionName);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        session_start();

        // Regenerate session id berkala (mitigasi session fixation)
        if (!isset($_SESSION['__created'])) {
            $_SESSION['__created'] = time();
            session_regenerate_id(true);
        } elseif (time() - $_SESSION['__created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['__created'] = time();
        }
    }

    /** Dapatkan / buat token CSRF. */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    /** Validasi token CSRF dari request POST. */
    public static function validateCsrf(?string $token): bool
    {
        $expected = $_SESSION['_csrf'] ?? '';
        if ($expected === '' || $token === null || $token === '') return false;
        return hash_equals($expected, $token);
    }

    /** Escape HTML (XSS). */
    public static function e(?string $str): string
    {
        return htmlspecialchars((string) $str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Generate token acak hex. */
    public static function randomToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    /** Hash password. */
    public static function hashPassword(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT);
    }

    /** Verifikasi password. */
    public static function verifyPassword(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    /** Redirect helper. */
    public static function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }
}
