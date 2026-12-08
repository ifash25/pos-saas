<?php
/** @var float $omzetToday @var float $hppToday @var float $labaKotor @var int $trxCount @var float $trendOmzet @var float $trendLaba @var array $chart @var array $lowStock @var array $tenant @var array $quota @var array $recentOrders @var array $topProducts */
$hppPercent = $omzetToday > 0 ? ($hppToday / $omzetToday) * 100 : 0;
$marginPercent = $omzetToday > 0 ? ($labaKotor / $omzetToday) * 100 : 0;
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
  <div x-data="{ showCustom: false }" class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
    <div>
      <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
      <p class="text-sm text-gray-500 mt-1">Ringkasan operasional: <span class="font-semibold text-gray-700"><?= e($periodLabel) ?></span></p>
    </div>
    <div class="flex items-center gap-2">
      <div class="flex bg-white rounded-lg border border-gray-300 p-1 shadow-sm">
        <a href="?range=today" class="px-4 py-1.5 text-sm font-medium rounded-md transition <?= $range === 'today' ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50' ?>">Hari Ini</a>
        <a href="?range=7_days" class="px-4 py-1.5 text-sm font-medium rounded-md transition <?= $range === '7_days' ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50' ?>">7 Hari</a>
        <a href="?range=this_month" class="px-4 py-1.5 text-sm font-medium rounded-md transition <?= $range === 'this_month' ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50' ?>">Bulan Ini</a>
        <button @click="showCustom = true" class="px-4 py-1.5 text-sm font-medium rounded-md transition <?= $range === 'custom' ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50' ?>">Kustom</button>
      </div>
    </div>

    <!-- Modal Filter Kustom -->
    <div x-show="showCustom" x-cloak class="fixed inset-0 bg-black/50 z-[60] flex items-center justify-center p-4" @click.self="showCustom = false">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-5" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
        <h3 class="font-bold text-lg mb-4 text-gray-800">Pilih Rentang Tanggal</h3>
        <form method="GET" action="">
          <input type="hidden" name="range" value="custom">
          <div class="space-y-4 mb-5">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Mulai</label>
              <input type="date" name="start_date" value="<?= e($startDate) ?>" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-brand-500 focus:border-brand-500 focus:outline-none">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Akhir</label>
              <input type="date" name="end_date" value="<?= e($endDate) ?>" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-brand-500 focus:border-brand-500 focus:outline-none">
            </div>
          </div>
          <div class="flex gap-2">
            <button type="button" @click="showCustom = false" class="flex-1 border border-gray-300 rounded-lg py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Batal</button>
            <button type="submit" class="flex-1 bg-brand-600 text-white rounded-lg py-2 text-sm font-bold hover:bg-brand-700 transition shadow-sm">Terapkan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Cards Top Row -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <!-- Card 1: Omzet -->
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
      <div class="flex justify-between items-start">
        <p class="text-sm font-medium text-gray-500">Omzet (<?= e($periodLabel) ?>)</p>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
      </div>
      <h3 class="text-2xl font-bold text-gray-900 mt-2"><?= rupiah($omzetToday) ?></h3>
      <div class="flex items-center gap-1 mt-2 text-xs">
        <span class="text-gray-500"><?= $trxCount ?> transaksi â€¢ <?= number_format($trendOmzet, 1) ?>% vs kemarin</span>
        <?php if ($trendOmzet >= 0): ?>
          <span class="text-green-600 flex items-center font-medium">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>
            +<?= number_format($trendOmzet, 1) ?>%
          </span>
        <?php else: ?>
          <span class="text-red-600 flex items-center font-medium">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 17h8m0 0v-8m0 8l-8-8-4 4-6-6" /></svg>
            <?= number_format($trendOmzet, 1) ?>%
          </span>
        <?php endif; ?>
      </div>
    </div>

    <!-- Card 2: HPP -->
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
      <div class="flex justify-between items-start">
        <p class="text-sm font-medium text-gray-500">HPP (<?= e($periodLabel) ?>)</p>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
      </div>
      <h3 class="text-2xl font-bold text-gray-900 mt-2"><?= rupiah($hppToday) ?></h3>
      <div class="mt-2 text-xs text-gray-500">
        Bahan baku terpakai â€¢ <?= number_format($hppPercent, 1) ?>% dari omzet
      </div>
    </div>

    <!-- Card 3: Laba Kotor -->
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
      <div class="flex justify-between items-start">
        <p class="text-sm font-medium text-gray-500">Laba Kotor</p>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 11l5-5m0 0l5 5m-5-5v12" /></svg>
      </div>
      <h3 class="text-2xl font-bold text-gray-900 mt-2"><?= rupiah($labaKotor) ?></h3>
      <div class="flex items-center gap-1 mt-2 text-xs">
        <span class="text-gray-500">Margin <?= number_format($marginPercent, 1) ?>% â€¢ Omzet - HPP</span>
        <?php if ($trendLaba >= 0): ?>
          <span class="text-green-600 flex items-center font-medium">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>
            +<?= number_format($trendLaba, 1) ?>%
          </span>
        <?php else: ?>
          <span class="text-red-600 flex items-center font-medium">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 17h8m0 0v-8m0 8l-8-8-4 4-6-6" /></svg>
            <?= number_format($trendLaba, 1) ?>%
          </span>
        <?php endif; ?>
      </div>
    </div>

    <!-- Card 4: Paket SaaS -->
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm flex flex-col justify-between">
      <div>
        <div class="flex justify-between items-start">
          <p class="text-sm font-medium text-gray-500">Paket SaaS</p>
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
        </div>
        <div class="flex items-center gap-2 mt-2">
          <h3 class="text-xl font-bold text-gray-900"><?= e(ucfirst($tenant['plan_name'] ?? 'Advance')) ?></h3>
          <span class="bg-green-100 text-green-700 text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider"><?= e($tenant['subscription_status'] ?? 'Active') ?></span>
        </div>
        <?php if (!empty($tenant['subscription_ends_at'])): ?>
          <p class="text-xs text-gray-500 mt-2">Berlaku s/d <?= date('d M Y', strtotime($tenant['subscription_ends_at'])) ?></p>
        <?php endif; ?>
      </div>
      <a href="<?= base_url('settings/plan') ?>" class="mt-4 flex items-center justify-center gap-1 w-full border border-gray-300 rounded-lg py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
        Kelola Paket
      </a>
    </div>
  </div>

  <!-- Middle Row -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
    <!-- Chart -->
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm lg:col-span-2 flex flex-col">
      <div class="flex justify-between items-center mb-4">
        <h2 class="font-bold text-gray-800">Penjualan 7 Hari Terakhir</h2>
        <div class="flex items-center gap-1.5 text-xs text-gray-500">
          <span class="w-2.5 h-2.5 rounded-full bg-brand-600"></span> Total Pendapatan (Rp)
        </div>
      </div>
      <div class="flex-1 relative min-h-[250px]">
        <canvas id="salesChart"></canvas>
      </div>
    </div>

    <!-- Quota -->
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm flex flex-col">
      <h2 class="font-bold text-gray-800 mb-4">Kuota Paket</h2>
      
      <div class="space-y-4 text-sm">
        <!-- Users -->
        <div>
          <div class="flex justify-between mb-1">
            <span class="text-gray-600">Users</span>
            <span class="font-medium text-gray-900"><?= $quota['users']['used'] ?> / <?= $quota['users']['max'] ?></span>
          </div>
          <div class="w-full bg-gray-200 rounded-full h-2">
            <div class="bg-brand-500 h-2 rounded-full" style="width: <?= $quota['users']['max'] > 0 ? min(100, ($quota['users']['used'] / $quota['users']['max']) * 100) : 0 ?>%"></div>
          </div>
        </div>
        <!-- Devices -->
        <div>
          <div class="flex justify-between mb-1">
            <span class="text-gray-600">Devices</span>
            <span class="font-medium text-gray-900"><?= $quota['devices']['used'] ?> / <?= $quota['devices']['max'] ?></span>
          </div>
          <div class="w-full bg-gray-200 rounded-full h-2">
            <div class="bg-brand-500 h-2 rounded-full" style="width: <?= $quota['devices']['max'] > 0 ? min(100, ($quota['devices']['used'] / $quota['devices']['max']) * 100) : 0 ?>%"></div>
          </div>
        </div>
        <!-- Products -->
        <div>
          <div class="flex justify-between mb-1">
            <span class="text-gray-600">Products</span>
            <span class="font-medium text-gray-900"><?= $quota['products']['used'] ?> / <?= $quota['products']['max'] > 0 ? $quota['products']['max'] : 'âˆž Unlimited' ?></span>
          </div>
          <div class="w-full bg-gray-200 rounded-full h-2">
            <?php if ($quota['products']['max'] > 0): ?>
              <div class="bg-brand-500 h-2 rounded-full" style="width: <?= min(100, ($quota['products']['used'] / $quota['products']['max']) * 100) ?>%"></div>
            <?php else: ?>
              <div class="bg-gray-200 h-2 rounded-full w-full"></div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="mt-auto pt-6">
        <button class="w-full border border-gray-300 rounded-lg py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
          Hubungi Admin / Upgrade Kuota
        </button>
      </div>
    </div>
  </div>

  <!-- Bottom Row -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <!-- Low Stock -->
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
      <div class="flex justify-between items-center mb-4">
        <h2 class="font-bold text-gray-800">Stok Bahan Baku Menipis</h2>
        <a href="<?= base_url('ingredients') ?>" class="text-xs text-brand-600 font-medium hover:underline flex items-center gap-1">
          Kelola Bahan Baku <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
        </a>
      </div>
      <div class="space-y-3">
        <?php if (empty($lowStock)): ?>
          <p class="text-sm text-gray-500 py-4 text-center">Semua stok aman.</p>
        <?php else: foreach ($lowStock as $ls): ?>
          <div class="flex justify-between items-center text-sm">
            <div class="flex items-center gap-2">
              <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
              <span class="text-gray-700 font-medium"><?= e($ls['name']) ?></span>
            </div>
            <span class="text-red-600 font-bold"><?= (float) $ls['stock_qty'] ?> <span class="text-gray-400 font-normal">/ <?= (float) $ls['min_stock'] ?> <?= e($ls['unit']) ?></span></span>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- Recent Orders -->
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
      <div class="flex justify-between items-center mb-4">
        <h2 class="font-bold text-gray-800">Transaksi Terakhir</h2>
        <a href="<?= base_url('cashier') ?>" class="text-xs text-brand-600 font-medium hover:underline flex items-center gap-1">
          Lihat Semua <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
        </a>
      </div>
      <div class="space-y-3">
        <?php if (empty($recentOrders)): ?>
          <p class="text-sm text-gray-500 py-4 text-center">Belum ada transaksi.</p>
        <?php else: foreach ($recentOrders as $ro): ?>
          <div class="flex justify-between items-center text-sm pb-2 border-b border-gray-50 last:border-0 last:pb-0">
            <div>
              <p class="font-medium text-gray-800"><?= e($ro['order_number']) ?></p>
              <p class="text-[10px] text-gray-400"><?= date('H:i', strtotime($ro['created_at'])) ?> â€¢ <?= e($ro['cashier_name'] ?? '-') ?></p>
            </div>
            <div class="text-right">
              <p class="font-bold text-gray-800"><?= rupiah($ro['total']) ?></p>
              <span class="text-[10px] font-medium capitalize <?= $ro['status'] === 'paid' ? 'text-green-600' : ($ro['status'] === 'void' ? 'text-red-500' : 'text-amber-500') ?>"><?= e($ro['status']) ?></span>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <!-- Top Products -->
    <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
      <h2 class="font-bold text-gray-800 mb-4">Top Produk Hari Ini</h2>
      <div class="space-y-3">
        <?php if (empty($topProducts)): ?>
          <p class="text-sm text-gray-500 py-4 text-center">Belum ada penjualan hari ini.</p>
        <?php else: foreach ($topProducts as $idx => $tp): ?>
          <div class="flex justify-between items-center text-sm">
            <div class="flex items-center gap-3">
              <span class="w-5 h-5 rounded bg-gray-100 text-gray-500 text-xs flex items-center justify-center font-bold"><?= $idx + 1 ?></span>
              <span class="text-gray-700 font-medium truncate max-w-[120px]"><?= e($tp['name_snapshot']) ?></span>
            </div>
            <div class="text-right">
              <p class="font-bold text-gray-800"><?= (int) $tp['total_qty'] ?>x</p>
              <p class="text-[10px] text-gray-400"><?= rupiah($tp['total_revenue']) ?></p>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const ctx = document.getElementById('salesChart').getContext('2d');
  
  // Data dari PHP
  const labels = <?= json_encode(array_column($chart, 'label')) ?>;
  const data = <?= json_encode(array_column($chart, 'total')) ?>;
  
  // Gradient fill
  const gradient = ctx.createLinearGradient(0, 0, 0, 400);
  gradient.addColorStop(0, 'rgba(234, 88, 12, 0.9)');
  gradient.addColorStop(1, 'rgba(234, 88, 12, 0.6)');

  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [{
        label: 'Total Pendapatan',
        data: data,
        backgroundColor: gradient,
        borderRadius: 6,
        borderSkipped: false,
        barThickness: 32,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#1f2937',
          padding: 12,
          titleFont: { size: 13, family: 'ui-sans-serif, system-ui, sans-serif' },
          bodyFont: { size: 14, weight: 'bold', family: 'ui-sans-serif, system-ui, sans-serif' },
          callbacks: {
            label: function(context) {
              let value = context.raw || 0;
              return 'Rp ' + value.toLocaleString('id-ID');
            }
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: { color: '#f3f4f6', drawBorder: false },
          ticks: {
            font: { size: 11, family: 'ui-sans-serif, system-ui, sans-serif' },
            color: '#9ca3af',
            callback: function(value) {
              if (value >= 1000000) return 'Rp ' + (value/1000000) + 'jt';
              if (value >= 1000) return 'Rp ' + (value/1000) + 'rb';
              return 'Rp ' + value;
            }
          }
        },
        x: {
          grid: { display: false, drawBorder: false },
          ticks: {
            font: { size: 11, family: 'ui-sans-serif, system-ui, sans-serif' },
            color: '#6b7280'
          }
        }
      }
    }
  });
});
</script>
