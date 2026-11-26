<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kendaraan - EVChargeHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen md:flex">
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col justify-between border-r border-slate-800 bg-slate-900 text-slate-300 shadow-xl transition-transform duration-300 md:relative md:translate-x-0">
            <div>
                <div class="flex items-center justify-between border-b border-slate-800 px-6 py-6">
                    <a href="{{ route('pengemudi.dashboard') }}" class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/10 text-xl text-emerald-300">⚡</span>
                        <span><strong class="block text-white">EVChargeHub</strong><small class="text-xs text-emerald-300">Portal Pengemudi</small></span>
                    </a>
                    <button @click="sidebarOpen = false" class="rounded-lg p-2 text-slate-400 hover:bg-slate-800 md:hidden" aria-label="Tutup menu">✕</button>
                </div>
                <nav class="space-y-1 px-4 py-5 text-sm font-medium" aria-label="Navigasi pengemudi">
                    <a href="{{ route('pengemudi.dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white">⌂ <span>Beranda</span></a>
                    <a href="{{ route('pengemudi.vehicle.edit') }}" aria-current="page" class="flex items-center gap-3 rounded-xl border border-emerald-400/20 bg-emerald-400/10 px-4 py-3 text-emerald-300">🚘 <span>Kendaraan</span></a>
                    <a href="{{ route('pengemudi.riwayat') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white">▣ <span>Riwayat Pembayaran</span></a>
                    <a href="{{ route('pengemudi.support.index') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white">✉ <span>Bantuan &amp; Chat</span></a>
                    <a href="{{ route('pengemudi.profile.edit') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white">♙ <span>Profil</span></a>
                </nav>
            </div>
            <div class="flex items-center justify-between border-t border-slate-800 bg-slate-950/40 p-4">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->nama }}</p>
                    <p class="text-xs text-slate-400">Pengemudi</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg p-2 text-slate-300 hover:bg-red-500/10 hover:text-red-300" aria-label="Keluar">⇥</button>
                </form>
            </div>
        </aside>

        <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-950/60 md:hidden" x-transition.opacity x-cloak></div>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            <header class="flex items-center gap-4 border-b border-slate-200 bg-white px-4 py-4 shadow-sm sm:px-6 lg:px-8">
                <button @click="sidebarOpen = true" class="rounded-xl border border-slate-200 p-2.5 text-slate-600 md:hidden" aria-label="Buka menu">☰</button>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Data kendaraan</p>
                    <h1 class="mt-0.5 text-xl font-bold text-slate-900 sm:text-2xl">Kendaraan</h1>
                    <p class="mt-1 text-sm text-slate-500">Simpan informasi kendaraan dan konektor pengisian Anda.</p>
                </div>
            </header>

            <main class="mx-auto w-full max-w-4xl flex-1 space-y-5 p-4 sm:p-6 lg:p-8">
                @if (session('status'))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900" role="status">{{ session('status') }}</div>
                @endif

                <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 p-5 sm:p-7">
                        <div class="flex items-start gap-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-2xl">🚘</span>
                            <div>
                                <h2 class="font-bold text-slate-900">{{ $vehicle->exists ? 'Perbarui kendaraan utama' : 'Tambahkan kendaraan' }}</h2>
                                <p class="mt-1 text-sm leading-6 text-slate-500">Isi merek, tipe kendaraan, nomor polisi, dan jenis port agar informasi kendaraan tampil di beranda.</p>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('pengemudi.vehicle.update') }}" class="space-y-5 p-5 sm:p-7">
                        @csrf
                        @method('PUT')

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="merek" class="mb-2 block text-sm font-semibold text-slate-700">Merek mobil</label>
                                <input id="merek" name="merek" type="text" required maxlength="80" value="{{ old('merek', $vehicle->merek) }}" placeholder="Contoh: Hyundai"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                                @error('merek')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="model" class="mb-2 block text-sm font-semibold text-slate-700">Tipe / model mobil</label>
                                <input id="model" name="model" type="text" required maxlength="100" value="{{ old('model', $vehicle->model) }}" placeholder="Contoh: Ioniq 5"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                                @error('model')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="nomor_polisi" class="mb-2 block text-sm font-semibold text-slate-700">Nomor polisi</label>
                                <input id="nomor_polisi" name="nomor_polisi" type="text" required maxlength="20" value="{{ old('nomor_polisi', $vehicle->nomor_polisi) }}" placeholder="Contoh: B 1234 EV"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm uppercase focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                                @error('nomor_polisi')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="tipe_konektor" class="mb-2 block text-sm font-semibold text-slate-700">Port / tipe konektor</label>
                                <select id="tipe_konektor" name="tipe_konektor" required
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                                    <option value="">Pilih konektor</option>
                                    @foreach ($connectors as $connector)
                                        <option value="{{ $connector }}" @selected(old('tipe_konektor', $vehicle->tipe_konektor) === $connector)>{{ $connector }}</option>
                                    @endforeach
                                </select>
                                @error('tipe_konektor')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        @if ($errors->any())
                            <p class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">Periksa kembali data kendaraan yang Anda masukkan.</p>
                        @endif

                        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-between">
                            <a href="{{ route('pengemudi.dashboard') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali ke beranda</a>
                            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-800">
                                {{ $vehicle->exists ? 'Simpan perubahan' : 'Simpan kendaraan' }}
                            </button>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>
</body>
</html>