<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pembayaran - EVChargeHub</title>
    <!-- Tailwind CSS & Alpine.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans" x-data="{ sidebarOpen: false }">

    <div class="min-h-screen flex">
        
        <!-- SIDEBAR KONSISTEN -->
        <aside 
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-300 transition-transform duration-300 ease-in-out md:relative md:translate-x-0 shadow-xl flex flex-col justify-between border-r border-slate-800">
            
            <div>
                <div class="p-6 flex justify-between items-center border-b border-slate-800/80">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400 font-bold text-lg shadow-inner">⚡</div>
                        <div>
                            <h1 class="text-base font-bold text-white tracking-wide leading-tight">EVChargeHub</h1>
                            <span class="text-[10px] text-emerald-400 font-medium tracking-wider uppercase">Portal Pengemudi</span>
                        </div>
                    </div>
                    <button @click="sidebarOpen = false" class="md:hidden text-slate-400 hover:text-white p-1">✕</button>
                </div>

                <nav class="p-4 space-y-1.5 text-sm font-medium">
                    <a href="{{ route('pengemudi.dashboard') }}" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/60 hover:text-white rounded-xl transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Beranda</span>
                    </a>
                    <a href="{{ route('pengemudi.vehicle.edit') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 transition hover:bg-slate-800 hover:text-white">
                        <span aria-hidden="true">🚘</span><span>Kendaraan</span>
                    </a>
                    <a href="{{ route('pengemudi.riwayat') }}" aria-current="page" class="flex items-center gap-3 px-4 py-3 bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 rounded-xl transition shadow-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        <span>Riwayat Pembayaran</span>
                    </a>
                    <a href="{{ route('pengemudi.support.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 transition hover:bg-slate-800 hover:text-white">
                        <span aria-hidden="true">✉</span><span>Bantuan &amp; Chat</span>
                    </a>
                    <a href="{{ route('pengemudi.profile.edit') }}" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/60 hover:text-white rounded-xl transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>Profil</span>
                    </a>
                </nav>
            </div>

            <div class="p-4 border-t border-slate-800/80 bg-slate-950/40">
                <div class="flex items-center justify-between text-xs text-slate-400">
                    <div class="truncate pr-2">
                        <p class="font-semibold text-slate-200 truncate">{{ Auth::user()->nama }}</p>
                        <p class="text-[10px] text-emerald-400">Online</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="p-2 bg-slate-800 hover:bg-red-500/20 text-slate-300 hover:text-red-400 rounded-lg transition" title="Logout">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-40 md:hidden" x-transition.opacity></div>

        <!-- KONTEN UTAMA RIWAYAT -->
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            
            <header class="bg-white border-b border-slate-200 py-4 px-4 sm:px-6 lg:px-8 flex justify-between items-center sticky top-0 z-30 shadow-sm">
                <div class="flex items-center gap-4">
                    <button @click="sidebarOpen = !sidebarOpen" class="p-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 focus:outline-none transition md:hidden">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <h2 class="font-bold text-slate-800 text-lg sm:text-xl">Riwayat Pembayaran</h2>
                        <p class="text-sm text-slate-500">Lihat pembayaran dari sesi pengisian yang telah diselesaikan.</p>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-screen-2xl space-y-6 p-4 sm:p-6 lg:p-8">
                @if (session('payment_recorded'))
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900" role="status">
                        {{ session('payment_recorded') }}
                    </div>
                @endif

                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
                        <h3 class="font-bold text-slate-900 text-lg">Transaksi pembayaran</h3>
                        <p class="mt-1 text-sm text-slate-500">Tagihan dan metode pembayaran sesi pengisian.</p>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[900px] text-left text-sm text-slate-600">
                            <thead class="bg-slate-50 text-xs uppercase font-semibold tracking-wider text-slate-500">
                                <tr>
                                    <th class="py-3 px-4">Tagihan & Lokasi</th>
                                    <th class="py-3 px-4">Waktu transaksi</th>
                                    <th class="py-3 px-4">Energi Terisi</th>
                                    <th class="py-3 px-4">Total Biaya</th>
                                    <th class="py-3 px-4">Metode</th>
                                    <th class="py-3 px-4">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($payments as $payment)
                                    <tr class="transition hover:bg-slate-50">
                                        <td class="py-4 px-4">
                                            <p class="font-bold text-slate-800">{{ $payment['invoice'] }}</p>
                                            <p class="text-xs text-slate-500">{{ $payment['station'] }} · {{ $payment['charger'] }}</p>
                                        </td>
                                        <td class="py-4 px-4 text-sm text-slate-500">{{ \Illuminate\Support\Carbon::parse($payment['paid_at'])->timezone(config('app.timezone'))->format('d M Y · H:i') }}</td>
                                        <td class="py-4 px-4 font-semibold text-slate-700">{{ number_format($payment['energy_kwh'], 1, ',', '.') }} kWh</td>
                                        <td class="py-4 px-4 font-bold text-slate-900">Rp {{ number_format($payment['amount'], 0, ',', '.') }}</td>
                                        <td class="py-4 px-4 font-medium text-slate-700">{{ strtoupper($payment['method']) }}{{ $payment['method'] === 'qris' ? '' : ' · '.$payment['provider'] }}</td>
                                        <td class="py-4 px-4">
                                            <span @class([
                                                'inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold',
                                                'border-emerald-200 bg-emerald-50 text-emerald-700' => str_contains($payment['status'], 'Berhasil') || $payment['status'] === 'Tercatat',
                                                'border-red-200 bg-red-50 text-red-700' => str_contains($payment['status'], 'Gagal'),
                                                'border-amber-200 bg-amber-50 text-amber-800' => str_starts_with($payment['status'], 'Menunggu'),
                                            ])>{{ $payment['status'] }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-12 text-center">
                                            <p class="font-semibold text-slate-800">Belum ada pembayaran</p>
                                            <p class="mt-1 text-sm text-slate-500">Riwayat transaksi pengisian Anda akan muncul di sini.</p>
                                            <a href="{{ route('pengemudi.dashboard') }}" class="mt-4 inline-flex min-h-10 items-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-700">Kembali ke dashboard</a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

</body>
</html>