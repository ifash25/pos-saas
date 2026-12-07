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
<body class="bg-gray-100 text-gray-800 h-screen overflow-hidden flex flex-col">
<header class="bg-white border-b border-gray-200 h-14 flex items-center px-4 justify-between shrink-0">
  <div class="flex items-center gap-3">
    <a href="<?= base_url('dashboard') ?>" class="font-bold text-brand-600">â˜• <?= e(config('app.name')) ?></a>
    <span class="text-xs px-2 py-0.5 rounded bg-green-100 text-green-700">Shift Buka</span>
  </div>
  <div class="flex items-center gap-3 text-sm">
    <a href="<?= base_url('shift') ?>" class="text-gray-600 hover:text-brand-600">Shift</a>
    <a href="<?= base_url('dashboard') ?>" class="text-gray-600 hover:text-brand-600">Dashboard</a>
    <span class="text-gray-500"><?= e(Auth::user()['name']) ?></span>
  </div>
</header>
<main class="flex-1 overflow-hidden"><?= $content ?></main>
</body>
</html>
