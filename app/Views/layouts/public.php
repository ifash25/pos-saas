<?php
/** @var string $content */
use App\Core\Auth;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? config('app.name')) ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <script>
    tailwind.config = { theme: { extend: { colors: { brand: { 50:'#fff7ed',100:'#ffedd5',500:'#f97316',600:'#ea580c',700:'#c2410c' } } } } }
  </script>
</head>
<body class="bg-white text-gray-800 min-h-screen flex flex-col">
<header class="border-b border-gray-100">
  <div class="max-w-6xl mx-auto px-4 h-14 flex items-center justify-between">
    <a href="<?= base_url('/') ?>" class="font-bold text-xl text-brand-600 flex items-center gap-2">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9l1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z" />
      </svg>
      <?= e(config('app.name')) ?>
    </a>
    <nav class="flex items-center gap-3 text-sm">
      <?php if (Auth::check()): ?>
        <a href="<?= base_url('dashboard') ?>" class="bg-brand-600 text-white px-4 py-2 rounded-lg">Dashboard</a>
      <?php else: ?>
        <a href="<?= base_url('login') ?>" class="hover:text-brand-600">Login</a>
        <a href="<?= base_url('register') ?>" class="bg-brand-600 text-white px-4 py-2 rounded-lg">Daftar</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="flex-1">
  <div class="max-w-6xl mx-auto px-4">
    <?php if ($err = get_flash('error')): ?>
      <div class="mt-4 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm"><?= e($err) ?></div>
    <?php endif; ?>
    <?php if ($ok = get_flash('success')): ?>
      <div class="mt-4 rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm"><?= e($ok) ?></div>
    <?php endif; ?>
    <?= $content ?>
  </div>
</main>
<footer class="text-center text-xs text-gray-400 py-6">&copy; <?= date('Y') ?> <?= e(config('app.name')) ?></footer>
</body>
</html>
