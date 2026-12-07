# KopiPOS SaaS - POS Cafe & Resto Multi-Tenant

Aplikasi Point of Sale SaaS untuk Cafe & Resto, multi-tenant, dibangun dengan **Native PHP 8.2+ (MVC tanpa framework)**, **MariaDB/MySQL (PDO)**, **Tailwind CSS (CDN)** + **Alpine.js**.

## Fitur Tahap 1
- Landing page SaaS + Registrasi tenant (trial 14 hari paket Advance)
- Login multi-role: `superadmin`, `owner`, `kasir`, `barista`
- Dashboard owner: omzet hari ini, HPP, laba kotor, grafik 7 hari, peringatan stok menipis, status kuota paket
- Manajemen Bahan Baku (CRUD) + harga per satuan
- Manajemen Produk, Kategori, Harga dine-in/take-away, status Ready/Sold Out
- Manajemen Resep (BOM) -> HPP produk dihitung otomatis dari resep
- Panel Superadmin: kelola tenant, aktivasi/perpanjangan, suspend
- Modul Kasir & Transaksi:
  - Buka/tutup shift + tutup kasir buta (hitung selisih uang fisik)
  - POS UI responsif (Alpine.js): grid produk, keranjang, promo, channel, metode bayar
  - Checkout atomik: potong stok bahan baku dari resep + catat stock_movements
  - Poin & total belanja member otomatis (1 poin / Rp 10.000)
  - Struk thermal/web (58mm, print-ready)
- KDS (Kitchen Display System) Dapur & Bar:
  - Set stasiun per kategori (Dapur / Bar)
  - Layar KDS realtime (polling 5 detik) dengan tombol Mulai -> Selesai
  - Item otomatis ter-assign stasiun saat checkout
  - Gate paket: fitur KDS hanya untuk paket Advance (FeatureMiddleware)
- Manajemen Kategori (CRUD) + pengaturan stasiun produksi

## Keamanan
- **Strict Tenant Isolation** via `app/Core/TenantScope.php` (semua query operasional auto-filter `tenant_id` dari session)
- PDO Prepared Statements murni (`ATTR_EMULATE_PREPARES => false`)
- Helper `e()` (`htmlspecialchars`) wajib di Views (anti-XSS)
- CSRF token `random_bytes(32)` + `hash_equals()` di semua POST (`CsrfMiddleware`)
- Session `HttpOnly`, `SameSite=Strict`, `session_regenerate_id(true)` saat login
- Brute-force lockout: 5 percobaan gagal -> terkunci 300 detik
- Feature & subscription gating (`SubscriptionMiddleware`, `FeatureMiddleware`) untuk fitur per paket (mis. KDS = Advance)

## Struktur
```
public/            # DocumentRoot (index.php, .htaccess, assets/)
app/
  Core/            # Database, Router, Auth, TenantScope, Security
  Middleware/      # AuthMiddleware, SubscriptionMiddleware, CsrfMiddleware, FeatureMiddleware
  Controllers/     # Auth, Landing, Dashboard, Ingredient, Product, Recipe, Superadmin
  Views/           # layouts, landing, auth, dashboard, ingredients, products, recipes, tenants, errors
  bootstrap.php    # autoloader + helper global (e(), view(), csrf_field(), rupiah(), dll)
  routes.php
config/database.php
database/schema.sql  # skema + seed demo (tenant Kopi Senja + menu kopi & bahan)
scripts/            # tool uji (lint, koneksi DB, smoke test, isolasi tenant, CSRF, lockout)
```

## Instalasi (Laragon)
1. Copy folder ini ke `D:\laragon\www\pos`.
2. Buat database (mis. `pos_saas`) di phpMyAdmin/CLI, lalu import:
   ```
   mysql -u root pos_saas < database/schema.sql
   ```
   atau import `database/schema.sql` via phpMyAdmin.
3. Sesuaikan kredensial di `config/database.php` (atau set env `DB_HOST/DB_NAME/DB_USER/DB_PASS`).
4. Arahkan **DocumentRoot** ke folder `public/` (disarankan) atau akses via `http://pos.test` dengan `.htaccess` root yang sudah disediakan.
5. Buka `http://pos.test/`.

## Akun Demo (password: `password`)
| Role        | Email                    |
|-------------|--------------------------|
| Superadmin  | superadmin@pos.test      |
| Owner       | owner@kopisenja.test     |
| Kasir       | kasir@kopisenja.test     |
| Barista     | barista@kopisenja.test   |

> Segera ganti password demo setelah login pertama.

## Environment Variables (opsional, untuk VPS)
```
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=pos_saas
DB_USER=pos_user
DB_PASS=secret
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pos.example.com
```

## Uji (dev)
```
php scripts/check_db.php          # cek koneksi & tabel
php scripts/check_seed.php        # cek data seed
php scripts/smoke.php /           # render 1 halaman
php scripts/test_render.php /products owner
php scripts/test_idor.php         # uji isolasi tenant
php scripts/test_lockout.php      # uji brute-force lockout
php scripts/test_csrf.php without # uji CSRF (harus 419)
php scripts/test_cashier.php      # uji alur kasir end-to-end (shift + checkout + potong stok)
php scripts/test_receipt.php      # uji render struk
php scripts/migrate_kds.php       # migrasi kolom KDS (idempotent)
php scripts/test_kds.php          # uji alur KDS (station + status)
php scripts/test_kds_gate2.php    # uji gate fitur paket
php scripts/test_lockout.php      # uji brute-force lockout
```

## VPS Linux (Apache2)
- `a2enmod rewrite headers`, set `DocumentRoot /var/www/pos/public`, `AllowOverride All`.
- Pastikan ekstensi PHP: `pdo_mysql`, `mbstring`, `json`.
- Ganti password demo, set `APP_DEBUG=false`.

## Tahap Selanjutnya (belum termasuk)
Self-order QR meja, input order channel ojol, struk WhatsApp, manajemen member & promo aplikatif, device token binding.
