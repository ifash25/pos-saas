-- Migrasi: tambah dukungan KDS (station & status per item)
-- Aman dijalankan sekali pada DB yang sudah ada.

ALTER TABLE categories
  ADD COLUMN station ENUM('kitchen','bar','none') NOT NULL DEFAULT 'none' AFTER sort_order;

ALTER TABLE order_items
  ADD COLUMN station ENUM('kitchen','bar','none') NOT NULL DEFAULT 'none' AFTER note,
  ADD COLUMN kds_status ENUM('pending','cooking','done','served') NOT NULL DEFAULT 'pending' AFTER station,
  ADD COLUMN kds_updated_at DATETIME NULL AFTER kds_status,
  ADD INDEX idx_oi_kds (tenant_id, station, kds_status);

-- Set stasiun kategori tenant demo
UPDATE categories SET station = 'bar'     WHERE tenant_id = 1 AND name IN ('Coffee','Non-Coffee');
UPDATE categories SET station = 'kitchen' WHERE tenant_id = 1 AND name IN ('Food','Snack');
