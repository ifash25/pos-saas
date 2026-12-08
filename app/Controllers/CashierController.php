<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\OrderService;
use App\Core\TenantScope;
use RuntimeException;

class CashierController
{
    /** Halaman POS: daftar produk, keranjang, promo, member. */
    public function index(): void
    {
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();
        $userId = (int) Auth::user()['id'];

        // Wajib ada shift terbuka
        $shift = $db->selectOne(
            "SELECT * FROM shifts WHERE tenant_id = :t AND user_id = :u AND status = 'open' ORDER BY id DESC LIMIT 1",
            [':t' => $tid, ':u' => $userId]
        );
        if (!$shift) {
            flash('error', 'Buka shift terlebih dahulu sebelum mulai transaksi.');
            redirect('/shift');
            return;
        }

        $categories = TenantScope::select('categories', ['is_active' => 1], 'sort_order ASC, name ASC');
        $products = $db->select(
            "SELECT p.id, p.name, p.base_price, p.takeaway_price, p.hpp, p.category_id, p.is_available, p.is_sold_out, p.image,
                    c.name AS category_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id AND c.tenant_id = p.tenant_id
             WHERE p.tenant_id = :t AND p.is_available = 1
             ORDER BY c.sort_order ASC, p.name ASC",
            [':t' => $tid]
        );
        $variants = $db->select(
            "SELECT id, product_id, name, extra_price FROM product_variants
             WHERE tenant_id = :t AND is_active = 1 ORDER BY id ASC",
            [':t' => $tid]
        );
        $promotions = TenantScope::select('promotions', ['is_active' => 1]);
        $members = TenantScope::select('members', [], 'name ASC');

        // Kelompokkan varian per produk untuk JS
        $variantsByProduct = [];
        foreach ($variants as $v) {
            $variantsByProduct[(int) $v['product_id']][] = [
                'id' => (int) $v['id'],
                'name' => $v['name'],
                'extra_price' => (float) $v['extra_price'],
            ];
        }

        $tenant = $db->selectOne("SELECT name FROM tenants WHERE id = :t", [':t' => $tid]);
        if ($tenant) {
            $tenant['tax_rate'] = 10; // Default PB1 10%
        }

        view('cashier.index', [
            'title'             => 'Kasir',
            'shift'             => $shift,
            'tenant'            => $tenant,
            'categories'        => $categories,
            'products'          => $products,
            'variantsByProduct' => $variantsByProduct,
            'promotions'        => $promotions,
            'members'           => $members,
            'csrfToken'         => \App\Core\Security::csrfToken(),
        ], 'layouts/cashier');
    }

    /** Proses checkout (AJAX POST). Return JSON. */
    public function checkout(): void
    {
        header('Content-Type: application/json');

        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '[]', true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Payload tidak valid.']);
            return;
        }

        // CSRF via header X-CSRF-Token
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_csrf'] ?? null);
        if (!\App\Core\Security::validateCsrf($token)) {
            http_response_code(419);
            echo json_encode(['success' => false, 'error' => 'Token CSRF tidak valid. Refresh halaman.']);
            return;
        }

