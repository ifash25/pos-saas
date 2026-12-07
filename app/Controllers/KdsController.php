<?php
namespace App\Controllers;

use App\Core\Database;
use App\Core\TenantScope;

class KdsController
{
    /** Halaman KDS untuk stasiun dapur atau bar. */
    public function index(string $station = 'kitchen'): void
    {
        if (!in_array($station, ['kitchen', 'bar'], true)) $station = 'kitchen';

        $db = Database::getInstance();
        $tid = TenantScope::tenantId();

        // Item aktif (pending/cooking), dikelompokkan per order
        $items = $db->select(
            "SELECT oi.id, oi.order_id, oi.name_snapshot, oi.qty, oi.note, oi.station, oi.kds_status, oi.kds_updated_at,
                    o.order_number, o.channel, o.table_number, o.created_at
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id AND o.tenant_id = oi.tenant_id
             WHERE oi.tenant_id = :t AND oi.station = :s
               AND oi.kds_status IN ('pending','cooking')
               AND o.status = 'paid'
             ORDER BY o.created_at ASC, oi.id ASC",
            [':t' => $tid, ':s' => $station]
        );

        view('kds.index', [
            'title'   => 'KDS ' . ($station === 'bar' ? 'Bar' : 'Dapur'),
            'station' => $station,
            'items'   => $items,
        ], 'layouts/cashier');
    }

    /** Endpoint polling JSON untuk refresh item. */
    public function feed(string $station = 'kitchen'): void
    {
        header('Content-Type: application/json');
        if (!in_array($station, ['kitchen', 'bar'], true)) $station = 'kitchen';

        $db = Database::getInstance();
        $tid = TenantScope::tenantId();

        $items = $db->select(
            "SELECT oi.id, oi.order_id, oi.name_snapshot, oi.qty, oi.note, oi.kds_status, oi.kds_updated_at,
                    o.order_number, o.channel, o.table_number, o.created_at
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id AND o.tenant_id = oi.tenant_id
             WHERE oi.tenant_id = :t AND oi.station = :s
               AND oi.kds_status IN ('pending','cooking')
               AND o.status = 'paid'
             ORDER BY o.created_at ASC, oi.id ASC",
            [':t' => $tid, ':s' => $station]
        );

        echo json_encode(['success' => true, 'items' => $items, 'server_time' => date('H:i:s')]);
    }

    /** Update status item (pending -> cooking -> done). */
    public function updateStatus(): void
    {
        header('Content-Type: application/json');

        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '[]', true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Payload tidak valid.']);
            return;
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['_csrf'] ?? null);
        if (!\App\Core\Security::validateCsrf($token)) {
            http_response_code(419);
            echo json_encode(['success' => false, 'error' => 'Token CSRF tidak valid.']);
            return;
        }

        $itemId = (int) ($payload['item_id'] ?? 0);
        $status = $payload['status'] ?? '';
        if ($itemId <= 0 || !in_array($status, ['pending', 'cooking', 'done', 'served'], true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Parameter tidak valid.']);
            return;
        }

        $db = Database::getInstance();
        $tid = TenantScope::tenantId();

        // Update tenant-scoped (cegah IDOR)
        $affected = $db->execute(
            "UPDATE order_items SET kds_status = :s, kds_updated_at = NOW()
             WHERE id = :id AND tenant_id = :t AND station IN ('kitchen','bar')",
            [':s' => $status, ':id' => $itemId, ':t' => $tid]
        );

        if ($affected === 0) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Item tidak ditemukan.']);
            return;
        }

        echo json_encode(['success' => true, 'item_id' => $itemId, 'status' => $status]);
    }
}
