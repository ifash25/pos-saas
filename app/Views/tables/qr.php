<?php
/** @var array $tables @var bool $single */
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Cetak QR') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
  <style>
    @media print {
      .no-print { display: none !important; }
      body { background: #fff !important; }
      .qr-card { break-inside: avoid; }
      @page { margin: 12mm; }
    }
  </style>
</head>
<body class="bg-gray-100 min-h-screen p-4">
  <div class="no-print max-w-4xl mx-auto mb-4 flex items-center justify-between">
    <div>
      <h1 class="text-xl font-bold"><?= e($title ?? 'Cetak QR') ?></h1>
      <p class="text-sm text-gray-500">Tempel QR di meja. Pelanggan scan untuk memesan.</p>
    </div>
    <button onclick="window.print()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm font-semibold">
      Cetak / Simpan PDF
    </button>
  </div>

  <?php if (empty($tables)): ?>
    <div class="max-w-md mx-auto bg-white rounded-xl p-8 text-center text-gray-400">
      Belum ada meja dengan QR aktif. Tambahkan meja terlebih dahulu.
    </div>
  <?php else: ?>
    <div class="mx-auto <?= $single ? 'max-w-sm' : 'max-w-4xl grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4' ?>">
      <?php foreach ($tables as $t): ?>
        <?php $url = base_url('q/' . $t['token']); ?>
        <div class="qr-card bg-white rounded-2xl border border-gray-200 shadow-sm p-5 text-center flex flex-col items-center">
          <p class="text-xs uppercase tracking-wide text-gray-400 font-semibold">Scan untuk Pesan</p>
          <p class="text-lg font-bold mt-0.5">Meja <?= e($t['number']) ?></p>
          <?php if (!empty($t['name'])): ?>
            <p class="text-sm text-gray-500"><?= e($t['name']) ?></p>
          <?php endif; ?>
          <div class="qr-box my-3 p-2 bg-white rounded-lg" data-url="<?= e($url) ?>"></div>
          <p class="text-[10px] text-gray-400 break-all leading-tight"><?= e($url) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <script>
    document.querySelectorAll('.qr-box').forEach(function (box) {
      var url = box.getAttribute('data-url');
      if (!url) return;
      new QRCode(box, {
        text: url,
        width: 160,
        height: 160,
        colorDark: '#111827',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.M
      });
    });
  </script>
</body>
</html>
