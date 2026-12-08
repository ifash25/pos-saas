-- Migrasi: Self-order QR Meja

-- Tabel meja (dining tables)
CREATE TABLE IF NOT EXISTS tables (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  number VARCHAR(20) NOT NULL,
  name VARCHAR(80) NULL,
  capacity INT UNSIGNED DEFAULT 4,
  is_active TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_table_number (tenant_id, number),
  INDEX idx_tables_tenant (tenant_id),
  CONSTRAINT fk_tables_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel QR code untuk setiap meja
CREATE TABLE IF NOT EXISTS table_qr_codes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  table_id INT UNSIGNED NOT NULL,
  token CHAR(64) NOT NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_qr_token (token),
  INDEX idx_qr_table (table_id),
  INDEX idx_qr_tenant (tenant_id),
  CONSTRAINT fk_qr_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_qr_table FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tambah kolom table_id di orders untuk self-order
ALTER TABLE orders
  ADD COLUMN table_id INT UNSIGNED NULL AFTER table_number,
  ADD INDEX idx_orders_table (table_id),
  ADD CONSTRAINT fk_orders_table FOREIGN KEY (table_id) REFERENCES tables(id) ON DELETE SET NULL;

-- Seed demo meja untuk tenant Kopi Senja (tenant_id = 1)
INSERT INTO tables (tenant_id, number, name, capacity) VALUES
(1, '1', 'Meja 1', 4),
(1, '2', 'Meja 2', 4),
(1, '3', 'Meja 3', 2),
(1, '4', 'Meja 4', 6),
(1, '5', 'Meja 5', 2);

-- Generate QR token untuk setiap meja
INSERT INTO table_qr_codes (tenant_id, table_id, token)
SELECT t.id, t.number, SHA2(CONCAT(t.id, '-', RAND(), '-', NOW()), 256)
FROM tables t
WHERE t.tenant_id = 1;
