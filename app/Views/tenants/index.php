<?php
/** @var array $tenants @var array $plans */
?>
<h1 class="text-2xl font-bold mb-1">Kelola Tenant</h1>
<p class="text-sm text-gray-500 mb-6">Daftar kafe penyewa, status langganan, dan aksi aktivasi/perpanjangan.</p>

<div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-gray-50 text-left text-gray-500">
        <tr>
          <th class="px-4 py-3">Kafe</th>
          <th class="px-4 py-3">Paket</th>
          <th class="px-4 py-3">Status</th>
          <th class="px-4 py-3">Aktif s/d</th>
          <th class="px-4 py-3">User / Device</th>
          <th class="px-4 py-3 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($tenants)): ?>
          <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada tenant.</td></tr>
        <?php else: foreach ($tenants as $t):
          $st = $t['subscription_status'];
          $badge = $st === 'active' ? 'bg-green-100 text-green-700' : ($st === 'trial' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700');
          $endsAt = $st === 'trial' ? ($t['trial_ends_at'] ?? '-') : ($t['subscription_ends_at'] ?? '-');
        ?>
          <tr class="border-t border-gray-100 hover:bg-gray-50">
            <td class="px-4 py-3">
              <div class="font-medium"><?= e($t['name']) ?></div>
              <div class="text-xs text-gray-400"><?= e($t['owner_email'] ?? '') ?></div>
            </td>
            <td class="px-4 py-3"><?= e($t['plan_name'] ?? '-') ?></td>
            <td class="px-4 py-3">
              <span class="text-xs px-2 py-0.5 rounded <?= $badge ?>"><?= e(ucfirst($st)) ?></span>
            </td>
            <td class="px-4 py-3 text-gray-600"><?= $endsAt !== '-' ? e(date('d M Y', strtotime($endsAt))) : '-' ?></td>
            <td class="px-4 py-3 text-gray-600"><?= (int) $t['user_count'] ?> / <?= (int) $t['device_count'] ?></td>
            <td class="px-4 py-3 text-right whitespace-nowrap">
              <details class="inline-block text-left">
                <summary class="cursor-pointer text-brand-600 hover:underline list-none">Aktivasi</summary>
                <div class="absolute right-4 z-20 mt-1 w-56 bg-white border border-gray-200 rounded-lg shadow-lg p-3">
                  <form method="post" action="<?= base_url('admin/tenants/' . (int) $t['id'] . '/activate') ?>" class="space-y-2">
                    <?= csrf_field() ?>
                    <label class="block text-xs text-gray-500">Pilih paket</label>
                    <select name="plan_id" class="w-full rounded border border-gray-300 px-2 py-1 text-sm">
                      <?php foreach ($plans as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= ($t['plan_id'] == $p['id']) ? 'selected' : '' ?>>
                          <?= e($p['name']) ?> - <?= rupiah($p['price']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <button class="w-full bg-brand-600 text-white text-sm py-1.5 rounded">Aktifkan / Perpanjang</button>
                  </form>
                </div>
              </details>
              <?php if ($st !== 'suspended'): ?>
              <form method="post" action="<?= base_url('admin/tenants/' . (int) $t['id'] . '/suspend') ?>" class="inline"
                    onsubmit="return confirm('Tangguhkan tenant ini?')">
                <?= csrf_field() ?>
                <button class="text-red-600 hover:underline ml-3">Suspend</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
