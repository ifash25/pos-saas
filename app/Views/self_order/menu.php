<?php
/** @var string $token @var array $tenant @var array $table @var array $categories @var array $products @var array $productsByCategory @var string $csrfToken */
$productsJs = array_map(function ($p) {
    return [
        'id' => (int) $p['id'],
        'name' => $p['name'],
        'price' => (float) $p['base_price'],
        'description' => $p['description'] ?? '',
        'image' => $p['image'] ?? '',
        'category_id' => $p['category_id'] !== null ? (int) $p['category_id'] : null,
        'category_name' => $p['category_name'] ?? '-',
    ];
}, $products);
?>
<div x-data="selfOrderMenu()" x-init="init()" class="max-w-2xl mx-auto pb-24">

  <!-- Header -->
  <div class="bg-gradient-to-br from-brand-600 to-orange-500 text-white p-5">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-xl font-bold"><?= e($tenant['name']) ?></h1>
        <p class="text-sm opacity-90 mt-0.5">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
          Meja <?= e($table['number']) ?><?= !empty($table['name']) ? ' - ' . e($table['name']) : '' ?>
        </p>
      </div>
      <button @click="showCart = true" class="relative bg-white/20 hover:bg-white/30 rounded-full p-2.5 transition">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        <span x-show="cart.length > 0" x-cloak
              class="absolute -top-1 -right-1 bg-red-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center"
              x-text="cart.reduce((s, i) => s + i.qty, 0)"></span>
      </button>
    </div>
  </div>

  <!-- Search & Category Tabs -->
  <div class="bg-white border-b border-gray-200 sticky top-0 z-20">
    <div class="p-3">
      <input type="text" x-model="search" placeholder="Cari menu..."
             class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500">
    </div>
    <div class="flex gap-2 overflow-x-auto no-scrollbar px-3 pb-3">
      <button @click="activeCat = null"
              :class="activeCat === null ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600'"
              class="px-3 py-1.5 rounded-full text-sm whitespace-nowrap transition">Semua</button>
      <?php foreach ($categories as $c): ?>
        <button @click="activeCat = <?= (int) $c['id'] ?>"
                :class="activeCat === <?= (int) $c['id'] ?> ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600'"
                class="px-3 py-1.5 rounded-full text-sm whitespace-nowrap transition"><?= e($c['name']) ?></button>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Product List -->
  <div class="p-3 space-y-4">
    <template x-for="cat in visibleCategories" :key="cat.id">
      <div>
        <h2 class="font-bold text-gray-700 mb-2 px-1" x-text="cat.name"></h2>
        <div class="grid grid-cols-2 gap-3">
          <template x-for="p in productsByCat(cat.id)" :key="p.id">
            <button @click="addToCart(p)" class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden text-left hover:border-brand-400 transition">
              <div class="aspect-video bg-gray-100 flex items-center justify-center text-gray-300">
                <template x-if="p.image">
                  <img :src="p.image" :alt="p.name" class="w-full h-full object-cover">
                </template>
                <template x-if="!p.image">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </template>
              </div>
              <div class="p-3">
                <p class="font-medium text-sm leading-snug line-clamp-2" x-text="p.name"></p>
                <p class="text-brand-600 font-bold text-sm mt-1.5" x-text="fmt(p.price)"></p>
              </div>
            </button>
          </template>
        </div>
      </div>
    </template>
    <p x-show="totalVisible === 0" class="text-center text-gray-400 text-sm py-10">Tidak ada menu yang cocok.</p>
  </div>

  <!-- Floating Cart Button -->
  <div x-show="cart.length > 0" x-cloak
       class="fixed bottom-4 left-4 right-4 max-w-2xl mx-auto z-30">
    <button @click="showCart = true"
            class="w-full bg-brand-600 hover:bg-brand-700 text-white rounded-2xl shadow-lg p-3 flex items-center justify-between transition">
      <div class="flex items-center gap-2">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        <span class="font-semibold"><span x-text="cart.reduce((s, i) => s + i.qty, 0)"></span> item</span>
      </div>
      <span class="font-bold" x-text="fmt(subtotal)"></span>
    </button>
  </div>

  <!-- Cart Drawer -->
  <div x-show="showCart" x-cloak x-transition:enter="transition ease-out duration-300"
       x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
       x-transition:leave="transition ease-in duration-200"
       x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
       class="fixed inset-0 bg-black/50 z-40" @click.self="showCart = false">
    <div x-show="showCart" x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
         class="fixed inset-x-0 bottom-0 bg-white rounded-t-3xl shadow-2xl flex flex-col max-h-[85vh]">
      <div class="p-4 border-b border-gray-100 flex items-center justify-between">
        <h2 class="font-bold text-lg">Keranjang Anda</h2>
        <button @click="showCart = false" class="text-gray-400 hover:text-gray-600">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <div class="flex-1 overflow-y-auto p-4 space-y-2">
        <template x-for="(it, idx) in cart" :key="idx">
          <div class="flex items-start gap-3 border-b border-gray-100 pb-3">
            <div class="flex-1">
              <p class="font-medium text-sm" x-text="it.name"></p>
              <p class="text-xs text-gray-400" x-text="fmt(it.price)"></p>
              <template x-if="it.note">
                <p class="text-xs text-gray-500 mt-0.5 italic" x-text="'Catatan: ' + it.note"></p>
              </template>
            </div>
            <div class="flex items-center gap-2">
              <button @click="dec(idx)" class="w-7 h-7 rounded-full bg-gray-100 text-gray-600 font-bold">-</button>
              <span class="w-6 text-center font-medium" x-text="it.qty"></span>
              <button @click="inc(idx)" class="w-7 h-7 rounded-full bg-gray-100 text-gray-600 font-bold">+</button>
            </div>
            <div class="w-20 text-right font-semibold text-sm" x-text="fmt(it.price * it.qty)"></div>
          </div>
        </template>
        <p x-show="!cart.length" class="text-center text-gray-400 text-sm py-10">Keranjang masih kosong.</p>
      </div>

      <div class="border-t border-gray-200 p-4 space-y-3">
        <div>
          <label class="block text-xs font-medium text-gray-600 mb-1">Catatan untuk pesanan (opsional)</label>
          <textarea x-model="orderNotes" rows="2" placeholder="Contoh: kurang manis, tanpa bawang..."
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500"></textarea>
        </div>
        <div class="flex justify-between text-sm text-gray-500">
          <span>Subtotal</span>
          <span x-text="fmt(subtotal)"></span>
        </div>
        <button @click="submitOrder()" :disabled="submitting || !cart.length"
                class="w-full bg-brand-600 hover:bg-brand-700 disabled:bg-gray-300 text-white font-semibold py-3 rounded-xl transition">
          <span x-show="!submitting">Pesan Sekarang</span>
          <span x-show="submitting" x-cloak>Memproses...</span>
        </button>
        <p class="text-xs text-center text-gray-400">Pesanan akan diproses & dibayar di kasir</p>
      </div>
    </div>
  </div>

  <!-- Toast -->
  <div x-show="toast" x-cloak x-transition
       :class="toastType === 'error' ? 'bg-red-600' : 'bg-green-600'"
       class="fixed top-4 left-4 right-4 max-w-md mx-auto text-white text-sm px-4 py-2.5 rounded-lg shadow-lg z-50">
    <span x-text="toast"></span>
  </div>
