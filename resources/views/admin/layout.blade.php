<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - {{ $systemSettings['site_name'] ?? 'EVChargeHub' }} Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
    <div class="min-h-screen md:flex">
        <aside class="flex w-full flex-col justify-between bg-slate-900 text-slate-300 md:min-h-screen md:w-64">
            <div>
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 border-b border-slate-800 px-6 py-6">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/10 text-xl text-emerald-300">⚡</span>
                    <span><strong class="block truncate text-white">{{ $systemSettings['site_name'] ?? 'EVChargeHub' }}</strong><small class="text-xs text-emerald-300">Portal Administrator</small></span>
                </a>
                <nav class="space-y-1 px-4 py-5 text-sm font-medium" aria-label="Navigasi administrator">
                    <a href="{{ route('admin.dashboard') }}" @class([
                        'block rounded-xl px-4 py-3 transition',
                        'border border-emerald-400/20 bg-emerald-400/10 text-emerald-300' => request()->routeIs('admin.dashboard'),
                        'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs('admin.dashboard'),
                    ])>Beranda</a>
                    <a href="{{ route('admin.operators.index') }}" @class([
                        'block rounded-xl px-4 py-3 transition',
                        'border border-emerald-400/20 bg-emerald-400/10 text-emerald-300' => request()->routeIs('admin.operators.*'),
                        'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs('admin.operators.*'),
                    ])>Akun Operator</a>
                    <a href="{{ route('admin.reports.index') }}" @class([
                        'block rounded-xl px-4 py-3 transition',
                        'border border-emerald-400/20 bg-emerald-400/10 text-emerald-300' => request()->routeIs('admin.reports.*'),
                        'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs('admin.reports.*'),
                    ])>Laporan operasional</a>
                    <a href="{{ route('admin.audit.index') }}" @class([
                        'block rounded-xl px-4 py-3 transition',
                        'border border-emerald-400/20 bg-emerald-400/10 text-emerald-300' => request()->routeIs('admin.audit.*'),
                        'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs('admin.audit.*'),
                    ])>Log aktivitas</a>
                    <a href="{{ route('admin.settings.edit') }}" @class([
                        'block rounded-xl px-4 py-3 transition',
                        'border border-emerald-400/20 bg-emerald-400/10 text-emerald-300' => request()->routeIs('admin.settings.*'),
                        'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs('admin.settings.*'),
                    ])>Pengaturan sistem</a>
                </nav>
                <div class="mx-4 rounded-xl border border-slate-800 bg-slate-950/30 p-4 text-xs">
                    <p class="font-semibold text-slate-300">Dukungan pengguna</p>
                    <p class="mt-2 text-slate-400">{{ $systemSettings['operating_hours'] ?? '24 Jam' }}</p>
                    @if (filled($systemSettings['support_email'] ?? null))
                        <a href="mailto:{{ $systemSettings['support_email'] }}" class="mt-1 block break-all text-emerald-300 hover:text-emerald-200">{{ $systemSettings['support_email'] }}</a>
                    @endif
                    @if (filled($systemSettings['support_phone'] ?? null))
                        <a href="tel:{{ $systemSettings['support_phone'] }}" class="mt-1 block text-emerald-300 hover:text-emerald-200">{{ $systemSettings['support_phone'] }}</a>
                    @endif
                </div>
            </div>
            <div class="flex items-center justify-between border-t border-slate-800 bg-slate-950/40 p-4">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->nama }}</p>
                    <p class="text-xs text-slate-400">Administrator</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-slate-800 px-2.5 py-1.5 text-xs font-semibold text-slate-300 transition hover:bg-red-500/20 hover:text-red-300" title="Keluar dari akun" aria-label="Keluar dari akun">Keluar</button>
                </form>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="border-b border-slate-200 bg-white px-4 py-5 sm:px-6 lg:px-8">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Administrator</p>
                        <h1 class="mt-1 text-xl font-bold text-slate-900 sm:text-2xl">@yield('page-title')</h1>
                    </div>
                    @include('partials.notification-button')
                </div>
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
