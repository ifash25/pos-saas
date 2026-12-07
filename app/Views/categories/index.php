<?php
/** @var array $categories */
$stationLabel = ['kitchen' => 'Dapur', 'bar' => 'Bar', 'none' => '-'];
$stationColor = ['kitchen' => 'bg-orange-100 text-orange-700', 'bar' => 'bg-blue-100 text-blue-700', 'none' => 'bg-gray-100 text-gray-500'];
?>
<div class="flex items-center justify-between mb-4">
  <div>
    <h1 class="text-2xl font-bold">Kategori</h1>
    <p class="text-sm text-gray-500">Atur kategori & stasiun produksi (Dapur/Bar) untuk KDS.</p>
  </div>
  <a href="<?= base_url('categories/create') ?>" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">+ Tambah</a>
</div>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-gray-50 text-left text-gray-500">
        <tr>
          <th class="px-4 py-3">Nama</th>
          <th class="px-4 py-3">Urutan</th>
          <th class="px-4 py-3">Stasiun</th>
          <th class="px-4 py-3">Status</th>
          <th class="px-4 py-3 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($categories)): ?>
          <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Belum ada kategori.</td></tr>
        <?php else: foreach ($categories as $c): ?>
          <tr class="border-t border-gray-100 hover:bg-gray-50">
            <td class="px-4 py-3 font-medium"><?= e($c['name']) ?></td>
            <td class="px-4 py-3 text-gray-500"><?= (int) $c['sort_order'] ?></td>
            <td class="px-4 py-3">
              <span class="text-xs px-2 py-0.5 rounded <?= $stationColor[$c['station']] ?? 'bg-gray-100 text-gray-500' ?>">
                <?= e($stationLabel[$c['station']] ?? '-') ?>
              </span>
            </td>
            <td class="px-4 py-3">
              <?php if ((int) $c['is_active']): ?>
                <span class="text-xs px-2 py-0.5 rounded bg-green-100 text-green-700">Aktif</span>
              <?php else: ?>
                <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-600">Nonaktif</span>
              <?php endif; ?>
            </td>
            <td class="px-4 py-3 text-right whitespace-nowrap">
              <a href="<?= base_url('categories/' . (int) $c['id'] . '/edit') ?>" class="text-brand-600 hover:underline">Edit</a>
              <form method="post" action="<?= base_url('categories/' . (int) $c['id'] . '/delete') ?>" class="inline"
                    onsubmit="return confirm('Hapus kategori ini? Produk terkait menjadi tanpa kategori.')">
                <?= csrf_field() ?>
                <button class="text-red-600 hover:underline ml-3">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
