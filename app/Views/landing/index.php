<?php use App\Core\Auth; ?>

<!-- Hero Section -->
<section class="relative py-20 lg:py-28 overflow-hidden">
  <!-- Background Blob -->
  <div class="absolute top-0 right-0 -mr-20 -mt-20 w-96 h-96 rounded-full bg-brand-50 opacity-50 blur-3xl"></div>
  <div class="absolute bottom-0 left-0 -ml-20 -mb-20 w-72 h-72 rounded-full bg-orange-50 opacity-50 blur-3xl"></div>

  <div class="relative text-center max-w-3xl mx-auto">
    <span class="inline-block py-1 px-3 rounded-full bg-brand-100 text-brand-700 text-xs font-semibold tracking-wide uppercase mb-4">
      Solusi F&B Anda
    </span>
    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-gray-900 leading-tight tracking-tight">
      POS Modern untuk <br class="hidden sm:block">
      <span class="text-transparent bg-clip-text bg-gradient-to-r from-brand-600 to-orange-400">Cafe & Resto</span>
    </h1>
    <p class="mt-5 text-lg text-gray-600 max-w-2xl mx-auto">
      Kelola kasir, stok bahan baku, resep HPP, pesanan QR meja, dan channel ojol dalam satu platform yang terintegrasi.
    </p>
    <div class="mt-8 flex flex-col sm:flex-row justify-center gap-3">
      <?php if (Auth::check()): ?>
        <a href="<?= base_url('dashboard') ?>" class="bg-brand-600 hover:bg-brand-700 text-white px-8 py-3.5 rounded-xl font-semibold shadow-lg shadow-brand-500/30 transition-all hover:-translate-y-0.5">Buka Dashboard</a>
      <?php else: ?>
        <a href="<?= base_url('register') ?>" class="bg-brand-600 hover:bg-brand-700 text-white px-8 py-3.5 rounded-xl font-semibold shadow-lg shadow-brand-500/30 transition-all hover:-translate-y-0.5">Mulai Trial 14 Hari</a>
        <a href="<?= base_url('login') ?>" class="bg-white border border-gray-200 hover:border-brand-500 hover:text-brand-600 px-8 py-3.5 rounded-xl font-semibold shadow-sm transition-all">Masuk ke Akun</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Fitur Section -->
<section class="py-16">
  <div class="grid gap-6 sm:grid-cols-3">
    <!-- Fitur 1 -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition-shadow group">
      <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center mb-4 group-hover:scale-110 transition-transform">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
        </svg>
      </div>
      <h3 class="font-bold text-lg text-gray-900">Kasir Cepat</h3>
      <p class="mt-2 text-sm text-gray-500 leading-relaxed">Transaksi, shift, tutup kasir buta, dan struk thermal/web yang siap cetak.</p>
    </div>

    <!-- Fitur 2 -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition-shadow group">
      <div class="w-12 h-12 rounded-xl bg-green-50 text-green-600 flex items-center justify-center mb-4 group-hover:scale-110 transition-transform">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
        </svg>
      </div>
      <h3 class="font-bold text-lg text-gray-900">Stok & HPP Otomatis</h3>
      <p class="mt-2 text-sm text-gray-500 leading-relaxed">Resep per produk memotong stok bahan baku & hitung laba kotor secara otomatis.</p>
    </div>

    <!-- Fitur 3 -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition-shadow group">
      <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-4 group-hover:scale-110 transition-transform">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
        </svg>
      </div>
      <h3 class="font-bold text-lg text-gray-900">Omnichannel</h3>
      <p class="mt-2 text-sm text-gray-500 leading-relaxed">Self-order QR meja, KDS dapur, GoFood, GrabFood, ShopeeFood terhubung.</p>
    </div>
  </div>
</section>

<!-- Pricing Section -->
<section class="py-16">
  <div class="text-center mb-10">
    <h2 class="text-3xl font-extrabold text-gray-900">Pilih Paket Sesuai Kebutuhan</h2>
    <p class="mt-2 text-gray-500">Mulai gratis trial 14 hari, upgrade kapan saja.</p>
  </div>

  <div class="grid gap-6 sm:grid-cols-2 max-w-4xl mx-auto">
    <!-- Basic -->
    <div class="bg-white rounded-2xl border border-gray-200 p-8 shadow-sm">
      <h3 class="font-bold text-xl text-gray-900">Basic</h3>
      <p class="mt-4 flex items-baseline gap-1">
        <span class="text-4xl font-extrabold text-gray-900">Rp 45.000</span>
        <span class="text-sm font-medium text-gray-500">/bln</span>
      </p>
      <ul class="mt-6 space-y-3 text-sm text-gray-600">
        <li class="flex items-center gap-2"><svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> 1 outlet, 1 perangkat</li>
        <li class="flex items-center gap-2"><svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Maks. 3 pengguna</li>
        <li class="flex items-center gap-2"><svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Kasir standar & shift</li>
        <li class="flex items-center gap-2"><svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Promo & member</li>
      </ul>
      <a href="<?= base_url('register') ?>" class="mt-8 block w-full text-center border border-brand-600 text-brand-600 font-semibold py-2.5 rounded-xl hover:bg-brand-50 transition-colors">Pilih Basic</a>
    </div>

    <!-- Advance -->
    <div class="bg-white rounded-2xl border-2 border-brand-500 p-8 shadow-xl shadow-brand-500/10 relative">
      <div class="absolute top-0 right-8 -mt-3 bg-brand-500 text-white text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide">Paling Populer</div>
      <h3 class="font-bold text-xl text-brand-600">Advance</h3>
      <p class="mt-4 flex items-baseline gap-1">
        <span class="text-4xl font-extrabold text-gray-900">Rp 95.000</span>
        <span class="text-sm font-medium text-gray-500">/bln</span>
      </p>
      <ul class="mt-6 space-y-3 text-sm text-gray-600">
        <li class="flex items-center gap-2"><svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Semua fitur Basic</li>
        <li class="flex items-center gap-2"><svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> 2 perangkat, 5 pengguna</li>
        <li class="flex items-center gap-2"><svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Produk tanpa batas</li>
        <li class="flex items-center gap-2"><svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> KDS Dapur & Bar</li>
        <li class="flex items-center gap-2"><svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Self-order QR & Channel Ojol</li>
      </ul>
      <a href="<?= base_url('register') ?>" class="mt-8 block w-full text-center bg-brand-600 text-white font-semibold py-2.5 rounded-xl hover:bg-brand-700 shadow-md shadow-brand-500/30 transition-colors">Mulai Trial Advance</a>
    </div>
  </div>
</section>
