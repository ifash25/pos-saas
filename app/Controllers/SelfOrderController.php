<?php
namespace App\Controllers;

use App\Core\Database;
use App\Core\Security;
use App\Core\OrderService;
use RuntimeException;

/**
 * Self-order QR Meja - Halaman publik untuk pelanggan.
 * Tidak perlu login, cukup scan QR di meja.
 */
class SelfOrderController
{
    /** Halaman menu self-order (public). */
    public function menu(string $token): void
    {
        $db = Database::getInstance();

        // Validasi token QR
        $qr = $db->selectOne(
            "SELECT q.*, t.id AS table_id, t.number AS table_number, t.name AS table_name,
                    tn.id AS tenant_id, tn.name AS tenant_name, tn.address AS tenant_address,
                    tn.slug AS tenant_slug
             FROM table_qr_codes q
             INNER JOIN tables t ON t.id = q.table_id
             INNER JOIN tenants tn ON tn.id = t.tenant_id
             WHERE q.token = :tok AND q.is_active = 1 AND t.is_active = 1 AND tn.is_active = 1
             LIMIT 1",
            [':tok' => $token]
        );

        if (!$qr) {
            http_response_code(404);
            view('self_order.invalid', [
                'title' => 'QR Tidak Valid',
            ], 'layouts/blank');
            return;
        }

        // Cek subscription aktif (trial/active)
        if (!in_array($qr['tenant_subscription_status'] ?? '', ['trial', 'active'])) {
            // Fallback: ambil dari tenant langsung
            $tenant = $db->selectOne(
                "SELECT subscription_status FROM tenants WHERE id = :id",
                [':id' => (int) $qr['tenant_id']]
            );
            if (!$tenant || !in_array($tenant['subscription_status'], ['trial', 'active'])) {
                http_response_code(403);
                view('self_order.closed', [
                    'title' => 'Tutup',
                    'tenant_name' => $qr['tenant_name'],
                ], 'layouts/blank');
                return;
            }
        }

        // Set tenant scope untuk query berikutnya
        \App\Core\TenantScope::setTenant((int) $qr['tenant_id']);

        // Ambil produk yang tersedia (hanya yang is_available = 1 dan is_sold_out = 0)
        $categories = $db->select(
            "SELECT * FROM categories WHERE tenant_id = :t AND is_active = 1 ORDER BY sort_order ASC, name ASC",
            [':t' => (int) $qr['tenant_id']]
        );

        $products = $db->select(
            "SELECT p.id, p.name, p.base_price, p.description, p.image,
                    c.name AS category_name, c.id AS category_id
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id AND c.tenant_id = p.tenant_id
             WHERE p.tenant_id = :t AND p.is_available = 1 AND p.is_sold_out = 0
             ORDER BY c.sort_order ASC, p.name ASC",
            [':t' => (int) $qr['tenant_id']]
        );

        // Kelompokkan produk per kategori
        $productsByCategory = [];
        foreach ($products as $p) {
            $catId = $p['category_id'] ? (int) $p['category_id'] : 0;
            $productsByCategory[$catId][] = $p;
        }

        // CSRF token untuk form order
        $csrfToken = Security::csrfToken();

        view('self_order.menu', [
            'title' => 'Menu - ' . $qr['tenant_name'],
            'token' => $token,
            'tenant' => [
                'id' => (int) $qr['tenant_id'],
                'name' => $qr['tenant_name'],
                'address' => $qr['tenant_address'],
                'slug' => $qr['tenant_slug'],
            ],
            'table' => [
                'id' => (int) $qr['table_id'],
                'number' => $qr['table_number'],
                'name' => $qr['table_name'],
            ],
            'categories' => $categories,
            'products' => $products,
            'productsByCategory' => $productsByCategory,
            'csrfToken' => $csrfToken,
        ], 'layouts/self_order');
    }

