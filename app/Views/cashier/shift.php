<?php
/** @var array|null $shift @var array|null $summary @var array $history */
?>
<div class="max-w-3xl mx-auto p-4">
  <div class="mb-4">
    <a href="<?= base_url('dashboard') ?>" class="text-sm text-gray-500 hover:text-brand-600">&larr; Dashboard</a>
    <h1 class="text-2xl font-bold mt-1">Shift Kasir</h1>
    <p class="text-sm text-gray-500">Buka shift sebelum transaksi, tutup saat selesai.</p>
  </div>

  <?php if (!$shift): ?>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
      <h2 class="font-semibold mb-3">Buka Shift Baru</h2>
      <form method="post" action="<?= base_url('shift/open') ?>" class="flex flex-wrap items-end gap-3">
        <?= csrf_field() ?>
        <div>
          <label class="block text-sm font-medium mb-1">Modal Awal (Cash)</label>
          <input type="number" name="opening_cash" min="0" step="500" value="0" required class="rounded-lg border border-gray-300 px-3 py-2">
        </div>
        <button class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-lg font-semibold">Buka Shift</button>
      </form>
    </div>
  <?php else: ?>
    <div class="grid gap-4 sm:grid-cols-3 mb-4">
      <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
        <p class="text-xs uppercase text-gray-400">Total Penjualan</p>
        <p class="text-xl font-bold mt-1"><?= rupiah($summary['total_sales']) ?></p>
        <p class="text-xs text-gray-400"><?= (int) $summary['trx_count'] ?> transaksi</p>
      </div>
      <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
        <p class="text-xs uppercase text-gray-400">Penjualan Cash</p>
        <p class="text-xl font-bold mt-1"><?= rupiah($summary['cash_sales']) ?></p>
      </div>
      <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
        <p class="text-xs uppercase text-gray-400">Kas Seharusnya</p>
        <p class="text-xl font-bold mt-1"><?= rupiah($summary['expected_cash']) ?></p>
        <p class="text-xs text-gray-400">Modal <?= rupiah($summary['opening_cash']) ?> + cash</p>
      </div>
    </div>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 mb-4">
      <h2 class="font-semibold mb-3">Tutup Kasir (Buta)</h2>
      <p class="text-sm text-gray-500 mb-3">Hitung uang fisik di kasir, lalu masukkan jumlahnya. Sistem menghitung selisih.</p>
      <form method="post" action="<?= base_url('shift/close') ?>" class="flex flex-wrap items-end gap-3" onsubmit="return confirm('Tutup shift sekarang?')">
        <?= csrf_field() ?>
        <div>
          <label class="block text-sm font-medium mb-1">Uang Fisik Dihitung</label>
          <input type="number" name="closing_cash" min="0" step="500" required class="rounded-lg border border-gray-300 px-3 py-2">
        </div>
        <button class="bg-red-600 hover:bg-red-700 text-white px-5 py-2.5 rounded-lg font-semibold">Tutup Shift</button>
      </form>
    </div>
  <?php endif; ?>

  <?php if (!empty($history)): ?>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
      <h2 class="font-semibold px-4 pt-4">Riwayat Shift</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-sm mt-2">
          <thead class="bg-gray-50 text-left text-gray-500">
            <tr><th class="px-4 py-2">Buka</th><th class="px-4 py-2">Tutup</th><th class="px-4 py-2">Modal</th><th class="px-4 py-2">Seharusnya</th><th class="px-4 py-2">Fisik</th><th class="px-4 py-2">Selisih</th><th class="px-4 py-2">Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($history as $h): ?>
              <tr class="border-t border-gray-100">
                <td class="px-4 py-2"><?= e(date('d/m H:i', strtotime($h['opened_at']))) ?></td>
                <td class="px-4 py-2"><?= $h['closed_at'] ? e(date('d/m H:i', strtotime($h['closed_at']))) : '-' ?></td>
                <td class="px-4 py-2"><?= rupiah($h['opening_cash']) ?></td>
                <td class="px-4 py-2"><?= $h['expected_cash'] !== null ? rupiah($h['expected_cash']) : '-' ?></td>
                <td class="px-4 py-2"><?= $h['closing_cash'] !== null ? rupiah($h['closing_cash']) : '-' ?></td>
                <td class="px-4 py-2 <?= ($h['difference'] !== null && (float)$h['difference'] != 0) ? 'text-red-600 font-semibold' : '' ?>"><?= $h['difference'] !== null ? rupiah($h['difference']) : '-' ?></td>
                <td class="px-4 py-2"><span class="text-xs px-2 py-0.5 rounded <?= $h['status'] === 'open' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?>"><?= e($h['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>
