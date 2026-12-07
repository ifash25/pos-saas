<?php
/** @var array|null $category */
$isEdit = $category !== null;
$action = $isEdit ? base_url('categories/' . (int) $category['id']) : base_url('categories');
?>
<div class="max-w-xl">
  <div class="mb-4">
    <a href="<?= base_url('categories') ?>" class="text-sm text-gray-500 hover:text-brand-600">&larr; Kembali</a>
    <h1 class="text-2xl font-bold mt-1"><?= e($title) ?></h1>
  </div>

  <form method="post" action="<?= $action ?>" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
    <?= csrf_field() ?>

    <div>
      <label class="block text-sm font-medium mb-1">Nama Kategori</label>
      <input type="text" name="name" required
             value="<?= e($isEdit ? $category['name'] : old('name')) ?>"
             class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
             placeholder="Coffee">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium mb-1">Urutan</label>
        <input type="number" name="sort_order" min="0"
               value="<?= e($isEdit ? $category['sort_order'] : old('sort_order', '0')) ?>"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">Stasiun KDS</label>
        <?php $selStation = $isEdit ? $category['station'] : old('station', 'none'); ?>
        <select name="station" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
          <option value="none"    <?= $selStation === 'none' ? 'selected' : '' ?>>- Tanpa Stasiun -</option>
          <option value="kitchen" <?= $selStation === 'kitchen' ? 'selected' : '' ?>>Dapur (Kitchen)</option>
          <option value="bar"     <?= $selStation === 'bar' ? 'selected' : '' ?>>Bar (Minuman)</option>
        </select>
        <p class="text-xs text-gray-400 mt-1">Produk pada kategori ini muncul di layar stasiun terkait.</p>
      </div>
    </div>

    <label class="inline-flex items-center gap-2 text-sm">
      <input type="checkbox" name="is_active" value="1"
             <?= (!$isEdit || (int) $category['is_active']) ? 'checked' : '' ?>
             class="rounded border-gray-300 text-brand-600">
      Aktif
    </label>

    <div class="flex gap-3 pt-2">
      <button class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-lg font-semibold">
        <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
      </button>
      <a href="<?= base_url('categories') ?>" class="px-5 py-2.5 rounded-lg border border-gray-300">Batal</a>
    </div>
  </form>
</div>
