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
        @include('Pengemudi.partials.sidebar')

        <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-950/60 md:hidden" x-transition.opacity x-cloak></div>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-4 shadow-sm sm:px-6 lg:px-8">
                <div class="flex items-center gap-4">
                    <button @click="sidebarOpen = true" class="rounded-xl border border-slate-200 p-2.5 text-slate-600 md:hidden" aria-label="Buka menu">☰</button>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Data kendaraan</p>
                        <h1 class="mt-0.5 text-xl font-bold text-slate-900 sm:text-2xl">Kendaraan</h1>
                        <p class="mt-1 text-sm text-slate-500">Simpan informasi kendaraan dan konektor pengisian Anda.</p>
                    </div>
                </div>
                @include('partials.notification-button')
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
                            @php
                                $plateValue = trim((string) old('nomor_polisi', $vehicle->nomor_polisi));
                                $plateParts = ['', '', ''];
                                if (preg_match('/^([A-Za-z]{1,2})\s*(\d{1,4})\s*([A-Za-z]{0,3})$/', $plateValue, $m)) {
                                    $plateParts = [strtoupper($m[1]), $m[2], strtoupper($m[3])];
                                } elseif ($plateValue !== '') {
                                    $tokens = preg_split('/\s+/', strtoupper($plateValue));
                                    $plateParts = [
                                        substr(preg_replace('/[^A-Z]/', '', $tokens[0] ?? ''), 0, 2),
                                        substr(preg_replace('/[^0-9]/', '', $tokens[1] ?? ''), 0, 4),
                                        substr(preg_replace('/[^A-Z]/', '', $tokens[2] ?? ''), 0, 3),
                                    ];
                                }
                            @endphp
                            <div
                                x-data="{
                                    wilayah: @js($plateParts[0]),
                                    nomor: @js($plateParts[1]),
                                    akhir: @js($plateParts[2]),
                                    get fullPlate() {
                                        return [this.wilayah, this.nomor, this.akhir].filter(Boolean).join(' ').trim();
                                    }
                                }"
                            >
                                <label for="plat_wilayah" class="mb-2 block text-sm font-semibold text-slate-700">Nomor polisi</label>
                                <input type="hidden" id="nomor_polisi" name="nomor_polisi" :value="fullPlate">
                                <div class="grid grid-cols-12 gap-2">
                                    <input
                                        id="plat_wilayah"
                                        type="text"
                                        x-model="wilayah"
                                        @input="wilayah = wilayah.replace(/[^A-Za-z]/g, '').toUpperCase().slice(0, 2)"
                                        required
                                        minlength="1"
                                        maxlength="2"
                                        placeholder="AB"
                                        aria-label="Kode wilayah nomor polisi"
                                        class="col-span-3 rounded-xl border-slate-200 bg-slate-50 p-3 text-center text-sm font-semibold uppercase focus:border-emerald-600 focus:bg-white focus:ring-emerald-600"
                                    >
                                    <input
                                        id="plat_nomor"
                                        type="text"
                                        inputmode="numeric"
                                        x-model="nomor"
                                        @input="nomor = nomor.replace(/[^0-9]/g, '').slice(0, 4)"
                                        required
                                        minlength="1"
                                        maxlength="4"
                                        placeholder="1234"
                                        aria-label="Nomor urut kendaraan"
                                        class="col-span-5 rounded-xl border-slate-200 bg-slate-50 p-3 text-center text-sm font-semibold focus:border-emerald-600 focus:bg-white focus:ring-emerald-600"
                                    >
                                    <input
                                        id="plat_akhir"
                                        type="text"
                                        x-model="akhir"
                                        @input="akhir = akhir.replace(/[^A-Za-z]/g, '').toUpperCase().slice(0, 3)"
                                        required
                                        minlength="1"
                                        maxlength="3"
                                        placeholder="EV"
                                        aria-label="Kode huruf belakang nomor polisi"
                                        class="col-span-4 rounded-xl border-slate-200 bg-slate-50 p-3 text-center text-sm font-semibold uppercase focus:border-emerald-600 focus:bg-white focus:ring-emerald-600"
                                    >
                                </div>
                                <p class="mt-1.5 text-xs text-slate-500">Format: kode wilayah (1–2 huruf), nomor (1–4 angka), kode belakang (1–3 huruf). Contoh: AB 1234 EV.</p>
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