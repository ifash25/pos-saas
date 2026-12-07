<?php
/** @var array $products */
?>
<div class="flex items-center justify-between mb-4">
  <div>
    <h1 class="text-2xl font-bold">Produk</h1>
    <p class="text-sm text-gray-500">Kelola menu, harga, HPP, dan status ketersediaan.</p>
  </div>
  <a href="<?= base_url('products/create') ?>" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">+ Tambah</a>
</div>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-gray-50 text-left text-gray-500">
        <tr>
          <th class="px-4 py-3">Nama</th>
          <th class="px-4 py-3">Kategori</th>
          <th class="px-4 py-3">Harga</th>
          <th class="px-4 py-3">HPP</th>
          <th class="px-4 py-3">Status</th>
          <th class="px-4 py-3 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($products)): ?>
          <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada produk.</td></tr>
        <?php else: foreach ($products as $p): ?>
          <tr class="border-t border-gray-100 hover:bg-gray-50">
            <td class="px-4 py-3">
              <div class="font-medium"><?= e($p['name']) ?></div>
              <?php if (!empty($p['sku'])): ?><div class="text-xs text-gray-400"><?= e($p['sku']) ?></div><?php endif; ?>
            </td>
            <td class="px-4 py-3 text-gray-600"><?= e($p['category_name'] ?? '-') ?></td>
            <td class="px-4 py-3"><?= rupiah($p['base_price']) ?></td>
            <td class="px-4 py-3 text-gray-600"><?= rupiah($p['hpp']) ?></td>
            <td class="px-4 py-3">
              <?php if (!(int) $p['is_available']): ?>
                <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-600">Nonaktif</span>
              <?php elseif ((int) $p['is_sold_out']): ?>
                <span class="text-xs px-2 py-0.5 rounded bg-red-100 text-red-700">Sold Out</span>
              <?php else: ?>
                <span class="text-xs px-2 py-0.5 rounded bg-green-100 text-green-700">Ready</span>
              <?php endif; ?>
            </td>
            <td class="px-4 py-3 text-right whitespace-nowrap">
              <a href="<?= base_url('products/' . (int) $p['id'] . '/recipes') ?>" class="text-gray-600 hover:underline">Resep</a>
              <a href="<?= base_url('products/' . (int) $p['id'] . '/edit') ?>" class="text-brand-600 hover:underline ml-3">Edit</a>
              <form method="post" action="<?= base_url('products/' . (int) $p['id'] . '/delete') ?>" class="inline"
                    onsubmit="return confirm('Hapus produk ini?')">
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
