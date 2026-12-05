<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - EVChargeHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased" x-data="{
    sidebarOpen: false,
    selectedMethod: 'qris',
    selectedProvider: '',
    selectedOutcome: 'success',
    chooseMethod(method) {
        this.selectedMethod = method;
        this.selectedProvider = method === 'va' ? 'BCA' : (method === 'ewallet' ? 'GoPay' : '');
    }
}">
    <div class="min-h-screen md:flex">
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col justify-between border-r border-slate-800 bg-slate-900 text-slate-300 shadow-xl transition-transform duration-300 md:relative md:translate-x-0">
            <div>
                <div class="flex items-center gap-3 border-b border-slate-800 px-6 py-6">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl border border-emerald-400/30 bg-emerald-400/10 text-2xl text-emerald-300">⚡</span>
                    <div>
                        <p class="font-bold tracking-wide text-white">EVChargeHub</p>
                        <p class="mt-0.5 text-xs font-semibold uppercase tracking-wider text-emerald-300">Portal Pengemudi</p>
                    </div>
                    <button @click="sidebarOpen = false" class="ml-auto rounded-lg p-2 text-slate-400 hover:bg-slate-800 md:hidden" aria-label="Tutup menu">✕</button>
                </div>

                <nav class="space-y-1 px-4 py-5 text-sm font-medium" aria-label="Navigasi pengemudi">
                    <a href="{{ route('pengemudi.dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 transition hover:bg-slate-800 hover:text-white">
                        <span aria-hidden="true">⌂</span><span>Beranda</span>
                    </a>
                    <a href="{{ route('pengemudi.vehicle.edit') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 transition hover:bg-slate-800 hover:text-white">
                        <span aria-hidden="true">🚘</span><span>Kendaraan</span>
                    </a>
                    <a href="{{ route('pengemudi.riwayat') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 transition hover:bg-slate-800 hover:text-white">
                        <span aria-hidden="true">▣</span><span>Riwayat Pembayaran</span>
                    </a>
                    <a href="{{ route('pengemudi.support.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 transition hover:bg-slate-800 hover:text-white">
                        <span aria-hidden="true">✉</span><span>Bantuan &amp; Chat</span>
                    </a>
                    <a href="{{ route('pengemudi.profile.edit') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 transition hover:bg-slate-800 hover:text-white">
                        <span aria-hidden="true">♙</span><span>Profil</span>
                    </a>
                </nav>
            </div>

            <div class="border-t border-slate-800 bg-slate-950/40 p-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-white">{{ Auth::user()->nama }}</p>
                        <p class="mt-0.5 text-xs text-slate-400">Pengemudi</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg p-2.5 text-slate-300 transition hover:bg-red-500/10 hover:text-red-300" title="Keluar" aria-label="Keluar">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-950/60 md:hidden" x-transition.opacity x-cloak></div>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex items-center gap-4 border-b border-slate-200 bg-white px-4 py-4 shadow-sm sm:px-6 lg:px-8">
                <button @click="sidebarOpen = true" class="rounded-xl border border-slate-200 p-2.5 text-slate-600 transition hover:bg-slate-50 md:hidden" aria-label="Buka menu">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Akun pengemudi</p>
                    <h1 class="mt-0.5 text-lg font-bold text-slate-900 sm:text-xl">Bayar sesi pengisian</h1>
                    <p class="mt-1 hidden text-sm text-slate-500 sm:block">Periksa tagihan dan pilih metode pembayaran.</p>
                </div>
            </header>

            <main class="mx-auto w-full max-w-5xl space-y-5 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
                @if (session('status'))
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">{{ session('status') }}</div>
                @endif

                <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-5 border-b border-slate-100 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-7">
                        <div>
                            <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>Rincian sesi pengisian
                            </span>
                            <h2 class="mt-3 text-lg font-bold text-slate-900 sm:text-xl">{{ $checkout['station'] }}</h2>
                            <p class="mt-1 text-sm text-slate-500">Tagihan {{ $checkout['invoice'] }} · {{ $checkout['charger'] }}</p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 px-5 py-3 sm:min-w-44 sm:text-right">
                            <p class="text-sm text-slate-500">Total tagihan</p>
                            <p class="mt-1 text-2xl font-extrabold text-slate-900">Rp {{ number_format($checkout['amount'], 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <dl class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-3 sm:p-7">
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <dt class="text-sm text-slate-500">Energi terisi</dt>
                            <dd class="mt-1 font-bold text-slate-900">{{ number_format($checkout['energy_kwh'], 1, ',', '.') }} kWh</dd>
                        </div>
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <dt class="text-sm text-slate-500">Durasi sesi</dt>
                            <dd class="mt-1 font-bold text-slate-900">{{ $checkout['duration_minutes'] }} menit</dd>
                        </div>
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                            <dt class="text-sm text-slate-500">Tarif pengisian</dt>
                            <dd class="mt-1 font-bold text-slate-900">Rp {{ number_format($checkout['tariff'], 0, ',', '.') }}/kWh</dd>
                        </div>
                    </dl>
                    @if (isset($checkout['energy_cost']))
                        <dl class="grid grid-cols-1 gap-3 px-5 pb-5 sm:grid-cols-3 sm:px-7 sm:pb-7">
                            <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                <dt class="text-sm text-slate-500">Biaya energi</dt>
                                <dd class="mt-1 font-bold text-slate-900">Rp {{ number_format($checkout['energy_cost'], 0, ',', '.') }}</dd>
                            </div>
                            <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                <dt class="text-sm text-slate-500">Penyesuaian minimum</dt>
                                <dd class="mt-1 font-bold text-slate-900">Rp {{ number_format($checkout['minimum_adjustment'], 0, ',', '.') }}</dd>
                            </div>
                            <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                <dt class="text-sm text-slate-500">Biaya parkir</dt>
                                <dd class="mt-1 font-bold text-slate-900">Rp {{ number_format($checkout['parking_fee'], 0, ',', '.') }}</dd>
                            </div>
                        </dl>
                    @endif
                </section>

                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Pilih metode pembayaran</h2>
                        <p class="mt-1 text-sm text-slate-500">Simulasi lokal untuk demonstrasi. Tidak ada uang yang benar-benar ditarik.</p>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-3 md:grid-cols-3">
                        <button type="button" @click="chooseMethod('qris')" :aria-pressed="selectedMethod === 'qris'"
                            :class="selectedMethod === 'qris' ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/20' : 'border-slate-200 hover:border-slate-300'"
                            class="rounded-2xl border p-4 text-left transition focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <span class="flex items-center justify-between gap-3">
                                <span class="font-bold text-slate-900">QRIS</span>
                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Instan</span>
                            </span>
                            <span class="mt-3 block text-sm leading-5 text-slate-600">Pembayaran melalui aplikasi bank atau dompet digital.</span>
                        </button>
                        <button type="button" @click="chooseMethod('va')" :aria-pressed="selectedMethod === 'va'"
                            :class="selectedMethod === 'va' ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/20' : 'border-slate-200 hover:border-slate-300'"
                            class="rounded-2xl border p-4 text-left transition focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <span class="flex items-center justify-between gap-3">
                                <span class="font-bold text-slate-900">Virtual account</span>
                                <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">Transfer</span>
                            </span>
                            <span class="mt-3 block text-sm leading-5 text-slate-600">Pilih bank untuk pembayaran melalui virtual account.</span>
                        </button>
                        <button type="button" @click="chooseMethod('ewallet')" :aria-pressed="selectedMethod === 'ewallet'"
                            :class="selectedMethod === 'ewallet' ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/20' : 'border-slate-200 hover:border-slate-300'"
                            class="rounded-2xl border p-4 text-left transition focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            <span class="flex items-center justify-between gap-3">
                                <span class="font-bold text-slate-900">E-wallet</span>
                                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800">Dompet digital</span>
                            </span>
                            <span class="mt-3 block text-sm leading-5 text-slate-600">Pilih GoPay, OVO, DANA, atau ShopeePay.</span>
                        </button>
                    </div>

                    <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
                        <div x-show="selectedMethod === 'qris'" class="flex items-center gap-4">
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-white text-sm font-extrabold text-slate-800 shadow-sm ring-1 ring-slate-200" aria-hidden="true">QRIS</div>
                            <div>
                                <h3 class="font-bold text-slate-900">QRIS · Rp {{ number_format($checkout['amount'], 0, ',', '.') }}</h3>
                                <p class="mt-1 text-sm leading-6 text-slate-600">Metode QRIS dipilih untuk transaksi ini.</p>
                            </div>
                        </div>

                        <div x-show="selectedMethod === 'va'" x-cloak>
                            <h3 class="font-bold text-slate-900">Pilih bank virtual account</h3>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <template x-for="bank in ['BCA', 'Mandiri', 'BNI', 'BRI', 'Permata']" :key="bank">
                                    <button type="button" @click="selectedProvider = bank" :aria-pressed="selectedProvider === bank"
                                        :class="selectedProvider === bank ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-700'"
                                        class="rounded-xl border px-4 py-2 text-sm font-semibold" x-text="bank"></button>
                                </template>
                            </div>
                            <div class="mt-4 rounded-xl border border-slate-200 bg-white p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nomor virtual account</p>
                                <p class="mt-1 text-sm font-semibold text-slate-700" x-text="selectedProvider ? 'Bank ' + selectedProvider + ' dipilih.' : 'Pilih bank terlebih dahulu.'"></p>
                            </div>
                        </div>

                        <div x-show="selectedMethod === 'ewallet'" x-cloak>
                            <h3 class="font-bold text-slate-900">Pilih dompet digital</h3>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <template x-for="wallet in ['GoPay', 'OVO', 'DANA', 'ShopeePay']" :key="wallet">
                                    <button type="button" @click="selectedProvider = wallet" :aria-pressed="selectedProvider === wallet"
                                        :class="selectedProvider === wallet ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-700'"
                                        class="rounded-xl border px-4 py-2 text-sm font-semibold" x-text="wallet"></button>
                                </template>
                            </div>
                            <div class="mt-4 rounded-xl border border-slate-200 bg-white p-4">
                                <p class="font-semibold text-slate-900" x-text="selectedProvider ? 'Instruksi ' + selectedProvider : 'Pilih dompet digital terlebih dahulu'"></p>
                                <p class="mt-1 text-sm leading-6 text-slate-600">Dompet digital yang dipilih akan dicatat pada transaksi.</p>
                            </div>
                        </div>
                    </div>

                    @error('provider')
                        <p class="mt-3 text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                    @enderror

                    <form method="POST" action="{{ route('pengemudi.payment.complete') }}" class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                        @csrf
                        <input type="hidden" name="method" x-bind:value="selectedMethod">
                        <input type="hidden" name="provider" x-bind:value="selectedProvider">
                        <input type="hidden" name="outcome" x-bind:value="selectedOutcome">
                        <fieldset class="flex flex-col gap-2 text-sm sm:min-w-64">
                            <legend class="font-semibold text-slate-700">Hasil simulasi</legend>
                            <label class="inline-flex items-center gap-2">
                                <input type="radio" value="success" x-model="selectedOutcome" class="border-slate-300 text-emerald-700 focus:ring-emerald-600">
                                <span>Berhasil</span>
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input type="radio" value="failure" x-model="selectedOutcome" class="border-slate-300 text-emerald-700 focus:ring-emerald-600">
                                <span>Gagal</span>
                            </label>
                        </fieldset>
                        <p class="text-sm text-slate-500">Dipilih: <strong class="text-slate-800" x-text="selectedMethod === 'qris' ? 'QRIS' : (selectedProvider || 'Pilih penyedia')"></strong></p>
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                            Simulasikan pembayaran
                        </button>
                    </form>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
