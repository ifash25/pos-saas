<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Security;
use App\Core\TenantScope;
use PDOException;

class AuthController
{
    // ---------- Registrasi Tenant Baru ----------
    public function showRegister(): void
    {
        if (Auth::check()) { redirect('/dashboard'); }
        clear_old_input();
        view('auth.register', ['title' => 'Daftar Kafe Baru'], 'layouts/auth');
    }

    public function register(): void
    {
        $cafeName  = post('cafe_name');
        $ownerName = post('owner_name');
        $email     = strtolower(post('email'));
        $phone     = post('phone');
        $password  = (string) ($_POST['password'] ?? '');
        $confirm   = (string) ($_POST['password_confirm'] ?? '');

        set_old_input(compact('cafeName', 'ownerName', 'email', 'phone'));

        $errors = [];
        if ($cafeName === '')  $errors[] = 'Nama kafe wajib diisi.';
        if ($ownerName === '') $errors[] = 'Nama owner wajib diisi.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';
        if (strlen($password) < 8) $errors[] = 'Password minimal 8 karakter.';
        if ($password !== $confirm) $errors[] = 'Konfirmasi password tidak cocok.';

        $db = Database::getInstance();
        if (!$errors) {
            $exists = $db->scalar("SELECT COUNT(*) FROM users WHERE email = :e", [':e' => $email]);
            if ((int) $exists > 0) $errors[] = 'Email sudah terdaftar.';
        }

        if ($errors) {
            flash('error', implode(' ', $errors));
            redirect('/register');
            return;
        }

        // Trial plan (advance)
        $trialDays = (int) config('trial.days', 14);
        $planCode  = (string) config('trial.plan_code', 'advance');
        $plan = $db->selectOne("SELECT * FROM subscription_plans WHERE code = :c LIMIT 1", [':c' => $planCode]);
        if (!$plan) {
            flash('error', 'Konfigurasi paket trial tidak ditemukan. Hubungi admin.');
            redirect('/register');
            return;
        }

        $slug = $this->makeSlug($cafeName, $db);

        try {
            $db->beginTransaction();

            $tenantId = $db->insert(
                "INSERT INTO tenants (name, slug, owner_name, owner_email, owner_phone, plan_id, subscription_status, trial_ends_at, is_active)
                 VALUES (:name, :slug, :owner_name, :owner_email, :phone, :plan_id, 'trial', :trial_ends, 1)",
                [
                    ':name'        => $cafeName,
                    ':slug'        => $slug,
                    ':owner_name'  => $ownerName,
                    ':owner_email' => $email,
                    ':phone'       => $phone,
                    ':plan_id'     => (int) $plan['id'],
                    ':trial_ends'  => date('Y-m-d H:i:s', time() + $trialDays * 86400),
                ]
            );

            $db->insert(
                "INSERT INTO users (tenant_id, name, email, password_hash, role, phone, is_active)
                 VALUES (:tenant_id, :name, :email, :hash, 'owner', :phone, 1)",
                [
                    ':tenant_id' => $tenantId,
                    ':name'      => $ownerName,
                    ':email'     => $email,
                    ':hash'      => Security::hashPassword($password),
                    ':phone'     => $phone,
                ]
            );

            $db->commit();
        } catch (PDOException $e) {
            $db->rollBack();
            error_log('Register error: ' . $e->getMessage());
            flash('error', 'Gagal mendaftar. Silakan coba lagi.');
            redirect('/register');
            return;
        }

        clear_old_input();
        flash('success', 'Registrasi berhasil! Trial ' . $trialDays . ' hari paket ' . $plan['name'] . ' aktif. Silakan login.');
        redirect('/login');
    }

    private function makeSlug(string $name, Database $db): string
    {
        $base = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
        if ($base === '') $base = 'cafe';
        $slug = $base;
        $i = 1;
        while ((int) $db->scalar("SELECT COUNT(*) FROM tenants WHERE slug = :s", [':s' => $slug]) > 0) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    // ---------- Login ----------
    public function showLogin(): void
    {
        if (Auth::check()) { redirect('/dashboard'); }
        view('auth.login', ['title' => 'Login'], 'layouts/auth');
    }

    public function login(): void
    {
        $email    = post('email');
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            flash('error', 'Email dan password wajib diisi.');
            redirect('/login');
            return;
        }

        $result = Auth::attempt(
            $email,
            $password,
            (int) config('app.login_max_attempts', 5),
            (int) config('app.login_lockout_seconds', 300)
        );

        if (!$result['success']) {
            flash('error', $result['error'] ?? 'Login gagal.');
            redirect('/login');
            return;
        }

        // Redirect sesuai role
        if (Auth::isSuperadmin()) {
            redirect('/admin/tenants');
        }
        redirect('/dashboard');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/login');
    }
}
