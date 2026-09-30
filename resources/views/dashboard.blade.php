<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Operator - Sagan Yogyakarta</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Leaflet CSS (Map) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        #map { height: 380px; width: 100%; border-radius: 0.75rem; }
    </style>
</head>
<body class="bg-gray-100 font-sans">

    <!-- Sidebar & Main Content Wrapper -->
    <div class="flex h-screen overflow-hidden">
        
        <!-- Sidebar -->
        <aside class="w-64 bg-slate-900 text-white flex flex-col justify-between p-4">
            <div>
                <!-- Logo / Brand -->
                <div class="flex items-center space-x-3 mb-8 px-2">
                    <i class="fa-solid fa-bolt text-yellow-400 text-2xl"></i>
                    <div>
                        <h1 class="font-bold text-lg leading-none">EVChargeHub</h1>
                        <span class="text-xs text-slate-400">Operator Panel</span>
                    </div>
                </div>

                <!-- Navigasi Sidebar -->
                <nav class="space-y-2">
                    <a href="#map-section" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg bg-blue-600 text-white font-medium text-sm">
                        <i class="fa-solid fa-map-location-dot w-5"></i>
                        <span>Peta Lokasi Sagan</span>
                    </a>
                    <a href="#crud-section" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition text-sm">
                        <i class="fa-solid fa-charging-station w-5"></i>
                        <span>Kelola Charger & Lokasi</span>
                    </a>
                    <a href="#tarif-section" class="flex items-center space-x-3 px-3 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition text-sm">
                        <i class="fa-solid fa-tags w-5"></i>
                        <span>Atur Tarif Pengisian</span>
                    </a>
                </nav>
            </div>

            <!-- Profile Badge Operator -->
            <div class="border-t border-slate-800 pt-4 flex items-center justify-between px-2">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 rounded-full bg-blue-500 flex items-center justify-center font-bold text-sm">
                        OS
                    </div>
                    <div>
                        <p class="text-sm font-semibold leading-tight">Operator Sagan</p>
                        <span class="text-[10px] text-green-400 flex items-center gap-1">
                            <span class="w-1.5 h-1.5 bg-green-400 rounded-full"></span> Online
                        </span>
                    </div>
                </div>
                <button onclick="alert('Berhasil Logout!')" class="text-slate-400 hover:text-red-400 text-sm">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </button>
            </div>
        </aside>

        <!-- Main Area -->
        <main class="flex-1 overflow-y-auto p-6 space-y-6">
            
            <!-- Header Bar -->
            <div class="flex justify-between items-center bg-white p-4 rounded-xl shadow-sm border border-gray-200">
                <div>
                    <h2 class="text-xl font-bold text-gray-800">Wilayah Operasional: Sagan, Yogyakarta</h2>
                    <p class="text-xs text-gray-500">Memantau dan mengelola stasiun pengisian kendaraan listrik wilayah Sagan</p>
                </div>
                <div class="flex items-center space-x-3">
                    <span class="bg-blue-50 text-blue-700 text-xs font-semibold px-3 py-1.5 rounded-full border border-blue-200">
                        <i class="fa-solid fa-location-dot mr-1"></i> Area: Sagan, GK V Yogyakarta
                    </span>
                </div>
            </div>

            <!-- FITUR 1: INTERACTIVE MAPS SAGAN -->
            <div id="map-section" class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 space-y-3">
                <div class="flex justify-between items-center">
                    <h3 class="font-bold text-gray-800 flex items-center gap-2">
                        <i class="fa-solid fa-map-marked-alt text-blue-600"></i> Peta Lokasi Stasiun Charge (Sagan)
                    </h3>
                    <span class="text-xs text-gray-500"><i class="fa-solid fa-circle-info text-blue-500"></i> Klik pin peta untuk detail unit</span>
                </div>
                <div id="map"></div>
            </div>

            <!-- FITUR 2: CRUD LOKASI DAN CHARGER -->
            <div id="crud-section" class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 space-y-4">
                <div class="flex justify-between items-center border-b pb-3">
                    <div>
                        <h3 class="font-bold text-gray-800 flex items-center gap-2">
                            <i class="fa-solid fa-list-check text-green-600"></i> Kelola Data Lokasi & Unit Charger
                        </h3>
                        <p class="text-xs text-gray-500">Resource Controller CRUD (`locations` & `chargers` table)</p>
                    </div>
                    <button onclick="alert('Modal Tambah Lokasi/Charger')" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-2 rounded-lg flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-plus"></i> Tambah Unit Charger
                    </button>
                </div>

                <!-- Table Dummy Data -->
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left text-gray-600">
                        <thead class="bg-gray-50 text-gray-700 uppercase text-[10px]">
                            <tr>
                                <th class="p-3">Kode Charger</th>
                                <th class="p-3">Nama Stasiun / Lokasi</th>
                                <th class="p-3">Tipe Konektor</th>
                                <th class="p-3">Daya (kW)</th>
                                <th class="p-3">Status</th>
                                <th class="p-3 text-center">Aksi (CRUD)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr class="hover:bg-gray-50">
                                <td class="p-3 font-bold text-gray-800">CHG-SGN-01</td>
                                <td class="p-3">SPKLU Sagan Plaza (Jl. Prof. Herman Yohanes)</td>
                                <td class="p-3"><span class="bg-gray-100 px-2 py-0.5 rounded font-mono">CCS2 (DC Fast)</span></td>
                                <td class="p-3">50 kW</td>
                                <td class="p-3"><span class="bg-green-100 text-green-700 px-2 py-0.5 rounded-full font-semibold">Tersedia</span></td>
                                <td class="p-3 text-center space-x-1">
                                    <button class="bg-yellow-500 text-white px-2 py-1 rounded hover:bg-yellow-600"><i class="fa-solid fa-pen"></i></button>
                                    <button class="bg-red-500 text-white px-2 py-1 rounded hover:bg-red-600"><i class="fa-solid fa-trash"></i></button>
                                </td>
                            </tr>
                            <tr class="hover:bg-gray-50">
                                <td class="p-3 font-bold text-gray-800">CHG-SGN-02</td>
                                <td class="p-3">SPKLU Sagan Fast-Charge (Jl. Sagan Kidul)</td>
                                <td class="p-3"><span class="bg-gray-100 px-2 py-0.5 rounded font-mono">Type 2 (AC)</span></td>
                                <td class="p-3">22 kW</td>
                                <td class="p-3"><span class="bg-yellow-100 text-yellow-700 px-2 py-0.5 rounded-full font-semibold">Dipakai</span></td>
                                <td class="p-3 text-center space-x-1">
                                    <button class="bg-yellow-500 text-white px-2 py-1 rounded hover:bg-yellow-600"><i class="fa-solid fa-pen"></i></button>
                                    <button class="bg-red-500 text-white px-2 py-1 rounded hover:bg-red-600"><i class="fa-solid fa-trash"></i></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- FITUR 3: ATUR TARIF CHARGING -->
            <div id="tarif-section" class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 space-y-4">
                <div class="border-b pb-3">
                    <h3 class="font-bold text-gray-800 flex items-center gap-2">
                        <i class="fa-solid fa-coins text-yellow-600"></i> Pengaturan Tarif Stasiun Sagan
                    </h3>
                    <p class="text-xs text-gray-500">Atur harga per kWh dan biaya tambahan untuk tabel `tariffs`</p>
                </div>

                <form onsubmit="event.preventDefault(); alert('Tarif Berhasil Diperbarui!');" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tarif AC (Per kWh)</label>
                        <div class="flex items-center border rounded-lg overflow-hidden bg-gray-50">
                            <span class="px-3 text-xs text-gray-500 bg-gray-100 py-2">Rp</span>
                            <input type="number" value="2475" class="w-full p-2 text-xs focus:outline-none bg-transparent">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tarif DC Fast (Per kWh)</label>
                        <div class="flex items-center border rounded-lg overflow-hidden bg-gray-50">
                            <span class="px-3 text-xs text-gray-500 bg-gray-100 py-2">Rp</span>
                            <input type="number" value="2850" class="w-full p-2 text-xs focus:outline-none bg-transparent">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Biaya Admin Service</label>
                        <div class="flex items-center border rounded-lg overflow-hidden bg-gray-50">
                            <span class="px-3 text-xs text-gray-500 bg-gray-100 py-2">Rp</span>
                            <input type="number" value="5000" class="w-full p-2 text-xs focus:outline-none bg-transparent">
                        </div>
                    </div>
                    <div class="md:col-span-3 flex justify-end">
                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-semibold text-xs px-4 py-2 rounded-lg flex items-center gap-2 transition">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan Tarif
                        </button>
                    </div>
                </form>
            </div>

        </main>
    </div>

    <!-- Leaflet JS (Peta Sagan) -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Inisialisasi peta di koordinat Sagan, Yogyakarta (-7.7780, 110.3780)
        const map = L.map('map').setView([-7.7780, 110.3780], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        // Marker 1: SPKLU Sagan Plaza
        L.marker([-7.7775, 110.3775]).addTo(map)
            .bindPopup('<b>SPKLU Sagan Plaza</b><br>Kapasitas: 50 kW (DC Fast)<br>Status: <span style="color:green;font-weight:bold;">Tersedia</span>');

        // Marker 2: SPKLU Sagan Fast-Charge
        L.marker([-7.7788, 110.3785]).addTo(map)
            .bindPopup('<b>SPKLU Sagan Fast-Charge</b><br>Kapasitas: 22 kW (AC)<br>Status: <span style="color:orange;font-weight:bold;">Dipakai</span>');
    </script>
</body>
</html>