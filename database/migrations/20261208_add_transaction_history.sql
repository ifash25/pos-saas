-- Migrasi: Riwayat Transaksi & Void

-- Tambah kolom void pada tabel orders
ALTER TABLE orders 
  ADD COLUMN void_reason VARCHAR(255) NULL AFTER status,
  ADD COLUMN voided_by INT UNSIGNED NULL AFTER void_reason,
  ADD COLUMN voided_at DATETIME NULL AFTER voided_by,
  ADD CONSTRAINT fk_orders_voided_by FOREIGN KEY (voided_by) REFERENCES users(id) ON DELETE SET NULL;

-- Index untuk query riwayat
CREATE INDEX idx_orders_shift ON orders(tenant_id, shift_id, created_at DESC);
CREATE INDEX idx_orders_status ON orders(tenant_id, status);
