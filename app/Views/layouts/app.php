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
  <style>[x-cloak]{display:none!important}</style>
</head>
<body class="bg-gray-50 text-gray-800 min-h-screen flex flex-col">

<?php if (Auth::check()): ?>
<nav class="bg-white border-b border-gray-200 sticky top-0 z-40">
  <div class="max-w-7xl mx-auto px-4 flex items-center justify-between h-14">
    <div class="flex items-center gap-3">
      <a href="<?= base_url('dashboard') ?>" class="font-bold text-brand-600">â˜• <?= e(config('app.name')) ?></a>
      <span class="text-xs px-2 py-0.5 rounded bg-brand-50 text-brand-700"><?= e(ucfirst(Auth::role())) ?></span>
    </div>
    <div class="flex items-center gap-4 text-sm">
      <a href="<?= base_url('cashier') ?>" class="hover:text-brand-600 font-semibold">Kasir</a>
      <a href="<?= base_url('kds/kitchen') ?>" class="hover:text-brand-600">KDS</a>
      <a href="<?= base_url('dashboard') ?>" class="hover:text-brand-600">Dashboard</a>
      <?php if (Auth::hasRole(['owner'])): ?>
        <a href="<?= base_url('products') ?>" class="hover:text-brand-600">Produk</a>
        <a href="<?= base_url('categories') ?>" class="hover:text-brand-600">Kategori</a>
        <a href="<?= base_url('ingredients') ?>" class="hover:text-brand-600">Bahan Baku</a>
      <?php endif; ?>
      <?php if (Auth::isSuperadmin()): ?>
        <a href="<?= base_url('admin/tenants') ?>" class="hover:text-brand-600">Tenants</a>
      <?php endif; ?>
      <span class="hidden sm:inline text-gray-500"><?= e(Auth::user()['name']) ?></span>
      <form method="post" action="<?= base_url('logout') ?>">
        <?= csrf_field() ?>
        <button class="text-red-600 hover:underline">Logout</button>
      </form>
    </div>
  </div>
</nav>
<?php endif; ?>

<main class="flex-1">
  <div class="max-w-7xl mx-auto px-4 py-6">
    <?php if ($err = get_flash('error')): ?>
      <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm"><?= e($err) ?></div>
    <?php endif; ?>
    <?php if ($ok = get_flash('success')): ?>
      <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm"><?= e($ok) ?></div>
    <?php endif; ?>
    <?= $content ?>
  </div>
</main>

<footer class="text-center text-xs text-gray-400 py-4">
  &copy; <?= date('Y') ?> <?= e(config('app.name')) ?>
</footer>
</body>
</html>
