<?php http_response_code(402); ?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Langganan Berakhir</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen flex items-center justify-center bg-gray-50 p-4">
<div class="text-center max-w-md">
<p class="text-6xl font-extrabold text-amber-500">402</p>
<p class="mt-2 text-lg font-semibold text-gray-800">Masa langganan / trial berakhir</p>
<p class="mt-1 text-gray-600 text-sm">Silakan hubungi admin untuk memperpanjang langganan kafe Anda.</p>
<form method="post" action="/logout" class="mt-6"><?= csrf_field() ?><button class="text-brand-600 underline text-sm">Logout</button></form>
</div>
</body></html>
