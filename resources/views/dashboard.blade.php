<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KMO — Management &amp; Request Konten | Institut Hijau Indonesia</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <header class="bg-emerald-950 text-white">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="font-bold text-sm">KMO &mdash; Management &amp; Request Konten</div>
            <div class="flex items-center gap-3 text-xs">
                <span>{{ $user->name }} ({{ $user->email }})</span>
                <a href="{{ config('services.in_portal.url') }}" class="px-3 py-1.5 rounded-lg bg-emerald-800 hover:bg-emerald-700">IN Portal</a>
                <form action="{{ route('logout') }}" method="POST">@csrf<button class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700">Keluar</button></form>
            </div>
        </div>
    </header>
    <main class="max-w-6xl mx-auto px-4 py-10">
        <div class="rounded-2xl bg-white border border-slate-200 p-6">
            <h1 class="text-xl font-bold text-emerald-950">Selamat datang di KMO (Management &amp; Request Konten)</h1>
            <p class="text-sm text-slate-600 mt-1">Login SSO berhasil melalui IN Portal (`in.instituthijauindonesia.or.id`).</p>
        </div>
    </main>
</body>
</html>
