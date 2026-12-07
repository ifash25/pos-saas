<div>
  <div class="text-center mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Selamat Datang</h1>
    <p class="text-sm text-gray-500 mt-1">Masuk ke akun kafe atau superadmin Anda.</p>
  </div>

  <form method="post" action="<?= base_url('login') ?>" class="space-y-5">
    <?= csrf_field() ?>

    <div>
      <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
      <div class="relative">
        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.918l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.322 8.91a2.25 2.25 0 01-1.07-1.918V6.75" /></svg>
        </span>
        <input type="email" id="email" name="email" required autofocus
               value="<?= e(old('email')) ?>"
               class="w-full rounded-xl border border-gray-200 bg-gray-50 pl-10 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition"
               placeholder="nama@kafe.test">
      </div>
    </div>

    <div>
      <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
      <div class="relative">
        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" /></svg>
        </span>
        <input type="password" id="password" name="password" required
               class="w-full rounded-xl border border-gray-200 bg-gray-50 pl-10 pr-10 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition"
               placeholder="Masukkan password">
        <button type="button" onclick="togglePassword()" aria-label="Tampilkan password"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 transition">
          <svg id="eye-open" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
          <svg id="eye-closed" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c4.756 0 8.774-3.162 10.066-7.477a1.012 1.012 0 000-.639C20.774 7.662 16.756 4.5 12 4.5a10.477 10.477 0 00-8.02 3.723z" /><path stroke-linecap="round" stroke-linejoin="round" d="M9.88 9.88a3 3 0 104.24 4.24" /><path stroke-linecap="round" stroke-linejoin="round" d="M10.73 5.08A10.43 10.43 0 0112 5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639A10.43 10.43 0 0118.92 18.92" /><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" /></svg>
        </button>
      </div>
    </div>

    <button class="w-full bg-brand-600 hover:bg-brand-700 active:scale-[0.98] text-white font-semibold py-3 rounded-xl shadow-sm transition-all duration-150">
      Masuk
    </button>
  </form>

  <p class="text-center text-sm text-gray-500 mt-5">
    Belum punya akun? <a href="<?= base_url('register') ?>" class="text-brand-600 font-semibold hover:underline">Daftar kafe</a>
  </p>

  <div class="mt-6 rounded-xl bg-amber-50 border border-amber-100 p-4">
    <p class="text-xs font-semibold text-amber-800 mb-2 flex items-center gap-1">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126z" /><path stroke-linecap="round" stroke-linejoin="round" d="M12 15.75h.007v.008H12v-.008z" /></svg>
      Akun Demo (password: <code class="bg-amber-100 px-1 rounded">password</code>)
    </p>
    <div class="grid grid-cols-2 gap-1 text-xs text-amber-700">
      <span>Superadmin:</span><span class="font-mono">superadmin@pos.test</span>
      <span>Owner:</span><span class="font-mono">owner@kopisenja.test</span>
      <span>Kasir:</span><span class="font-mono">kasir@kopisenja.test</span>
      <span>Barista:</span><span class="font-mono">barista@kopisenja.test</span>
    </div>
  </div>
</div>

<script>
  function togglePassword() {
    var input = document.getElementById('password');
    var open = document.getElementById('eye-open');
    var closed = document.getElementById('eye-closed');
    if (input.type === 'password') {
      input.type = 'text';
      open.classList.add('hidden');
      closed.classList.remove('hidden');
    } else {
      input.type = 'password';
      open.classList.remove('hidden');
      closed.classList.add('hidden');
    }
    input.focus();
  }
</script>
