-- ============================================================
-- SaaS POS Cafe & Resto - Database Schema (MariaDB/MySQL)
-- Native PHP 8.2+ MVC, multi-tenant, PDO
-- ============================================================
-- DEMO LOGIN (semua password: "password" â€” ganti setelah login):
--   Superadmin : superadmin@pos.test
--   Owner      : owner@kopisenja.test
--   Kasir      : kasir@kopisenja.test
--   Barista    : barista@kopisenja.test
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------- SaaS CORE ----------
CREATE TABLE subscription_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  duration_days INT NOT NULL DEFAULT 30,
  max_outlets INT NOT NULL DEFAULT 1,
  max_devices INT NOT NULL DEFAULT 1,
  max_users INT NOT NULL DEFAULT 3,
  max_products INT NOT NULL DEFAULT 5000,
  features JSON NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  owner_name VARCHAR(150) NULL,
  owner_email VARCHAR(150) NULL,
  owner_phone VARCHAR(30) NULL,
  address TEXT NULL,
  plan_id INT UNSIGNED NULL,
  subscription_status ENUM('trial','active','expired','suspended') DEFAULT 'trial',
  trial_ends_at DATETIME NULL,
  subscription_ends_at DATETIME NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_tenant_plan FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('superadmin','owner','kasir','barista') NOT NULL DEFAULT 'kasir',
  phone VARCHAR(30) NULL,
  is_active TINYINT(1) DEFAULT 1,
  failed_attempts INT UNSIGNED DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_tenant (tenant_id),
  CONSTRAINT fk_user_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tenant_devices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  device_token CHAR(64) NOT NULL,
  device_name VARCHAR(120) NULL,
  user_agent VARCHAR(255) NULL,
  last_active_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_device_token (device_token),
  INDEX idx_device_tenant (tenant_id),
  CONSTRAINT fk_device_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- OPERATIONAL (TENANT SCOPED) ----------
CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL,
  sort_order INT DEFAULT 0,
  station ENUM('kitchen','bar','none') NOT NULL DEFAULT 'none',
  is_active TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cat_tenant (tenant_id),
  CONSTRAINT fk_cat_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ingredients (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  unit VARCHAR(20) NOT NULL,
  stock_qty DECIMAL(14,3) NOT NULL DEFAULT 0,
  min_stock DECIMAL(14,3) NOT NULL DEFAULT 0,
  cost_per_unit DECIMAL(14,4) NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_ing_tenant (tenant_id),
  CONSTRAINT fk_ing_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  sku VARCHAR(60) NULL,
  description TEXT NULL,
  base_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  takeaway_price DECIMAL(12,2) NULL,
  hpp DECIMAL(12,2) NOT NULL DEFAULT 0,
  image VARCHAR(255) NULL,
  is_available TINYINT(1) DEFAULT 1,
  is_sold_out TINYINT(1) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_prod_tenant (tenant_id),
  INDEX idx_prod_category (category_id),
  CONSTRAINT fk_prod_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_prod_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_variants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL,
  extra_price DECIMAL(12,2) DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1,
  INDEX idx_var_tenant (tenant_id),
  CONSTRAINT fk_var_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_var_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_channels (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  channel ENUM('dine_in','takeaway','gofood','grabfood','shopeefood') NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  is_active TINYINT(1) DEFAULT 1,
  UNIQUE KEY uk_channel (tenant_id, product_id, channel),
  INDEX idx_chan_tenant (tenant_id),
  CONSTRAINT fk_chan_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_chan_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recipes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  variant_id INT UNSIGNED NULL,
  ingredient_id INT UNSIGNED NOT NULL,
  qty DECIMAL(14,3) NOT NULL,
  INDEX idx_rec_tenant (tenant_id),
  CONSTRAINT fk_rec_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_rec_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_rec_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
  CONSTRAINT fk_rec_ingredient FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_movements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  ingredient_id INT UNSIGNED NOT NULL,
  type ENUM('in','out','adjustment') NOT NULL,
  qty DECIMAL(14,3) NOT NULL,
  note VARCHAR(255) NULL,
  user_id INT UNSIGNED NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_sm_tenant (tenant_id),
  CONSTRAINT fk_sm_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_sm_ingredient FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE members (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(150) NULL,
  level ENUM('bronze','silver','gold','platinum') DEFAULT 'bronze',
  points INT UNSIGNED DEFAULT 0,
  total_spent DECIMAL(14,2) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_mem_tenant (tenant_id),
  CONSTRAINT fk_mem_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE promotions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  type ENUM('percent','fixed','bogo') NOT NULL DEFAULT 'percent',
  value DECIMAL(12,2) NOT NULL DEFAULT 0,
  min_purchase DECIMAL(12,2) DEFAULT 0,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_promo_tenant (tenant_id),
  CONSTRAINT fk_promo_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shifts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  opened_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  closed_at DATETIME NULL,
  opening_cash DECIMAL(14,2) DEFAULT 0,
  closing_cash DECIMAL(14,2) NULL,
  expected_cash DECIMAL(14,2) NULL,
  difference DECIMAL(14,2) NULL,
  status ENUM('open','closed') DEFAULT 'open',
  INDEX idx_shift_tenant (tenant_id),
  CONSTRAINT fk_shift_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  order_number VARCHAR(40) NOT NULL,
  shift_id INT UNSIGNED NULL,
  member_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  channel ENUM('dine_in','takeaway','gofood','grabfood','shopeefood','self_order') DEFAULT 'dine_in',
  table_number VARCHAR(20) NULL,
  subtotal DECIMAL(14,2) DEFAULT 0,
  discount DECIMAL(14,2) DEFAULT 0,
  tax DECIMAL(14,2) DEFAULT 0,
  total DECIMAL(14,2) DEFAULT 0,
  payment_method ENUM('cash','qris','debit','transfer') DEFAULT 'cash',
  paid_amount DECIMAL(14,2) DEFAULT 0,
  change_amount DECIMAL(14,2) DEFAULT 0,
  status ENUM('pending','paid','void','held') DEFAULT 'pending',
  notes TEXT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_order_number (tenant_id, order_number),
  INDEX idx_order_tenant (tenant_id),
  CONSTRAINT fk_order_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  variant_id INT UNSIGNED NULL,
  name_snapshot VARCHAR(150) NOT NULL,
  qty INT UNSIGNED NOT NULL DEFAULT 1,
  price DECIMAL(14,2) NOT NULL DEFAULT 0,
  hpp DECIMAL(14,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  note VARCHAR(255) NULL,
  station ENUM('kitchen','bar','none') NOT NULL DEFAULT 'none',
  kds_status ENUM('pending','cooking','done','served') NOT NULL DEFAULT 'pending',
  kds_updated_at DATETIME NULL,
  INDEX idx_oi_tenant (tenant_id),
  INDEX idx_oi_kds (tenant_id, station, kds_status),
  CONSTRAINT fk_oi_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- DEMO SEED DATA
-- ============================================================
INSERT INTO subscription_plans (code, name, price, duration_days, max_outlets, max_devices, max_users, max_products, features) VALUES
('basic', 'Basic', 45000, 30, 1, 1, 3, 5000, JSON_ARRAY('Kasir standar','Multi kasir','Shift & tutup kasir buta','Tahan transaksi','Struk thermal & web','Promo otomatis','Level member')),
('advance', 'Advance', 95000, 30, 1, 2, 5, 1000000, JSON_ARRAY('Semua fitur Basic','2 perangkat aktif','Produk tanpa batas','Self-Order QR meja','KDS Dapur & Bar','Resep & potong stok otomatis','Channel ojol','Struk WhatsApp'));

INSERT INTO tenants (name, slug, owner_name, owner_email, owner_phone, address, plan_id, subscription_status, trial_ends_at) VALUES
('Kopi Senja', 'kopi-senja', 'Budi Santoso', 'owner@kopisenja.test', '081234567890', 'Jl. Contoh No. 1, Jakarta', 2, 'trial', DATE_ADD(NOW(), INTERVAL 14 DAY));

-- bcrypt hash of "password"
INSERT INTO users (tenant_id, name, email, password_hash, role) VALUES
(NULL, 'Superadmin', 'superadmin@pos.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin'),
(1, 'Budi Santoso', 'owner@kopisenja.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner'),
(1, 'Siti Kasir', 'kasir@kopisenja.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir'),
(1, 'Andi Barista', 'barista@kopisenja.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'barista');

INSERT INTO categories (tenant_id, name, sort_order, station) VALUES
(1,'Coffee',1,'bar'),(1,'Non-Coffee',2,'bar'),(1,'Food',3,'kitchen'),(1,'Snack',4,'kitchen');

INSERT INTO ingredients (tenant_id, name, unit, stock_qty, min_stock, cost_per_unit) VALUES
(1,'Biji Kopi Arabika','gram',5000,1000,150.0000),
(1,'Biji Kopi Robusta','gram',3000,800,80.0000),
(1,'Susu UHT','ml',10000,2000,18.0000),
(1,'Gula Aren Cair','ml',2000,500,25.0000),
(1,'Gula Pasir','gram',5000,1000,12.0000),
(1,'Es Batu','pcs',300,100,50.0000),
(1,'Cup Plastik 16oz','pcs',500,100,900.0000),
(1,'Cup Plastik 22oz','pcs',400,100,1100.0000),
(1,'Matcha Powder','gram',500,100,350.0000),
(1,'Coklat Bubuk','gram',800,200,120.0000);

INSERT INTO products (tenant_id, category_id, name, sku, base_price, takeaway_price, hpp, is_available) VALUES
(1,1,'Espresso','ESP-001',18000,20000,4500,1),
(1,1,'Americano','AME-001',22000,24000,5000,1),
(1,1,'Kopi Susu Gula Aren','KSG-001',25000,27000,8000,1),
(1,1,'Cappuccino','CAP-001',28000,30000,9000,1),
(1,1,'Latte','LAT-001',28000,30000,9000,1),
(1,2,'Matcha Latte','MCH-001',30000,32000,11000,1),
(1,2,'Chocolate','CHO-001',26000,28000,8000,1),
(1,3,'Nasi Goreng Kampung','FOD-001',30000,30000,15000,1),
(1,3,'Mie Goreng Spesial','FOD-002',28000,28000,13000,1),
(1,4,'French Fries','SNK-001',20000,20000,8000,1),
(1,4,'Pisang Goreng','SNK-002',15000,15000,5000,1);

INSERT INTO product_variants (tenant_id, product_id, name, extra_price) VALUES
(1,1,'Hot',0),(1,1,'Ice',2000),(1,2,'Hot',0),(1,2,'Ice',2000),
(1,3,'Ice',0),(1,3,'Hot',0),(1,4,'Hot',0),(1,4,'Ice',2000),
(1,5,'Hot',0),(1,5,'Ice',2000),(1,6,'Hot',0),(1,6,'Ice',2000),(1,7,'Hot',0),(1,7,'Ice',2000);

INSERT INTO product_channels (tenant_id, product_id, channel, price) VALUES
(1,3,'gofood',30000),(1,3,'grabfood',30000),(1,3,'shopeefood',29000),
(1,5,'gofood',33000),(1,5,'grabfood',33000),(1,5,'shopeefood',32000),
(1,8,'gofood',35000),(1,8,'grabfood',35000);

INSERT INTO recipes (tenant_id, product_id, ingredient_id, qty) VALUES
(1,3,1,18),(1,3,3,120),(1,3,4,20),(1,3,6,1),(1,3,7,1),
(1,1,1,18),(1,1,7,1),
(1,6,9,15),(1,6,3,150),(1,6,5,15),(1,6,6,1),(1,6,8,1);

INSERT INTO promotions (tenant_id, name, type, value, min_purchase, is_active) VALUES
(1,'Diskon 10% Min 50rb','percent',10,50000,1),
(1,'Potongan Rp 5.000','fixed',5000,30000,1);

INSERT INTO members (tenant_id, name, phone, level, points, total_spent) VALUES
(1,'Rina','081111111111','bronze',50,250000),
(1,'Dodi','082222222222','silver',200,1200000),
(1,'Maya','083333333333','gold',800,5500000);

-- Sample paid orders last 7 days (untuk dashboard)
INSERT INTO orders (tenant_id, order_number, channel, subtotal, discount, tax, total, payment_method, paid_amount, change_amount, status, created_at) VALUES
(1,'INV-DEMO-001','dine_in',55000,0,0,55000,'cash',60000,5000,'paid', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1,'INV-DEMO-002','takeaway',78000,5000,0,73000,'qris',73000,0,'paid', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1,'INV-DEMO-003','gofood',91000,0,0,91000,'transfer',91000,0,'paid', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1,'INV-DEMO-004','dine_in',120000,10000,0,110000,'cash',120000,10000,'paid', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1,'INV-DEMO-005','dine_in',65000,0,0,65000,'qris',65000,0,'paid', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1,'INV-DEMO-006','takeaway',48000,0,0,48000,'cash',50000,2000,'paid', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1,'INV-DEMO-007','dine_in',95000,0,0,95000,'qris',95000,0,'paid', NOW());

INSERT INTO order_items (tenant_id, order_id, product_id, name_snapshot, qty, price, hpp, subtotal) VALUES
(1,1,3,'Kopi Susu Gula Aren',2,25000,8000,50000),
(1,1,10,'French Fries',1,20000,8000,20000),
(1,2,5,'Latte',2,28000,9000,56000),
(1,2,2,'Americano',1,22000,5000,22000),
(1,3,8,'Nasi Goreng Kampung',2,30000,15000,60000),
(1,3,3,'Kopi Susu Gula Aren',1,25000,8000,25000),
(1,4,6,'Matcha Latte',3,30000,11000,90000),
(1,4,9,'Mie Goreng Spesial',1,28000,13000,28000),
(1,5,4,'Cappuccino',2,28000,9000,56000),
(1,6,2,'Americano',2,22000,5000,44000),
(1,7,3,'Kopi Susu Gula Aren',3,25000,8000,75000),
(1,7,10,'French Fries',1,20000,8000,20000);