    /** Submit order dari self-order (public, POST). */
    public function submitOrder(string $token): void
    {
        header('Content-Type: application/json');

        $db = Database::getInstance();

        // Validasi token
        $qr = $db->selectOne(
            "SELECT q.*, t.id AS table_id, t.number AS table_number, t.tenant_id
             FROM table_qr_codes q
             INNER JOIN tables t ON t.id = q.table_id
             WHERE q.token = :tok AND q.is_active = 1 AND t.is_active = 1
             LIMIT 1",
            [':tok' => $token]
        );

        if (!$qr) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'QR tidak valid.']);
            return;
        }

        // CSRF
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '[]', true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Payload tidak valid.']);
            return;
        }

        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_csrf'] ?? null);
        if (!Security::validateCsrf($csrfToken)) {
            http_response_code(419);
            echo json_encode(['success' => false, 'error' => 'Sesi kedaluwarsa, silakan refresh halaman.']);
            return;
        }

        // Set tenant scope
        \App\Core\TenantScope::setTenant((int) $qr['tenant_id']);

        // Validasi items
        $items = $payload['items'] ?? [];
        if (!is_array($items) || count($items) === 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Keranjang kosong.']);
            return;
        }

        // Cari shift aktif untuk tenant ini (ambil shift pertama yang open)
        $shift = $db->selectOne(
            "SELECT id FROM shifts WHERE tenant_id = :t AND status = 'open' ORDER BY id DESC LIMIT 1",
            [':t' => (int) $qr['tenant_id']]
        );

        // Jika tidak ada shift aktif, tetap izinkan order tapi tanpa shift_id
        // Order akan masuk dengan status 'pending' dan kasir bisa proses manual

        try {
            // Build payload untuk OrderService
            $orderPayload = [
                'items' => array_map(function ($it) {
                    return [
                        'product_id' => (int) ($it['product_id'] ?? 0),
                        'variant_id' => !empty($it['variant_id']) ? (int) $it['variant_id'] : null,
                        'qty' => max(1, (int) ($it['qty'] ?? 1)),
                        'note' => mb_substr((string) ($it['note'] ?? ''), 0, 200),
                    ];
                }, $items),
                'channel' => 'self_order',
                'payment_method' => 'cash', // self-order bayar di kasir
                'paid_amount' => 0, // belum dibayar
                'table_number' => $qr['table_number'],
                'table_id' => (int) $qr['table_id'],
                'notes' => mb_substr((string) ($payload['notes'] ?? ''), 0, 500),
            ];

            // Self-order tidak pakai promo & member (sederhana dulu)
            $orderPayload['promotion_id'] = null;
            $orderPayload['member_id'] = null;

            // Inject shift_id jika ada
            if ($shift) {
                $orderPayload['shift_id'] = (int) $shift['id'];
            }

            // Self-order: status pending (belum bayar), kasir akan konfirmasi
            $result = OrderService::checkoutSelfOrder($orderPayload);

            echo json_encode([
                'success' => true,
                'order' => $result,
                'redirect' => '/q/' . $token . '/order/' . $result['order_id'],
            ]);
        } catch (RuntimeException $e) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            error_log('Self-order error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Terjadi kesalahan. Silakan coba lagi.']);
        }
    }

    /** Halaman status order self-order (public). */
    public function orderStatus(string $token, string $orderId): void
    {
        $db = Database::getInstance();

        // Validasi token
        $qr = $db->selectOne(
            "SELECT q.*, t.tenant_id, tn.name AS tenant_name
             FROM table_qr_codes q
             INNER JOIN tables t ON t.id = q.table_id
             INNER JOIN tenants tn ON tn.id = t.tenant_id
             WHERE q.token = :tok AND q.is_active = 1
             LIMIT 1",
            [':tok' => $token]
        );

        if (!$qr) {
            http_response_code(404);
            view('self_order.invalid', ['title' => 'QR Tidak Valid'], 'layouts/blank');
            return;
        }

        \App\Core\TenantScope::setTenant((int) $qr['tenant_id']);

        $order = $db->selectOne(
            "SELECT * FROM orders WHERE id = :id AND tenant_id = :t LIMIT 1",
            [':id' => (int) $orderId, ':t' => (int) $qr['tenant_id']]
        );

        if (!$order) {
            http_response_code(404);
            view('self_order.invalid', ['title' => 'Pesanan Tidak Ditemukan'], 'layouts/blank');
            return;
        }

        $items = $db->select(
            "SELECT * FROM order_items WHERE order_id = :o AND tenant_id = :t ORDER BY id ASC",
            [':o' => (int) $orderId, ':t' => (int) $qr['tenant_id']]
        );

        view('self_order.status', [
            'title' => 'Status Pesanan',
            'token' => $token,
            'tenant_name' => $qr['tenant_name'],
            'table_number' => $qr['table_number'] ?? '',
            'order' => $order,
            'items' => $items,
        ], 'layouts/self_order');
    }
}
