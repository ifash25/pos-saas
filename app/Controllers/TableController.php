<?php
namespace App\Controllers;

use App\Core\Database;

/**
 * Kelola meja (dining tables) & QR self-order.
 */
class TableController
{
    private function db(): Database
    {
        return Database::getInstance();
    }

    private function tenantId(): int
    {
        return (int) ($_SESSION['tenant_id'] ?? 0);
    }

    /** Daftar meja + status QR. */
    public function index(): void
    {
        $db = $this->db();
        $tid = $this->tenantId();
        $tables = $db->select(
            "SELECT t.*, q.token AS qr_token, q.is_active AS qr_active
             FROM tables t
             LEFT JOIN table_qr_codes q ON q.table_id = t.id AND q.is_active = 1
             WHERE t.tenant_id = :t
             ORDER BY CAST(t.number AS UNSIGNED), t.number",
            [':t' => $tid]
        );
        view('tables.index', ['title' => 'Meja & QR', 'tables' => $tables]);
    }

    /** Tambah meja baru + generate QR. */
    public function store(): void
    {
        $db = $this->db();
        $tid = $this->tenantId();

        $number = post('number');
        $name = post('name');
        $capacity = (int) post('capacity', '4');

        if ($number === '') {
            flash('error', 'Nomor meja wajib diisi.');
            set_old_input($_POST);
            redirect('/tables');
            return;
        }
        if ($capacity < 1) $capacity = 1;

        $exists = (int) $db->scalar(
            "SELECT COUNT(*) FROM tables WHERE tenant_id = :t AND number = :n",
            [':t' => $tid, ':n' => $number]
        );
        if ($exists > 0) {
            flash('error', 'Nomor meja sudah ada.');
            set_old_input($_POST);
            redirect('/tables');
            return;
        }

        try {
            $db->beginTransaction();
            $tableId = $db->insert(
                "INSERT INTO tables (tenant_id, number, name, capacity, is_active) VALUES (:t, :n, :name, :cap, 1)",
                [':t' => $tid, ':n' => $number, ':name' => $name !== '' ? $name : null, ':cap' => $capacity]
            );
            $this->createQr($db, $tid, $tableId);
            $db->commit();
            flash('success', 'Meja "' . $number . '" ditambahkan & QR dibuat.');
            clear_old_input();
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log('Tambah meja error: ' . $e->getMessage());
            flash('error', 'Gagal menambah meja. Silakan coba lagi.');
            set_old_input($_POST);
        }
        redirect('/tables');
    }

    /** Update data meja. */
    public function update(string $id): void
    {
        $db = $this->db();
        $tid = $this->tenantId();
        $tableId = (int) $id;

        $table = $db->selectOne(
            "SELECT * FROM tables WHERE id = :id AND tenant_id = :t LIMIT 1",
            [':id' => $tableId, ':t' => $tid]
        );
        if (!$table) {
            flash('error', 'Meja tidak ditemukan.');
            redirect('/tables');
            return;
        }

        $number = post('number');
        $name = post('name');
        $capacity = (int) post('capacity', '4');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($number === '') {
            flash('error', 'Nomor meja wajib diisi.');
            redirect('/tables');
            return;
        }
        if ($capacity < 1) $capacity = 1;

        $exists = (int) $db->scalar(
            "SELECT COUNT(*) FROM tables WHERE tenant_id = :t AND number = :n AND id <> :id",
            [':t' => $tid, ':n' => $number, ':id' => $tableId]
        );
        if ($exists > 0) {
            flash('error', 'Nomor meja sudah dipakai meja lain.');
            redirect('/tables');
            return;
        }

        $db->execute(
            "UPDATE tables SET number = :n, name = :name, capacity = :cap, is_active = :a WHERE id = :id AND tenant_id = :t",
            [
                ':n' => $number,
                ':name' => $name !== '' ? $name : null,
                ':cap' => $capacity,
                ':a' => $isActive,
                ':id' => $tableId,
                ':t' => $tid,
            ]
        );
        flash('success', 'Meja diperbarui.');
        redirect('/tables');
    }

    /** Hapus meja (QR ikut terhapus; order lama table_id jadi NULL). */
    public function destroy(string $id): void
    {
        $db = $this->db();
        $tid = $this->tenantId();
        $affected = $db->execute(
            "DELETE FROM tables WHERE id = :id AND tenant_id = :t",
            [':id' => (int) $id, ':t' => $tid]
        );
        flash($affected ? 'success' : 'error', $affected ? 'Meja dihapus.' : 'Meja tidak ditemukan.');
        redirect('/tables');
    }

    /** Regenerate token QR untuk satu meja. */
    public function regenerateQr(string $id): void
    {
        $db = $this->db();
        $tid = $this->tenantId();
        $tableId = (int) $id;

        $table = $db->selectOne(
            "SELECT id FROM tables WHERE id = :id AND tenant_id = :t LIMIT 1",
            [':id' => $tableId, ':t' => $tid]
        );
        if (!$table) {
            flash('error', 'Meja tidak ditemukan.');
            redirect('/tables');
            return;
        }

        try {
            $db->beginTransaction();
            $db->execute(
                "UPDATE table_qr_codes SET is_active = 0 WHERE table_id = :tbl AND tenant_id = :t",
                [':tbl' => $tableId, ':t' => $tid]
            );
            $this->createQr($db, $tid, $tableId);
            $db->commit();
            flash('success', 'QR berhasil diperbarui. QR lama tidak berlaku lagi.');
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log('Regenerate QR error: ' . $e->getMessage());
            flash('error', 'Gagal memperbarui QR.');
        }
        redirect('/tables');
    }

    /** Halaman cetak QR untuk semua meja. */
    public function qrAll(): void
    {
        $db = $this->db();
        $tid = $this->tenantId();
        $tables = $db->select(
            "SELECT t.id, t.number, t.name, q.token
             FROM tables t
             INNER JOIN table_qr_codes q ON q.table_id = t.id AND q.is_active = 1
             WHERE t.tenant_id = :t AND t.is_active = 1
             ORDER BY CAST(t.number AS UNSIGNED), t.number",
            [':t' => $tid]
        );
        view('tables.qr', [
            'title' => 'Cetak QR Meja',
            'tables' => $tables,
            'single' => false,
        ], null);
    }

    /** Halaman cetak QR untuk satu meja. */
    public function qrTable(string $id): void
    {
        $db = $this->db();
        $tid = $this->tenantId();
        $table = $db->selectOne(
            "SELECT t.id, t.number, t.name, q.token
             FROM tables t
             INNER JOIN table_qr_codes q ON q.table_id = t.id AND q.is_active = 1
             WHERE t.id = :id AND t.tenant_id = :t LIMIT 1",
            [':id' => (int) $id, ':t' => $tid]
        );
        if (!$table) {
            flash('error', 'Meja atau QR tidak ditemukan.');
            redirect('/tables');
            return;
        }
        view('tables.qr', [
            'title' => 'QR Meja ' . $table['number'],
            'tables' => [$table],
            'single' => true,
        ], null);
    }

    /** Buat token QR baru untuk meja. */
    private function createQr(Database $db, int $tid, int $tableId): string
    {
        $token = hash('sha256', $tableId . '-' . bin2hex(random_bytes(16)) . '-' . microtime(true));
        $db->insert(
            "INSERT INTO table_qr_codes (tenant_id, table_id, token, is_active) VALUES (:t, :tbl, :tok, 1)",
            [':t' => $tid, ':tbl' => $tableId, ':tok' => $token]
        );
        return $token;
    }
}
