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

        <!-- 1. KENDARAAN AKTIF CARD -->
        <div class="bg-gray-900 text-white rounded-2xl p-5 shadow-xl border border-gray-800 flex justify-between items-center">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-400 text-2xl font-black">
                    🚗
                </div>
                <div>
                    <p class="text-xs text-gray-400 font-medium">Kendaraan Terdaftar</p>
                    <h3 class="text-lg font-bold text-white">Hyundai Ioniq 5</h3>
                    <p class="text-xs text-emerald-400 font-mono">AB 1234 XX • Port Kompatibel: CCS2 Fast Charging</p>
                </div>
            </div>
            <button @click="alert('Kelola Kendaraan')" class="bg-gray-800 hover:bg-gray-700 text-xs text-gray-200 font-semibold px-3 py-2 rounded-xl border border-gray-700 transition">
                Ganti Mobil
            </button>
        </div>

        <!-- 2. WIDGET TELEMETRI & KENDALI CHARGING -->
        
        <!-- STATE A: STANDBY (BELUM MEMILIH STASIUN & PORT) -->
        <template x-if="!isCharging">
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
        <template x-if="isCharging">
            <div class="bg-gray-900 text-white rounded-2xl p-6 shadow-2xl border border-emerald-500/40 relative overflow-hidden">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <div class="inline-flex items-center gap-2 bg-emerald-500/20 text-emerald-400 text-xs font-bold px-3 py-1 rounded-full border border-emerald-500/30">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                            SESI CHARGING BERLANGSUNG
                        </div>
                        <h3 class="text-xl font-black text-white mt-2" x-text="selectedStation.name"></h3>
                        <p class="text-xs text-gray-400">
                            Port Digunakan: <span class="text-emerald-400 font-bold" x-text="selectedPort.name"></span> 
                            (<span x-text="selectedPort.type"></span> - <span x-text="selectedPort.power"></span>)
                        </p>
                    </div>
                    <div class="text-right">
                        <span class="text-3xl font-black text-emerald-400 font-mono" x-text="selectedPort.power"></span>
                        <span class="text-xs text-gray-400 block font-bold">Kecepatan Daya</span>
                    </div>
                </div>

                <!-- Indikator Baterai % & Estimasi Jarak Tempuh KM -->
                <div class="space-y-2 mb-6">
                    <div class="flex justify-between text-sm font-bold">
                        <span class="text-gray-300">Status Baterai Mobil</span>
                        <span class="text-emerald-400 font-mono">
                            <span x-text="battery"></span>% 
                            <span class="text-gray-400 text-xs ml-1">(Est. Range: <span class="text-cyan-400" x-text="rangeKm"></span> km)</span>
                        </span>
                    </div>
                    <div class="w-full bg-gray-800 rounded-full h-4 p-0.5 border border-gray-700">
                        <div class="bg-gradient-to-r from-emerald-500 to-cyan-400 h-3 rounded-full transition-all duration-500" :style="'width: ' + battery + '%'"></div>
                    </div>
                </div>

                <!-- Telemetri Grid -->
                <div class="grid grid-cols-2 gap-3 mb-6">
                    <div class="bg-gray-800/80 p-3.5 rounded-xl border border-gray-700">
                        <p class="text-xs text-gray-400">Energi Terisi</p>
                        <p class="text-lg font-bold text-white font-mono mt-0.5"><span x-text="energy.toFixed(2)"></span> <span class="text-xs text-emerald-400">kWh</span></p>
                    </div>
                    <div class="bg-gray-800/80 p-3.5 rounded-xl border border-gray-700">
                        <p class="text-xs text-gray-400">Estimasi Biaya Current</p>
                        <p class="text-lg font-bold text-emerald-400 font-mono mt-0.5">Rp <span x-text="cost.toLocaleString('id-ID')"></span></p>
                    </div>
                </div>

                <button @click="stopCharging()" class="w-full bg-red-600 hover:bg-red-500 text-white font-bold py-3 rounded-xl shadow-lg transition flex items-center justify-center gap-2 text-sm">
                    🛑 Hentikan Sesi Charging
                </button>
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
                            <button @click="openStationModal(st)" class="mt-1 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold px-4 py-2 rounded-xl shadow transition">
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
                    <button @click="alert('Laporkan masalah stasiun ini')" class="text-red-400 hover:underline text-[11px]">
                        ⚠️ Lapor Rusak
                    </button>
                </div>

                <!-- Daftar Port Charger yang Bisa Dipilih -->
                <div>
                    <label class="text-xs font-bold text-gray-300 block mb-2">Pilih Port Charger yang Tersedia:</label>
                    <div class="space-y-2">
                        <template x-for="port in selectedStation?.ports" :key="port.id">
                            <div @click="port.status === 'Available' ? selectedPort = port : null"
                                class="p-3 rounded-xl border transition flex justify-between items-center cursor-pointer"
                                :class="{
                                    'border-emerald-500 bg-emerald-500/10': selectedPort?.id === port.id,
                                    'border-gray-700 bg-gray-800 hover:border-gray-600': selectedPort?.id !== port.id && port.status === 'Available',
                                    'border-gray-800 bg-gray-800/40 opacity-50 cursor-not-allowed': port.status !== 'Available'
                                }">
                                <div class="flex items-center gap-3">
                                    <div class="w-3 h-3 rounded-full" :class="port.status === 'Available' ? 'bg-emerald-400' : 'bg-red-500'"></div>
                                    <div>
                                        <p class="text-xs font-bold text-white" x-text="port.name"></p>
                                        <p class="text-[11px] text-gray-400" x-text="port.type + ' • ' + port.power"></p>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold px-2 py-1 rounded"
                                    :class="port.status === 'Available' ? 'bg-emerald-500/20 text-emerald-400' : 'bg-red-500/20 text-red-400'"
                                    x-text="port.status === 'Available' ? 'Tersedia' : 'Sedang Dipakai'">
                                </span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="flex gap-2 pt-2">
                    <button @click="showStationModal = false" class="w-1/2 bg-gray-800 hover:bg-gray-700 text-gray-300 text-xs font-bold py-3 rounded-xl border border-gray-700">
                        Batal
                    </button>
                    <button @click="confirmStartCharging()" :disabled="!selectedPort"
                        class="w-1/2 bg-emerald-500 hover:bg-emerald-600 disabled:bg-gray-700 disabled:cursor-not-allowed text-white text-xs font-bold py-3 rounded-xl shadow transition">
                        ⚡ Hubungkan & Mulai
                    </button>
                </div>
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

        <!-- 7. MODAL INVOICE / PEMBAYARAN -->
        <div x-show="showPaymentModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 backdrop-blur-sm p-4" x-cloak>
            <div class="bg-gray-900 text-white rounded-2xl max-w-md w-full p-6 border border-gray-800 shadow-2xl space-y-4">
                <div class="text-center">
                    <div class="w-12 h-12 bg-emerald-500/20 text-emerald-400 rounded-full flex items-center justify-center mx-auto mb-2 text-2xl font-bold">✓</div>
                    <h3 class="text-lg font-bold">Rincian Pembayaran</h3>
                    <p class="text-xs text-gray-400" x-text="selectedStation?.name + ' (' + selectedPort?.name + ')'"></p>
                </div>

                <div class="bg-gray-800/80 p-4 rounded-xl space-y-2 text-xs border border-gray-700">
                    <div class="flex justify-between text-gray-400"><span>Baterai Akhir</span><span class="text-emerald-400 font-mono font-bold" x-text="battery + '%'"></span></div>
                    <div class="flex justify-between text-gray-400"><span>Total Energi Terisi</span><span class="text-white font-mono font-bold" x-text="energy.toFixed(2) + ' kWh'"></span></div>
                    <div class="flex justify-between text-gray-400"><span>Biaya Listrik</span><span class="text-white font-mono" x-text="'Rp ' + cost.toLocaleString('id-ID')"></span></div>
                    <div class="flex justify-between text-gray-400"><span>Biaya Layanan Admin</span><span class="text-white font-mono">Rp 2.500</span></div>
                    <hr class="border-gray-700 my-1">
                    <div class="flex justify-between text-sm font-bold text-emerald-400"><span>Total Tagihan</span><span class="font-mono" x-text="'Rp ' + (cost + 2500).toLocaleString('id-ID')"></span></div>
                </div>

                <div>
                    <label class="text-xs text-gray-400 block mb-1 font-semibold">Pilih Metode Pembayaran</label>
                    <select class="w-full bg-gray-800 border border-gray-700 rounded-xl text-xs py-2.5 px-3 text-white focus:ring-emerald-500">
                        <option>QRIS (GoPay / ShopeePay / OVO / Dana)</option>
                        <option>Virtual Account BCA / Mandiri</option>
                        <option>Kartu Kredit / Debit</option>
                    </select>
                </div>

                <div class="flex gap-2 pt-2">
                    <button @click="showPaymentModal = false" class="w-1/2 bg-gray-800 hover:bg-gray-700 text-gray-300 text-xs font-bold py-3 rounded-xl border border-gray-700">Batal</button>
                    <button @click="payNow()" class="w-1/2 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold py-3 rounded-xl shadow">Bayar Sekarang</button>
                </div>
            </div>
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

                // Dummy Data Stasiun & Port Yogyakarta (UI Only)
                stations: [
                    {
                        id: 1,
                        name: 'EV Station Malioboro Utama',
                        address: 'Jl. Malioboro No. 12, Sosromenduran, Yogyakarta',
                        price: 2467,
                        rating: 4.8,
                        availablePorts: 3,
                        totalPorts: 4,
                        lat: -7.7956,
                        lng: 110.3695,
                        ports: [
                            { id: 101, name: 'Port #01 (Ultra Fast)', type: 'CCS2 (DC)', power: '50 kW', status: 'Available' },
                            { id: 102, name: 'Port #02 (Fast Charge)', type: 'CCS2 (DC)', power: '50 kW', status: 'Available' },
                            { id: 103, name: 'Port #03 (Standard)', type: 'Type 2 (AC)', power: '22 kW', status: 'Available' },
                            { id: 104, name: 'Port #04 (Fast Charge)', type: 'CCS2 (DC)', power: '50 kW', status: 'Occupied' },
                        ]
                    },
                    {
                        id: 2,
                        name: 'Charging Hub Sleman City Hall',
                        address: 'Jl. Magelang Km 9, Sleman, Yogyakarta',
                        price: 2200,
                        rating: 4.6,
                        availablePorts: 2,
                        totalPorts: 2,
                        lat: -7.7212,
                        lng: 110.3600,
                        ports: [
                            { id: 201, name: 'Port #01 (AC Medium)', type: 'Type 2 (AC)', power: '22 kW', status: 'Available' },
                            { id: 202, name: 'Port #02 (AC Medium)', type: 'Type 2 (AC)', power: '22 kW', status: 'Available' },
                        ]
                    },
                    {
                        id: 3,
                        name: 'SPKLU UGM Kampus Terpadu',
                        address: 'Bulaksumur, Caturtunggal, Sleman, Yogyakarta',
                        price: 2467,
                        rating: 4.9,
                        availablePorts: 0,
                        totalPorts: 2,
                        lat: -7.7705,
                        lng: 110.3775,
                        ports: [
                            { id: 301, name: 'Port #01 (Fast Charge)', type: 'CCS2 (DC)', power: '50 kW', status: 'Occupied' },
                            { id: 302, name: 'Port #02 (Fast Charge)', type: 'CCS2 (DC)', power: '50 kW', status: 'Occupied' },
                        ]
                    }
                ],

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
                            let marker = L.marker([st.lat, st.lng]).addTo(this.map);
                            marker.bindPopup(`<b>${st.name}</b><br>${st.availablePorts} Port Tersedia<br><button onclick="window.triggerStationModal(${st.id})" style="background:#10b981;color:white;border:none;padding:3px 8px;border-radius:6px;font-size:11px;margin-top:5px;cursor:pointer;">Pilih Stasiun</button>`);
                        });

                        setTimeout(() => { this.map.invalidateSize(); }, 500);
                    });

                    // Helper Global untuk Leaflet Popup Button
                    window.triggerStationModal = (id) => {
                        let st = this.stations.find(s => s.id === id);
                        if (st) this.openStationModal(st);
                    };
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
                                    L.marker([st.lat, st.lng]).addTo(this.mapFull).bindPopup(`<b>${st.name}</b>`);
                                });
                            }
                            setTimeout(() => { this.mapFull.invalidateSize(); }, 300);
                        });
                    }
                },

                openStationModal(station) {
                    this.selectedStation = station;
                    this.selectedPort = station.ports.find(p => p.status === 'Available') || null;
                    this.showStationModal = true;
                },

                confirmStartCharging() {
                    if (!this.selectedPort) {
                        alert('Silakan pilih port charger terlebih dahulu!');
                        return;
                    }
                    this.showStationModal = false;
                    this.isCharging = true;
                    this.energy = 0.00;
                    this.cost = 0;

                    if (this.timer) clearInterval(this.timer);

                    // Simulasi Telemetri Berjalan
                    this.timer = setInterval(() => {
                        if (this.battery < 100) {
                            this.battery += 1;
                            this.energy += 0.35;
                            this.cost += Math.round(0.35 * this.selectedStation.price);
                            this.rangeKm = Math.round((this.battery / 100) * 480);
                        } else {
                            this.stopCharging();
                        }
                    }, 2000);
                },

                stopCharging() {
                    if (this.timer) clearInterval(this.timer);
                    this.isCharging = false;
                    this.showPaymentModal = true;
                },

                payNow() {
                    alert('Pembayaran Berhasil! Resi transaksi telah disimpan.');
                    this.showPaymentModal = false;
                    this.battery = 30;
                    this.energy = 0;
                    this.cost = 0;
                    this.rangeKm = 144;
                    this.selectedPort = null;
                }
            }
        }
    </script>
</x-app-layout>