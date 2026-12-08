<?php
/** @var array $shift @var array $categories @var array $products @var array $promotions @var array $members @var array $tenant */
$productsJs = array_map(function ($p) {
    return [
        'id' => (int) $p['id'],
        'name' => $p['name'],
        'price' => (float) $p['base_price'],
        'category_id' => $p['category_id'] !== null ? (int) $p['category_id'] : null,
        'category_name' => $p['category_name'] ?? '-',
        'sold_out' => (int) $p['is_sold_out'],
        'image' => $p['image'] ?? '',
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
<div x-data="posApp()" x-init="init()" class="h-full relative flex flex-col lg:flex-row overflow-hidden bg-gray-50">

  <!-- KIRI: Produk -->
  <div class="flex-1 flex flex-col overflow-hidden h-full">
    <!-- Search & Filter -->
    <div class="p-3 md:p-4 bg-white border-b border-gray-200 shrink-0">
      <div class="relative">
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
          <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" /></svg>
        </div>
        <input type="text" x-model="search" placeholder="Cari produk... (F2)"
               class="w-full rounded-lg border border-gray-300 pl-10 pr-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500 transition-shadow">
      </div>
      
      <div class="flex gap-2 overflow-x-auto no-scrollbar mt-3 pb-1">
        <button @click="activeCat = null"
                :class="activeCat === null ? 'bg-brand-600 text-white border-brand-600 shadow-sm' : 'bg-white text-gray-600 border-gray-300 hover:bg-gray-50'"
                class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap border transition">Semua</button>
        <?php foreach ($categories as $c): ?>
          <button @click="activeCat = <?= (int) $c['id'] ?>"
                  :class="activeCat === <?= (int) $c['id'] ?> ? 'bg-brand-600 text-white border-brand-600 shadow-sm' : 'bg-white text-gray-600 border-gray-300 hover:bg-gray-50'"
                  class="px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap border transition"><?= e($c['name']) ?></button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Product Grid -->
    <div class="flex-1 overflow-y-auto p-3 md:p-4">
      <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-3 md:gap-4">
        <template x-for="p in filteredProducts" :key="p.id">
          <button @click="handleProductClick(p)" :disabled="p.sold_out === 1"
                  class="group relative bg-white rounded-xl border border-gray-100 shadow-sm text-left hover:border-brand-500 hover:shadow-md transition disabled:opacity-50 disabled:cursor-not-allowed flex flex-col overflow-hidden">
            <!-- Image -->
            <div class="aspect-square bg-gray-50 relative overflow-hidden flex items-center justify-center">
              <template x-if="p.image">
                <img :src="p.image.startsWith('http') ? p.image : '<?= base_url() ?>' + p.image" 
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300" :alt="p.name">
              </template>
              <template x-if="!p.image">
                <div class="text-gray-300 group-hover:scale-110 transition duration-300 flex flex-col items-center">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                </div>
              </template>
              <span x-show="p.sold_out === 1" class="absolute top-2 right-2 text-[10px] bg-red-600 text-white px-2 py-0.5 rounded-full font-semibold shadow-sm z-10">Habis</span>
            </div>
            <!-- Content -->
            <div class="p-3 flex-1 flex flex-col justify-between">
              <div>
                <p class="font-semibold text-sm text-gray-800 leading-tight line-clamp-2" x-text="p.name"></p>
                <p class="text-[11px] text-gray-400 mt-0.5" x-text="p.category_name"></p>
              </div>
              <div class="mt-2 flex items-center justify-between">
                <p class="text-brand-600 font-bold text-sm" x-text="fmt(p.price)"></p>
                <span class="text-[10px] text-gray-400 bg-gray-50 px-1.5 py-0.5 rounded border border-gray-100">Stok: <span x-text="99"></span></span>
              </div>
            </div>
          </button>
        </template>
      </div>
      <p x-show="filteredProducts.length === 0" class="text-center text-gray-400 text-sm py-12">
        Produk tidak ditemukan.
      </p>
    </div>
  </div>

  <!-- FAB Mobile Cart -->
  <button @click="showMobileCart = true" x-show="!showMobileCart" class="lg:hidden fixed bottom-6 right-6 bg-brand-600 text-white rounded-full p-4 shadow-xl z-40 flex items-center justify-center transition-transform hover:scale-105">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
    <span x-show="cart.length > 0" class="absolute -top-1 -right-1 bg-red-500 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center border-2 border-white" x-text="cart.reduce((s, i) => s + i.qty, 0)"></span>
  </button>

  <!-- Mobile Cart Backdrop -->
  <div x-show="showMobileCart" x-cloak @click="showMobileCart = false" class="lg:hidden fixed inset-0 bg-black/50 z-40 transition-opacity"></div>

  <!-- KANAN: Keranjang (Sidebar / Drawer) -->
  <div class="fixed inset-y-0 right-0 z-50 w-full sm:w-[400px] bg-white border-l border-gray-200 flex flex-col h-full transform transition-transform duration-300 lg:static lg:w-[400px] lg:translate-x-0 shadow-2xl lg:shadow-none overflow-hidden"
       :class="showMobileCart ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'">
    
    <!-- Header Cart -->
    <div class="p-4 border-b border-gray-200 flex items-center justify-between shrink-0 bg-white">
      <h2 class="font-bold text-lg text-gray-800">Keranjang (<span x-text="cart.reduce((s, i) => s + i.qty, 0)"></span>)</h2>
      <div class="flex items-center gap-3">
        <button @click="clearCart()" x-show="cart.length" class="text-xs text-red-500 hover:text-red-700 font-medium flex items-center gap-1 transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
          Kosongkan
        </button>
        <button @click="showMobileCart = false" class="lg:hidden text-gray-400 hover:text-gray-600 p-1">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
      </div>
    </div>

    <!-- Scrollable Content (Items + Checkout) -->
    <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden custom-scrollbar w-full">
      <!-- Cart Items -->
      <div class="p-4 space-y-3 bg-gray-50/50">
      <template x-for="(it, idx) in cart" :key="idx">
        <div class="flex items-start gap-3 text-sm bg-white p-3 rounded-xl border border-gray-100 shadow-sm">
          <div class="flex-1 min-w-0">
            <p class="font-semibold text-gray-800 leading-tight break-words" x-text="it.name"></p>
            <p class="text-[11px] text-gray-500 mt-1" x-show="it.note" x-text="it.note"></p>
            <p class="text-brand-600 font-medium text-xs mt-1" x-text="fmt(it.price)"></p>
          </div>
          <div class="flex flex-col items-end gap-2">
            <div class="flex items-center border border-gray-200 rounded-lg bg-gray-50">
              <button @click="dec(idx)" class="px-2 py-1 text-gray-500 hover:text-gray-800 hover:bg-gray-200 rounded-l-lg transition">-</button>
              <span class="w-8 text-center text-sm font-semibold text-gray-800" x-text="it.qty"></span>
              <button @click="inc(idx)" class="px-2 py-1 text-gray-500 hover:text-gray-800 hover:bg-gray-200 rounded-r-lg transition">+</button>
            </div>
            <span class="font-bold text-sm text-gray-800" x-text="fmt(it.price * it.qty)"></span>
          </div>
        </div>
      </template>
        <div x-show="!cart.length" class="flex flex-col items-center justify-center text-gray-400 space-y-3 opacity-60 py-12">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
          <p class="text-sm">Keranjang masih kosong</p>
        </div>
      </div>

      <!-- Checkout Area -->
      <div class="border-t border-gray-200 p-3 sm:p-4 bg-white space-y-3 w-full">
      
      <!-- Customer Info -->
      <div>
        <input type="text" x-model="customerName" placeholder="Nama Pelanggan / No. Meja" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-brand-500 focus:border-brand-500 focus:outline-none transition-shadow">
      </div>

      <!-- Channel & Payment Method -->
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-[11px] text-gray-500 mb-1">Tipe Pesanan</label>
          <select x-model="channel" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm focus:ring-brand-500 focus:border-brand-500 focus:outline-none">
            <option value="dine_in">Dine In</option>
            <option value="takeaway">Take Away</option>
            <option value="gofood">GoFood</option>
            <option value="grabfood">GrabFood</option>
            <option value="shopeefood">ShopeeFood</option>
          </select>
        </div>
        <div>
          <label class="block text-[11px] text-gray-500 mb-1">Metode Pembayaran</label>
          <select x-model="paymentMethod" class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm focus:ring-brand-500 focus:border-brand-500 focus:outline-none">
            <option value="cash">Cash</option>
            <option value="qris">QRIS</option>
            <option value="debit">Debit</option>
            <option value="transfer">Transfer</option>
          </select>
        </div>
      </div>

      <!-- Totals -->
      <div class="space-y-1.5 text-sm text-gray-600 pt-2 border-t border-gray-100">
        <div class="flex justify-between"><span>Subtotal</span><span class="font-medium text-gray-800" x-text="fmt(subtotal)"></span></div>
        <div class="flex justify-between items-center">
          <span>Promo</span>
          <select x-model="promotionId" class="text-xs border-none bg-transparent text-right text-gray-800 focus:ring-0 cursor-pointer max-w-[150px] truncate font-medium hover:text-brand-600 transition">
            <option value="">- Tanpa Promo -</option>
            <template x-for="pr in promos" :key="pr.id">
              <option :value="pr.id" x-text="pr.name"></option>
            </template>
          </select>
        </div>
        <div class="flex justify-between"><span>Diskon</span><span class="font-medium text-gray-800" x-text="'- ' + fmt(discount)"></span></div>
        <div class="flex justify-between">
          <span>Pajak (PB1 <span x-text="taxRate * 100"></span>%)</span>
          <span class="font-medium text-gray-800" x-text="fmt(tax)"></span>
        </div>
        <div class="flex justify-between font-bold text-lg text-gray-800 pt-2 mt-1 border-t border-gray-100 border-dashed">
          <span>Total</span><span class="text-brand-600" x-text="fmt(total)"></span>
        </div>
      </div>

      <!-- Payment Input & Quick Cash -->
      <div x-show="paymentMethod === 'cash'" class="space-y-2">
        <label class="block text-[11px] text-gray-500">Uang Bayar</label>
        <div class="relative">
          <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-500 text-sm font-medium">Rp</span>
          <input type="number" x-model.number="paidAmount" class="w-full border border-gray-300 rounded-lg pl-9 pr-3 py-2.5 text-lg font-bold text-gray-800 focus:ring-brand-500 focus:border-brand-500 focus:outline-none transition-shadow" placeholder="0">
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
          <button @click="paidAmount = total" class="border border-gray-300 rounded-lg py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 hover:border-gray-400 transition">Uang Pas</button>
          <button @click="paidAmount = Math.ceil(total / 5000) * 5000" class="border border-gray-300 rounded-lg py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 hover:border-gray-400 transition" x-text="fmt(Math.ceil(total / 5000) * 5000)"></button>
          <button @click="paidAmount = Math.ceil(total / 10000) * 10000" class="border border-gray-300 rounded-lg py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 hover:border-gray-400 transition" x-text="fmt(Math.ceil(total / 10000) * 10000)"></button>
          <button @click="paidAmount = Math.ceil(total / 50000) * 50000" class="border border-gray-300 rounded-lg py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 hover:border-gray-400 transition" x-text="fmt(Math.ceil(total / 50000) * 50000)"></button>
        </div>
        <div class="flex justify-between text-xs text-gray-500 mt-1">
          <span>Kembalian</span>
          <span class="font-bold text-gray-800" x-text="fmt(Math.max(0, paidAmount - total))"></span>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="grid grid-cols-2 gap-3 pt-2">
        <button @click="holdOrder()" :disabled="!cart.length" class="border border-gray-300 rounded-xl py-3 text-sm font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2 transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" /></svg>
          Simpan / Hold
        </button>
        <button @click="submitOrder()" :disabled="submitting || !cart.length || (paymentMethod === 'cash' && paidAmount < total)" class="bg-brand-600 hover:bg-brand-700 text-white rounded-xl py-3 text-sm font-bold shadow-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2 transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
          <span x-text="submitting ? 'Memproses...' : 'Bayar'"></span>
        </button>
      </div>
    </div>
  </div>

  <!-- Modal Varian -->
  <div x-show="showVariantModal" x-cloak class="fixed inset-0 bg-black/50 z-[60] flex items-center justify-center p-4" @click.self="showVariantModal = false">
    <div x-show="showVariantModal" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100"
         class="bg-white rounded-2xl shadow-xl w-full max-w-sm overflow-hidden">
      <template x-if="selectedProductForVariant">
        <div>
          <div class="p-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
            <h3 class="font-bold text-lg text-gray-800" x-text="selectedProductForVariant.name"></h3>
            <button @click="showVariantModal = false" class="text-gray-400 hover:text-gray-600"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg></button>
          </div>
          <div class="p-4 space-y-4 max-h-[60vh] overflow-y-auto">
            <template x-if="variantsByProduct[selectedProductForVariant.id]">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Varian</label>
                <div class="space-y-2">
                  <template x-for="v in variantsByProduct[selectedProductForVariant.id]" :key="v.id">
                    <label class="flex items-center gap-3 p-2.5 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 transition" :class="selectedVariantId == v.id ? 'border-brand-500 bg-brand-50/30' : ''">
                      <input type="radio" :value="v.id" x-model="selectedVariantId" class="text-brand-600 focus:ring-brand-500">
                      <span class="flex-1 text-sm font-medium text-gray-700" x-text="v.name"></span>
                      <span class="text-xs font-medium text-gray-500" x-text="v.extra_price > 0 ? '+ ' + fmt(v.extra_price) : 'Gratis'"></span>
                    </label>
                  </template>
                </div>
              </div>
            </template>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Catatan (opsional)</label>
              <input type="text" x-model="selectedNote" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-brand-500 focus:border-brand-500" placeholder="Contoh: Less Sugar, Tanpa Es">
            </div>
          </div>
          <div class="p-4 border-t border-gray-100 flex gap-3 bg-gray-50">
            <button @click="showVariantModal = false" class="flex-1 border border-gray-300 rounded-lg py-2.5 text-sm font-medium text-gray-700 hover:bg-white transition">Batal</button>
            <button @click="confirmAddToCart()" class="flex-1 bg-brand-600 text-white rounded-lg py-2.5 text-sm font-bold shadow-sm hover:bg-brand-700 transition">Tambah</button>
          </div>
        </div>
      </template>
    </div>
  </div>

  <!-- Modal Hold Orders -->
  <div x-show="showHeldModal" x-cloak class="fixed inset-0 bg-black/50 z-[60] flex items-center justify-center p-4" @click.self="showHeldModal = false">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden flex flex-col max-h-[80vh]">
      <div class="p-4 border-b flex justify-between items-center">
        <h3 class="font-bold text-lg">Pesanan Ditahan</h3>
        <button @click="showHeldModal = false" class="text-gray-400 hover:text-gray-600">&times;</button>
      </div>
      <div class="p-4 overflow-y-auto space-y-2">
        <template x-for="(ho, i) in heldOrders" :key="i">
          <div class="border border-gray-200 rounded-lg p-3 hover:border-brand-500 cursor-pointer" @click="resumeOrder(i)">
            <div class="flex justify-between items-center">
              <p class="font-semibold text-sm" x-text="ho.customerName || 'Tanpa Nama'"></p>
              <span class="text-brand-600 font-bold text-sm" x-text="fmt(ho.total)"></span>
            </div>
            <p class="text-xs text-gray-500" x-text="ho.items.length + ' item â€¢ ' + ho.time"></p>
          </div>
        </template>
        <p x-show="!heldOrders.length" class="text-center text-gray-400 py-6 text-sm">Tidak ada pesanan ditahan.</p>
      </div>
    </div>
  </div>

</div>

<script>
function posApp() {
  return {
    products: <?= json_encode($productsJs, JSON_UNESCAPED_UNICODE) ?>,
    variantsByProduct: <?= json_encode($variantsByProduct, JSON_UNESCAPED_UNICODE) ?>,
    promos: <?= json_encode($promosJs, JSON_UNESCAPED_UNICODE) ?>,
    csrfToken: <?= json_encode($csrfToken) ?>,
    taxRate: <?= json_encode(isset($tenant['tax_rate']) && $tenant['tax_rate'] !== null ? (float) $tenant['tax_rate'] / 100 : 0.10) ?>,
    search: '',
    activeCat: null,
    cart: [],
    customerName: '',
    promotionId: '',
    channel: 'dine_in',
    paymentMethod: 'cash',
    paidAmount: 0,
    submitting: false,
    
    // Modals state
    showVariantModal: false,
    selectedProductForVariant: null,
    selectedVariantId: '',
    selectedNote: '',
    showHeldModal: false,
    heldOrders: [],
    showMobileCart: false,

    init() {
      const savedCart = localStorage.getItem('pos_cart');
      if (savedCart) { try { this.cart = JSON.parse(savedCart); } catch(e){} }
      const savedHeld = localStorage.getItem('pos_held');
      if (savedHeld) { try { this.heldOrders = JSON.parse(savedHeld); } catch(e){} }

      // Focus search on F2
      window.addEventListener('keydown', (e) => {
        if (e.key === 'F2') {
          e.preventDefault();
          document.querySelector('input[x-model="search"]').focus();
        }
      });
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
    
    get tax() { return (this.subtotal - this.discount) * this.taxRate; },
    get total() { return Math.max(0, this.subtotal - this.discount + this.tax); },

    save() { localStorage.setItem('pos_cart', JSON.stringify(this.cart)); },
    saveHeld() { localStorage.setItem('pos_held', JSON.stringify(this.heldOrders)); },

    handleProductClick(p) {
      if (p.sold_out === 1) return;
      if (this.variantsByProduct[p.id] && this.variantsByProduct[p.id].length > 0) {
        this.selectedProductForVariant = p;
        this.selectedVariantId = this.variantsByProduct[p.id][0].id;
        this.selectedNote = '';
        this.showVariantModal = true;
      } else {
        this.selectedProductForVariant = p;
        this.selectedVariantId = '';
        this.selectedNote = '';
        this.confirmAddToCart();
      }
    },

    confirmAddToCart() {
      const p = this.selectedProductForVariant;
      if (!p) return;
      let extraPrice = 0;
      let variantName = '';
      if (this.selectedVariantId && this.variantsByProduct[p.id]) {
        const v = this.variantsByProduct[p.id].find(v => v.id == this.selectedVariantId);
        if (v) {
          extraPrice = v.extra_price;
          variantName = v.name;
        }
      }
      
      const noteText = [variantName, this.selectedNote].filter(Boolean).join(', ');
      const finalPrice = p.price + extraPrice;
      
      const existing = this.cart.find(it => it.product_id === p.id && it.variant_id == (this.selectedVariantId || null) && (it.note || '') === noteText);
      if (existing) {
        existing.qty++;
      } else {
        this.cart.push({
          product_id: p.id,
          variant_id: this.selectedVariantId || null,
          name: p.name,
          price: finalPrice,
          qty: 1,
          note: noteText
        });
      }
      this.save();
      this.showVariantModal = false;
      this.$dispatch('notify', { msg: p.name + ' ditambahkan', type: 'success' });
    },

    inc(idx) { this.cart[idx].qty++; this.save(); },
    dec(idx) {
      if (this.cart[idx].qty > 1) this.cart[idx].qty--;
      else this.cart.splice(idx, 1);
      this.save();
    },
    clearCart() {
      this.cart = [];
      this.customerName = '';
      this.promotionId = '';
      this.paidAmount = 0;
      this.save();
    },

    holdOrder() {
      if (!this.cart.length) return;
      this.heldOrders.push({
        items: JSON.parse(JSON.stringify(this.cart)),
        customerName: this.customerName,
        total: this.total,
        time: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
      });
      this.saveHeld();
      this.clearCart();
      this.$dispatch('notify', { msg: 'Pesanan berhasil ditahan.', type: 'success' });
      this.showHeldModal = true;
    },

    resumeOrder(index) {
      const ho = this.heldOrders[index];
      if (this.cart.length && !confirm('Keranjang saat ini akan ditimpa. Lanjutkan?')) return;
      this.cart = ho.items;
      this.customerName = ho.customerName;
      this.heldOrders.splice(index, 1);
      this.save();
      this.saveHeld();
      this.showHeldModal = false;
    },

    fmt(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); },

    async submitOrder() {
      if (!this.cart.length) return;
      if (this.paymentMethod === 'cash' && (Number(this.paidAmount) || 0) < this.total) {
        this.$dispatch('notify', { msg: 'Uang bayar kurang dari total.', type: 'error' });
        return;
      }
      this.submitting = true;
      try {
        const res = await fetch('<?= base_url('cashier/checkout') ?>', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.csrfToken },
          body: JSON.stringify({
            items: this.cart.map(it => ({ product_id: it.product_id, variant_id: it.variant_id, qty: it.qty, note: it.note })),
            promotion_id: this.promotionId || null,
            channel: this.channel,
            payment_method: this.paymentMethod,
            paid_amount: this.paymentMethod === 'cash' ? this.paidAmount : this.total,
            table_number: this.customerName,
            tax_rate: this.taxRate,
            _csrf: this.csrfToken
          })
        });
        const data = await res.json();
        if (!data.success) {
          this.$dispatch('notify', { msg: data.error || 'Gagal.', type: 'error' });
          this.submitting = false;
          return;
        }

        this.clearCart();
        this.submitting = false;
        this.$dispatch('notify', { msg: 'Transaksi berhasil: ' + data.order.order_number, type: 'success' });
        window.open('<?= base_url('cashier/receipt') ?>/' + data.order.order_id, '_blank');
        // Trigger history reload if open
        window.dispatchEvent(new Event('reload-history'));
      } catch (e) {
        this.submitting = false;
        this.$dispatch('notify', { msg: 'Kesalahan jaringan.', type: 'error' });
      }
    }
  };
}
</script>
