<?php use App\Core\Auth; ?>
<section class="text-center py-12 sm:py-20">
  <h1 class="text-3xl sm:text-5xl font-extrabold text-gray-900 leading-tight">
    POS Modern untuk <span class="text-brand-600">Cafe & Resto</span>
  </h1>
  <p class="mt-4 text-gray-600 max-w-2xl mx-auto text-base sm:text-lg">
    Kelola kasir, stok bahan baku, resep HPP, pesanan QR meja, dan channel ojol dalam satu platform.
    Multi-outlet, multi-kasir, siap pakai.
  </p>
  <div class="mt-8 flex flex-wrap justify-center gap-3">
    <?php if (Auth::check()): ?>
      <a href="<?= base_url('dashboard') ?>" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-3 rounded-xl font-semibold">Buka Dashboard</a>
    <?php else: ?>
      <a href="<?= base_url('register') ?>" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-3 rounded-xl font-semibold">Mulai Trial 14 Hari</a>
      <a href="<?= base_url('login') ?>" class="bg-white border border-gray-300 hover:border-brand-500 px-6 py-3 rounded-xl font-semibold">Login</a>
    <?php endif; ?>
  </div>
</section>

<section class="grid gap-5 sm:grid-cols-3 py-6">
  <?php
  $features = [
    ['Kasir Cepat','Transaksi, shift, tutup kasir buta, struk thermal & web.'],
    ['Stok & HPP Otomatis','Resep per produk memotong stok bahan baku & hitung laba kotor.'],
    ['Omnichannel','Self-order QR meja, KDS dapur, GoFood, GrabFood, ShopeeFood.'],
  ];
  foreach ($features as [$featTitle, $desc]): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
      <h3 class="font-bold text-lg"><?= e($featTitle) ?></h3>
      <p class="mt-1 text-sm text-gray-600"><?= e($desc) ?></p>
    </div>
  <?php endforeach; ?>
</section>

<section class="py-10">
  <h2 class="text-center text-2xl font-bold mb-6">Pilih Paket</h2>
  <div class="grid gap-5 sm:grid-cols-2 max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-gray-200 p-6">
      <h3 class="font-bold text-xl">Basic</h3>
      <p class="text-3xl font-extrabold mt-2">Rp 45.000<span class="text-sm font-normal text-gray-500">/bln</span></p>
      <ul class="mt-4 space-y-1 text-sm text-gray-600">
        <li>1 outlet, 1 perangkat, 3 pengguna</li>
        <li>Kasir standar & multi-kasir</li>
        <li>Shift & tutup kasir buta</li>
        <li>Promo otomatis & level member</li>
      </ul>
    </div>
    <div class="bg-white rounded-2xl border-2 border-brand-500 p-6 relative">
      <span class="absolute -top-3 left-6 bg-brand-500 text-white text-xs px-3 py-1 rounded-full">Populer</span>
      <h3 class="font-bold text-xl">Advance</h3>
      <p class="text-3xl font-extrabold mt-2">Rp 95.000<span class="text-sm font-normal text-gray-500">/bln</span></p>
      <ul class="mt-4 space-y-1 text-sm text-gray-600">
        <li>Semua fitur Basic</li>
        <li>2 perangkat, 5 pengguna, produk unlimited</li>
        <li>Self-order QR meja & KDS</li>
        <li>Resep HPP otomatis & channel ojol</li>
      </ul>
    </div>
  </div>
  <p class="text-center text-sm text-gray-500 mt-6">Daftar sekarang & dapatkan <strong>trial 14 hari paket Advance</strong>.</p>
</section>
