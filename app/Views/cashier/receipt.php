<?php
/** @var array $order @var array $items @var array $tenant */
?>
<div class="max-w-xs mx-auto bg-white p-4 text-[12px] font-mono text-gray-900" id="receipt">
  <div class="text-center mb-2">
    <p class="font-bold text-sm"><?= e($tenant['name'] ?? 'Kafe') ?></p>
    <?php if (!empty($tenant['address'])): ?><p class="text-[10px] leading-tight"><?= e($tenant['address']) ?></p><?php endif; ?>
  </div>
  <div class="border-t border-dashed border-gray-400 my-2"></div>
  <div class="flex justify-between"><span>No</span><span><?= e($order['order_number']) ?></span></div>
  <div class="flex justify-between"><span>Tanggal</span><span><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></span></div>
  <div class="flex justify-between"><span>Kasir</span><span><?= e($order['cashier_name'] ?? '-') ?></span></div>
  <div class="flex justify-between"><span>Channel</span><span><?= e($order['channel']) ?></span></div>
  <?php if (!empty($order['member_name'])): ?><div class="flex justify-between"><span>Member</span><span><?= e($order['member_name']) ?></span></div><?php endif; ?>
  <div class="border-t border-dashed border-gray-400 my-2"></div>

  <?php foreach ($items as $it): ?>
    <div class="mb-1">
      <div><?= e($it['name_snapshot']) ?></div>
      <div class="flex justify-between">
        <span><?= (int) $it['qty'] ?> x <?= number_format((float) $it['price'], 0, ',', '.') ?></span>
        <span><?= number_format((float) $it['subtotal'], 0, ',', '.') ?></span>
      </div>
    </div>
  <?php endforeach; ?>

  <div class="border-t border-dashed border-gray-400 my-2"></div>
  <div class="flex justify-between"><span>Subtotal</span><span><?= number_format((float) $order['subtotal'], 0, ',', '.') ?></span></div>
  <?php if ((float) $order['discount'] > 0): ?>
    <div class="flex justify-between"><span>Diskon</span><span>-<?= number_format((float) $order['discount'], 0, ',', '.') ?></span></div>
  <?php endif; ?>
  <?php if (isset($order['tax']) && (float) $order['tax'] > 0): ?>
    <div class="flex justify-between"><span>Pajak</span><span><?= number_format((float) $order['tax'], 0, ',', '.') ?></span></div>
  <?php endif; ?>
  <div class="flex justify-between font-bold text-sm"><span>TOTAL</span><span><?= number_format((float) $order['total'], 0, ',', '.') ?></span></div>
  <div class="flex justify-between"><span>Bayar (<?= e($order['payment_method']) ?>)</span><span><?= number_format((float) $order['paid_amount'], 0, ',', '.') ?></span></div>
  <div class="flex justify-between"><span>Kembali</span><span><?= number_format((float) $order['change_amount'], 0, ',', '.') ?></span></div>
  <div class="border-t border-dashed border-gray-400 my-2"></div>
  <p class="text-center text-[10px]">Terima kasih atas kunjungan Anda</p>
</div>

<div class="max-w-xs mx-auto mt-3 flex gap-2 print:hidden">
  <button onclick="window.print()" class="flex-1 bg-brand-600 hover:bg-brand-700 text-white py-2 rounded-lg text-sm font-semibold">Cetak</button>
  <a href="<?= base_url('cashier') ?>" class="flex-1 text-center border border-gray-300 py-2 rounded-lg text-sm">Kembali</a>
</div>

<style>
@media print {
  body { background: #fff !important; padding: 0 !important; }
  .print\:hidden { display: none !important; }
  #receipt { max-width: 58mm; margin: 0; }
}
</style>
