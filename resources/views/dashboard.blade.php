<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-bold text-xl text-gray-800 dark:text-gray-200 leading-tight flex items-center gap-2">
                <span class="text-emerald-500">⚡</span> EVChargeHub Driver
            </h2>
            <span class="bg-emerald-500/10 text-emerald-600 text-xs font-semibold px-3 py-1 rounded-full border border-emerald-500/20">
                Online
            </span>
        </div>
    </x-slot>

    <!-- LeafletJS CDN (FR-02) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <!-- 1. VEHICLE SELECTOR CARD (FR-01) -->
        <div class="bg-slate-900 text-white rounded-2xl p-5 shadow-xl border border-slate-800 flex justify-between items-center">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400 text-2xl font-black">
                    ⚡
                </div>
                <div>
                    <p class="text-xs text-slate-400 font-medium">Kendaraan Aktif</p>
                    @if(isset($vehicles) && count($vehicles) > 0)
                        <h3 class="text-lg font-bold text-slate-100">{{ $vehicles[0]->merek }} {{$vehicles[0]->model }}</h3>
                        <p class="text-xs text-emerald-400 font-mono">{{ $vehicles[0]->nomor_polisi }} • Port: {{ $vehicles[0]->tipe_konektor }}</p>
                    @else
                        <h3 class="text-sm font-semibold text-slate-300">Belum Ada Kendaraan</h3>
                        <p class="text-xs text-slate-500">Tambahkan mobil listrik Anda</p>
                    @endif
                </div>
            </div>
            <button class="bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 font-semibold px-3 py-2 rounded-xl border border-slate-700 transition">
                Ganti Mobil
            </button>
        </div>

        <!-- 2. LIVE CHARGING MONITORING WIDGET (FR-04 & FR-10) -->
        @if(isset($activeSession) &&$activeSession)
            <div class="bg-gradient-to-br from-slate-900 via-slate-900 to-emerald-950 text-white rounded-2xl p-6 shadow-2xl border border-emerald-500/30 relative overflow-hidden">
                <!-- Background Glow Effect -->
                <div class="absolute -right-10 -top-10 w-40 h-40 bg-emerald-500/10 rounded-full blur-3xl"></div>

                <div class="flex justify-between items-start mb-6 relative z-10">
                    <div>
                        <div class="inline-flex items-center gap-2 bg-emerald-500/20 text-emerald-400 text-xs font-bold px-3 py-1 rounded-full border border-emerald-500/30">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                            SESI CHARGING AKTIF
                        </div>
                        <h3 class="text-xl font-black text-slate-100 mt-2">{{ $activeSession->charger->location->nama_lokasi ?? 'Stasiun EV' }}</h3>
                        <p class="text-xs text-slate-400">Port ID: {{ $activeSession->charger->kode_perangkat ?? 'CHG-01' }} ({{ $activeSession->charger->tipe_konektor ?? 'CCS2' }})</p>
                    </div>
                    <div class="text-right">
                        <span id="charging-speed" class="text-3xl font-black text-emerald-400 font-mono">{{ $activeSession->charger->daya_kw ?? 22 }}</span>
                        <span class="text-xs text-slate-400 block font-bold">kW Power</span>
                    </div>
                </div>

                <!-- Progress Bar Battery (FR-10) -->
                <div class="space-y-2 mb-6 relative z-10">
                    <div class="flex justify-between text-sm font-bold">
                        <span class="text-slate-300">Pengisian Daya</span>
                        <span id="battery-text" class="text-emerald-400 font-mono">0%</span>
                    </div>
                    <div class="w-full bg-slate-800 rounded-full h-4 p-0.5 border border-slate-700">
                        <div id="battery-bar" class="bg-gradient-to-r from-emerald-500 to-cyan-400 h-3 rounded-full transition-all duration-500" style="width: 0%"></div>
                    </div>
                </div>

                <!-- Telemetry Stats Grid (FR-10) -->
                <div class="grid grid-cols-2 gap-3 mb-6 relative z-10">
                    <div class="bg-slate-800/60 backdrop-blur-md p-3.5 rounded-xl border border-slate-700/50">
                        <p class="text-xs text-slate-400">Energi Terisi</p>
                        <p class="text-lg font-bold text-slate-100 font-mono mt-0.5"><span id="energy-kwh">0.00</span> <span class="text-xs text-emerald-400">kWh</span></p>
                    </div>
                    <div class="bg-slate-800/60 backdrop-blur-md p-3.5 rounded-xl border border-slate-700/50">
                        <p class="text-xs text-slate-400">Estimasi Biaya (FR-05)</p>
                        <p class="text-lg font-bold text-emerald-400 font-mono mt-0.5">Rp <span id="current-cost">0</span></p>
                    </div>
                </div>

                <!-- Action Button Stop (FR-04) -->
                <form action="{{ route('charging.stop', $activeSession->id) }}" method="POST" class="relative z-10">
                    @csrf
                    <button type="submit" class="w-full bg-rose-600/90 hover:bg-rose-600 text-white font-bold py-3 rounded-xl shadow-lg transition flex items-center justify-center gap-2">
                        🛑 Hentikan Sesi Charging
                    </button>
                </form>
            </div>
        @endif

        <!-- 3. MAP STASIUN & FILTER TERDEKAT (FR-02 & NFR-02) -->
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl shadow-lg border border-gray-100 dark:border-slate-800">
            <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 mb-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-slate-100">📍 Peta Stasiun Pengisian</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400">Cari stasiun terdekat berdasarkan lokasi Anda</p>
                </div>
                <!-- Status Legend (NFR-02) -->
                <div class="flex items-center gap-3 text-xs font-medium">
                    <span class="flex items-center gap-1 text-emerald-600"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Tersedia</span>
                    <span class="flex items-center gap-1 text-rose-500"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Dipakai</span>
                    <span class="flex items-center gap-1 text-gray-400"><span class="w-2.5 h-2.5 rounded-full bg-gray-400"></span> Rusak</span>
                </div>
            </div>

            <!-- Container LeafletJS -->
            <div id="map" class="w-full h-80 rounded-xl border border-gray-200 dark:border-slate-800 z-0 shadow-inner"></div>
        </div>

        <!-- 4. DAFTAR STASIUN TERDEKAT (FR-02 & FR-05) -->
        <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl shadow-lg border border-gray-100 dark:border-slate-800">
            <h3 class="text-lg font-bold text-gray-900 dark:text-slate-100 mb-4">⚡ Rekomendasi Stasiun Terdekat</h3>
            
            <div class="space-y-3">
                @forelse($locations ?? [] as $loc)
                    <div class="p-4 rounded-xl border border-gray-100 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-800/40 flex flex-col sm:flex-row justify-between sm:items-center gap-3 hover:border-emerald-500/30 transition">
                        <div>
                            <h4 class="font-bold text-gray-900 dark:text-slate-100">{{ $loc->nama_lokasi }}</h4>
                            <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">{{ $loc->alamat }}</p>
                            <div class="flex items-center gap-2 mt-2">
                                <span class="bg-emerald-500/10 text-emerald-600 text-xs font-semibold px-2.5 py-0.5 rounded-md">
                                    {{ $loc->chargers->where('status', 'Tersedia')->count() }} / {{$loc->chargers->count() }} Port Tersedia
                                </span>
                            </div>
                        </div>
                        <div class="flex sm:flex-col items-between justify-between sm:text-right">
                            <span class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400 font-mono">
                                Rp {{ number_format($loc->tariff->harga_per_kwh ?? 2467, 0, ',', '.') }} / kWh
                            </span>
                            <button class="mt-1 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold px-4 py-2 rounded-xl shadow transition">
                                Pilih Charger
                            </button>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-gray-500 text-center py-4">Tidak ada stasiun terdaftar.</p>
                @endforelse
            </div>
        </div>

    </div>

    <!-- SCRIPT REAL-TIME AJAX POLLING (FR-10) & LEAFLETJS (FR-02) -->
    <script>
        // Inisialisasi Peta LeafletJS (FR-02)
        const map = L.map('map').setView([-7.7828, 110.3671], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© EVChargeHub'
        }).addTo(map);

        // Marker Stasiun
        const locations = @json($locations ?? []);
        locations.forEach(loc => {
            if(loc.latitude && loc.longitude) {
                L.marker([loc.latitude, loc.longitude])
                    .addTo(map)
                    .bindPopup(`<b>${loc.nama_lokasi}</b><br>${loc.alamat}`);
            }
        });

        // AJAX Polling Status Pengisian Daya (FR-10)
        @if(isset($activeSession) &&$activeSession)
            const sessionId = {{ $activeSession->id }};
            function updateChargingStatus() {
                fetch(`/api/charging-status/${sessionId}`)
                    .then(res => res.json())
                    .then(data => {
                        document.getElementById('battery-text').innerText = data.battery_percent + '%';
                        document.getElementById('battery-bar').style.width = data.battery_percent + '%';
                        document.getElementById('energy-kwh').innerText = data.energy_kwh;
                        document.getElementById('current-cost').innerText = Number(data.current_cost).toLocaleString('id-ID');
                    })
                    .catch(err => console.error('Error telemetry:', err));
            }
            setInterval(updateChargingStatus, 3000); // Polling per 3 detik
            updateChargingStatus();
        @endif
    </script>
</x-app-layout>