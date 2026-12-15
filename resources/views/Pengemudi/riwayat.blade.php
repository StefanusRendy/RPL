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
        @include('Pengemudi.partials.sidebar')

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
                @include('partials.notification-button')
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
                                        <td class="py-4 px-4 font-medium text-slate-700">{{ strtoupper($payment['method']) }}{{ filled($payment['provider'] ?? null) ? ' · '.$payment['provider'] : '' }}</td>
                                        <td class="py-4 px-4">
                                            <span @class([
                                                'inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-semibold',
                                                'border-emerald-200 bg-emerald-50 text-emerald-700' => $payment['status'] === 'Tercatat',
                                                'border-red-200 bg-red-50 text-red-700' => $payment['status'] === 'Gagal',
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