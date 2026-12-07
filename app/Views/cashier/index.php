<?php
/** @var array $shift @var array $categories @var array $products @var array $promotions @var array $members */
$productsJs = array_map(function ($p) {
    return [
        'id' => (int) $p['id'],
        'name' => $p['name'],
        'price' => (float) $p['base_price'],
        'category_id' => $p['category_id'] !== null ? (int) $p['category_id'] : null,
        'category_name' => $p['category_name'] ?? '-',
        'sold_out' => (int) $p['is_sold_out'],
    ];
}, $products);
$promosJs = array_map(function ($pr) {
    return [
        'id' => (int) $pr['id'],
        'name' => $pr['name'],
        'type' => $pr['type'],
        'value' => (float) $pr['value'],
        'min_purchase' => (float) $pr['min_purchase'],
    ];
}, $promotions);
?>
<div x-data="posApp()" x-init="init()" class="h-full flex flex-col lg:flex-row">

  <!-- KIRI: Produk -->
  <div class="flex-1 flex flex-col overflow-hidden">
    <!-- Search + kategori -->
    <div class="p-3 bg-white border-b border-gray-200 shrink-0">
      <input type="text" x-model="search" placeholder="Cari produk..."
             class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 mb-2">
      <div class="flex gap-2 overflow-x-auto no-scrollbar">
        <button @click="activeCat = null"
                :class="activeCat === null ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600'"
                class="px-3 py-1.5 rounded-full text-sm whitespace-nowrap">Semua</button>
        <?php foreach ($categories as $c): ?>
          <button @click="activeCat = <?= (int) $c['id'] ?>"
                  :class="activeCat === <?= (int) $c['id'] ?> ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600'"
                  class="px-3 py-1.5 rounded-full text-sm whitespace-nowrap"><?= e($c['name']) ?></button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Grid produk -->
    <div class="flex-1 overflow-y-auto p-3">
      <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
        <template x-for="p in filteredProducts" :key="p.id">
          <button @click="addToCart(p)" :disabled="p.sold_out === 1"
                  class="relative bg-white rounded-xl border border-gray-100 shadow-sm p-3 text-left hover:border-brand-500 transition disabled:opacity-50 disabled:cursor-not-allowed">
            <p class="font-medium text-sm leading-snug" x-text="p.name"></p>
            <p class="text-xs text-gray-400 mt-1" x-text="p.category_name"></p>
            <p class="text-brand-600 font-bold text-sm mt-2" x-text="fmt(p.price)"></p>
            <span x-show="p.sold_out === 1" class="absolute top-2 right-2 text-[10px] bg-red-100 text-red-700 px-1.5 py-0.5 rounded">Sold Out</span>
          </button>
        </template>
      </div>
      <p x-show="filteredProducts.length === 0" class="text-center text-gray-400 text-sm py-10">Tidak ada produk.</p>
    </div>
  </div>

  <!-- KANAN: Keranjang -->
  <div class="w-full lg:w-96 bg-white border-t lg:border-t-0 lg:border-l border-gray-200 flex flex-col shrink-0 max-h-[50vh] lg:max-h-none">
    <div class="p-3 border-b border-gray-100 flex items-center justify-between">
      <h2 class="font-bold">Keranjang</h2>
      <button @click="clearCart()" x-show="cart.length" class="text-xs text-red-600 hover:underline">Kosongkan</button>
    </div>

    <div class="flex-1 overflow-y-auto p-3 space-y-2">
      <template x-for="(it, idx) in cart" :key="idx">
        <div class="flex items-start gap-2 text-sm border-b border-gray-100 pb-2">
          <div class="flex-1">
            <p class="font-medium leading-snug" x-text="it.name"></p>
            <p class="text-xs text-gray-400" x-text="fmt(it.price) + ' x ' + it.qty"></p>
          </div>
          <div class="flex items-center gap-1">
            <button @click="dec(idx)" class="w-6 h-6 rounded bg-gray-100 text-gray-600">-</button>
            <span class="w-6 text-center" x-text="it.qty"></span>
            <button @click="inc(idx)" class="w-6 h-6 rounded bg-gray-100 text-gray-600">+</button>
          </div>
          <div class="w-20 text-right font-medium" x-text="fmt(it.price * it.qty)"></div>
        </div>
      </template>
      <p x-show="!cart.length" class="text-center text-gray-400 text-sm py-6">Keranjang kosong.</p>
    </div>

    <!-- Ringkasan -->
    <div class="border-t border-gray-200 p-3 space-y-2 text-sm">
      <div class="flex justify-between"><span class="text-gray-500">Subtotal</span><span x-text="fmt(subtotal)"></span></div>
      <div>
        <select x-model="promotionId" @change="recalc()"
                class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
          <option value="">- Tanpa Promo -</option>
          <template x-for="pr in promos" :key="pr.id">
            <option :value="pr.id" x-text="pr.name"></option>
          </template>
        </select>
      </div>
      <div class="flex justify-between text-gray-500"><span>Diskon</span><span x-text="'- ' + fmt(discount)"></span></div>
      <div class="flex justify-between font-bold text-base"><span>Total</span><span class="text-brand-600" x-text="fmt(total)"></span></div>

      <div class="grid grid-cols-2 gap-2 pt-1">
        <select x-model="channel" class="rounded-lg border border-gray-300 px-2 py-1.5 text-xs">
          <option value="dine_in">Dine In</option>
          <option value="takeaway">Take Away</option>
          <option value="gofood">GoFood</option>
          <option value="grabfood">GrabFood</option>
          <option value="shopeefood">ShopeeFood</option>
        </select>
        <select x-model="paymentMethod" class="rounded-lg border border-gray-300 px-2 py-1.5 text-xs">
          <option value="cash">Cash</option>
          <option value="qris">QRIS</option>
          <option value="debit">Debit</option>
          <option value="transfer">Transfer</option>
        </select>
      </div>

      <template x-if="paymentMethod === 'cash'">
        <div class="space-y-1">
          <label class="text-xs text-gray-500">Uang Bayar</label>
          <input type="number" x-model.number="paidAmount" min="0" step="500"
                 class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
          <div class="flex justify-between text-xs text-gray-500"><span>Kembalian</span><span x-text="fmt(change)"></span></div>
        </div>
      </template>

      <button @click="submitOrder()" :disabled="submitting || !cart.length"
              class="w-full bg-brand-600 hover:bg-brand-700 disabled:bg-gray-300 text-white font-semibold py-2.5 rounded-lg mt-1">
        <span x-show="!submitting">Bayar</span>
        <span x-show="submitting" x-cloak>Memproses...</span>
      </button>
    </div>
  </div>

  <!-- Toast -->
  <div x-show="toast" x-cloak x-transition
       :class="toastType === 'error' ? 'bg-red-600' : 'bg-green-600'"
       class="fixed bottom-4 left-1/2 -translate-x-1/2 text-white text-sm px-4 py-2 rounded-lg shadow-lg z-50">
    <span x-text="toast"></span>
  </div>
