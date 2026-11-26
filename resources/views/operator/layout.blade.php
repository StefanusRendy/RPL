<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - EVChargeHub Operator</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <div class="min-h-screen md:flex">
        <aside class="flex w-full flex-col justify-between bg-slate-900 text-slate-300 md:min-h-screen md:w-64 md:shrink-0">
            <div>
                <a href="{{ route('operator.dashboard') }}" class="flex items-center gap-3 border-b border-slate-800 px-6 py-6">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/10 text-xl text-emerald-300">⚡</span>
                    <span><strong class="block text-white">EVChargeHub</strong><small class="text-xs text-emerald-300">Portal Operator</small></span>
                </a>
                <nav class="space-y-1 px-4 py-5 text-sm font-medium" aria-label="Navigasi operator">
                    <a href="{{ route('operator.dashboard') }}" @class([
                        'block rounded-xl px-4 py-3 transition',
                        'border border-emerald-400/20 bg-emerald-400/10 text-emerald-300' => request()->routeIs('operator.dashboard'),
                        'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs('operator.dashboard'),
                    ])>Ringkasan</a>
                    <a href="{{ route('operator.locations.index') }}" @class([
                        'block rounded-xl px-4 py-3 transition',
                        'border border-emerald-400/20 bg-emerald-400/10 text-emerald-300' => request()->routeIs('operator.locations.*'),
                        'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs('operator.locations.*'),
                    ])>Lokasi SPKLU</a>
                    <a href="{{ route('operator.chargers.index') }}" @class([
                        'block rounded-xl px-4 py-3 transition',
                        'border border-emerald-400/20 bg-emerald-400/10 text-emerald-300' => request()->routeIs('operator.chargers.*'),
                        'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs('operator.chargers.*'),
                    ])>Unit charger</a>
                    <a href="{{ route('operator.tariffs.index') }}" @class([
                        'block rounded-xl px-4 py-3 transition',
                        'border border-emerald-400/20 bg-emerald-400/10 text-emerald-300' => request()->routeIs('operator.tariffs.*'),
                        'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs('operator.tariffs.*'),
                    ])>Tarif pengisian</a>
                    <a href="{{ route('operator.reports.index') }}" @class([
                        'block rounded-xl px-4 py-3 transition',
                        'border border-emerald-400/20 bg-emerald-400/10 text-emerald-300' => request()->routeIs('operator.reports.*'),
                        'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs('operator.reports.*'),
                    ])>Laporan &amp; transaksi</a>
                    <a href="{{ route('operator.support.index') }}" @class([
                        'block rounded-xl px-4 py-3 transition',
                        'border border-emerald-400/20 bg-emerald-400/10 text-emerald-300' => request()->routeIs('operator.support.*'),
                        'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs('operator.support.*'),
                    ])>Bantuan &amp; chat</a>
                </nav>
                <div class="mx-4 rounded-xl border border-slate-800 bg-slate-950/30 p-4 text-xs leading-5 text-slate-400">
                    Pastikan status charger dan tarif selalu diperbarui agar informasi untuk pengemudi akurat.
                </div>
            </div>
            <div class="flex items-center justify-between border-t border-slate-800 bg-slate-950/40 p-4">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->nama }}</p>
                    <p class="text-xs text-slate-400">Operator</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg p-2 text-slate-300 transition hover:bg-red-500/10 hover:text-red-300" aria-label="Keluar">⇥</button>
                </form>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="border-b border-slate-200 bg-white px-4 py-5 sm:px-6 lg:px-8">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Portal Operator</p>
                <h1 class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">@yield('page-title')</h1>
                @hasSection('page-description')
                    <p class="mt-1 text-sm text-slate-500">@yield('page-description')</p>
                @endif
            </header>
            <main class="mx-auto w-full max-w-screen-2xl space-y-6 p-4 sm:p-6 lg:p-8">
                @if (session('status'))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900" role="status">{{ session('status') }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
