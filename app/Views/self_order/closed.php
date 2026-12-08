<div class="max-w-md mx-auto text-center px-4">
  <div class="bg-white rounded-2xl shadow-sm p-8">
    <div class="mx-auto w-16 h-16 rounded-full bg-orange-100 flex items-center justify-center">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    </div>
    <h1 class="mt-4 text-xl font-bold text-gray-800">Pesanan Daring Sedang Tutup</h1>
    <p class="mt-2 text-sm text-gray-500">
      <?= !empty($tenant_name) ? e($tenant_name) . ' sedang ' : '' ?>tidak menerima pesanan mandiri saat ini. Silakan hubungi staf untuk memesan.
    </p>
  </div>
</div>
