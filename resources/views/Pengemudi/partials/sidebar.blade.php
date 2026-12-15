@php
    $navItems = [
        [
            'label' => 'Beranda',
            'route' => route('pengemudi.dashboard'),
            'active' => request()->routeIs('pengemudi.dashboard'),
            'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
        ],
        [
            'label' => 'Kendaraan',
            'route' => route('pengemudi.vehicle.edit'),
            'active' => request()->routeIs('pengemudi.vehicle.*'),
            'icon' => '<span class="w-5 text-center shrink-0" aria-hidden="true">🚘</span>',
        ],
        [
            'label' => 'Riwayat Pembayaran',
            'route' => route('pengemudi.riwayat'),
            'active' => request()->routeIs('pengemudi.riwayat'),
            'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>',
        ],
        [
            'label' => 'Bantuan & Chat',
            'route' => route('pengemudi.support.index'),
            'active' => request()->routeIs('pengemudi.support.*'),
            'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h8m-8 4h5m-9 5 1.5-3A8 8 0 1118 18H9z"/></svg>',
        ],
        [
            'label' => 'Profil',
            'route' => route('pengemudi.profile.edit'),
            'active' => request()->routeIs('pengemudi.profile.*'),
            'icon' => '<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>',
        ],
    ];
@endphp

<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-300 transition-transform duration-300 ease-in-out md:relative md:translate-x-0 shadow-xl flex flex-col justify-between border-r border-slate-800">
    <div>
        <div class="p-6 flex justify-between items-center border-b border-slate-800/80">
            <a href="{{ route('pengemudi.dashboard') }}" class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 shrink-0 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400 font-bold text-lg shadow-inner">⚡</div>
                <div class="min-w-0">
                    <p class="text-base font-bold text-white tracking-wide leading-tight truncate">EVChargeHub</p>
                    <span class="text-[10px] text-emerald-400 font-medium tracking-wider uppercase">Portal Pengemudi</span>
                </div>
            </a>
            <button type="button" @click="sidebarOpen = false" class="md:hidden text-slate-400 hover:text-white p-1" aria-label="Tutup menu">✕</button>
        </div>

        <nav class="p-4 space-y-1.5 text-sm font-medium" aria-label="Navigasi pengemudi">
            @foreach ($navItems as $item)
                <a href="{{ $item['route'] }}"
                    @if ($item['active']) aria-current="page" @endif
                    @class([
                        'flex items-center justify-between gap-3 px-4 py-3 rounded-xl transition',
                        'bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shadow-sm' => $item['active'],
                        'text-slate-300 hover:bg-slate-800/60 hover:text-white' => ! $item['active'],
                    ])>
                    <span class="flex items-center gap-3 min-w-0">
                        {!! $item['icon'] !!}
                        <span class="truncate">{{ $item['label'] }}</span>
                    </span>
                </a>
            @endforeach
        </nav>
    </div>

    <div class="p-4 border-t border-slate-800/80 bg-slate-950/40">
        <div class="flex items-center justify-between gap-2 text-xs text-slate-400">
            <div class="min-w-0">
                <p class="font-semibold text-slate-200 truncate">{{ Auth::user()->nama }}</p>
                <p class="text-[10px] text-emerald-400">Pengemudi</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 px-2.5 py-2 bg-slate-800 hover:bg-red-500/20 text-slate-300 hover:text-red-300 rounded-lg transition text-xs font-semibold" title="Keluar dari akun" aria-label="Keluar dari akun">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </div>
</aside>
