<?php
/** @var array $product @var array $recipes @var array $ingredients @var float $hppTotal */
$margin = (float) $product['base_price'] - $hppTotal;
$marginPct = (float) $product['base_price'] > 0 ? round(($margin / (float) $product['base_price']) * 100, 1) : 0;
?>
<div class="mb-4">
  <a href="<?= base_url('products') ?>" class="text-sm text-gray-500 hover:text-brand-600">&larr; Kembali ke Produk</a>
  <h1 class="text-2xl font-bold mt-1">Resep / BOM</h1>
  <p class="text-sm text-gray-500"><?= e($product['name']) ?> &middot; Harga jual <?= rupiah($product['base_price']) ?></p>
</div>

<div class="grid gap-4 sm:grid-cols-3 mb-6">
  <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
    <p class="text-xs uppercase tracking-wide text-gray-400">HPP dari Resep</p>
    <p class="text-2xl font-extrabold text-gray-800 mt-1"><?= rupiah($hppTotal) ?></p>
  </div>
  <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
    <p class="text-xs uppercase tracking-wide text-gray-400">Margin Kotor</p>
    <p class="text-2xl font-extrabold <?= $margin >= 0 ? 'text-green-600' : 'text-red-600' ?> mt-1"><?= rupiah($margin) ?></p>
    <p class="text-xs text-gray-400 mt-1"><?= $marginPct ?>% dari harga jual</p>
  </div>
  <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
    <p class="text-xs uppercase tracking-wide text-gray-400">Jumlah Bahan</p>
    <p class="text-2xl font-extrabold mt-1"><?= count($recipes) ?></p>
  </div>
</div>

<div class="grid gap-5 lg:grid-cols-3">
  <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left text-gray-500">
          <tr>
            <th class="px-4 py-3">Bahan</th>
            <th class="px-4 py-3">Qty</th>
            <th class="px-4 py-3">Harga/Satuan</th>
            <th class="px-4 py-3">Subtotal</th>
            <th class="px-4 py-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recipes)): ?>
            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Belum ada bahan pada resep ini.</td></tr>
          <?php else: foreach ($recipes as $r):
            $sub = (float) $r['qty'] * (float) $r['cost_per_unit'];
          ?>
            <tr class="border-t border-gray-100 hover:bg-gray-50">
              <td class="px-4 py-3 font-medium"><?= e($r['ingredient_name']) ?></td>
              <td class="px-4 py-3"><?= (float) $r['qty'] ?> <?= e($r['unit']) ?></td>
              <td class="px-4 py-3 text-gray-600"><?= rupiah($r['cost_per_unit']) ?></td>
              <td class="px-4 py-3"><?= rupiah($sub) ?></td>
              <td class="px-4 py-3 text-right">
                <form method="post" action="<?= base_url('products/' . (int) $product['id'] . '/recipes/' . (int) $r['id'] . '/delete') ?>" class="inline"
                      onsubmit="return confirm('Hapus bahan dari resep?')">
                  <?= csrf_field() ?>
                  <button class="text-red-600 hover:underline">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
    <h2 class="font-semibold mb-3">Tambah Bahan</h2>
    <?php if (empty($ingredients)): ?>
      <p class="text-sm text-gray-500">Belum ada bahan baku. <a href="<?= base_url('ingredients/create') ?>" class="text-brand-600 underline">Tambah dulu</a>.</p>
    <?php else: ?>
    <form method="post" action="<?= base_url('products/' . (int) $product['id'] . '/recipes') ?>" class="space-y-4">
      <?= csrf_field() ?>
      <div>
        <label class="block text-sm font-medium mb-1">Bahan Baku</label>
        <select name="ingredient_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
          <option value="">- Pilih Bahan -</option>
          <?php foreach ($ingredients as $ing): ?>
            <option value="<?= (int) $ing['id'] ?>">
              <?= e($ing['name']) ?> (<?= e($ing['unit']) ?>) &middot; <?= rupiah($ing['cost_per_unit']) ?>/<?= e($ing['unit']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Qty Pemakaian</label>
        <input type="number" step="0.001" min="0.001" name="qty" required
               class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
               placeholder="mis. 18">
      </div>
      <button class="w-full bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-lg font-semibold">Tambah ke Resep</button>
    </form>
    <?php endif; ?>
  </div>
</div>
