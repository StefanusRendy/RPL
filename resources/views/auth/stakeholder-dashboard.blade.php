<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal {{ $stakeholder }} - EVChargeHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <main class="mx-auto flex min-h-screen max-w-5xl items-center justify-center px-4 py-10 sm:px-6">
        <section class="w-full overflow-hidden rounded-[2rem] border border-white/10 bg-white shadow-2xl">
            <div class="bg-gradient-to-br from-slate-900 via-slate-900 to-emerald-950 p-7 sm:p-10">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3 text-white">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl border border-emerald-300/30 bg-emerald-300/10 text-2xl text-emerald-300">⚡</span>
                    <span class="text-lg font-extrabold tracking-wide">EVChargeHub</span>
                </a>
                <p class="mt-8 text-sm font-bold uppercase tracking-[0.16em] text-emerald-300">Portal {{ $stakeholder }}</p>
                <h1 class="mt-2 text-3xl font-extrabold text-white sm:text-4xl">Anda berhasil masuk.</h1>
                <p class="mt-3 max-w-2xl leading-7 text-slate-300">{{ $description }}</p>
            </div>
            <div class="p-7 sm:p-10">
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950">
                    <h2 class="font-bold">Dashboard sedang disiapkan</h2>
                    <p class="mt-1 text-sm leading-6">Akun Anda sudah terautentikasi dan diarahkan berdasarkan peran. Fitur khusus portal {{ strtolower($stakeholder) }} belum tersedia pada versi ini.</p>
                </div>
                <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                    @if (strtolower($stakeholder) === 'operator')
                        <a href="{{ route('operator.support.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white transition hover:bg-emerald-800">Buka Bantuan & Chat</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-slate-700">Keluar dari akun</button>
                    </form>
                    <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50">Kembali ke beranda</a>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
