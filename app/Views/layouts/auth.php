<?php
/** @var string $content */
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? config('app.name')) ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { theme: { extend: { colors: { brand: { 50:'#fff7ed',100:'#ffedd5',500:'#f97316',600:'#ea580c',700:'#c2410c' } } } } }
  </script>
</head>
<body class="bg-gradient-to-br from-brand-50 to-orange-100 min-h-screen flex items-center justify-center p-4">

<div class="w-full max-w-md">
  <div class="text-center mb-6">
    <a href="<?= base_url('/') ?>" class="text-2xl font-bold text-brand-600">â˜• <?= e(config('app.name')) ?></a>
  </div>

  <?php if ($err = get_flash('error')): ?>
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm"><?= e($err) ?></div>
  <?php endif; ?>
  <?php if ($ok = get_flash('success')): ?>
    <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm"><?= e($ok) ?></div>
  <?php endif; ?>

  <div class="bg-white rounded-2xl shadow-lg p-6 sm:p-8">
    <?= $content ?>
  </div>
</div>
</body>
</html>
