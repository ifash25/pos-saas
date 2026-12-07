<?php
/** @var array $ingredients */
?>
<div class="flex items-center justify-between mb-4">
  <div>
    <h1 class="text-2xl font-bold">Bahan Baku</h1>
    <p class="text-sm text-gray-500">Kelola stok bahan & harga per satuan (dasar perhitungan HPP).</p>
  </div>
  <a href="<?= base_url('ingredients/create') ?>" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">+ Tambah</a>
</div>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-gray-50 text-left text-gray-500">
        <tr>
          <th class="px-4 py-3">Nama</th>
          <th class="px-4 py-3">Stok</th>
          <th class="px-4 py-3">Min</th>
          <th class="px-4 py-3">Harga/Satuan</th>
          <th class="px-4 py-3 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($ingredients)): ?>
          <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Belum ada bahan baku.</td></tr>
        <?php else: foreach ($ingredients as $ing):
          $low = (float) $ing['stock_qty'] <= (float) $ing['min_stock'];
        ?>
          <tr class="border-t border-gray-100 hover:bg-gray-50">
            <td class="px-4 py-3 font-medium"><?= e($ing['name']) ?></td>
            <td class="px-4 py-3 <?= $low ? 'text-red-600 font-semibold' : '' ?>">
              <?= (float) $ing['stock_qty'] ?> <?= e($ing['unit']) ?>
            </td>
            <td class="px-4 py-3 text-gray-500"><?= (float) $ing['min_stock'] ?> <?= e($ing['unit']) ?></td>
            <td class="px-4 py-3"><?= rupiah($ing['cost_per_unit']) ?></td>
            <td class="px-4 py-3 text-right whitespace-nowrap">
              <a href="<?= base_url('ingredients/' . (int) $ing['id'] . '/edit') ?>" class="text-brand-600 hover:underline">Edit</a>
              <form method="post" action="<?= base_url('ingredients/' . (int) $ing['id'] . '/delete') ?>" class="inline"
                    onsubmit="return confirm('Hapus bahan ini? Resep terkait juga akan terhapus.')">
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
