<?php
/** @var string $station @var array $items */
?>
<div x-data="kdsApp()" x-init="init()" class="h-full flex flex-col">
  <div class="bg-white border-b border-gray-200 px-4 py-2 flex items-center justify-between shrink-0">
    <div class="flex items-center gap-3">
      <h1 class="font-bold text-lg"><?= $station === 'bar' ? 'KDS Bar' : 'KDS Dapur' ?></h1>
      <div class="flex gap-1">
        <a href="<?= base_url('kds/kitchen') ?>"
           class="px-3 py-1.5 rounded-lg text-sm <?= $station === 'kitchen' ? 'bg-orange-600 text-white' : 'bg-gray-100 text-gray-600' ?>">Dapur</a>
        <a href="<?= base_url('kds/bar') ?>"
           class="px-3 py-1.5 rounded-lg text-sm <?= $station === 'bar' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600' ?>">Bar</a>
      </div>
    </div>
    <div class="flex items-center gap-3 text-sm text-gray-500">
      <span x-text="'Update: ' + serverTime"></span>
      <span class="px-2 py-0.5 rounded bg-gray-100" x-text="items.length + ' item'"></span>
    </div>
  </div>

  <div class="flex-1 overflow-y-auto p-4">
    <template x-if="items.length === 0">
      <div class="text-center text-gray-400 py-20">
        <p class="text-lg">Tidak ada pesanan aktif</p>
        <p class="text-sm mt-1">Pesanan baru akan muncul otomatis.</p>
      </div>
    </template>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
      <template x-for="it in items" :key="it.id">
        <div class="bg-white rounded-xl border shadow-sm p-4"
             :class="it.kds_status === 'cooking' ? 'border-amber-400 ring-1 ring-amber-200' : 'border-gray-100'">
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-mono text-gray-500" x-text="it.order_number"></span>
            <span class="text-xs px-2 py-0.5 rounded"
                  :class="it.kds_status === 'cooking' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600'"
                  x-text="it.kds_status === 'cooking' ? 'Dimasak' : 'Baru'"></span>
          </div>
          <p class="font-bold text-lg leading-tight" x-text="it.qty + 'x ' + it.name_snapshot"></p>
          <p x-show="it.note" class="text-xs text-red-600 mt-1" x-text="'Catatan: ' + it.note"></p>
          <p class="text-xs text-gray-400 mt-1" x-text="'Meja: ' + (it.table_number || '-') + ' | ' + it.channel"></p>
          <div class="flex gap-2 mt-3">
            <template x-if="it.kds_status === 'pending'">
              <button @click="setStatus(it.id, 'cooking')"
                      class="flex-1 bg-amber-500 hover:bg-amber-600 text-white text-sm py-2 rounded-lg font-semibold">Mulai</button>
            </template>
            <template x-if="it.kds_status === 'cooking'">
              <button @click="setStatus(it.id, 'done')"
                      class="flex-1 bg-green-600 hover:bg-green-700 text-white text-sm py-2 rounded-lg font-semibold">Selesai</button>
            </template>
          </div>
        </div>
      </template>
    </div>
  </div>

  <div x-show="toast" x-cloak x-transition
       class="fixed bottom-4 left-1/2 -translate-x-1/2 bg-red-600 text-white text-sm px-4 py-2 rounded-lg shadow-lg z-50">
    <span x-text="toast"></span>
  </div>
</div>

<script>
function kdsApp() {
  return {
    items: <?= json_encode(array_map(function ($it) {
        return [
            'id' => (int) $it['id'],
            'order_number' => $it['order_number'],
            'name_snapshot' => $it['name_snapshot'],
            'qty' => (int) $it['qty'],
            'note' => $it['note'],
            'kds_status' => $it['kds_status'],
            'table_number' => $it['table_number'],
            'channel' => $it['channel'],
        ];
    }, $items), JSON_UNESCAPED_UNICODE) ?>,
    csrfToken: <?= json_encode(\App\Core\Security::csrfToken()) ?>,
    station: <?= json_encode($station) ?>,
    serverTime: '',
    toast: '',

    init() {
      this.poll();
      setInterval(() => this.poll(), 5000);
    },

    async poll() {
      try {
        const res = await fetch('<?= base_url('kds/feed') ?>/' + this.station);
        const data = await res.json();
        if (data.success) {
          this.items = data.items.map(it => ({
            id: Number(it.id), order_number: it.order_number, name_snapshot: it.name_snapshot,
            qty: Number(it.qty), note: it.note, kds_status: it.kds_status,
            table_number: it.table_number, channel: it.channel
          }));
          this.serverTime = data.server_time;
        }
      } catch (e) { /* abaikan error jaringan sementara */ }
    },

    async setStatus(id, status) {
      try {
        const res = await fetch('<?= base_url('kds/status') ?>', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': this.csrfToken },
          body: JSON.stringify({ item_id: id, status: status, _csrf: this.csrfToken })
        });
        const data = await res.json();
        if (!data.success) { this.showToast(data.error || 'Gagal.'); return; }
        this.poll();
      } catch (e) { this.showToast('Kesalahan jaringan.'); }
    },

    showToast(msg) {
      this.toast = msg;
      setTimeout(() => this.toast = '', 3000);
    }
  }
}
</script>
