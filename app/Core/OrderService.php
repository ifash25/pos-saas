<?php
namespace App\Core;

use PDOException;
use RuntimeException;
use Throwable;

/**
 * Logika transaksi POS: checkout, potong stok bahan baku dari resep,
 * catat stock_movements, update member, semua dalam satu transaksi DB.
 */
class OrderService
{
    private const VALID_CHANNELS = ['dine_in', 'takeaway', 'gofood', 'grabfood', 'shopeefood', 'self_order'];
    private const VALID_PAYMENTS = ['cash', 'qris', 'debit', 'transfer'];

    /**
     * Proses checkout self-order (pending, bayar di kasir).
     * @return array{order_id:int,order_number:string,subtotal:float,discount:float,total:float,paid:float,change:float}
     * @throws RuntimeException
     */
    public static function checkoutSelfOrder(array $input): array
    {
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();

        // 1) Shift (opsional untuk self-order)
        $shiftId = !empty($input['shift_id']) ? (int) $input['shift_id'] : null;

        // 2) Channel & payment method
        $channel = 'self_order';
        $payment = in_array($input['payment_method'] ?? '', self::VALID_PAYMENTS, true) ? $input['payment_method'] : 'cash';

        // 3) Bangun line item dari keranjang
        $items = $input['items'] ?? [];
        if (!is_array($items) || count($items) === 0) {
            throw new RuntimeException('Keranjang kosong.');
        }

        $subtotal = 0.0;
        $lines = [];
        foreach ($items as $it) {
            $productId = (int) ($it['product_id'] ?? 0);
            $qty = (int) ($it['qty'] ?? 0);
            if ($productId <= 0 || $qty <= 0) continue;

            $product = TenantScope::findOne('products', $productId);
            if (!$product || !(int) $product['is_available'] || (int) $product['is_sold_out']) {
                throw new RuntimeException('Produk tidak tersedia: ' . ($product['name'] ?? "#$productId"));
            }

            $variantId = !empty($it['variant_id']) ? (int) $it['variant_id'] : null;
            $variantName = null;
            $variantExtra = 0.0;
            if ($variantId !== null) {
                $variant = TenantScope::findOne('product_variants', $variantId);
                if (!$variant || (int) $variant['product_id'] !== $productId) {
                    throw new RuntimeException('Varian produk tidak valid.');
                }
                $variantName = $variant['name'];
                $variantExtra = (float) $variant['extra_price'];
            }

            $price = (float) $product['base_price'];
            $price += $variantExtra;

            $lineSubtotal = $price * $qty;
            $subtotal += $lineSubtotal;

            // Stasiun dapur/bar dari kategori produk
            $station = 'none';
            if (!empty($product['category_id'])) {
                $catStation = $db->scalar(
                    "SELECT station FROM categories WHERE tenant_id = :t AND id = :c LIMIT 1",
                    [':t' => $tid, ':c' => (int) $product['category_id']]
                );
                if (in_array($catStation, ['kitchen', 'bar'], true)) $station = $catStation;
            }

            $lines[] = [
                'product_id'    => $productId,
                'variant_id'    => $variantId,
                'name_snapshot' => $product['name'] . ($variantName ? " ($variantName)" : ''),
                'qty'           => $qty,
                'price'         => $price,
                'hpp'           => (float) $product['hpp'],
                'subtotal'      => $lineSubtotal,
                'note'          => isset($it['note']) && $it['note'] !== '' ? mb_substr((string) $it['note'], 0, 250) : null,
                'station'       => $station,
            ];
        }

        if (empty($lines)) {
            throw new RuntimeException('Tidak ada item valid di keranjang.');
        }

        // 4) Total & pembayaran (self-order bayar di kasir, paid_amount = 0, status pending)
        $discount = 0.0;
        $total = max(0.0, round($subtotal - $discount, 2));
        $paid = 0.0;
        $change = 0.0;

        $orderNumber = 'SO-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(2)));

        try {
            $db->beginTransaction();

            // Insert order
            $orderId = $db->insert(
                "INSERT INTO orders
                 (tenant_id, order_number, shift_id, member_id, user_id, channel, table_number, table_id, subtotal, discount, tax, total,
                  payment_method, paid_amount, change_amount, status, notes)
                 VALUES
                 (:tid, :num, :shift, NULL, NULL, :ch, :tbl, :tbl_id, :sub, :disc, 0, :total,
                  :pm, :paid, :change, 'pending', :notes)",
                [
                    ':tid'    => $tid,
                    ':num'    => $orderNumber,
                    ':shift'  => $shiftId,
                    ':ch'     => $channel,
                    ':tbl'    => !empty($input['table_number']) ? mb_substr((string) $input['table_number'], 0, 20) : null,
                    ':tbl_id' => !empty($input['table_id']) ? (int) $input['table_id'] : null,
                    ':sub'    => $subtotal,
                    ':disc'   => $discount,
                    ':total'  => $total,
                    ':pm'     => $payment,
                    ':paid'   => $paid,
                    ':change' => $change,
                    ':notes'  => !empty($input['notes']) ? mb_substr((string) $input['notes'], 0, 500) : null,
                ]
            );

            // Insert items + potong stok
            foreach ($lines as $line) {
                $db->execute(
                    "INSERT INTO order_items
                     (tenant_id, order_id, product_id, variant_id, name_snapshot, qty, price, hpp, subtotal, note, station, kds_status)
                     VALUES (:tid, :oid, :pid, :vid, :name, :qty, :price, :hpp, :sub, :note, :station, 'pending')",
                    [
                        ':tid'     => $tid,
                        ':oid'     => $orderId,
                        ':pid'     => $line['product_id'],
                        ':vid'     => $line['variant_id'],
                        ':name'    => $line['name_snapshot'],
                        ':qty'     => $line['qty'],
                        ':price'   => $line['price'],
                        ':hpp'     => $line['hpp'],
                        ':sub'     => $line['subtotal'],
                        ':note'    => $line['note'],
                        ':station' => $line['station'],
                    ]
                );

                // Resep: potong stok bahan baku
                $recipes = $db->select(
                    "SELECT ingredient_id, qty FROM recipes
                     WHERE tenant_id = :t AND product_id = :p
                       AND (variant_id IS NULL OR variant_id = :v)",
                    [':t' => $tid, ':p' => $line['product_id'], ':v' => $line['variant_id'] ?? 0]
                );
                foreach ($recipes as $rec) {
                    $deduct = (float) $rec['qty'] * $line['qty'];
                    if ($deduct <= 0) continue;
                    $db->execute(
                        "UPDATE ingredients SET stock_qty = stock_qty - :q WHERE id = :id AND tenant_id = :t",
                        [':q' => $deduct, ':id' => (int) $rec['ingredient_id'], ':t' => $tid]
                    );
                    $db->execute(
                        "INSERT INTO stock_movements (tenant_id, ingredient_id, type, qty, note, user_id)
                         VALUES (:t, :i, 'out', :q, :note, NULL)",
                        [
                            ':t' => $tid,
                            ':i' => (int) $rec['ingredient_id'],
                            ':q' => $deduct,
                            ':note' => 'Self-order ' . $orderNumber,
                        ]
                    );
                }
            }

            $db->commit();

            return [
                'order_id'     => $orderId,
                'order_number' => $orderNumber,
                'subtotal'     => $subtotal,
                'discount'     => $discount,
                'total'        => $total,
                'paid'         => $paid,
                'change'       => $change,
            ];
        } catch (Throwable $e) {
            $db->rollBack();
            if ($e instanceof PDOException) {
                error_log('Self-order DB error: ' . $e->getMessage());
                throw new RuntimeException('Gagal memproses pesanan. Silakan coba lagi.');
            }
            throw $e;
        }
    }

