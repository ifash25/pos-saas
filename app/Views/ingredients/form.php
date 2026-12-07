<?php
/** @var array|null $ingredient */
$isEdit = $ingredient !== null;
$action = $isEdit ? base_url('ingredients/' . (int) $ingredient['id']) : base_url('ingredients');
?>
<div class="max-w-xl">
  <div class="mb-4">
    <a href="<?= base_url('ingredients') ?>" class="text-sm text-gray-500 hover:text-brand-600">&larr; Kembali</a>
    <h1 class="text-2xl font-bold mt-1"><?= e($title) ?></h1>
  </div>

  <form method="post" action="<?= $action ?>" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
    <?= csrf_field() ?>

    <div>
      <label class="block text-sm font-medium mb-1">Nama Bahan</label>
      <input type="text" name="name" required
             value="<?= e($isEdit ? $ingredient['name'] : old('name')) ?>"
             class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
             placeholder="Biji Kopi Arabika">
    </div>

    <div>
      <label class="block text-sm font-medium mb-1">Satuan</label>
      <input type="text" name="unit" required
             value="<?= e($isEdit ? $ingredient['unit'] : old('unit')) ?>"
             class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
             placeholder="gram / ml / pcs">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div>
        <label class="block text-sm font-medium mb-1">Stok</label>
        <input type="number" step="0.001" min="0" name="stock_qty" required
               value="<?= e($isEdit ? $ingredient['stock_qty'] : old('stock_qty', '0')) ?>"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Min Stok</label>
        <input type="number" step="0.001" min="0" name="min_stock" required
               value="<?= e($isEdit ? $ingredient['min_stock'] : old('min_stock', '0')) ?>"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Harga/Satuan</label>
        <input type="number" step="0.0001" min="0" name="cost_per_unit" required
               value="<?= e($isEdit ? $ingredient['cost_per_unit'] : old('cost_per_unit', '0')) ?>"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
      </div>
    </div>

    <div class="flex gap-3 pt-2">
      <button class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-lg font-semibold">
        <?= $isEdit ? 'Simpan Perubahan' : 'Tambah' ?>
      </button>
      <a href="<?= base_url('ingredients') ?>" class="px-5 py-2.5 rounded-lg border border-gray-300">Batal</a>
    </div>
  </form>
</div>
