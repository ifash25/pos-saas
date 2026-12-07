<h1 class="text-xl font-bold mb-1">Login</h1>
<p class="text-sm text-gray-500 mb-6">Masuk ke akun kafe atau superadmin.</p>

<form method="post" action="<?= base_url('login') ?>" class="space-y-4">
  <?= csrf_field() ?>
  <div>
    <label class="block text-sm font-medium mb-1">Email</label>
    <input type="email" name="email" required autofocus
           value="<?= e(old('email')) ?>"
           class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
           placeholder="owner@kafe.test">
  </div>
  <div>
    <label class="block text-sm font-medium mb-1">Password</label>
    <input type="password" name="password" required
           class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-500"
           placeholder="â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢">
  </div>
  <button class="w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2.5 rounded-lg">Masuk</button>
</form>

<p class="text-center text-sm text-gray-500 mt-5">
  Belum punya akun? <a href="<?= base_url('register') ?>" class="text-brand-600 font-medium hover:underline">Daftar kafe</a>
</p>

<div class="mt-6 border-t pt-4 text-xs text-gray-400 space-y-1">
  <p class="font-semibold text-gray-500">Akun demo (password: <code>password</code>)</p>
  <p>Superadmin: superadmin@pos.test</p>
  <p>Owner: owner@kopisenja.test</p>
  <p>Kasir: kasir@kopisenja.test &middot; Barista: barista@kopisenja.test</p>
</div>
