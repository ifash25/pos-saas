<?php
/** @var string $token @var string $tenant_name @var string $table_number @var array $order @var array $items */
$statusMap = [
    'pending'   => ['label' => 'Menunggu Pembayaran', 'color' => 'bg-yellow-100 text-yellow-700', 'desc' => 'Pesanan diterima. Silakan bayar di kasir.'],
    'paid'      => ['label' => 'Dibayar', 'color' => 'bg-green-100 text-green-700', 'desc' => 'Pembayaran diterima. Pesanan diproses.'],
    'completed' => ['label' => 'Selesai', 'color' => 'bg-blue-100 text-blue-700', 'desc' => 'Pesanan telah selesai. Terima kasih!'],
    'void'      => ['label' => 'Dibatalkan', 'color' => 'bg-red-100 text-red-700', 'desc' => 'Pesanan dibatalkan.'],
];
$status = $statusMap[$order['status']] ?? ['label' => ucfirst((string) $order['status']), 'color' => 'bg-gray-100 text-gray-700', 'desc' => ''];
?>
<div class="max-w-2xl mx-auto p-4">
  <div class="bg-gradient-to-br from-brand-600 to-orange-500 text-white rounded-2xl p-5 mb-4">
    <p class="text-sm opacity-90"><?= e($tenant_name) ?></p>
    <h1 class="text-lg font-bold mt-0.5">Pesanan #<?= e($order['order_number']) ?></h1>
    <p class="text-sm opacity-90 mt-1">Meja <?= e($table_number) ?></p>
  </div>

  <div class="bg-white rounded-2xl shadow-sm p-5 mb-4">
    <div class="flex items-center justify-between">
      <span class="text-sm text-gray-500">Status</span>
      <span class="text-xs font-semibold px-3 py-1 rounded-full <?= e($status['color']) ?>"><?= e($status['label']) ?></span>
    </div>
    <?php if (!empty($status['desc'])): ?>
      <p class="mt-2 text-sm text-gray-500"><?= e($status['desc']) ?></p>
    <?php endif; ?>
  </div>

  <div class="bg-white rounded-2xl shadow-sm p-5 mb-4">
    <h2 class="font-bold text-gray-700 mb-3">Rincian Pesanan</h2>
    <div class="divide-y divide-gray-100">
      <?php foreach ($items as $it): ?>
        <div class="py-2 flex items-start justify-between gap-3">
          <div class="flex-1">
            <p class="text-sm font-medium"><?= e($it['name_snapshot']) ?></p>
            <p class="text-xs text-gray-400"><?= (int) $it['qty'] ?> x <?= rupiah((float) $it['price']) ?></p>
            <?php if (!empty($it['note'])): ?>
              <p class="text-xs text-gray-500 italic mt-0.5">Catatan: <?= e($it['note']) ?></p>
            <?php endif; ?>
          </div>
          <div class="text-sm font-semibold"><?= rupiah((float) $it['subtotal']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="bg-white rounded-2xl shadow-sm p-5">
    <div class="flex justify-between text-sm text-gray-500">
      <span>Subtotal</span><span><?= rupiah((float) $order['subtotal']) ?></span>
    </div>
    <?php if ((float) $order['discount'] > 0): ?>
      <div class="flex justify-between text-sm text-gray-500 mt-1">
        <span>Diskon</span><span>- <?= rupiah((float) $order['discount']) ?></span>
      </div>
    <?php endif; ?>
    <div class="flex justify-between font-bold text-gray-800 mt-2 pt-2 border-t border-gray-100">
      <span>Total</span><span><?= rupiah((float) $order['total']) ?></span>
    </div>
  </div>

  <a href="<?= e(base_url('q/' . $token)) ?>"
     class="mt-4 block text-center w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 rounded-xl transition">
    Pesan Lagi
  </a>
</div>
