<?php
/** @var array $chart @var array $lowStock @var array $tenant @var array $quota */
?>
<h1 class="text-2xl font-bold mb-1">Dashboard</h1>
<p class="text-sm text-gray-500 mb-6">Ringkasan operasional kafe hari ini.</p>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
  <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
    <p class="text-xs uppercase tracking-wide text-gray-400">Omzet Hari Ini</p>
    <p class="text-2xl font-extrabold text-brand-600 mt-1"><?= rupiah($omzetToday) ?></p>
    <p class="text-xs text-gray-400 mt-1"><?= (int) $trxCount ?> transaksi</p>
  </div>
  <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
    <p class="text-xs uppercase tracking-wide text-gray-400">HPP Hari Ini</p>
    <p class="text-2xl font-extrabold text-gray-800 mt-1"><?= rupiah($hppToday) ?></p>
    <p class="text-xs text-gray-400 mt-1">Bahan baku terpakai</p>
  </div>
  <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
    <p class="text-xs uppercase tracking-wide text-gray-400">Laba Kotor</p>
    <p class="text-2xl font-extrabold <?= $labaKotor >= 0 ? 'text-green-600' : 'text-red-600' ?> mt-1">
      <?= rupiah($labaKotor) ?>
    </p>
    <p class="text-xs text-gray-400 mt-1">Omzet - HPP</p>
  </div>
  <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
    <p class="text-xs uppercase tracking-wide text-gray-400">Paket</p>
    <p class="text-lg font-bold mt-1"><?= e($tenant['plan_name'] ?? '-') ?></p>
    <p class="text-xs mt-1">
      <?php $st = $tenant['subscription_status'] ?? ''; ?>
      <span class="px-2 py-0.5 rounded <?= $st === 'active' ? 'bg-green-100 text-green-700' : ($st === 'trial' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') ?>">
        <?= e(ucfirst($st)) ?>
      </span>
    </p>
  </div>
</div>

<div class="grid gap-5 lg:grid-cols-3 mt-6">
  <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
    <h2 class="font-semibold mb-4">Penjualan 7 Hari Terakhir</h2>
    <?php $max = max(array_map(fn($c) => $c['total'], $chart) ?: [0]) ?: 1; ?>
    <div class="flex items-end justify-between gap-2 h-48">
      <?php foreach ($chart as $c):
        $h = $max > 0 ? round(($c['total'] / $max) * 100) : 0;
      ?>
        <div class="flex-1 flex flex-col items-center justify-end h-full group">
          <span class="text-[10px] text-gray-500 mb-1 opacity-0 group-hover:opacity-100 transition">
            <?= number_format($c['total'] / 1000, 0) ?>k
          </span>
          <div class="w-full rounded-t bg-brand-500 hover:bg-brand-600 transition"
               style="height: <?= max($h, 2) ?>%" title="<?= rupiah($c['total']) ?>"></div>
          <span class="text-[10px] text-gray-400 mt-1"><?= e($c['label']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
    <h2 class="font-semibold mb-4">Kuota Paket</h2>
    <?php foreach ($quota as $key => $q):
      $pct = $q['max'] > 0 ? min(100, round(($q['used'] / $q['max']) * 100)) : 0;
    ?>
      <div class="mb-4">
        <div class="flex justify-between text-sm mb-1">
          <span class="capitalize text-gray-600"><?= e($key) ?></span>
          <span class="font-medium"><?= $q['max'] > 0 ? $q['used'] . ' / ' . $q['max'] : 'Unlimited' ?></span>
        </div>
        <?php if ($q['max'] > 0): ?>
        <div class="w-full bg-gray-100 rounded-full h-2">
          <div class="h-2 rounded-full <?= $pct >= 90 ? 'bg-red-500' : 'bg-brand-500' ?>" style="width: <?= $pct ?>%"></div>
        </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <p class="text-xs text-gray-400 mt-2">Butuh kuota lebih? Hubungi admin untuk upgrade paket.</p>
  </div>
</div>

<div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm mt-6">
  <div class="flex items-center justify-between mb-3">
    <h2 class="font-semibold">Stok Bahan Baku Menipis</h2>
    <a href="<?= base_url('ingredients') ?>" class="text-sm text-brand-600 hover:underline">Kelola bahan</a>
  </div>
  <?php if (empty($lowStock)): ?>
    <p class="text-sm text-gray-500">Semua stok aman.</p>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead>
          <tr class="text-left text-gray-400 border-b">
            <th class="py-2">Bahan</th><th class="py-2">Stok</th><th class="py-2">Min</th><th class="py-2">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lowStock as $ing): ?>
            <tr class="border-b last:border-0">
              <td class="py-2 font-medium"><?= e($ing['name']) ?></td>
              <td class="py-2"><?= (float) $ing['stock_qty'] ?> <?= e($ing['unit']) ?></td>
              <td class="py-2"><?= (float) $ing['min_stock'] ?> <?= e($ing['unit']) ?></td>
              <td class="py-2"><span class="text-xs px-2 py-0.5 rounded bg-red-100 text-red-700">Menipis</span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
