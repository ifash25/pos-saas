<?php
namespace App\Core;

/**
 * Auth: login multi-role, lockout brute-force, session regeneration.
 */
class Auth
{
    /** Cek apakah user login. */
    public static function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    /** Data user di session. */
    public static function user(): ?array
    {
        if (!self::check()) return null;
        return [
            'id'        => (int) $_SESSION['user_id'],
            'name'      => $_SESSION['user_name'] ?? '',
            'email'     => $_SESSION['user_email'] ?? '',
            'role'      => $_SESSION['role'] ?? '',
            'tenant_id' => $_SESSION['tenant_id'] ?? null,
        ];
    }

    public static function role(): ?string
    {
        return $_SESSION['role'] ?? null;
    }

    public static function isSuperadmin(): bool
    {
        return self::role() === 'superadmin';
    }

    /** Cek role (bisa array). */
    public static function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;
        return in_array(self::role(), $roles, true);
    }

    /**
     * Attempt login.
     * @return array{success:bool,error?:string,user?:array}
     */
    public static function attempt(string $email, string $password, int $maxAttempts, int $lockoutSeconds): array
    {
        $db = Database::getInstance();
        $email = trim(strtolower($email));

        $user = $db->selectOne(
            "SELECT * FROM users WHERE email = :email LIMIT 1",
            [':email' => $email]
        );

        if (!$user) {
            // Delay kecil untuk memperlambat enumerasi
            usleep(300000);
            return ['success' => false, 'error' => 'Email atau password salah.'];
        }

        // Cek lockout
        if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            $sisa = strtotime($user['locked_until']) - time();
            return ['success' => false, 'error' => "Akun terkunci. Coba lagi dalam {$sisa} detik."];
        }

        if (!(int) $user['is_active']) {
            return ['success' => false, 'error' => 'Akun tidak aktif.'];
        }

        if (!Security::verifyPassword($password, $user['password_hash'])) {
            $attempts = (int) $user['failed_attempts'] + 1;
            if ($attempts >= $maxAttempts) {
                $lockedUntil = date('Y-m-d H:i:s', time() + $lockoutSeconds);
                $db->execute(
                    "UPDATE users SET failed_attempts = :a, locked_until = :l WHERE id = :id",
                    [':a' => $attempts, ':l' => $lockedUntil, ':id' => $user['id']]
                );
                return ['success' => false, 'error' => "Terlalu banyak percobaan. Akun terkunci {$lockoutSeconds} detik."];
            }
            $db->execute(
                "UPDATE users SET failed_attempts = :a WHERE id = :id",
                [':a' => $attempts, ':id' => $user['id']]
            );
            $sisa = $maxAttempts - $attempts;
            return ['success' => false, 'error' => "Email atau password salah. Sisa percobaan: {$sisa}."];
        }

        // Sukses: reset attempts, regenerate session
        $db->execute(
            "UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = :id",
            [':id' => $user['id']]
        );

        // Cek tenant aktif (jika bukan superadmin)
        if ($user['role'] !== 'superadmin' && $user['tenant_id']) {
            $tenant = $db->selectOne(
                "SELECT * FROM tenants WHERE id = :id LIMIT 1",
                [':id' => $user['tenant_id']]
            );
            if (!$tenant || !(int) $tenant['is_active'] || $tenant['subscription_status'] === 'suspended') {
                return ['success' => false, 'error' => 'Akun kafe tidak aktif atau langganan ditangguhkan.'];
            }
        }

        session_regenerate_id(true);
        $_SESSION['user_id']     = (int) $user['id'];
        $_SESSION['user_name']   = $user['name'];
        $_SESSION['user_email']  = $user['email'];
        $_SESSION['role']        = $user['role'];
        $_SESSION['tenant_id']   = $user['tenant_id'] !== null ? (int) $user['tenant_id'] : null;
        $_SESSION['__created']   = time();

        return ['success' => true, 'user' => $user];
    }

    /** Logout & hancurkan session. */
    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
