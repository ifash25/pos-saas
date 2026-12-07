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
            "SELECT p.id, p.name, p.base_price, p.takeaway_price, p.hpp, p.category_id, p.is_available, p.is_sold_out,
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

        view('cashier.index', [
            'title'             => 'Kasir',
            'shift'             => $shift,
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
