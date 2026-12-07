<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\TenantScope;
use App\Core\Security;

class PermissionController
{
    private const ROLES = ['owner', 'kasir', 'barista'];
    private const PERMISSIONS = [
        'pos.void'     => 'Void / Batalkan Pesanan',
        'pos.discount' => 'Berikan Diskon Manual',
        'pos.reprint'  => 'Cetak Ulang Struk',
        'pos.drawer'   => 'Buka Laci Kasir',
    ];

    public function index(): void
    {
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();

        // Ambil semua permission yang ada di DB
        $rows = $db->select("SELECT role, permission, is_allowed FROM role_permissions WHERE tenant_id = :t", [':t' => $tid]);
        
        // Format ke array 2D [role][permission] = bool
        $matrix = [];
        foreach (self::ROLES as $r) {
            foreach (self::PERMISSIONS as $p => $label) {
                $matrix[$r][$p] = ($r === 'owner'); // default owner true
            }
        }
        foreach ($rows as $row) {
            if (isset($matrix[$row['role']][$row['permission']])) {
                $matrix[$row['role']][$row['permission']] = (bool) $row['is_allowed'];
            }
        }

        // Ambil daftar staf (user) untuk manajemen PIN
        $users = $db->select("SELECT id, name, email, role, pin_hash FROM users WHERE tenant_id = :t ORDER BY name ASC", [':t' => $tid]);

        view('settings.permissions', [
            'title'       => 'Hak Akses & PIN Staf',
            'matrix'      => $matrix,
            'roles'       => self::ROLES,
            'permissions' => self::PERMISSIONS,
            'users'       => $users,
        ]);
    }

    public function updatePermissions(): void
    {
        $tid = TenantScope::tenantId();
        $db = Database::getInstance();

        foreach (self::ROLES as $role) {
            foreach (self::PERMISSIONS as $perm => $label) {
                // Form mengirim input: perm[role][permission] = 1 (jika dicentang)
                $isAllowed = isset($_POST['perm'][$role][$perm]) ? 1 : 0;
                
                // Update atau insert
                $existing = $db->scalar("SELECT id FROM role_permissions WHERE tenant_id=:t AND role=:r AND permission=:p", [':t'=>$tid, ':r'=>$role, ':p'=>$perm]);
                if ($existing) {
                    $db->execute("UPDATE role_permissions SET is_allowed=:a WHERE id=:id", [':a'=>$isAllowed, ':id'=>$existing]);
                } else {
                    $db->execute("INSERT INTO role_permissions (tenant_id, role, permission, is_allowed) VALUES (:t,:r,:p,:a)", [':t'=>$tid, ':r'=>$role, ':p'=>$perm, ':a'=>$isAllowed]);
                }
            }
        }
        flash('success', 'Pengaturan hak akses berhasil disimpan.');
        redirect('/settings/permissions');
    }

    public function updatePin(string $id): void
    {
        $tid = TenantScope::tenantId();
        $userId = (int) $id;
        $pin = post('pin');

        $db = Database::getInstance();
        // Pastikan user milik tenant ini
        $user = $db->selectOne("SELECT id FROM users WHERE id=:id AND tenant_id=:t", [':id'=>$userId, ':t'=>$tid]);
        if (!$user) { flash('error', 'User tidak ditemukan.'); redirect('/settings/permissions'); return; }

        if (!preg_match('/^\d{4,6}$/', $pin)) {
            flash('error', 'PIN harus berupa 4-6 angka.');
            redirect('/settings/permissions');
            return;
        }

        $hash = Security::hashPassword($pin);
        $db->execute("UPDATE users SET pin_hash=:h WHERE id=:id AND tenant_id=:t", [':h'=>$hash, ':id'=>$userId, ':t'=>$tid]);
        flash('success', "PIN untuk staf berhasil diperbarui.");
        redirect('/settings/permissions');
    }
}
