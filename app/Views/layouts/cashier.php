<?php
/** @var string $content */
use App\Core\Auth;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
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
  </style>
</head>
<body class="bg-gray-100 text-gray-800 h-screen overflow-hidden flex flex-col" x-data="cashierLayout()" x-init="init()">
<header class="bg-white border-b border-gray-200 h-14 flex items-center px-4 justify-between shrink-0">
  <div class="flex items-center gap-3">
    <a href="<?= base_url('dashboard') ?>" class="font-bold text-brand-600">â˜• <?= e(config('app.name')) ?></a>
    <span class="text-xs px-2 py-0.5 rounded bg-green-100 text-green-700">Shift Buka</span>
  </div>
  <div class="flex items-center gap-3 text-sm">
    <a href="<?= base_url('shift') ?>" class="text-gray-600 hover:text-brand-600">Shift</a>
    <a href="<?= base_url('dashboard') ?>" class="text-gray-600 hover:text-brand-600">Dashboard</a>
    <button @click="showHistory = true" class="text-gray-600 hover:text-brand-600 flex items-center gap-1">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
      Riwayat
    </button>
    <span class="text-gray-500"><?= e(Auth::user()['name']) ?></span>
  </div>
</header>
<main class="flex-1 overflow-hidden"><?= $content ?></main>

<!-- Drawer Riwayat Transaksi -->
<div x-show="showHistory" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 bg-black/50 z-40" @click.self="showHistory = false">
  <div x-show="showHistory" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
       class="fixed inset-y-0 right-0 w-full max-w-lg bg-white shadow-2xl flex flex-col">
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
          <div class="flex justify-between font-bold text-base"><span>Total</span><span x-text="fmt(detailOrder.total)"></span></div>
          <div class="flex justify-between text-xs text-gray-400"><span>Metode</span><span class="capitalize" x-text="detailOrder.payment_method"></span></div>
          <div class="flex justify-between text-xs text-gray-400"><span>Kasir</span><span x-text="detailOrder.cashier_name || '-'"></span></div>
          <template x-if="detailOrder.status === 'void'">
            <div class="mt-2 p-2 bg-red-50 rounded-lg text-xs text-red-700">
              <p class="font-semibold">Dibatalkan (Void)</p>
              <p x-text="'Alasan: ' + detailOrder.void_reason"></p>
              <p x-text="'Oleh: ' + (detailOrder.voided_at || '')"></p>
            </div>
          </template>
        </div>

        <div class="p-4 border-t border-gray-100 space-y-2">
          <template x-if="detailOrder.status === 'pending'">
            <button @click="openPayModal()"
                    class="block w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-2.5 rounded-lg text-sm shadow-sm">
              Bayar Pesanan Ini
            </button>
          </template>
          <a :href="'<?= base_url('cashier/receipt') ?>/' + detailOrder.id" target="_blank"
             class="block w-full text-center bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 rounded-lg text-sm">
            Cetak Ulang Struk
          </a>
          <button @click="sendWhatsApp()"
                  class="block w-full bg-green-500 hover:bg-green-600 text-white font-medium py-2 rounded-lg text-sm">
            Kirim WhatsApp
          </button>
          <template x-if="detailOrder.status === 'paid'">
            <button @click="openVoidModal()"
                    class="block w-full bg-red-500 hover:bg-red-600 text-white font-medium py-2 rounded-lg text-sm">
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
              class="flex-1 bg-brand-600 hover:bg-brand-700 disabled:bg-gray-300 text-white font-bold py-2.5 rounded-lg text-sm shadow-sm">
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
      <button @click="showVoid = false" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 rounded-lg text-sm">Batal</button>
      <button @click="submitVoid()" :disabled="voiding || !voidReason || !voidPin"
              class="flex-1 bg-red-500 hover:bg-red-600 disabled:bg-gray-300 text-white font-medium py-2 rounded-lg text-sm">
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
        if (data.success) this.historyOrders = data.orders;
      } catch (e) { console.error(e); }
    },

    async openDetail(id) {
      try {
        const res = await fetch('<?= base_url('api/cashier/transactions') ?>/' + id);
        const data = await res.json();
        if (data.success) {
          this.detailOrder = data.order;
          this.detailItems = data.items;
          this.showDetail = true;
        }
      } catch (e) { console.error(e); }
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

    sendWhatsApp() {
      if (!this.detailOrder) return;
      const o = this.detailOrder;
      const items = this.detailItems.map(i => '- ' + i.name_snapshot + ' x' + i.qty).join('\n');
      const text = `*Struk ${o.order_number}*\n${items}\n\nSubtotal: ${this.fmt(o.subtotal)}\nDiskon: -${this.fmt(o.discount)}\n*Total: ${this.fmt(o.total)}*\nMetode: ${o.payment_method}\nKasir: ${o.cashier_name || '-'}`;
      window.open('https://wa.me/?text=' + encodeURIComponent(text), '_blank');
    },

    fmt(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); },

    formatTime(dt) {
      if (!dt) return '-';
      const d = new Date(dt);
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
     class="fixed bottom-4 left-1/2 -translate-x-1/2 text-white text-sm px-4 py-2 rounded-lg shadow-lg z-[70]">
  <span x-text="toast"></span>
</div>
</body>
</html>
