<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-bold text-xl text-gray-800 leading-tight flex items-center gap-2">
                <span class="text-emerald-500">⚡</span> EVChargeHub
            </h2>
            <span class="bg-emerald-100 text-emerald-700 text-xs font-bold px-3 py-1 rounded-full border border-emerald-300">
                Wilayah DIY Yogyakarta
            </span>
        </div>
    </x-slot>

    <!-- LeafletJS CDN -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- State Aplikasi Menggunakan Alpine.js -->
    <div x-data="chargingApp()" x-init="initMap()" class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('success'))
            <div class="rounded-xl bg-emerald-100 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-100 px-4 py-3 text-sm font-semibold text-red-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl bg-red-100 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
        @endif

        <!-- 1. KENDARAAN AKTIF CARD -->
        <div class="bg-gray-900 text-white rounded-2xl p-5 shadow-xl border border-gray-800 flex justify-between items-center">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-400 text-2xl font-black">
                    🚗
                </div>
                <div>
                    <p class="text-xs text-gray-400 font-medium">Kendaraan Terdaftar</p>
                    <h3 class="text-lg font-bold text-white">{{ $vehicle?->name ?? 'Belum ada kendaraan' }}</h3>
                    <p class="text-xs text-emerald-400 font-mono">{{ $vehicle?->plate_number ?? 'Daftarkan kendaraan' }} • Port Kompatibel: {{ $vehicle?->compatible_port ?? '-' }}</p>
                </div>
            </div>
            <span class="bg-gray-800 text-xs text-gray-300 px-3 py-2 rounded-xl border border-gray-700">{{ $vehicle ? 'Kendaraan Aktif' : 'Belum Terdaftar' }}</span>
        </div>

        <section class="bg-white rounded-2xl p-5 shadow-lg border border-gray-200 space-y-4">
            <div>
                <h3 class="text-lg font-bold text-gray-900">🔎 Cek Status Kendaraan</h3>
                <p class="text-sm text-gray-500 mt-1">Cari status dan riwayat charging kendaraan yang terdaftar di akunmu menggunakan nomor polisi.</p>
            </div>

            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-col sm:flex-row gap-2">
                <label for="plate_number" class="sr-only">Nomor polisi kendaraan</label>
                <input id="plate_number" name="plate_number" type="search" value="{{ $trackingPlate }}"
                    placeholder="Contoh: AB 1234 XX" autocomplete="off"
                    class="flex-1 rounded-xl border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                <button type="submit" class="rounded-xl bg-gray-900 hover:bg-gray-800 px-5 py-2.5 text-sm font-bold text-white transition">
                    Cari Kendaraan
                </button>
            </form>

            @if (trim($trackingPlate) !== '')
                @if ($trackingVehicle)
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <p class="font-bold text-gray-900">{{ $trackingVehicle->name }} · {{ $trackingVehicle->plate_number }}</p>
                                <p class="text-sm text-gray-600">Status:
                                    @if ($trackingSessions->first()?->status === 'active')
                                        <span class="font-semibold text-blue-700">Sedang charging</span>
                                    @elseif ($trackingSessions->isNotEmpty())
                                        <span class="font-semibold text-emerald-700">Charging terakhir selesai</span>
                                    @else
                                        <span class="font-semibold text-gray-700">Belum ada sesi charging</span>
                                    @endif
                                </p>
                            </div>
                            <span class="text-xs text-gray-500">Status sesi, bukan lokasi GPS kendaraan</span>
                        </div>
                    </div>

                    @if ($trackingSessions->isNotEmpty())
                        <div class="space-y-2">
                            <h4 class="text-sm font-bold text-gray-800">Sesi Charging Terbaru</h4>
                            @foreach ($trackingSessions as $trackingSession)
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 rounded-xl border border-gray-200 bg-gray-50 p-3">
                                    <div>
                                        <p class="text-sm font-semibold text-gray-900">{{ $trackingSession->station->name }} · {{ $trackingSession->port->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $trackingSession->started_at->format('d M Y H:i') }}
                                            @if ($trackingSession->ended_at) · {{ number_format($trackingSession->energy_kwh, 2, ',', '.') }} kWh @endif
                                        </p>
                                    </div>
                                    <div class="sm:text-right">
                                        <p class="text-sm font-bold text-emerald-700">Rp {{ number_format($trackingSession->total_cost, 0, ',', '.') }}</p>
                                        <p class="text-xs font-semibold {{ $trackingSession->status === 'active' ? 'text-blue-700' : ($trackingSession->payment?->status === 'paid' ? 'text-emerald-700' : 'text-amber-700') }}">
                                            {{ $trackingSession->status === 'active' ? 'Berlangsung' : ($trackingSession->payment?->status === 'paid' ? 'Lunas' : 'Menunggu pembayaran') }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @else
                    <p class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm font-medium text-amber-800">
                        Kendaraan dengan nomor polisi tersebut tidak ditemukan di akunmu.
                    </p>
                @endif
            @endif
        </section>

        <div class="bg-white rounded-2xl p-5 shadow-lg border border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-2xl">💳</div>
                <div>
                    <p class="text-xs text-gray-500 font-semibold">Saldo Dompet Digital</p>
                    <p class="text-xl font-black text-gray-900">Rp {{ number_format($wallet->balance, 0, ',', '.') }}</p>
                    <p class="text-xs text-gray-500">Saldo lokal untuk simulasi pembayaran charging</p>
                </div>
            </div>
            <a href="{{ route('wallet.index') }}" class="inline-flex justify-center items-center rounded-xl bg-emerald-500 hover:bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition">
                Kelola Dompet Digital
            </a>
        </div>

        <!-- 2. WIDGET TELEMETRI & KENDALI CHARGING -->
        
        <!-- STATE A: STANDBY (BELUM MEMILIH STASIUN & PORT) -->
        <template x-if="!activeSession">
            <div class="bg-gray-900 text-white rounded-2xl p-6 shadow-xl border border-gray-800 text-center space-y-4">
                <div class="w-16 h-16 bg-gray-800 text-emerald-400 rounded-full flex items-center justify-center mx-auto text-3xl font-bold border border-gray-700">
                    🔌
                </div>
                <div>
                    <h3 class="text-lg font-bold">Pengisian Belum Dimulai</h3>
                    <p class="text-xs text-gray-400 max-w-md mx-auto mt-1">Silakan pilih lokasi stasiun pengisian dan ketersediaan port charger pada daftar stasiun Yogyakarta di bawah ini.</p>
                </div>
                <div class="inline-block bg-gray-800 border border-gray-700 text-gray-300 text-xs px-4 py-2 rounded-xl font-medium">
                    👇 Pilih Stasiun & Port charger di bawah untuk mulai
                </div>
            </div>
        </template>

        <!-- STATE B: SEDANG CHARGING (TELEMETRI REAL-TIME) -->
        <template x-if="activeSession">
            <div class="bg-gray-900 text-white rounded-2xl p-6 shadow-2xl border border-emerald-500/40 relative overflow-hidden">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <div class="inline-flex items-center gap-2 bg-emerald-500/20 text-emerald-400 text-xs font-bold px-3 py-1 rounded-full border border-emerald-500/30">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                            SESI CHARGING BERLANGSUNG
                        </div>
                        <h3 class="text-xl font-black text-white mt-2" x-text="activeSession.station"></h3>
                        <p class="text-xs text-gray-400">
                            Port Digunakan: <span class="text-emerald-400 font-bold" x-text="activeSession.port"></span>
                            (<span x-text="activeSession.type"></span> - <span x-text="activeSession.power"></span>)
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="text-3xl font-black text-emerald-400 font-mono" x-text="activeSession.power"></span>
                        <span class="text-xs text-gray-400 block font-bold">Kecepatan Daya</span>
                    </div>
                </div>

                <!-- Indikator Baterai % & Estimasi Jarak Tempuh KM -->
                <div class="space-y-2 mb-6">
                    <div class="flex justify-between text-sm font-bold">
                        <span class="text-gray-300">Status Baterai Mobil</span>
                        <span class="text-emerald-400 font-mono">
                            <span x-text="estimatedBattery().toFixed(0)"></span>%
                            <span class="text-gray-400 text-xs ml-1">(Est. Range: <span class="text-cyan-400" x-text="estimatedRange().toFixed(0)"></span> km)</span>
                        </span>
                    </div>
                    <div class="w-full bg-gray-800 rounded-full h-4 p-0.5 border border-gray-700">
                        <div class="bg-gradient-to-r from-emerald-500 to-cyan-400 h-3 rounded-full transition-all duration-500" :style="'width: ' + estimatedBattery() + '%'"></div>
                    </div>
                </div>

                <!-- Telemetri Grid -->
                <div class="grid grid-cols-2 gap-3 mb-6">
                    <div class="bg-gray-800/80 p-3.5 rounded-xl border border-gray-700">
                        <p class="text-xs text-gray-400">Energi Terisi</p>
                        <p class="text-lg font-bold text-white font-mono mt-0.5"><span x-text="estimatedEnergy().toFixed(2)"></span> <span class="text-xs text-emerald-400">kWh</span></p>
                    </div>
                    <div class="bg-gray-800/80 p-3.5 rounded-xl border border-gray-700">
                        <p class="text-xs text-gray-400">Estimasi Biaya Current</p>
                        <p class="text-lg font-bold text-emerald-400 font-mono mt-0.5">Rp <span x-text="estimatedCost().toLocaleString('id-ID')"></span></p>
                    </div>
                </div>

                <form method="POST" :action="`/charging-sessions/${activeSession.id}/stop`">
                    @csrf
                    <button type="submit" class="w-full bg-red-600 hover:bg-red-500 text-white font-bold py-3 rounded-xl shadow-lg transition flex items-center justify-center gap-2 text-sm">
                    🛑 Hentikan Sesi Charging
                    </button>
                </form>
            </div>
        </template>

        <!-- 3. MAP STASIUN & PETA INTERAKTIF JOGJA -->
        <div class="bg-white p-5 rounded-2xl shadow-lg border border-gray-200">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">📍 Peta Stasiun Pengisian (DIY Yogyakarta)</h3>
                    <p class="text-xs text-gray-500">Klik marker untuk melihat ketersediaan port charger</p>
                </div>
                <button @click="toggleFullscreenMap()" class="bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold px-3 py-2 rounded-xl flex items-center gap-1.5 transition">
                    🔍 Perbesar Peta
                </button>
            </div>

            <!-- Container Peta -->
            <div id="map" class="w-full h-80 rounded-xl border border-gray-300 z-0"></div>
        </div>

        <!-- 4. DAFTAR STASIUN JOGJA -->
        <div class="bg-white p-5 rounded-2xl shadow-lg border border-gray-200">
            <h3 class="text-lg font-bold text-gray-900 mb-4">⚡ Daftar Stasiun Pengisian Terdekat</h3>
            
            <div class="space-y-3">
                <template x-for="st in stations" :key="st.id">
                    <div class="p-4 rounded-xl border border-gray-200 bg-gray-50 flex flex-col sm:flex-row justify-between sm:items-center gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h4 class="font-bold text-gray-900" x-text="st.name"></h4>
                                <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded">
                                    ★ <span x-text="st.rating"></span>
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5" x-text="st.address"></p>
                            <span class="inline-block mt-2 text-xs font-semibold px-2.5 py-0.5 rounded-md"
                                :class="st.availablePorts > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'">
                                <span x-text="st.availablePorts"></span> / <span x-text="st.totalPorts"></span> Port Tersedia
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="text-sm font-extrabold text-emerald-600 block font-mono" x-text="'Rp ' + st.price + ' / kWh'"></span>
                            <button @click="openStationModal(st)" :disabled="activeSession || st.availablePorts === 0" class="mt-1 bg-emerald-500 hover:bg-emerald-600 disabled:bg-gray-400 disabled:cursor-not-allowed text-white text-xs font-bold px-4 py-2 rounded-xl shadow transition">
                                Pilih Stasiun & Port
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- 5. MODAL DETAIL STASIUN & PILIH PORT -->
        <div x-show="showStationModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-sm p-4" x-cloak>
            <div class="bg-gray-900 text-white rounded-2xl max-w-lg w-full p-6 border border-gray-800 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto" x-show="selectedStation">
                <div class="flex justify-between items-start border-b border-gray-800 pb-3">
                    <div>
                        <span class="bg-emerald-500/20 text-emerald-400 text-[10px] font-bold px-2.5 py-1 rounded-md border border-emerald-500/30">Detail Stasiun</span>
                        <h3 class="text-lg font-bold text-white mt-1" x-text="selectedStation?.name"></h3>
                        <p class="text-xs text-gray-400" x-text="selectedStation?.address"></p>
                    </div>
                    <button @click="showStationModal = false" class="text-gray-400 hover:text-white font-bold text-lg">✕</button>
                </div>

                <!-- Info Stasiun & Rating -->
                <div class="flex items-center justify-between text-xs bg-gray-800/60 p-3 rounded-xl border border-gray-700">
                    <div>
                        <span class="text-gray-400 block">Tarif Listrik:</span>
                        <span class="font-bold text-emerald-400 font-mono" x-text="'Rp ' + selectedStation?.price + ' / kWh'"></span>
                    </div>
                    <div>
                        <span class="text-gray-400 block">Rating Komunitas:</span>
                        <span class="font-bold text-amber-400" x-text="'★ ' + selectedStation?.rating + ' / 5.0'"></span>
                    </div>
                </div>

                <!-- Daftar Port Charger yang Bisa Dipilih -->
                <div>
                    <label class="text-xs font-bold text-gray-300 block mb-2">Pilih Port Charger yang Tersedia:</label>
                    <div class="space-y-2">
                        <template x-for="port in selectedStation?.ports" :key="port.id">
                            <div @click="port.status === 'available' ? selectedPort = port : null"
                                class="p-3 rounded-xl border transition flex justify-between items-center cursor-pointer"
                                :class="{
                                    'border-emerald-500 bg-emerald-500/10': selectedPort?.id === port.id,
                                    'border-gray-700 bg-gray-800 hover:border-gray-600': selectedPort?.id !== port.id && port.status === 'available',
                                    'border-gray-800 bg-gray-800/40 opacity-50 cursor-not-allowed': port.status !== 'available'
                                }">
                                <div class="flex items-center gap-3">
                                    <div class="w-3 h-3 rounded-full" :class="port.status === 'available' ? 'bg-emerald-400' : (port.status === 'maintenance' ? 'bg-amber-400' : 'bg-red-500')"></div>
                                    <div>
                                        <p class="text-xs font-bold text-white" x-text="port.name"></p>
                                        <p class="text-[11px] text-gray-400" x-text="port.type + ' • ' + port.power"></p>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold px-2 py-1 rounded"
                                    :class="port.status === 'available' ? 'bg-emerald-500/20 text-emerald-400' : (port.status === 'maintenance' ? 'bg-amber-500/20 text-amber-300' : 'bg-red-500/20 text-red-400')"
                                    x-text="port.status === 'available' ? 'Tersedia' : (port.status === 'maintenance' ? 'Perawatan' : 'Sedang Dipakai')">
                                </span>
                            </div>
                        </template>
                    </div>
                </div>

                <form method="POST" action="{{ route('charging-sessions.start') }}" class="flex gap-2 pt-2">
                    @csrf
                    <input type="hidden" name="charging_port_id" :value="selectedPort?.id">
                    <button type="button" @click="showStationModal = false" class="w-1/2 bg-gray-800 hover:bg-gray-700 text-gray-300 text-xs font-bold py-3 rounded-xl border border-gray-700">
                        Batal
                    </button>
                    <button type="submit" :disabled="!selectedPort || !canStart"
                        class="w-1/2 bg-emerald-500 hover:bg-emerald-600 disabled:bg-gray-700 disabled:cursor-not-allowed text-white text-xs font-bold py-3 rounded-xl shadow transition">
                        ⚡ Hubungkan & Mulai
                    </button>
                </form>
            </div>
        </div>

        <!-- 6. MODAL FULLSCREEN PETA JOGJA -->
        <div x-show="isMapFull" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-md p-4 sm:p-8 flex flex-col" x-cloak>
            <div class="bg-white rounded-2xl flex-1 flex flex-col overflow-hidden shadow-2xl">
                <div class="p-4 bg-gray-900 text-white flex justify-between items-center">
                    <div>
                        <h3 class="font-bold text-base">📍 Mode Peta Penuh - SPKLU Yogyakarta</h3>
                        <p class="text-xs text-gray-400">Gunakan gesture/mouse untuk navigasi lokasi charger di Jogja</p>
                    </div>
                    <button @click="toggleFullscreenMap()" class="bg-red-600 hover:bg-red-500 text-white font-bold text-xs px-3 py-2 rounded-xl">
                        ✖ Tutup Peta
                    </button>
                </div>
                <div id="map-full" class="flex-1 w-full h-full"></div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl shadow-lg border border-gray-200">
            <h3 class="text-lg font-bold text-gray-900 mb-4">🧾 Riwayat Charging dan Tagihan</h3>
            <div class="space-y-3">
                @forelse ($recentSessions as $session)
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <p class="font-bold text-gray-900">{{ $session->station->name }} · {{ $session->port->name }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $session->started_at->format('d M Y H:i') }}
                                @if ($session->ended_at) – {{ $session->ended_at->format('H:i') }} @endif
                                · {{ number_format($session->energy_kwh, 2, ',', '.') }} kWh
                            </p>
                            <p class="text-sm font-semibold text-emerald-700">Rp {{ number_format($session->total_cost, 0, ',', '.') }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $session->status === 'active' ? 'bg-blue-100 text-blue-800' : ($session->payment?->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ $session->status === 'active' ? 'Berlangsung' : ($session->payment?->status === 'paid' ? 'Lunas' : 'Menunggu pembayaran') }}
                            </span>
                            @if ($session->status === 'completed' && $session->payment?->status !== 'paid')
                                <form method="POST" action="{{ route('charging-sessions.pay', $session) }}" class="flex items-center gap-2">
                                    @csrf
                                    <select name="method" class="rounded-lg border-gray-300 text-xs">
                                        <option value="qris">QRIS</option>
                                        <option value="virtual_account">Virtual Account</option>
                                        <option value="wallet">Dompet digital</option>
                                        <option value="card">Kartu</option>
                                    </select>
                                    <button class="rounded-lg bg-emerald-500 px-3 py-2 text-xs font-bold text-white">Bayar demo</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Belum ada sesi charging.</p>
                @endforelse
            </div>
            <p class="mt-4 text-xs text-gray-500">Pembayaran saat ini hanya dicatat sebagai simulasi lokal. Belum terhubung ke penyedia pembayaran.</p>
        </div>

    </div>

    <!-- Script Logic Alpine.js & Leaflet Peta Jogja -->
    <script>
        function chargingApp() {
            return {
                isCharging: false,
                isMapFull: false,
                showStationModal: false,
                showPaymentModal: false,
                
                selectedStation: null,
                selectedPort: null,

                battery: 30,
                energy: 0.00,
                cost: 0,
                rangeKm: 144,
                timer: null,
                map: null,
                mapFull: null,
                clock: Date.now(),
                canStart: @js((bool) $vehicle && ! $activeSession && $vehicle->battery_percent < 100),

                // Dummy Data Stasiun & Port Yogyakarta (UI Only)
                stations: @js($stationData),
                activeSession: @js($activeSession ? [
                    'id' => $activeSession->id,
                    'station' => $activeSession->station->name,
                    'port' => $activeSession->port->name,
                    'type' => $activeSession->port->type,
                    'power' => $activeSession->port->power,
                    'startedAt' => $activeSession->started_at->toIso8601String(),
                    'price' => $activeSession->station->price_per_kwh,
                    'capacity' => $activeSession->vehicle->battery_capacity_kwh,
                    'battery' => $activeSession->vehicle->battery_percent,
                    'range' => $activeSession->vehicle->range_km,
                ] : null),

                initMap() {
                    this.$nextTick(() => {
                        const jogjaBounds = [
                            [-8.25, 110.00],
                            [-7.50, 110.80]
                        ];

                        this.map = L.map('map', {
                            center: [-7.7956, 110.3695],
                            zoom: 13,
                            minZoom: 11,
                            maxZoom: 18,
                            maxBounds: jogjaBounds
                        });

                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            attribution: '© OpenStreetMap Jogja'
                        }).addTo(this.map);

                        // Marker dengan Interaktivitas Modal
                        this.stations.forEach(st => {
                            const marker = L.marker([st.lat, st.lng]).addTo(this.map);
                            const popup = document.createElement('div');
                            const title = document.createElement('strong');
                            title.textContent = st.name;
                            const availability = document.createElement('p');
                            availability.textContent = `${st.availablePorts} port tersedia`;
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.textContent = 'Pilih stasiun';
                            button.className = 'rounded bg-emerald-500 px-2 py-1 text-white';
                            button.addEventListener('click', () => this.openStationModal(st));
                            popup.append(title, availability, button);
                            marker.bindPopup(popup);
                        });

                        setTimeout(() => { this.map.invalidateSize(); }, 500);
                    });

                    // Helper Global untuk Leaflet Popup Button
                    window.triggerStationModal = (id) => {
                        let st = this.stations.find(s => s.id === id);
                        if (st) this.openStationModal(st);
                    };

                    if (this.activeSession) {
                        this.timer = setInterval(() => { this.clock = Date.now(); }, 1000);
                    }
                },

                toggleFullscreenMap() {
                    this.isMapFull = !this.isMapFull;
                    if (this.isMapFull) {
                        this.$nextTick(() => {
                            if (!this.mapFull) {
                                this.mapFull = L.map('map-full', {
                                    center: [-7.7956, 110.3695],
                                    zoom: 13
                                });
                                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(this.mapFull);
                                this.stations.forEach(st => {
                                    const popup = document.createElement('div');
                                    popup.textContent = `${st.name} • ${st.availablePorts} port tersedia`;
                                    L.marker([st.lat, st.lng]).addTo(this.mapFull).bindPopup(popup);
                                });
                            }
                            setTimeout(() => { this.mapFull.invalidateSize(); }, 300);
                        });
                    }
                },

                openStationModal(station) {
                    this.selectedStation = station;
                    this.selectedPort = station.ports.find(p => p.status === 'available') || null;
                    this.showStationModal = true;
                },

                estimatedEnergy() {
                    if (!this.activeSession) return 0;
                    const seconds = Math.max(0, (this.clock - new Date(this.activeSession.startedAt).getTime()) / 1000);
                    const power = parseFloat(this.activeSession.power) || 0;
                    const remaining = this.activeSession.capacity * (100 - this.activeSession.battery) / 100;
                    return Math.min(remaining, power * seconds / 3600);
                },

                estimatedCost() {
                    return Math.round(this.estimatedEnergy() * (this.activeSession?.price || 0));
                },

                estimatedBattery() {
                    if (!this.activeSession) return 0;
                    return Math.min(100, this.activeSession.battery + (this.estimatedEnergy() / this.activeSession.capacity * 100));
                },

                estimatedRange() {
                    if (!this.activeSession) return 0;
                    const initialRatio = this.activeSession.battery > 0
                        ? this.activeSession.range / this.activeSession.battery
                        : 4.8;
                    return Math.round(this.estimatedBattery() * initialRatio);
                },

            }
        }
    </script>
</x-app-layout>