        try {
            $result = OrderService::checkout($payload);
            echo json_encode(['success' => true, 'order' => $result]);
        } catch (RuntimeException $e) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            error_log('Checkout error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Terjadi kesalahan server.']);
        }
    }

    /** API: Daftar transaksi shift aktif (JSON). */
    public function transactions(): void
    {
        header('Content-Type: application/json');

        $db = Database::getInstance();
        $tid = TenantScope::tenantId();
        $userId = (int) Auth::user()['id'];

        // Ambil shift aktif
        $shift = $db->selectOne(
            "SELECT id FROM shifts WHERE tenant_id = :t AND user_id = :u AND status = 'open' ORDER BY id DESC LIMIT 1",
            [':t' => $tid, ':u' => $userId]
        );
        if (!$shift) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Tidak ada shift aktif.']);
            return;
        }

        // Query transaksi shift aktif, urut terbaru
        $orders = $db->select(
            "SELECT o.id, o.order_number, o.channel, o.payment_method, o.subtotal, o.discount, o.total,
                    o.paid_amount, o.change_amount, o.status, o.void_reason, o.voided_at,
                    o.created_at, u.name AS cashier_name
             FROM orders o
             LEFT JOIN users u ON u.id = o.user_id AND u.tenant_id = o.tenant_id
             WHERE o.tenant_id = :t AND o.shift_id = :s
             ORDER BY o.id DESC",
            [':t' => $tid, ':s' => (int) $shift['id']]
        );

        echo json_encode(['success' => true, 'orders' => $orders]);
    }

    /** API: Detail transaksi + items (JSON). */
    public function transactionDetail(string $id): void
    {
        header('Content-Type: application/json');

        $db = Database::getInstance();
        $tid = TenantScope::tenantId();
        $orderId = (int) $id;

        $order = $db->selectOne(
            "SELECT o.*, u.name AS cashier_name, m.name AS member_name
             FROM orders o
             LEFT JOIN users u ON u.id = o.user_id AND u.tenant_id = o.tenant_id
             LEFT JOIN members m ON m.id = o.member_id AND m.tenant_id = o.tenant_id
             WHERE o.tenant_id = :t AND o.id = :id LIMIT 1",
            [':t' => $tid, ':id' => $orderId]
        );
        if (!$order) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Transaksi tidak ditemukan.']);
            return;
        }

        $items = $db->select(
            "SELECT * FROM order_items WHERE tenant_id = :t AND order_id = :o ORDER BY id ASC",
            [':t' => $tid, ':o' => $orderId]
        );

        echo json_encode(['success' => true, 'order' => $order, 'items' => $items]);
    }

    /** API: Bayar transaksi pending (mis. self-order) (JSON). */
    public function payPending(): void
    {
        header('Content-Type: application/json');

        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '{}', true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Payload tidak valid.']);
            return;
        }

        // CSRF via header
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!\App\Core\Security::validateCsrf($token)) {
            http_response_code(419);
            echo json_encode(['success' => false, 'error' => 'Token CSRF tidak valid.']);
            return;
        }

        $orderId = (int) ($payload['order_id'] ?? 0);
        $paymentMethod = (string) ($payload['payment_method'] ?? 'cash');
        $paidAmount = (float) ($payload['paid_amount'] ?? 0);

        if ($orderId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Order ID wajib diisi.']);
            return;
        }

        try {
            $result = OrderService::payPending($orderId, $paymentMethod, $paidAmount);
            echo json_encode(['success' => true, 'order' => $result]);
        } catch (RuntimeException $e) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            error_log('Pay pending error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Terjadi kesalahan server.']);
        }
    }

    /** API: Void transaksi dengan verifikasi PIN (JSON). */
    public function voidTransaction(): void
    {
        header('Content-Type: application/json');

        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '{}', true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Payload tidak valid.']);
            return;
        }

        // CSRF via header
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!\App\Core\Security::validateCsrf($token)) {
            http_response_code(419);
            echo json_encode(['success' => false, 'error' => 'Token CSRF tidak valid.']);
            return;
        }

        $orderId = (int) ($payload['order_id'] ?? 0);
        $pin = (string) ($payload['pin'] ?? '');
        $reason = mb_substr((string) ($payload['reason'] ?? ''), 0, 250);

        if ($orderId <= 0 || $pin === '' || $reason === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Order ID, PIN, dan alasan wajib diisi.']);
            return;
        }

        $db = Database::getInstance();
        $tid = TenantScope::tenantId();
        $currentUserId = (int) Auth::user()['id'];

        try {
            $db->beginTransaction();

            // Ambil order dengan lock
            $order = $db->selectOne(
                "SELECT * FROM orders WHERE id = :id AND tenant_id = :t FOR UPDATE",
                [':id' => $orderId, ':t' => $tid]
            );
            if (!$order) {
                $db->rollBack();
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Transaksi tidak ditemukan.']);
                return;
            }
            if ($order['status'] !== 'paid') {
                $db->rollBack();
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Hanya transaksi berstatus paid yang bisa di-void.']);
                return;
            }

            // Verifikasi PIN: cari user di tenant ini yang punya PIN dan role-nya boleh pos.void
            $authenticators = $db->select(
                "SELECT u.id, u.pin_hash, u.name, rp.is_allowed
                 FROM users u
                 INNER JOIN role_permissions rp ON rp.tenant_id = u.tenant_id AND rp.role = u.role AND rp.permission = 'pos.void'
                 WHERE u.tenant_id = :t AND u.pin_hash IS NOT NULL AND rp.is_allowed = 1",
                [':t' => $tid]
            );

            $authorizedUser = null;
            foreach ($authenticators as $au) {
                if (password_verify($pin, $au['pin_hash'])) {
                    $authorizedUser = $au;
                    break;
                }
            }

            if (!$authorizedUser) {
                $db->rollBack();
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'PIN tidak valid atau tidak memiliki wewenang void.']);
                return;
            }

            // Kembalikan stok bahan baku
            $items = $db->select(
                "SELECT * FROM order_items WHERE order_id = :o AND tenant_id = :t",
                [':o' => $orderId, ':t' => $tid]
            );
            foreach ($items as $item) {
                $recipes = $db->select(
                    "SELECT ingredient_id, qty FROM recipes
                     WHERE tenant_id = :t AND product_id = :p
                       AND (variant_id IS NULL OR variant_id = :v)",
                    [':t' => $tid, ':p' => (int) $item['product_id'], ':v' => (int) ($item['variant_id'] ?? 0)]
                );
                foreach ($recipes as $rec) {
                    $restore = (float) $rec['qty'] * (int) $item['qty'];
                    if ($restore <= 0) continue;
                    $db->execute(
                        "UPDATE ingredients SET stock_qty = stock_qty + :q WHERE id = :id AND tenant_id = :t",
                        [':q' => $restore, ':id' => (int) $rec['ingredient_id'], ':t' => $tid]
                    );
                    $db->execute(
                        "INSERT INTO stock_movements (tenant_id, ingredient_id, type, qty, note, user_id)
                         VALUES (:t, :i, 'in', :q, :note, :u)",
                        [
                            ':t' => $tid,
                            ':i' => (int) $rec['ingredient_id'],
                            ':q' => $restore,
                            ':note' => 'Void order ' . $order['order_number'],
                            ':u' => $authorizedUser['id'],
                        ]
                    );
                }
            }

            // Update status order jadi void
            $db->execute(
                "UPDATE orders SET status = 'void', void_reason = :r, voided_by = :u, voided_at = NOW()
                 WHERE id = :id AND tenant_id = :t",
                [':r' => $reason, ':u' => $authorizedUser['id'], ':id' => $orderId, ':t' => $tid]
            );

            $db->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Transaksi berhasil di-void.',
                'voided_by' => $authorizedUser['name'],
            ]);
        } catch (\Throwable $e) {
            $db->rollBack();
            error_log('Void error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Gagal memproses void.']);
        }
    }

    /** Halaman struk thermal/web untuk order tertentu. */
    public function receipt(string $id): void
    {
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();
        $orderId = (int) $id;

        $order = $db->selectOne(
            "SELECT o.*, u.name AS cashier_name, m.name AS member_name
             FROM orders o
             LEFT JOIN users u ON u.id = o.user_id AND u.tenant_id = o.tenant_id
             LEFT JOIN members m ON m.id = o.member_id AND m.tenant_id = o.tenant_id
             WHERE o.tenant_id = :t AND o.id = :id LIMIT 1",
            [':t' => $tid, ':id' => $orderId]
        );
        if (!$order) {
            flash('error', 'Transaksi tidak ditemukan.');
            redirect('/cashier');
            return;
        }

        $items = $db->select(
            "SELECT * FROM order_items WHERE tenant_id = :t AND order_id = :o ORDER BY id ASC",
            [':t' => $tid, ':o' => $orderId]
        );

        $tenant = $db->selectOne("SELECT name, address FROM tenants WHERE id = :t", [':t' => $tid]);

        view('cashier.receipt', [
            'title' => 'Struk ' . $order['order_number'],
            'order' => $order,
            'items' => $items,
            'tenant'=> $tenant,
        ], 'layouts/blank');
    }
}