</div>

<script>
function posApp() {
  return {
    products: <?= json_encode($productsJs, JSON_UNESCAPED_UNICODE) ?>,
    variantsByProduct: <?= json_encode($variantsByProduct, JSON_UNESCAPED_UNICODE) ?>,
    promos: <?= json_encode($promosJs, JSON_UNESCAPED_UNICODE) ?>,
    csrfToken: <?= json_encode($csrfToken) ?>,
    search: '',
    activeCat: null,
    cart: [],
    promotionId: '',
    channel: 'dine_in',
    paymentMethod: 'cash',
    paidAmount: 0,
    submitting: false,
    toast: '',
    toastType: 'success',

    // History mixin properties
    showHistory: false,
    showDetail: false,
    showVoid: false,
    historySearch: '',
    historyOrders: [],
    detailOrder: null,
    detailItems: [],
    voidReason: '',
    voidPin: '',
    voiding: false,

    init() {
      const saved = localStorage.getItem('pos_cart');
      if (saved) { try { this.cart = JSON.parse(saved); } catch(e){} }
      this.loadHistory();
    },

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

    get filteredProducts() {
      return this.products.filter(p => {
        const okCat = this.activeCat === null || p.category_id === this.activeCat;
        const okSearch = this.search === '' || p.name.toLowerCase().includes(this.search.toLowerCase());
        return okCat && okSearch;
      });
    },

    get subtotal() { return this.cart.reduce((s, it) => s + it.price * it.qty, 0); },
    get discount() {
      if (!this.promotionId) return 0;
      const pr = this.promos.find(p => String(p.id) === String(this.promotionId));
      if (!pr || this.subtotal < pr.min_purchase) return 0;
      if (pr.type === 'percent') return this.subtotal * pr.value / 100;
      if (pr.type === 'fixed') return Math.min(pr.value, this.subtotal);
      return 0;
    },
    get total() { return Math.max(0, this.subtotal - this.discount); },
    get change() { return Math.max(0, (Number(this.paidAmount) || 0) - this.total); },

    save() { localStorage.setItem('pos_cart', JSON.stringify(this.cart)); },
    addToCart(p) {
      if (p.sold_out === 1) return;
      const existing = this.cart.find(it => it.product_id === p.id && !it.variant_id);
      if (existing) { existing.qty++; }
      else { this.cart.push({ product_id: p.id, variant_id: null, name: p.name, price: p.price, qty: 1 }); }
      this.save();
    },
    inc(idx) { this.cart[idx].qty++; this.save(); },
    dec(idx) {
      if (this.cart[idx].qty > 1) this.cart[idx].qty--;
      else this.cart.splice(idx, 1);
      this.save();
    },
    clearCart() { this.cart = []; this.promotionId = ''; this.paidAmount = 0; this.save(); },
    recalc() {},

    fmt(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); },

    formatTime(dt) {
      if (!dt) return '-';
      const d = new Date(dt);
      return d.toLocaleDateString('id-ID', { day:'2-digit', month:'short' }) + ' ' + d.toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' });
    },

    showToast(msg, type='success') {
      this.toast = msg; this.toastType = type;
      setTimeout(() => this.toast = '', 3000);
    },

    async submitOrder() {
      if (!this.cart.length) return;
      if (this.paymentMethod === 'cash' && (Number(this.paidAmount) || 0) < this.total) {
        this.showToast('Uang bayar kurang dari total.', 'error');
        return;
      }
      this.submitting = true;
      try {
        const res = await fetch('<?= base_url('cashier/checkout') ?>', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.csrfToken },
          body: JSON.stringify({
            items: this.cart.map(it => ({ product_id: it.product_id, variant_id: it.variant_id, qty: it.qty })),
            promotion_id: this.promotionId || null,
            channel: this.channel,
            payment_method: this.paymentMethod,
            paid_amount: this.paymentMethod === 'cash' ? this.paidAmount : this.total,
            _csrf: this.csrfToken
          })
        });
        const data = await res.json();
        if (!data.success) { this.showToast(data.error || 'Gagal.', 'error'); this.submitting = false; return; }

        this.clearCart();
        this.paidAmount = 0;
        this.submitting = false;
        this.showToast('Transaksi berhasil: ' + data.order.order_number);
        window.open('<?= base_url('cashier/receipt') ?>/' + data.order.order_id, '_blank');
      } catch (e) {
        this.submitting = false;
        this.showToast('Kesalahan jaringan.', 'error');
      }
    }
  }
}
</script>
