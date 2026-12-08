<?php
/** @var array $tables */
?>
<div x-data="tablesPage()" class="space-y-4">
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-2xl font-bold">Meja & QR</h1>
      <p class="text-sm text-gray-500">Kelola meja dan QR code untuk self-order pelanggan.</p>
    </div>
    <div class="flex gap-2">
      <a href="<?= base_url('tables/qr') ?>" target="_blank"
         class="border border-gray-300 hover:bg-gray-50 px-4 py-2 rounded-lg text-sm font-semibold">Cetak Semua QR</a>
      <button @click="openAdd()"
              class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">+ Tambah Meja</button>
    </div>
  </div>

  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left text-gray-500">
          <tr>
            <th class="px-4 py-3">No</th>
            <th class="px-4 py-3">Nama</th>
            <th class="px-4 py-3">Kapasitas</th>
            <th class="px-4 py-3">Status</th>
            <th class="px-4 py-3">QR</th>
            <th class="px-4 py-3 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($tables)): ?>
            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada meja. Tambahkan meja pertama Anda.</td></tr>
          <?php else: foreach ($tables as $t): ?>
            <tr class="border-t border-gray-100 hover:bg-gray-50">
              <td class="px-4 py-3 font-semibold"><?= e($t['number']) ?></td>
              <td class="px-4 py-3 text-gray-600"><?= e($t['name'] ?? '-') ?></td>
              <td class="px-4 py-3 text-gray-500"><?= (int) $t['capacity'] ?> org</td>
              <td class="px-4 py-3">
                <?php if ((int) $t['is_active']): ?>
                  <span class="text-xs px-2 py-0.5 rounded bg-green-100 text-green-700">Aktif</span>
                <?php else: ?>
                  <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-600">Nonaktif</span>
                <?php endif; ?>
              </td>
              <td class="px-4 py-3">
                <?php if (!empty($t['qr_token'])): ?>
                  <span class="text-xs px-2 py-0.5 rounded bg-blue-100 text-blue-700">Tersedia</span>
                <?php else: ?>
                  <span class="text-xs px-2 py-0.5 rounded bg-red-100 text-red-700">Belum ada</span>
                <?php endif; ?>
              </td>
              <td class="px-4 py-3 text-right whitespace-nowrap">
                <button @click='openEdit(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                        class="text-brand-600 hover:underline">Edit</button>
                <?php if (!empty($t['qr_token'])): ?>
                  <a href="<?= base_url('tables/' . (int) $t['id'] . '/qr') ?>" target="_blank"
                     class="text-indigo-600 hover:underline ml-3">Lihat QR</a>
                <?php endif; ?>
                <form method="post" action="<?= base_url('tables/' . (int) $t['id'] . '/qr/regenerate') ?>" class="inline"
                      onsubmit="return confirm('Buat ulang QR? QR lama tidak akan berlaku lagi.') ">
                  <?= csrf_field() ?>
                  <button class="text-amber-600 hover:underline ml-3">Regen QR</button>
                </form>
                <form method="post" action="<?= base_url('tables/' . (int) $t['id'] . '/delete') ?>" class="inline"
                      onsubmit="return confirm('Hapus meja ini? QR ikut terhapus.') ">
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

  <!-- Modal Tambah -->
  <div x-show="showAdd" x-cloak class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" @click.self="showAdd=false">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
      <h2 class="text-lg font-bold mb-4">Tambah Meja</h2>
      <form method="post" action="<?= base_url('tables') ?>" class="space-y-3">
        <?= csrf_field() ?>
        <div>
          <label class="block text-sm font-medium mb-1">Nomor Meja</label>
          <input type="text" name="number" required placeholder="1"
                 class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Nama (opsional)</label>
          <input type="text" name="name" placeholder="Meja Teras"
                 class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Kapasitas</label>
          <input type="number" name="capacity" min="1" value="4"
                 class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div class="flex gap-3 pt-2">
          <button class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-lg font-semibold">Simpan</button>
          <button type="button" @click="showAdd=false" class="px-5 py-2.5 rounded-lg border border-gray-300">Batal</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Edit -->
  <div x-show="showEdit" x-cloak class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" @click.self="showEdit=false">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
      <h2 class="text-lg font-bold mb-4">Edit Meja</h2>
      <form method="post" :action="'<?= base_url('tables') ?>/' + editId" class="space-y-3">
        <?= csrf_field() ?>
        <div>
          <label class="block text-sm font-medium mb-1">Nomor Meja</label>
          <input type="text" name="number" required x-model="form.number"
                 class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Nama (opsional)</label>
          <input type="text" name="name" x-model="form.name"
                 class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Kapasitas</label>
          <input type="number" name="capacity" min="1" x-model="form.capacity"
                 class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
        </div>
        <label class="inline-flex items-center gap-2 text-sm">
          <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                 class="rounded border-gray-300 text-brand-600">
          Aktif
        </label>
        <div class="flex gap-3 pt-2">
          <button class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-lg font-semibold">Simpan</button>
          <button type="button" @click="showEdit=false" class="px-5 py-2.5 rounded-lg border border-gray-300">Batal</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function tablesPage() {
  return {
    showAdd: false,
    showEdit: false,
    editId: null,
    form: { number: '', name: '', capacity: 4, is_active: true },
    openAdd() { this.showAdd = true; },
    openEdit(t) {
      this.editId = t.id;
      this.form = {
        number: t.number,
        name: t.name || '',
        capacity: parseInt(t.capacity) || 4,
        is_active: parseInt(t.is_active) === 1
      };
      this.showEdit = true;
    }
  };
}
</script>
