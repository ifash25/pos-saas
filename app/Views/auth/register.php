<h1 class="text-xl font-bold mb-1">Daftar Kafe Baru</h1>
<p class="text-sm text-gray-500 mb-6">Dapatkan trial 14 hari paket Advance. Tanpa kartu kredit.</p>

<form method="post" action="<?= base_url('register') ?>" class="space-y-4">
  <?= csrf_field() ?>
  <div>
    <label class="block text-sm font-medium mb-1">Nama Kafe</label>
    <input type="text" name="cafe_name" required value="<?= e(old('cafeName')) ?>"
           class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
           placeholder="Kopi Senja">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Nama Owner</label>
    <input type="text" name="owner_name" required value="<?= e(old('ownerName')) ?>"
           class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
           placeholder="Budi Santoso">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Email</label>
    <input type="email" name="email" required value="<?= e(old('email')) ?>"
           class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
           placeholder="owner@kafe.test">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">No. WhatsApp</label>
    <input type="text" name="phone" value="<?= e(old('phone')) ?>"
           class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
           placeholder="081234567890">
  </div>
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
      <label class="block text-sm font-medium mb-1">Password</label>
      <input type="password" name="password" required minlength="8"
             class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">Konfirmasi</label>
      <input type="password" name="password_confirm" required minlength="8"
             class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500">
    </div>
  </div>
  <button class="w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2.5 rounded-lg">Daftar & Mulai Trial</button>
</form>

<p class="text-center text-sm text-gray-500 mt-5">
  Sudah punya akun? <a href="<?= base_url('login') ?>" class="text-brand-600 font-medium hover:underline">Login</a>
</p>
