<?php
/** @var string $content */
use App\Core\Auth;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?= e($title ?? 'Kasir') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <script>
    tailwind.config = { theme: { extend: { colors: { brand: { 50:'#fff7ed',100:'#ffedd5',500:'#f97316',600:'#ea580c',700:'#c2410c' } } } } }
  </script>
  <style>
    [x-cloak]{display:none!important}
    .no-scrollbar::-webkit-scrollbar{display:none}
    .no-scrollbar{-ms-overflow-style:none;scrollbar-width:none}
    /* Custom Scrollbar */
    .custom-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 4px; }
    .custom-scrollbar:hover::-webkit-scrollbar-thumb { background: #9ca3af; }
    /* Sembunyikan panah input number */
    input[type=number]::-webkit-inner-spin-button, 
    input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
  </style>
</head>
<body class="bg-gray-50 text-gray-800 h-screen overflow-hidden flex flex-col" x-data="cashierLayout()" x-init="init()">

<!-- Header -->
<header class="bg-white border-b border-gray-200 h-16 flex items-center px-4 justify-between shrink-0 shadow-sm z-30 relative">
  <div class="flex items-center gap-3">
    <!-- Logo & Shift -->
    <a href="<?= base_url('dashboard') ?>" class="font-bold text-xl text-brand-600 flex items-center gap-1.5">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9l1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z" /></svg>
      KopiPOS SaaS
    </a>
    <span class="text-xs px-2 py-1 rounded-md bg-green-50 text-green-700 font-medium border border-green-200 hidden sm:inline-block">Shift Buka</span>
    <span class="text-xs px-2 py-1 rounded-md bg-gray-100 text-gray-600 font-medium border border-gray-200 hidden md:inline-flex items-center gap-1">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
      Cabang: Utama
    </span>
  </div>

  <!-- Desktop Nav -->
  <div class="hidden lg:flex items-center gap-6 text-sm font-medium text-gray-600">
    <a href="<?= base_url('shift') ?>" class="flex items-center gap-1.5 hover:text-brand-600 transition">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Shift
    </a>
    <a href="<?= base_url('dashboard') ?>" class="flex items-center gap-1.5 hover:text-brand-600 transition">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg> Dashboard
    </a>
    <button @click="showHistory = true" class="flex items-center gap-1.5 hover:text-brand-600 transition">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg> Riwayat
    </button>
  </div>

  <!-- Profile & Logout -->
  <div class="flex items-center gap-3 text-sm">
    <div class="flex items-center gap-2 border border-gray-200 rounded-full pl-1 pr-3 py-1 bg-gray-50 hidden sm:flex">
      <div class="w-7 h-7 bg-brand-100 text-brand-700 rounded-full flex items-center justify-center font-bold text-xs">
        <?= e(substr(Auth::user()['name'], 0, 1)) ?>
      </div>
      <div class="leading-tight">
        <p class="font-semibold text-xs"><?= e(Auth::user()['name']) ?></p>
        <p class="text-[10px] text-gray-500 capitalize"><?= e(Auth::user()['role']) ?></p>
      </div>
    </div>
    
    <!-- Mobile Menu Toggle -->
    <button @click="showMobileMenu = !showMobileMenu" class="lg:hidden p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>

    <a href="<?= base_url('logout') ?>" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="text-gray-400 hover:text-red-600 transition p-2" title="Keluar">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
    </a>
    <form id="logout-form" method="post" action="<?= base_url('logout') ?>" class="hidden"><?= csrf_field() ?></form>
  </div>
</header>

<!-- Mobile Dropdown Menu -->
<div x-show="showMobileMenu" x-cloak @click.away="showMobileMenu = false" class="lg:hidden absolute top-16 left-0 right-0 bg-white border-b border-gray-200 shadow-lg z-40 p-2 space-y-1">
  <a href="<?= base_url('shift') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg">Shift</a>
  <a href="<?= base_url('dashboard') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg">Dashboard</a>
  <button @click="showHistory = true; showMobileMenu = false" class="block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded-lg">Riwayat Transaksi</button>
</div>

<main class="flex-1 overflow-hidden relative"><?= $content ?></main>

<!-- Drawer Riwayat Transaksi -->
<div x-show="showHistory" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 bg-black/50 z-[60]" @click.self="showHistory = false">
  <div x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
       class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-2xl flex flex-col z-[70]">
    <div class="flex items-center justify-between p-4 border-b border-gray-200">
      <h2 class="font-bold text-lg">Riwayat Transaksi</h2>
      <button @click="showHistory = false" class="text-gray-400 hover:text-gray-600">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
      </button>
    </div>

    <div class="p-3 border-b border-gray-100">
      <input type="text" x-model="historySearch" placeholder="Cari nomor invoice..."
             class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
    </div>

    <div class="flex-1 overflow-y-auto p-3 space-y-2">
      <template x-for="o in filteredHistory" :key="o.id">
        <div @click="openDetail(o.id)" class="border border-gray-100 rounded-xl p-3 hover:border-brand-300 cursor-pointer transition">
          <div class="flex justify-between items-start mb-1">
            <div>
              <p class="font-mono text-xs text-gray-500" x-text="o.order_number"></p>
              <p class="text-sm font-semibold" x-text="fmt(o.total)"></p>
            </div>
            <span :class="o.status === 'void' ? 'bg-red-100 text-red-700' : (o.status === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700')"
                  class="text-[10px] px-2 py-0.5 rounded font-medium capitalize" x-text="o.status"></span>
          </div>
          <div class="flex justify-between text-xs text-gray-400 mt-1">
            <span x-text="o.channel.replace('_', ' ')"></span>
            <span x-text="formatTime(o.created_at)"></span>
          </div>
        </div>
      </template>
      <p x-show="filteredHistory.length === 0" class="text-center text-gray-400 text-sm py-10">Tidak ada transaksi.</p>
    </div>
  </div>
</div>

<!-- Modal Detail Transaksi -->
<div x-show="showDetail" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" @click.self="showDetail = false">
  <div x-show="showDetail" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0"
       class="bg-white rounded-2xl shadow-2xl w-full max-w-md max-h-[90vh] overflow-y-auto">
    <template x-if="detailOrder">
      <div>
        <div class="p-4 border-b border-gray-100 flex justify-between items-start">
          <div>
            <p class="font-mono text-sm text-gray-500" x-text="detailOrder.order_number"></p>
            <p class="font-bold text-lg" x-text="fmt(detailOrder.total)"></p>
            <p class="text-xs text-gray-400 mt-1" x-text="formatTime(detailOrder.created_at)"></p>
          </div>
          <button @click="showDetail = false" class="text-gray-400 hover:text-gray-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
          </button>
        </div>

        <div class="p-4 space-y-2">
          <template x-for="item in detailItems" :key="item.id">
            <div class="flex justify-between text-sm">
              <div class="flex-1">
                <p class="font-medium" x-text="item.name_snapshot"></p>
                <p class="text-xs text-gray-400" x-text="fmt(item.price) + ' x ' + item.qty"></p>
              </div>
              <span class="font-medium" x-text="fmt(item.subtotal)"></span>
            </div>
          </template>
        </div>

        <div class="px-4 pb-4 space-y-1 text-sm border-t border-gray-100 pt-3">
          <div class="flex justify-between text-gray-500"><span>Subtotal</span><span x-text="fmt(detailOrder.subtotal)"></span></div>
          <div class="flex justify-between text-gray-500"><span>Diskon</span><span x-text="'- ' + fmt(detailOrder.discount)"></span></div>
          <div class="flex justify-between text-gray-500"><span>Pajak</span><span x-text="fmt(detailOrder.tax)"></span></div>
          <div class="flex justify-between font-bold text-base"><span>Total</span><span x-text="fmt(detailOrder.total)"></span></div>
          <div class="flex justify-between text-xs text-gray-400"><span>Metode</span><span class="capitalize" x-text="detailOrder.payment_method"></span></div>
          <div class="flex justify-between text-xs text-gray-400"><span>Kasir</span><span x-text="detailOrder.cashier_name || '-' "></span></div>
          <template x-if="detailOrder.status === 'void'">
            <div class="mt-2 p-2 bg-red-50 rounded-lg text-xs text-red-700">
              <p class="font-semibold">Dibatalkan (Void)</p>
              <p x-text="'Alasan: ' + detailOrder.void_reason"></p>
            </div>
          </template>
        </div>

        <div class="p-4 border-t border-gray-100 space-y-2">
          <template x-if="detailOrder.status === 'pending'">
            <button @click="openPayModal()"
                    class="block w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-2.5 rounded-lg text-sm shadow-sm transition">
              Bayar Pesanan Ini
            </button>
          </template>
          <a :href="'<?= base_url('cashier/receipt') ?>/' + detailOrder.id" target="_blank"
             class="block w-full text-center bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 rounded-lg text-sm transition">
            Cetak Ulang Struk
          </a>
          <template x-if="detailOrder.status === 'paid'">
            <button @click="openVoidModal()"
                    class="block w-full bg-red-50 hover:bg-red-100 text-red-600 font-medium py-2 rounded-lg text-sm transition">
              Void Transaksi
            </button>
          </template>
        </div>
      </div>
    </template>
  </div>
</div>

<!-- Modal Pembayaran Pending -->
<div x-show="showPay" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 bg-black/50 z-[60] flex items-center justify-center p-4" @click.self="showPay = false">
  <div x-show="showPay" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0"
       class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6">
    <h3 class="font-bold text-lg mb-1">Pembayaran</h3>
    <p class="text-sm text-gray-500 mb-4" x-text="'Total tagihan: ' + fmt(detailOrder?.total || 0)"></p>

    <div class="space-y-3">
      <div>
        <label class="block text-sm font-medium mb-1">Metode Pembayaran</label>
        <select x-model="payMethod" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
          <option value="cash">Tunai (Cash)</option>
          <option value="qris">QRIS</option>
          <option value="debit">Debit</option>
          <option value="transfer">Transfer</option>
        </select>
      </div>
      <div x-show="payMethod === 'cash'">
        <label class="block text-sm font-medium mb-1">Uang Diterima</label>
        <input type="number" x-model.number="payAmount" min="0" step="1000"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 text-lg font-bold text-right">
        <div class="flex justify-between text-xs text-gray-500 mt-2">
          <span>Kembalian</span>
          <span class="font-bold text-gray-800" x-text="fmt(Math.max(0, payAmount - (detailOrder?.total || 0)))"></span>
        </div>
      </div>
    </div>

    <div class="flex gap-2 mt-6">
      <button @click="showPay = false" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2.5 rounded-lg text-sm">Batal</button>
      <button @click="submitPay()" :disabled="paying || (payMethod === 'cash' && payAmount < (detailOrder?.total || 0))"
              class="flex-1 bg-brand-600 hover:bg-brand-700 disabled:bg-gray-300 text-white font-bold py-2.5 rounded-lg text-sm shadow-sm transition">
        <span x-show="!paying">Konfirmasi Bayar</span>
        <span x-show="paying" x-cloak>Memproses...</span>
      </button>
    </div>
  </div>
</div>

<!-- Modal Void -->
<div x-show="showVoid" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 bg-black/50 z-[60] flex items-center justify-center p-4" @click.self="showVoid = false">
  <div x-show="showVoid" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0"
       class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6">
    <h3 class="font-bold text-lg mb-1">Void Transaksi</h3>
    <p class="text-sm text-gray-500 mb-4">Masukkan alasan dan PIN owner/supervisor untuk membatalkan transaksi ini.</p>

    <div class="space-y-3">
      <div>
        <label class="block text-sm font-medium mb-1">Alasan Pembatalan</label>
        <textarea x-model="voidReason" rows="2" placeholder="Contoh: Salah input, pelanggan batal..."
                  class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
      </div>
      <div>
        <label class="block text-sm font-medium mb-1">PIN Otorisasi</label>
        <input type="password" x-model="voidPin" placeholder="Masukkan PIN 4-6 digit" maxlength="6"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 tracking-widest text-center text-lg">
      </div>
    </div>

    <div class="flex gap-2 mt-5">
      <button @click="showVoid = false" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 rounded-lg text-sm transition">Batal</button>
      <button @click="submitVoid()" :disabled="voiding || !voidReason || !voidPin"
              class="flex-1 bg-red-500 hover:bg-red-600 disabled:bg-gray-300 text-white font-medium py-2 rounded-lg text-sm transition">
        <span x-show="!voiding">Konfirmasi Void</span>
        <span x-show="voiding" x-cloak>Memproses...</span>
      </button>
    </div>
  </div>
</div>

<script>
function cashierLayout() {
  return {
    csrfToken: <?= json_encode(\App\Core\Security::csrfToken()) ?>,
    showMobileMenu: false,
    showHistory: false,
    showDetail: false,
    showVoid: false,
    showPay: false,
    payMethod: 'cash',
    payAmount: 0,
    paying: false,
    historySearch: '',
    historyOrders: [],
    detailOrder: null,
    detailItems: [],
    voidReason: '',
    voidPin: '',
    voiding: false,
    toast: '',
    toastType: 'success',

    get filteredHistory() {
      if (!this.historySearch) return this.historyOrders;
      const q = this.historySearch.toLowerCase();
      return this.historyOrders.filter(o => o.order_number.toLowerCase().includes(q));
    },

    async loadHistory() {
      try {
        const res = await fetch('<?= base_url('api/cashier/transactions') ?>');
        const data = await res.json();
        if (data.success) {
          this.historyOrders = data.orders;
        } else {
          this.showToast(data.error || 'Gagal memuat riwayat.', 'error');
        }
      } catch (e) {
        this.showToast('Kesalahan jaringan saat memuat riwayat.', 'error');
      }
    },

    async openDetail(id) {
      try {
        const res = await fetch('<?= base_url('api/cashier/transactions') ?>/' + id);
        const data = await res.json();
        if (data.success) {
          this.detailOrder = data.order;
          this.detailItems = data.items;
          this.showDetail = true;
          this.showHistory = false;
        } else {
          this.showToast(data.error || 'Gagal memuat detail.', 'error');
        }
      } catch (e) {
        this.showToast('Kesalahan jaringan saat memuat detail.', 'error');
      }
    },

    openPayModal() {
      this.payMethod = 'cash';
      this.payAmount = this.detailOrder.total;
      this.showPay = true;
      this.showDetail = false;
    },

    async submitPay() {
      if (this.payMethod === 'cash' && this.payAmount < this.detailOrder.total) return;
      this.paying = true;
      try {
        const res = await fetch('<?= base_url('api/cashier/pay-pending') ?>', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.csrfToken },
          body: JSON.stringify({
            order_id: this.detailOrder.id,
            payment_method: this.payMethod,
            paid_amount: this.payAmount,
            _csrf: this.csrfToken
          })
        });
        const data = await res.json();
        if (data.success) {
          this.showToast('Pembayaran berhasil! Kembalian: ' + this.fmt(data.order.change));
          this.showPay = false;
          this.showHistory = false;
          this.loadHistory();
          window.open('<?= base_url('cashier/receipt') ?>/' + this.detailOrder.id, '_blank');
        } else {
          this.showToast(data.error || 'Gagal memproses pembayaran.', 'error');
        }
      } catch (e) {
        this.showToast('Kesalahan jaringan.', 'error');
      } finally {
        this.paying = false;
      }
    },

    openVoidModal() {
      this.voidReason = '';
      this.voidPin = '';
      this.showVoid = true;
      this.showDetail = false;
    },

    async submitVoid() {
      if (!this.voidReason || !this.voidPin) return;
      this.voiding = true;
      try {
        const res = await fetch('<?= base_url('api/cashier/void') ?>', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.csrfToken },
          body: JSON.stringify({
            order_id: this.detailOrder.id,
            reason: this.voidReason,
            pin: this.voidPin,
            _csrf: this.csrfToken
          })
        });
        const data = await res.json();
        if (data.success) {
          this.showToast('Transaksi berhasil di-void oleh ' + data.voided_by);
          this.showVoid = false;
          this.showHistory = false;
          this.loadHistory();
        } else {
          this.showToast(data.error || 'Gagal void.', 'error');
        }
      } catch (e) {
        this.showToast('Kesalahan jaringan.', 'error');
      } finally {
        this.voiding = false;
      }
    },

    fmt(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); },

    formatTime(dt) {
      if (!dt) return '-';
      const dateStr = dt.includes('T') ? dt : dt.replace(' ', 'T');
      const d = new Date(dateStr);
      if (isNaN(d.getTime())) return dt;
      return d.toLocaleDateString('id-ID', { day:'2-digit', month:'short' }) + ' ' + d.toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' });
    },

    showToast(msg, type='success') {
      this.toast = msg;
      this.toastType = type;
      setTimeout(() => this.toast = '', 3000);
    },

    init() {
      this.loadHistory();
      window.addEventListener('notify', (e) => {
        this.showToast(e.detail.msg, e.detail.type || 'success');
      });
    }
  };
}
</script>

<!-- Toast -->
<div x-show="toast" x-cloak x-transition
     :class="toastType === 'error' ? 'bg-red-600' : 'bg-green-600'"
     class="fixed bottom-6 left-1/2 -translate-x-1/2 text-white text-sm px-5 py-2.5 rounded-full shadow-xl z-[100] font-medium tracking-wide">
  <span x-text="toast"></span>
</div>

</body>
</html>
