<?php
/** @var array|null $product @var array $categories */
$isEdit = $product !== null;
$action = $isEdit ? base_url('products/' . (int) $product['id']) : base_url('products');
?>
<div class="max-w-2xl">
  <div class="mb-4">
    <a href="<?= base_url('products') ?>" class="text-sm text-gray-500 hover:text-brand-600">&larr; Kembali</a>
    <h1 class="text-2xl font-bold mt-1"><?= e($title) ?></h1>
  </div>

  <form method="post" action="<?= $action ?>" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
    <?= csrf_field() ?>

    <div>
      <label class="block text-sm font-medium mb-1">Nama Produk</label>
      <input type="text" name="name" required
             value="<?= e($isEdit ? $product['name'] : old('name')) ?>"
             class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
             placeholder="Kopi Susu Gula Aren">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium mb-1">Kategori</label>
        <select name="category_id" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
          <option value="">- Tanpa Kategori -</option>
          <?php foreach ($categories as $c):
            $sel = $isEdit ? ($product['category_id'] == $c['id']) : (old('category_id') == $c['id']);
          ?>
            <option value="<?= (int) $c['id'] ?>" <?= $sel ? 'selected' : '' ?>><?= e($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">SKU (opsional)</label>
        <input type="text" name="sku"
               value="<?= e($isEdit ? $product['sku'] : old('sku')) ?>"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
               placeholder="KSG-001">
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div>
        <label class="block text-sm font-medium mb-1">Harga Dine-In</label>
        <input type="number" step="0.01" min="0" name="base_price" required
               value="<?= e($isEdit ? $product['base_price'] : old('base_price', '0')) ?>"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Harga Take-away</label>
        <input type="number" step="0.01" min="0" name="takeaway_price"
               value="<?= e($isEdit ? ($product['takeaway_price'] ?? '') : old('takeaway_price')) ?>"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
               placeholder="Kosongkan jika sama">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">HPP (otomatis dari resep)</label>
        <input type="number" step="0.01" min="0" name="hpp"
               value="<?= e($isEdit ? $product['hpp'] : old('hpp', '0')) ?>"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-500">
      </div>
    </div>

    <div class="flex flex-wrap gap-5 pt-1">
      <label class="inline-flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_available" value="1"
               <?= (!$isEdit || (int) $product['is_available']) ? 'checked' : '' ?>
               class="rounded border-gray-300 text-brand-600">
        Tersedia (aktif dijual)
      </label>
      <label class="inline-flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_sold_out" value="1"
               <?= ($isEdit && (int) $product['is_sold_out']) ? 'checked' : '' ?>
               class="rounded border-gray-300 text-brand-600">
        Sold Out sementara
      </label>
    </div>

    <div class="flex gap-3 pt-2">
      <button class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-lg font-semibold">
        <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Produk' ?>
      </button>
      <a href="<?= base_url('products') ?>" class="px-5 py-2.5 rounded-lg border border-gray-300">Batal</a>
    </div>
  </form>
</div>
