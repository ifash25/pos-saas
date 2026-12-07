<?php
/** @var array $matrix @var array $roles @var array $permissions @var array $users */
?>
<div class="mb-4">
  <h1 class="text-2xl font-bold">Pengaturan Peran & Hak Akses</h1>
  <p class="text-sm text-gray-500">Atur wewenang staf dan kelola PIN untuk otorisasi transaksi.</p>
</div>

<div class="grid gap-6 lg:grid-cols-3">
  <!-- Kolom Kiri: Matriks Hak Akses -->
  <div class="lg:col-span-2 space-y-4">
    <form method="post" action="<?= base_url('settings/permissions') ?>" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
      <?= csrf_field() ?>
      <h2 class="font-bold text-lg mb-4">Matriks Hak Akses (Wewenang)</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr>
              <th class="text-left py-3 px-2 border-b">Fitur / Aksi</th>
              <?php foreach ($roles as $r): ?>
                <th class="text-center py-3 px-2 border-b capitalize w-24"><?= e($r) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($permissions as $permKey => $permLabel): ?>
              <tr class="border-b last:border-0 hover:bg-gray-50">
                <td class="py-3 px-2 font-medium">
                  <?= e($permLabel) ?>
                  <div class="text-xs text-gray-400 font-mono"><?= e($permKey) ?></div>
                </td>
                <?php foreach ($roles as $r): ?>
                  <td class="text-center py-3 px-2">
                    <input type="checkbox" name="perm[<?= e($r) ?>][<?= e($permKey) ?>]" value="1"
                           <?= !empty($matrix[$r][$permKey]) ? 'checked' : '' ?>
                           <?= $r === 'owner' ? 'disabled' : '' ?>
                           class="rounded border-gray-300 text-brand-600 focus:ring-brand-500 w-5 h-5 disabled:opacity-50">
                    <?php if ($r === 'owner'): ?>
                      <!-- Hidden input to keep owner true if disabled -->
                      <input type="hidden" name="perm[<?= e($r) ?>][<?= e($permKey) ?>]" value="1">
                    <?php endif; ?>
                  </td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="mt-6 flex justify-end">
        <button class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-lg font-semibold">Simpan Hak Akses</button>
      </div>
    </form>
  </div>

  <!-- Kolom Kanan: Manajemen PIN Staf -->
  <div class="space-y-4">
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
      <h2 class="font-bold text-lg mb-1">PIN Staf</h2>
      <p class="text-xs text-gray-500 mb-4">PIN digunakan untuk otorisasi void/diskon (4-6 angka).</p>
      
      <div class="space-y-4">
        <?php foreach ($users as $u): ?>
          <div class="border border-gray-100 rounded-xl p-3 bg-gray-50">
            <div class="flex justify-between items-start mb-2">
              <div>
                <p class="font-semibold text-sm"><?= e($u['name']) ?></p>
                <p class="text-xs text-gray-500 capitalize"><?= e($u['role']) ?> &middot; <?= e($u['email']) ?></p>
              </div>
              <?php if ($u['pin_hash']): ?>
                <span class="text-[10px] bg-green-100 text-green-700 px-2 py-0.5 rounded">PIN Aktif</span>
              <?php else: ?>
                <span class="text-[10px] bg-red-100 text-red-700 px-2 py-0.5 rounded">Belum Set</span>
              <?php endif; ?>
            </div>
            <form method="post" action="<?= base_url('settings/permissions/pin/' . (int) $u['id']) ?>" class="flex gap-2">
              <?= csrf_field() ?>
              <input type="password" name="pin" placeholder="PIN Baru (4-6 angka)" required pattern="\d{4,6}"
                     class="flex-1 rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
              <button class="bg-gray-800 hover:bg-black text-white px-3 py-1.5 rounded-lg text-sm font-medium">Set</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