    /**
     * Proses pembayaran untuk order pending (mis. self-order).
     * Stok sudah dipotong saat order dibuat, jadi tidak ada pemotongan lagi.
     * @return array{order_id:int,order_number:string,paid:float,change:float}
     * @throws RuntimeException
     */
    public static function payPending(int $orderId, string $paymentMethod, float $paidAmount): array
    {
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        // 1) Shift wajib buka
        $shift = $db->selectOne(
            "SELECT id FROM shifts WHERE tenant_id = :t AND user_id = :u AND status = 'open' ORDER BY id DESC LIMIT 1",
            [':t' => $tid, ':u' => $userId]
        );
        if (!$shift) {
            throw new RuntimeException('Anda belum membuka shift. Buka shift terlebih dahulu.');
        }

        // 2) Payment method valid
        if (!in_array($paymentMethod, self::VALID_PAYMENTS, true)) {
            $paymentMethod = 'cash';
        }

        // 3) Ambil order (lock untuk mencegah double-pay)
        $db->beginTransaction();
        try {
            $order = $db->selectOne(
                "SELECT * FROM orders WHERE id = :id AND tenant_id = :t FOR UPDATE",
                [':id' => $orderId, ':t' => $tid]
            );
            if (!$order) {
                throw new RuntimeException('Transaksi tidak ditemukan.');
            }
            if ($order['status'] !== 'pending') {
                throw new RuntimeException('Transaksi ini bukan status pending (sudah dibayar atau dibatalkan).');
            }

            $total = (float) $order['total'];
            if ($paymentMethod === 'cash') {
                if ($paidAmount < $total) {
                    throw new RuntimeException('Jumlah uang bayar kurang dari total.');
                }
            } else {
                $paidAmount = $total; // non-cash otomatis pas
            }
            $change = max(0.0, round($paidAmount - $total, 2));

            // 4) Update order
            $db->execute(
                "UPDATE orders
                 SET status = 'paid', user_id = :u, shift_id = :s, payment_method = :pm, paid_amount = :paid, change_amount = :change
                 WHERE id = :id AND tenant_id = :t",
                [
                    ':u' => $userId,
                    ':s' => (int) $shift['id'],
                    ':pm' => $paymentMethod,
                    ':paid' => $paidAmount,
                    ':change' => $change,
                    ':id' => $orderId,
                    ':t' => $tid,
                ]
            );

            $db->commit();

            return [
                'order_id' => $orderId,
                'order_number' => $order['order_number'],
                'paid' => $paidAmount,
                'change' => $change,
            ];
        } catch (Throwable $e) {
            $db->rollBack();
            if ($e instanceof PDOException) {
                error_log('Pay pending error: ' . $e->getMessage());
                throw new RuntimeException('Gagal memproses pembayaran. Silakan coba lagi.');
            }
            throw $e;
        }
    }

