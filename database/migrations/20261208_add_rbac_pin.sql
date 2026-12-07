-- Migrasi: RBAC (Role Permissions) & Staff PIN

ALTER TABLE users ADD COLUMN pin_hash VARCHAR(255) NULL AFTER password_hash;

CREATE TABLE IF NOT EXISTS role_permissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  role VARCHAR(20) NOT NULL,
  permission VARCHAR(50) NOT NULL,
  is_allowed TINYINT(1) DEFAULT 0,
  UNIQUE KEY uk_role_perm (tenant_id, role, permission),
  INDEX idx_rp_tenant (tenant_id),
  CONSTRAINT fk_rp_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default permissions untuk tenant 1 (Kopi Senja)
-- Roles: owner, kasir, barista
INSERT IGNORE INTO role_permissions (tenant_id, role, permission, is_allowed) VALUES
(1, 'owner', 'pos.void', 1), (1, 'owner', 'pos.discount', 1), (1, 'owner', 'pos.reprint', 1), (1, 'owner', 'pos.drawer', 1),
(1, 'kasir', 'pos.void', 0), (1, 'kasir', 'pos.discount', 1), (1, 'kasir', 'pos.reprint', 1), (1, 'kasir', 'pos.drawer', 1),
(1, 'barista', 'pos.void', 0), (1, 'barista', 'pos.discount', 0), (1, 'barista', 'pos.reprint', 1), (1, 'barista', 'pos.drawer', 0);

-- Set default PIN '123456' untuk semua user demo (hash bcrypt)
-- Hash di bawah adalah bcrypt untuk '123456'
UPDATE users SET pin_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' WHERE pin_hash IS NULL;
