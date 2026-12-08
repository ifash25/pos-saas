<?php
namespace App\Core;

/**
 * TenantScope: memastikan semua query operasional otomatis difilter tenant_id
 * dari session (BUKAN dari input user). Mencegah IDOR lintas kafe.
 *
 * Cara pakai di model:
 *   $rows = TenantScope::select('products', ['category_id' => 3]);
 *   $row  = TenantScope::findOne('products', 10);
 *   TenantScope::update('products', 10, ['name' => 'X']);
 *   TenantScope::delete('products', 10);
 */
class TenantScope
{
    /** Daftar tabel yang WAJIB tenant-scoped. */
    private const SCOPED_TABLES = [
        'categories', 'ingredients', 'products', 'product_variants',
        'product_channels', 'recipes', 'stock_movements', 'members',
        'promotions', 'shifts', 'orders', 'order_items', 'tenant_devices',
    ];

    /**
     * Override tenant untuk request publik (self-order via QR meja)
     * yang tidak punya session login. Hanya di-set oleh alur tepercaya.
     */
    private static ?int $overrideTenantId = null;

    /** Set tenant context secara eksplisit (mis. self-order publik). */
    public static function setTenant(int $tenantId): void
    {
        if ($tenantId <= 0) {
            throw new \RuntimeException('Tenant id tidak valid.');
        }
        self::$overrideTenantId = $tenantId;
    }

    /** Hapus override tenant (kembali ke session). */
    public static function clearTenant(): void
    {
        self::$overrideTenantId = null;
    }

    /** Ambil tenant_id dari override atau session. Throw jika tidak ada. */
    public static function tenantId(): int
    {
        if (self::$overrideTenantId !== null && self::$overrideTenantId > 0) {
            return self::$overrideTenantId;
        }
        $id = (int) ($_SESSION['tenant_id'] ?? 0);
        if ($id <= 0) {
            throw new \RuntimeException('Tenant context tidak tersedia.');
        }
        return $id;
    }

    public static function hasTenant(): bool
    {
        if (self::$overrideTenantId !== null && self::$overrideTenantId > 0) {
            return true;
        }
        return (int) ($_SESSION['tenant_id'] ?? 0) > 0;
    }

    private static function assertScoped(string $table): void
    {
        if (!in_array($table, self::SCOPED_TABLES, true)) {
            throw new \InvalidArgumentException("Tabel '$table' bukan tenant-scoped atau belum terdaftar.");
        }
    }

    /**
     * SELECT dengan filter tenant_id otomatis.
     * @param string $table
     * @param array  $where  assoc [col => value] (AND)
     * @param string $orderBy contoh 'created_at DESC'
     * @param int|null $limit
     */
    public static function select(string $table, array $where = [], string $orderBy = '', ?int $limit = null): array
    {
        self::assertScoped($table);
        $db = Database::getInstance();
        $tid = self::tenantId();

        $sql = "SELECT * FROM `$table` WHERE tenant_id = :tid";
        $params = [':tid' => $tid];

        foreach ($where as $col => $val) {
            $sql .= " AND `$col` = :w_$col";
            $params[":w_$col"] = $val;
        }

        if ($orderBy !== '') {
            // whitelist-ish: hanya izinkan karakter aman
            if (preg_match('/^[A-Za-z0-9_ ,.]+$/', $orderBy)) {
                $sql .= " ORDER BY $orderBy";
            }
        }
        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT " . (int) $limit;
        }

        return $db->select($sql, $params);
    }

    /** SELECT satu baris berdasarkan id (tenant-scoped). */
    public static function findOne(string $table, int $id): ?array
    {
        self::assertScoped($table);
        $db = Database::getInstance();
        return $db->selectOne(
            "SELECT * FROM `$table` WHERE tenant_id = :tid AND id = :id LIMIT 1",
            [':tid' => self::tenantId(), ':id' => $id]
        );
    }

    /** INSERT otomatis menambahkan tenant_id ke data. */
    public static function insert(string $table, array $data): int
    {
        self::assertScoped($table);
        $data['tenant_id'] = self::tenantId();
        $db = Database::getInstance();

        $cols = array_keys($data);
        $placeholders = array_map(fn($c) => ":$c", $cols);
        $sql = "INSERT INTO `$table` (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', $placeholders) . ")";

        $params = [];
        foreach ($data as $k => $v) $params[":$k"] = $v;

        return $db->insert($sql, $params);
    }

    /** UPDATE by id, tenant-scoped. Return affected rows. */
    public static function update(string $table, int $id, array $data): int
    {
        self::assertScoped($table);
        unset($data['tenant_id'], $data['id']);
        if (empty($data)) return 0;

        $db = Database::getInstance();
        $sets = [];
        $params = [':tid' => self::tenantId(), ':id' => $id];
        foreach ($data as $k => $v) {
            $sets[] = "`$k` = :s_$k";
            $params[":s_$k"] = $v;
        }
        $sql = "UPDATE `$table` SET " . implode(',', $sets) . " WHERE tenant_id = :tid AND id = :id";
        return $db->execute($sql, $params);
    }

    /** DELETE by id, tenant-scoped. Return affected rows. */
    public static function delete(string $table, int $id): int
    {
        self::assertScoped($table);
        $db = Database::getInstance();
        return $db->execute(
            "DELETE FROM `$table` WHERE tenant_id = :tid AND id = :id",
            [':tid' => self::tenantId(), ':id' => $id]
        );
    }

    /** COUNT tenant-scoped. */
    public static function count(string $table, array $where = []): int
    {
        self::assertScoped($table);
        $db = Database::getInstance();
        $tid = self::tenantId();
        $sql = "SELECT COUNT(*) FROM `$table` WHERE tenant_id = :tid";
        $params = [':tid' => $tid];
        foreach ($where as $col => $val) {
            $sql .= " AND `$col` = :w_$col";
            $params[":w_$col"] = $val;
        }
        return (int) $db->scalar($sql, $params);
    }
}