    /**
     * Proses checkout (paid).
     * @return array{order_id:int,order_number:string,subtotal:float,discount:float,total:float,paid:float,change:float}
     * @throws RuntimeException
     */
    public static function checkout(array $input): array
    {
        $db = Database::getInstance();
        $tid = TenantScope::tenantId();
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        // 1) Wajib ada shift terbuka
        $shift = $db->selectOne(
            "SELECT id FROM shifts WHERE tenant_id = :t AND user_id = :u AND status = 'open' ORDER BY id DESC LIMIT 1",
            [':t' => $tid, ':u' => $userId]
        );
        if (!$shift) {
            throw new RuntimeException('Anda belum membuka shift. Buka shift terlebih dahulu.');
        }

        // 2) Channel & payment method
        $channel = in_array($input['channel'] ?? '', self::VALID_CHANNELS, true) ? $input['channel'] : 'dine_in';
        $payment = in_array($input['payment_method'] ?? '', self::VALID_PAYMENTS, true) ? $input['payment_method'] : 'cash';

        // 3) Bangun line item dari keranjang
        $items = $input['items'] ?? [];
        if (!is_array($items) || count($items) === 0) {
            throw new RuntimeException('Keranjang kosong.');
        }

        $subtotal = 0.0;
        $lines = [];
        foreach ($items as $it) {
            $productId = (int) ($it['product_id'] ?? 0);
            $qty = (int) ($it['qty'] ?? 0);
            if ($productId <= 0 || $qty <= 0) continue;

            $product = TenantScope::findOne('products', $productId);
            if (!$product || !(int) $product['is_available'] || (int) $product['is_sold_out']) {
                throw new RuntimeException('Produk tidak tersedia: ' . ($product['name'] ?? "#$productId"));
            }

            $variantId = !empty($it['variant_id']) ? (int) $it['variant_id'] : null;
            $variantName = null;
            $variantExtra = 0.0;
            if ($variantId !== null) {
                $variant = TenantScope::findOne('product_variants', $variantId);
                if (!$variant || (int) $variant['product_id'] !== $productId) {
                    throw new RuntimeException('Varian produk tidak valid.');
                }
                $variantName = $variant['name'];
                $variantExtra = (float) $variant['extra_price'];
            }

            // Harga: channel override > takeaway > base
            $price = (float) $product['base_price'];
            $channelPrice = $db->scalar(
                "SELECT price FROM product_channels WHERE tenant_id = :t AND product_id = :p AND channel = :c AND is_active = 1 LIMIT 1",
                [':t' => $tid, ':p' => $productId, ':c' => $channel]
            );
            if ($channelPrice !== null) {
                $price = (float) $channelPrice;
            } elseif ($channel === 'takeaway' && $product['takeaway_price'] !== null) {
                $price = (float) $product['takeaway_price'];
            }
            $price += $variantExtra;

            $lineSubtotal = $price * $qty;
            $subtotal += $lineSubtotal;

            // Stasiun dapur/bar dari kategori produk
            $station = 'none';
            if (!empty($product['category_id'])) {
                $catStation = $db->scalar(
                    "SELECT station FROM categories WHERE tenant_id = :t AND id = :c LIMIT 1",
                    [':t' => $tid, ':c' => (int) $product['category_id']]
                );
                if (in_array($catStation, ['kitchen', 'bar'], true)) $station = $catStation;
            }

            $lines[] = [
                'product_id'    => $productId,
                'variant_id'    => $variantId,
                'name_snapshot' => $product['name'] . ($variantName ? " ($variantName)" : ''),
                'qty'           => $qty,
                'price'         => $price,
                'hpp'           => (float) $product['hpp'],
                'subtotal'      => $lineSubtotal,
                'note'          => isset($it['note']) && $it['note'] !== '' ? mb_substr((string) $it['note'], 0, 250) : null,
                'station'       => $station,
            ];
        }

        if (empty($lines)) {
            throw new RuntimeException('Tidak ada item valid di keranjang.');
        }

        // 4) Promo
        $discount = 0.0;
        $promotionId = !empty($input['promotion_id']) ? (int) $input['promotion_id'] : null;
        if ($promotionId !== null) {
            $promo = TenantScope::findOne('promotions', $promotionId);
            if ($promo && (int) $promo['is_active'] && $subtotal >= (float) $promo['min_purchase']) {
                if ($promo['type'] === 'percent') {
                    $discount = $subtotal * ((float) $promo['value'] / 100);
                } elseif ($promo['type'] === 'fixed') {
                    $discount = min((float) $promo['value'], $subtotal);
                }
            }
        }
        $discount = round($discount, 2);

        // 5) Total, Pajak, & pembayaran
        $taxRate = isset($input['tax_rate']) ? (float) $input['tax_rate'] : 0.0;
        $taxAmount = round(($subtotal - $discount) * $taxRate, 2);
        $total = max(0.0, round($subtotal - $discount + $taxAmount, 2));
        $paid = isset($input['paid_amount']) && $input['paid_amount'] !== '' ? (float) $input['paid_amount'] : $total;
        if ($payment === 'cash' && $paid < $total) {
            throw new RuntimeException('Jumlah uang bayar kurang dari total.');
        }
        if ($payment !== 'cash') {
            $paid = $total; // non-cash otomatis pas
        }
        $change = max(0.0, round($paid - $total, 2));

        $memberId = !empty($input['member_id']) ? (int) $input['member_id'] : null;
        if ($memberId !== null && !TenantScope::findOne('members', $memberId)) {
            $memberId = null;
        }

        $orderNumber = 'INV-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(2)));

        try {
            $db->beginTransaction();

            // Insert order
            $orderId = $db->insert(
                "INSERT INTO orders
                 (tenant_id, order_number, shift_id, member_id, user_id, channel, table_number, subtotal, discount, tax, total,
                  payment_method, paid_amount, change_amount, status, notes)
                 VALUES
                 (:tid, :num, :shift, :member, :user, :ch, :tbl, :sub, :disc, :tax, :total,
                  :pm, :paid, :change, 'paid', :notes)",
                [
                    ':tid'    => $tid,
                    ':num'    => $orderNumber,
                    ':shift'  => (int) $shift['id'],
                    ':member' => $memberId,
                    ':user'   => $userId,
                    ':ch'     => $channel,
                    ':tbl'    => !empty($input['table_number']) ? mb_substr((string) $input['table_number'], 0, 100) : null,
                    ':sub'    => $subtotal,
                    ':disc'   => $discount,
                    ':tax'    => $taxAmount,
                    ':total'  => $total,
                    ':pm'     => $payment,
                    ':paid'   => $paid,
                    ':change' => $change,
                    ':notes'  => !empty($input['notes']) ? mb_substr((string) $input['notes'], 0, 500) : null,
                ]
            );

            // Insert items + potong stok
            foreach ($lines as $line) {
                $db->execute(
                    "INSERT INTO order_items
                     (tenant_id, order_id, product_id, variant_id, name_snapshot, qty, price, hpp, subtotal, note, station, kds_status)
                     VALUES (:tid, :oid, :pid, :vid, :name, :qty, :price, :hpp, :sub, :note, :station, 'pending')",
                    [
                        ':tid'     => $tid,
                        ':oid'     => $orderId,
                        ':pid'     => $line['product_id'],
                        ':vid'     => $line['variant_id'],
                        ':name'    => $line['name_snapshot'],
                        ':qty'     => $line['qty'],
                        ':price'   => $line['price'],
                        ':hpp'     => $line['hpp'],
                        ':sub'     => $line['subtotal'],
                        ':note'    => $line['note'],
                        ':station' => $line['station'],
                    ]
                );

                // Resep: product-level (variant_id NULL) + variant-specific
                $recipes = $db->select(
                    "SELECT ingredient_id, qty FROM recipes
                     WHERE tenant_id = :t AND product_id = :p
                       AND (variant_id IS NULL OR variant_id = :v)",
                    [':t' => $tid, ':p' => $line['product_id'], ':v' => $line['variant_id'] ?? 0]
                );
                foreach ($recipes as $rec) {
                    $deduct = (float) $rec['qty'] * $line['qty'];
                    if ($deduct <= 0) continue;
                    $db->execute(
                        "UPDATE ingredients SET stock_qty = stock_qty - :q WHERE id = :id AND tenant_id = :t",
                        [':q' => $deduct, ':id' => (int) $rec['ingredient_id'], ':t' => $tid]
                    );
                    $db->execute(
                        "INSERT INTO stock_movements (tenant_id, ingredient_id, type, qty, note, user_id)
                         VALUES (:t, :i, 'out', :q, :note, :u)",
                        [
                            ':t' => $tid,
                            ':i' => (int) $rec['ingredient_id'],
                            ':q' => $deduct,
                            ':note' => 'Order ' . $orderNumber,
                            ':u' => $userId,
                        ]
                    );
                }
            }

            // Member: poin & total belanja (1 poin per Rp 10.000)
            if ($memberId !== null) {
                $points = (int) floor($total / 10000);
                $db->execute(
                    "UPDATE members SET points = points + :p, total_spent = total_spent + :s
                     WHERE id = :id AND tenant_id = :t",
                    [':p' => $points, ':s' => $total, ':id' => $memberId, ':t' => $tid]
                );
            }

            $db->commit();

            return [
                'order_id'     => $orderId,
                'order_number' => $orderNumber,
                'subtotal'     => $subtotal,
                'discount'     => $discount,
                'total'        => $total,
                'paid'         => $paid,
                'change'       => $change,
            ];
        } catch (Throwable $e) {
            $db->rollBack();
            if ($e instanceof PDOException) {
                error_log('Checkout DB error: ' . $e->getMessage());
                throw new RuntimeException('Gagal memproses transaksi. Silakan coba lagi.');
            }
            throw $e;
        }
    }
}