</div>

<script>
function selfOrderMenu() {
  return {
    products: <?= json_encode($productsJs, JSON_UNESCAPED_UNICODE) ?>,
    csrfToken: <?= json_encode($csrfToken) ?>,
    submitUrl: '<?= base_url('q/' . $token . '/order') ?>',
    search: '',
    activeCat: null,
    cart: [],
    orderNotes: '',
    showCart: false,
    submitting: false,
    toast: '',
    toastType: 'success',

    init() {
      const saved = sessionStorage.getItem('so_cart');
      if (saved) { try { this.cart = JSON.parse(saved); } catch(e){} }
    },

    get visibleCategories() {
      const cats = [];
      const seen = new Set();
      this.filteredProducts.forEach(p => {
        if (p.category_id && !seen.has(p.category_id)) {
          seen.add(p.category_id);
          cats.push({ id: p.category_id, name: p.category_name });
        }
      });
      return cats;
    },

    get filteredProducts() {
      return this.products.filter(p => {
        const okCat = this.activeCat === null || p.category_id === this.activeCat;
        const okSearch = this.search === '' || p.name.toLowerCase().includes(this.search.toLowerCase());
        return okCat && okSearch;
      });
    },

    get totalVisible() { return this.filteredProducts.length; },

    productsByCat(catId) {
      return this.filteredProducts.filter(p => p.category_id === catId);
    },

    get subtotal() { return this.cart.reduce((s, it) => s + it.price * it.qty, 0); },

    fmt(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); },

    save() { sessionStorage.setItem('so_cart', JSON.stringify(this.cart)); },

    addToCart(p) {
      const existing = this.cart.find(it => it.product_id === p.id && !it.variant_id);
      if (existing) { existing.qty++; }
      else { this.cart.push({ product_id: p.id, variant_id: null, name: p.name, price: p.price, qty: 1, note: '' }); }
      this.save();
      this.showToast(p.name + ' ditambahkan');
    },
    inc(idx) { this.cart[idx].qty++; this.save(); },
    dec(idx) {
      if (this.cart[idx].qty > 1) this.cart[idx].qty--;
      else this.cart.splice(idx, 1);
      this.save();
    },

    showToast(msg, type='success') {
      this.toast = msg;
      this.toastType = type;
      setTimeout(() => this.toast = '', 2000);
    },

    async submitOrder() {
      if (!this.cart.length) return;
      this.submitting = true;
      try {
        const res = await fetch(this.submitUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.csrfToken },
          body: JSON.stringify({
            items: this.cart.map(it => ({ product_id: it.product_id, variant_id: it.variant_id, qty: it.qty, note: it.note })),
            notes: this.orderNotes,
            _csrf: this.csrfToken
          })
        });
        const data = await res.json();
        if (!data.success) {
          this.showToast(data.error || 'Gagal memproses pesanan.', 'error');
          this.submitting = false;
          return;
        }
        sessionStorage.removeItem('so_cart');
        this.cart = [];
        this.orderNotes = '';
        window.location.href = data.redirect;
      } catch (e) {
        this.showToast('Kesalahan jaringan. Silakan coba lagi.', 'error');
        this.submitting = false;
      }
    }
  };
}
</script>
