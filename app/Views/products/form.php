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

  <form method="post" action="<?= $action ?>" enctype="multipart/form-data" x-data="{ imagePreview: '<?= $isEdit && !empty($product['image']) ? base_url($product['image']) : '' ?>' }" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-4">
    <?= csrf_field() ?>

    <div class="flex items-start gap-4">
      <div class="flex-shrink-0">
        <div class="w-24 h-24 rounded-xl border border-gray-200 bg-gray-50 overflow-hidden flex items-center justify-center relative">
          <template x-if="!imagePreview">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
          </template>
          <template x-if="imagePreview">
            <img :src="imagePreview" class="w-full h-full object-cover">
          </template>
        </div>
      </div>
      <div class="flex-1">
        <label class="block text-sm font-medium mb-1">Gambar Produk (Opsional)</label>
        <input type="file" name="image" accept="image/jpeg, image/png, image/webp"
               @change="const file = $event.target.files[0]; if (file) imagePreview = URL.createObjectURL(file)"
               class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 transition">
        <p class="text-xs text-gray-400 mt-1">Maksimal 2MB. Format: JPG, PNG, WEBP.</p>
      </div>
    </div>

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
