<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Dashboard - EVChargeHub</title>
    <!-- Tailwind CSS & Alpine.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>window.evChargeStations = @js($stations);</script>
    <script>window.evChargeVehicleConnectors = @js($compatibleConnectors);</script>
    <script>
        window.evChargingRoutes = {
            start: @js(route('pengemudi.charging.start')),
            progress: @js(route('pengemudi.charging.progress', ['session' => '__SESSION__'])),
            stop: @js(route('pengemudi.charging.stop', ['session' => '__SESSION__'])),
            finish: @js(route('pengemudi.charging.finish'))
        };
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Leaflet CSS untuk Peta Interaktif -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans" data-vehicle-connector="{{ $vehicle?->tipe_konektor }}"
      x-data="{ 
          sidebarOpen: false, 
          modalPortOpen: false, 
          selectedStation: '', 
          selectedPort: null,
          sessionId: null,
          stationNotice: '',
          locationNotice: 'Aktifkan lokasi untuk melihat jarak dan mengurutkan stasiun terdekat.',
          userCoordinates: null,
          distanceFilter: 'semua',
          vehicleConnector: $el.dataset.vehicleConnector,
          compatibleConnectors: window.evChargeVehicleConnectors,
          isCharging: false,
          batteryProgress: 0,
          energyCharged: 0,
          targetEnergy: 10,
          timeRemaining: 0,
          timer: null,
          stationSearch: '',
          stationFilter: 'semua',
          stations: window.evChargeStations,
          get filteredStations() {
              const query = this.stationSearch.trim().toLowerCase();

              return this.stations.filter((station) => {
                  const matchesQuery = !query || `${station.name} ${station.address}`.toLowerCase().includes(query);
                  const availablePorts = this.availablePortCount(station);
                  const matchesFilter = this.stationFilter === 'semua'
                      || (this.stationFilter === 'tersedia' && availablePorts > 0)
                      || (this.stationFilter === 'penuh' && availablePorts === 0);
                  const maxDistance = this.distanceFilter === 'semua' ? null : Number(this.distanceFilter);
                  const matchesDistance = maxDistance === null
                      || (station.distance_km !== null && station.distance_km !== undefined && station.distance_km <= maxDistance);

                  return matchesQuery && matchesFilter && matchesDistance;
              }).sort((first, second) => {
                  if (this.userCoordinates) {
                      return (first.distance_km ?? Number.POSITIVE_INFINITY) - (second.distance_km ?? Number.POSITIVE_INFINITY);
                  }

                  return first.name.localeCompare(second.name);
              });
          },
          requestLocation() {
              if (!navigator.geolocation) {
                  this.locationNotice = 'Browser ini tidak mendukung penentuan lokasi.';
                  return;
              }

              navigator.geolocation.getCurrentPosition((position) => {
                  this.userCoordinates = [position.coords.latitude, position.coords.longitude];
                  this.stations.forEach((station) => {
                      station.distance_km = station.coords
                          ? this.distanceBetween(this.userCoordinates, station.coords)
                          : null;
                      station.distance = station.distance_km === null
                          ? 'Koordinat belum tersedia'
                          : `${station.distance_km.toFixed(1)} km`;
                  });
                  this.locationNotice = 'Jarak dihitung dari lokasi perangkat Anda dan daftar diurutkan dari yang terdekat.';
                  if (window.evMap) {
                      window.evMap.setView(this.userCoordinates, 14);
                      if (window.evUserMarker) {
                          window.evMap.removeLayer(window.evUserMarker);
                      }
                      window.evUserMarker = L.circleMarker(this.userCoordinates, {
                          radius: 8,
                          color: '#047857',
                          fillColor: '#34d399',
                          fillOpacity: 0.9
                      }).addTo(window.evMap).bindPopup('Lokasi Anda');
                  }
              }, () => {
                  this.locationNotice = 'Lokasi tidak dapat diakses. Izinkan akses lokasi browser untuk melihat jarak; pencarian nama dan alamat tetap tersedia.';
              }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
          },
          distanceBetween(first, second) {
              const radians = (degrees) => degrees * Math.PI / 180;
              const latitudeDelta = radians(second[0] - first[0]);
              const longitudeDelta = radians(second[1] - first[1]);
              const firstLatitude = radians(first[0]);
              const secondLatitude = radians(second[0]);
              const haversine = Math.sin(latitudeDelta / 2) ** 2
                  + Math.cos(firstLatitude) * Math.cos(secondLatitude) * Math.sin(longitudeDelta / 2) ** 2;

              return 6371 * 2 * Math.atan2(Math.sqrt(haversine), Math.sqrt(1 - haversine));
          },
          stationSupportsVehicle(station) {
              return !this.compatibleConnectors.length || station.ports.some((port) => this.compatibleConnectors.includes(port.connector));
          },
          stationCanStart(station) {
              return (!station.location_status || station.location_status === 'buka')
                  && (!station.managed || (this.vehicleConnector && station.tariff))
                  && this.stationSupportsVehicle(station)
                  && this.availablePortCount(station) > 0;
          },
          selectedStationDetails() {
              return this.stations.find((station) => station.name === this.selectedStation);
          },
          tariffLabel(station) {
              return station.tariff
                  ? `Tarif Rp ${new Intl.NumberFormat('id-ID').format(station.tariff.rate)}/kWh`
                  : 'Tarif belum tersedia';
          },
          availablePortCount(station) {
              return station.ports.filter((port) => port.status === 'tersedia'
                  && (!this.compatibleConnectors.length || this.compatibleConnectors.includes(port.connector))).length;
          },
          connectorTypes(station) {
              return [...new Set(station.ports.map((port) => port.connector))];
          },
          selectedPorts() {
              const station = this.stations.find((item) => item.name === this.selectedStation);

              return station
                  ? station.ports.filter((port) => !this.compatibleConnectors.length || this.compatibleConnectors.includes(port.connector))
                  : [];
          },
          selectStation(station) {
              this.stationNotice = '';

              if (station.location_status && station.location_status !== 'buka') {
                  this.stationNotice = `${station.name} sedang ${station.location_status}.`;
                  return;
              }

              if (station.managed && !this.vehicleConnector) {
                  this.stationNotice = 'Tambahkan data kendaraan terlebih dahulu untuk memulai sesi di lokasi ini.';
                  return;
              }

              if (station.managed && !station.tariff) {
                  this.stationNotice = 'Tarif aktif untuk lokasi ini belum ditetapkan.';
                  return;
              }

              if (!this.stationSupportsVehicle(station)) {
                  this.stationNotice = `${station.name} tidak memiliki konektor yang sesuai dengan kendaraan Anda.`;
                  return;
              }

              if (this.availablePortCount(station) === 0) {
                  this.stationNotice = `Tidak ada port yang cocok dan tersedia di ${station.name}.`;
                  return;
              }

              this.selectedStation = station.name;
              this.selectedPort = null;
              this.modalPortOpen = true;
          },
          selectStationByName(name) {
              const station = this.stations.find((item) => item.name === name);
              if (station) this.selectStation(station);
          },
          async startCharging(port) {
              this.selectedPort = port;
              this.stationNotice = '';

              if (!this.selectedStationDetails().managed) {
                  this.isCharging = true;
                  this.modalPortOpen = false;
                  this.energyCharged = 0;
                  this.batteryProgress = 0;
                  document.getElementById('active-stop-form').action = window.evChargingRoutes.finish;
                  this.timer = setInterval(() => {
                      this.energyCharged = Math.min(this.targetEnergy, +(this.energyCharged + 0.2).toFixed(1));
                      this.batteryProgress = Math.min(100, Math.round(this.energyCharged / this.targetEnergy * 100));
                      this.timeRemaining = Math.ceil((this.targetEnergy - this.energyCharged) / 0.2 * 0.05);
                  }, 3000);
                  return;
              }

              try {
                  const response = await fetch(window.evChargingRoutes.start, {
                      method: 'POST',
                      headers: {
                          'Content-Type': 'application/json',
                          'Accept': 'application/json',
                          'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                      },
                      body: JSON.stringify({
                          charger_id: port.id,
                          target_energy_kwh: this.targetEnergy
                      })
                  });
                  const result = await response.json();

                  if (!response.ok) {
                      const firstError = Object.values(result.errors || {})[0];
                      this.stationNotice = firstError ? firstError[0] : (result.message || 'Sesi tidak dapat dimulai.');
                      return;
                  }

                  this.sessionId = result.session_id;
                  this.isCharging = true;
                  this.modalPortOpen = false;
                  port.status = 'digunakan';
                  document.getElementById('active-stop-form').action = window.evChargingRoutes.stop.replace('__SESSION__', this.sessionId);
                  await this.refreshProgress();
                  this.timer = setInterval(() => this.refreshProgress(), 3000);
              } catch (error) {
                  console.error(error);
                  this.stationNotice = 'Sesi gagal dimulai karena koneksi tidak tersedia. Coba kembali.';
              }
          },
          async refreshProgress() {
              if (!this.sessionId) {
                  return;
              }

              try {
                  const response = await fetch(window.evChargingRoutes.progress.replace('__SESSION__', this.sessionId), {
                      headers: { 'Accept': 'application/json' }
                  });
                  const result = await response.json();

                  if (!response.ok) {
                      clearInterval(this.timer);
                      this.stationNotice = result.message || 'Status sesi tidak dapat diperbarui.';
                      return;
                  }

                  this.energyCharged = result.energy_kwh;
                  this.targetEnergy = result.target_energy_kwh;
                  this.batteryProgress = result.progress_percent;
                  this.timeRemaining = result.estimated_minutes_remaining;
              } catch (error) {
                  console.error(error);
                  this.stationNotice = 'Status sesi sementara tidak dapat diperbarui. Data tersimpan di server.';
              }
          },
          stopCharging() {
              clearInterval(this.timer);
              const form = document.getElementById('active-stop-form');

              if (!this.selectedStationDetails().managed) {
                  form.querySelector('[name=station]').value = this.selectedStation;
                  form.querySelector('[name=charger]').value = this.selectedPort.id;
                  form.querySelector('[name=energy_kwh]').value = Math.max(0.1, this.energyCharged);
              }

              form.submit();
          }
      }"
      @station-select.window="selectStationByName($event.detail)">

    <div class="min-h-screen flex">
        
        <!-- SIDEBAR UTAMA -->
        <aside 
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-300 transition-transform duration-300 ease-in-out md:relative md:translate-x-0 shadow-xl flex flex-col justify-between border-r border-slate-800">
            
            <div>
                <!-- Brand Header -->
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

                <!-- Navigation Links -->
                <nav class="p-4 space-y-1.5 text-sm font-medium">
                    <a href="{{ route('pengemudi.dashboard') }}" class="flex items-center gap-3 px-4 py-3 bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 rounded-xl transition shadow-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Beranda</span>
                    </a>
                    <a href="{{ route('pengemudi.vehicle.edit') }}" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/60 hover:text-white rounded-xl transition">
                        <span aria-hidden="true">🚘</span><span>Kendaraan</span>
                    </a>
                    <a href="{{ route('pengemudi.riwayat') }}" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/60 hover:text-white rounded-xl transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        <span>Riwayat Pembayaran</span>
                    </a>
                    <a href="{{ route('pengemudi.support.index') }}" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/60 hover:text-white rounded-xl transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h8m-8 4h5m-9 5 1.5-3A8 8 0 1118 18H9z"/></svg>
                        <span>Bantuan &amp; Chat</span>
                    </a>
                    <a href="{{ route('pengemudi.profile.edit') }}" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800/60 hover:text-white rounded-xl transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>Profil</span>
                    </a>
                </nav>
            </div>

            <!-- Footer Sidebar -->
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

        <!-- KONTEN UTAMA -->
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            
            <header class="bg-white border-b border-slate-200 py-4 px-4 sm:px-6 lg:px-8 flex justify-between items-center sticky top-0 z-30 shadow-sm">
                <div class="flex items-center gap-4">
                    <button @click="sidebarOpen = !sidebarOpen" class="p-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 focus:outline-none transition md:hidden">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <h2 class="font-bold text-slate-800 text-lg sm:text-xl">Selamat datang, {{ Auth::user()->nama }}</h2>
                        <p class="text-sm text-slate-500">Cari stasiun pengisian untuk perjalanan Anda.</p>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-screen-2xl space-y-6 p-4 sm:p-6 lg:p-8">
                @if (! collect($stations)->contains(fn (array $station): bool => $station['managed'] ?? false))
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="note">
                        Katalog stasiun contoh sedang digunakan. Sesi yang tercatat permanen tersedia setelah operator mendaftarkan lokasi, charger, dan tarif melalui portalnya.
                    </div>
                @endif
                @if (session('status'))
                    <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900" role="status">
                        {{ session('status') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">{{ $errors->first() }}</div>
                @endif
                @if ($notifications->isNotEmpty())
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" aria-label="Notifikasi pengemudi">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="font-bold text-slate-900">Notifikasi</h3>
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">{{ $unreadNotificationCount }} belum dibaca</span>
                        </div>
                        <div class="mt-4 grid gap-3">
                            @foreach ($notifications as $notification)
                                <div class="flex flex-col gap-3 rounded-xl border p-4 sm:flex-row sm:items-center sm:justify-between {{ $notification->read_at ? 'border-slate-100 bg-slate-50' : 'border-emerald-200 bg-emerald-50/50' }}">
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $notification->data['title'] }}</p>
                                        <p class="mt-1 text-sm text-slate-600">{{ $notification->data['message'] }}</p>
                                    </div>
                                    @if (! $notification->read_at)
                                        <form method="POST" action="{{ route('pengemudi.notifications.read', $notification->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-emerald-300 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-50">Tandai dibaca</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
                
                <!-- GRID STATUS & KENDARAAN -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    <!-- Kartu Status -->
                    <div class="lg:col-span-2 bg-gradient-to-br from-slate-900 via-slate-900 to-slate-800 text-white p-7 rounded-3xl shadow-xl flex flex-col justify-between relative overflow-hidden border border-slate-800">
                        
                        <!-- Kondisi Standby -->
                        <div x-show="!isCharging" class="space-y-4">
                            <div>
                                <span class="inline-flex items-center gap-1.5 text-xs text-emerald-400 font-semibold tracking-wider uppercase bg-emerald-500/10 px-3 py-1 rounded-full border border-emerald-500/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Status Siaga
                                </span>
                                <h3 class="text-2xl font-bold text-white mt-3">Pengisian Belum Dimulai</h3>
                                <p class="text-sm leading-6 text-slate-300 mt-2 max-w-xl">Pilih stasiun SPKLU pada peta atau gunakan pencarian di bawah untuk menemukan port pengisian.</p>
                            </div>
                        </div>

                        <!-- Kondisi Sedang Charging -->
                        <div x-show="isCharging" class="space-y-4" x-cloak>
                            <div class="flex justify-between items-start">
                                <div>
                                    <span class="inline-flex items-center gap-1.5 text-xs text-emerald-400 font-semibold tracking-wider uppercase bg-emerald-500/15 px-3 py-1 rounded-full border border-emerald-500/30">
                                        <span class="w-2 h-2 bg-emerald-400 rounded-full animate-ping"></span> Simulasi Charging Aktif
                                    </span>
                                    <h3 class="text-xl font-bold text-white mt-2" x-text="selectedStation"></h3>
                                    <p class="mt-1 text-sm text-emerald-200" x-text="selectedPort ? selectedPort.name : ''"></p>
                                </div>
                                <span class="bg-emerald-500/20 text-emerald-300 text-xs px-3 py-1 rounded-full border border-emerald-500/30 font-semibold">Tersimpan</span>
                            </div>

                            <div class="space-y-2 bg-slate-950/40 p-4 rounded-2xl border border-slate-800">
                                <div class="flex justify-between text-xs">
                                    <span class="text-slate-300 font-medium">Target energi simulasi</span>
                                    <span class="font-bold text-emerald-400 text-sm" x-text="batteryProgress + '%'"></span>
                                </div>
                                <div class="w-full bg-slate-800 h-3 rounded-full overflow-hidden p-0.5 border border-slate-700/60">
                                    <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full transition-all duration-700" :style="'width: ' + batteryProgress + '%'"></div>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-3 text-xs">
                                <div class="bg-slate-950/30 p-3 rounded-xl border border-slate-800/80">
                                    <span class="text-slate-400 block text-[11px]">Target</span>
                                    <span class="font-bold text-white text-base mt-0.5 block" x-text="targetEnergy + ' kWh'"></span>
                                </div>
                                <div class="bg-slate-950/30 p-3 rounded-xl border border-slate-800/80">
                                    <span class="text-slate-400 block text-[11px]">Estimasi sisa</span>
                                    <span class="font-bold text-white text-base mt-0.5 block" x-text="timeRemaining + ' menit'"></span>
                                </div>
                                <div class="bg-slate-950/30 p-3 rounded-xl border border-slate-800/80">
                                    <span class="text-slate-400 block text-[11px]">Energi Masuk</span>
                                    <span class="font-bold text-emerald-400 text-base mt-0.5 block" x-text="energyCharged + ' kWh'"></span>
                                </div>
                            </div>

                            <div class="pt-2 flex justify-end">
                                <form id="active-stop-form" method="POST" action="#">
                                    @csrf
                                    <input type="hidden" name="station" value="">
                                    <input type="hidden" name="charger" value="">
                                    <input type="hidden" name="energy_kwh" value="">
                                    <button type="button" @click="stopCharging()" class="inline-flex items-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-slate-950 text-xs font-bold px-5 py-2.5 rounded-xl transition shadow-lg shadow-emerald-500/20">
                                    <span>Selesai & Lanjut Pembayaran</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Kartu Kendaraan -->
                    <div class="bg-white border border-slate-200/80 p-6 rounded-3xl shadow-xs flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-center mb-3">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Kendaraan</span>
                                @if ($vehicle)
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                @endif
                            </div>
                            @if ($vehicle)
                                <h4 class="text-lg font-bold text-slate-800">{{ $vehicle->merek }} {{ $vehicle->model }}</h4>
                                <p class="text-xs font-medium text-slate-500 mt-0.5">Plat: {{ $vehicle->nomor_polisi }}</p>

                                <div class="mt-4 border-t border-slate-100 pt-4 text-xs text-slate-600">
                                    <div class="flex justify-between gap-3">
                                        <span>Tipe konektor</span>
                                        <span class="font-semibold text-slate-800">{{ $vehicle->tipe_konektor }}</span>
                                    </div>
                                </div>
                            @else
                                <h4 class="text-lg font-bold text-slate-800">Belum ada kendaraan</h4>
                                <p class="mt-2 text-sm leading-6 text-slate-500">Kendaraan yang terdaftar akan muncul di sini.</p>
                            @endif
                        </div>
                        <a href="{{ route('pengemudi.vehicle.edit') }}" class="mt-5 inline-flex w-full items-center justify-center rounded-xl border border-slate-200 py-3 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                            {{ $vehicle ? 'Ubah data kendaraan' : 'Tambah kendaraan' }}
                        </a>
                    </div>
                </div>

                <!-- PETA LOKASI -->
                <div class="bg-white border border-slate-200/80 p-6 rounded-3xl shadow-xs space-y-4">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                        <div>
                            <h3 class="font-bold text-slate-800 text-lg">Peta stasiun pengisian</h3>
                            <p class="text-sm text-slate-500 mt-1">Jarak adalah garis lurus dari posisi perangkat, bukan estimasi rute jalan.</p>
                        </div>
                        <button type="button" @click="requestLocation()" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Gunakan lokasi saya</button>
                    </div>

                    <div id="map" class="w-full h-80 rounded-2xl overflow-hidden border border-slate-200 z-10 shadow-inner"></div>
                    <p class="text-sm text-slate-500" role="status" x-text="locationNotice"></p>
                    <div x-show="stationNotice" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="status" x-text="stationNotice"></div>
                </div>

                <!-- DAFTAR STASIUN -->
                <div class="bg-white border border-slate-200/80 p-6 rounded-3xl shadow-xs space-y-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h3 class="font-bold text-slate-800 text-lg">Stasiun pengisian</h3>
                        <p class="text-sm text-slate-500">Cari lokasi dan lihat konektor yang sesuai dengan kendaraan Anda.</p>
                        <p class="mt-1 text-xs text-slate-400">Status port mengikuti katalog aplikasi dan dapat berubah.</p>
                        </div>
                        <label class="relative block w-full sm:max-w-sm">
                            <span class="sr-only">Cari nama stasiun atau alamat</span>
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke-width="2"/><path stroke-linecap="round" stroke-width="2" d="m16 16 4 4"/></svg>
                            <input type="search" x-model="stationSearch" placeholder="Cari stasiun atau alamat"
                                class="w-full rounded-xl border-slate-200 bg-slate-50 py-3 pl-10 pr-4 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                        </label>
                    </div>

                    <label class="flex flex-col gap-2 text-sm text-slate-600 sm:max-w-xs">
                        <span class="font-semibold">Jarak maksimum</span>
                        <select x-model="distanceFilter" class="rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                            <option value="semua">Semua jarak</option>
                            <option value="5">Dalam 5 km</option>
                            <option value="10">Dalam 10 km</option>
                        </select>
                    </label>

                    <div class="flex flex-wrap gap-2" role="group" aria-label="Filter ketersediaan stasiun">
                        <button type="button" @click="stationFilter = 'semua'" :aria-pressed="stationFilter === 'semua'"
                            :class="stationFilter === 'semua' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="rounded-full border px-4 py-2 text-xs font-semibold transition">Semua stasiun</button>
                        <button type="button" @click="stationFilter = 'tersedia'" :aria-pressed="stationFilter === 'tersedia'"
                            :class="stationFilter === 'tersedia' ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="rounded-full border px-4 py-2 text-xs font-semibold transition">Ada port tersedia</button>
                        <button type="button" @click="stationFilter = 'penuh'" :aria-pressed="stationFilter === 'penuh'"
                            :class="stationFilter === 'penuh' ? 'border-amber-700 bg-amber-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="rounded-full border px-4 py-2 text-xs font-semibold transition">Sedang penuh</button>
                    </div>

                    @if ($vehicle)
                        <div class="flex gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900" role="status">
                            <span aria-hidden="true">✓</span>
                            <p>Port kendaraan Anda: <strong>{{ $vehicle->tipe_konektor }}</strong>. Stasiun tanpa konektor ini tidak dapat dipilih.</p>
                        </div>
                    @else
                        <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="note">
                            <span aria-hidden="true">ⓘ</span>
                            <p>Tambahkan kendaraan di menu <a href="{{ route('pengemudi.vehicle.edit') }}" class="font-semibold underline">Kendaraan</a> agar daftar port dapat disesuaikan dengan konektor mobil Anda.</p>
                        </div>
                    @endif

                    <div x-show="stationNotice" x-cloak class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900" role="status" x-text="stationNotice"></div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <template x-for="station in filteredStations" :key="station.name">
                            <button type="button" @click="selectStation(station)"
                                :disabled="!stationCanStart(station)"
                                :class="!stationCanStart(station) ? 'cursor-not-allowed bg-slate-50 opacity-70' : 'hover:border-emerald-500 hover:shadow-md'"
                                class="group flex min-h-44 flex-col justify-between rounded-2xl border border-slate-200 p-4 text-left transition focus:outline-none focus:ring-2 focus:ring-emerald-600">
                                <span>
                                    <span class="flex items-start justify-between gap-3">
                                        <span class="font-bold text-slate-800" x-text="station.name"></span>
                                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                            :class="!stationSupportsVehicle(station) ? 'bg-slate-200 text-slate-700' : (availablePortCount(station) > 0 ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800')"
                                            x-text="!stationSupportsVehicle(station) ? 'Tidak cocok' : (availablePortCount(station) > 0 ? `${availablePortCount(station)} port cocok tersedia` : 'Port cocok sedang penuh')"></span>
                                    </span>
                                    <span class="mt-2 block text-sm text-slate-500" x-text="station.address"></span>
                                    <span x-show="station.managed" class="mt-2 block text-xs font-semibold text-emerald-800" x-text="tariffLabel(station)"></span>
                                    <span x-show="station.location_status && station.location_status !== 'buka'" class="mt-2 block text-xs font-semibold text-amber-800" x-text="`Lokasi ${station.location_status}`"></span>
                                    <span class="mt-3 flex flex-wrap gap-1.5">
                                        <template x-for="connector in connectorTypes(station)" :key="connector">
                                            <span class="rounded-full border px-2 py-1 text-[10px] font-semibold"
                                                :class="compatibleConnectors.includes(connector) ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-50 text-slate-600'"
                                                x-text="connector"></span>
                                        </template>
                                    </span>
                                </span>
                                <span class="mt-5 flex items-center justify-between text-xs">
                                    <span class="text-slate-500" x-text="station.distance"></span>
                                    <span class="font-semibold text-emerald-800 group-hover:text-emerald-950" x-text="stationCanStart(station) ? 'Pilih port →' : 'Tidak dapat dipilih'"></span>
                                </span>
                            </button>
                        </template>
                    </div>
                    <div x-show="filteredStations.length === 0" x-cloak class="rounded-2xl border border-dashed border-slate-300 px-5 py-10 text-center">
                        <p class="font-semibold text-slate-800">Stasiun tidak ditemukan</p>
                        <p class="mt-1 text-sm text-slate-500">Coba kata kunci atau filter yang berbeda.</p>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <!-- MODAL PILIH PORT -->
    <div x-show="modalPortOpen" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-50 flex items-center justify-center p-4" x-transition.opacity x-cloak>
        <div @click.away="modalPortOpen = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-5 border border-slate-100">
            <div class="flex justify-between items-center border-b border-slate-100 pb-4">
                <div>
                    <h3 class="font-bold text-slate-800 text-base" x-text="selectedStation"></h3>
                    <p class="text-xs text-slate-500" x-text="vehicleConnector ? `Port yang cocok untuk kendaraan (${vehicleConnector})` : 'Pilih konektor yang sesuai dengan kendaraan Anda'"></p>
                </div>
                <button @click="modalPortOpen = false" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-full hover:bg-slate-100 font-bold">✕</button>
            </div>

            <div class="space-y-3">
                <label class="block text-sm font-semibold text-slate-700">
                    Target energi simulasi (kWh)
                    <input type="number" x-model.number="targetEnergy" min="0.5" max="100" step="0.5"
                        class="mt-2 w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                </label>
                <template x-for="port in selectedPorts()" :key="port.id">
                    <div class="p-4 border rounded-2xl flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                        :class="port.status === 'tersedia' ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-slate-50'">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-xs text-slate-800" x-text="port.name"></span>
                                <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold"
                                    :class="port.status === 'tersedia' ? 'bg-emerald-500 text-white' : (port.status === 'rusak' ? 'bg-red-100 text-red-800' : 'bg-slate-200 text-slate-700')"
                                    x-text="port.status === 'tersedia' ? 'Tersedia' : (port.status === 'digunakan' ? 'Sedang digunakan' : (port.status === 'rusak' ? 'Rusak' : 'Maintenance'))"></span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1" x-text="`Konektor ${port.connector} · ${port.power_kw} kW`"></p>
                        </div>
                        <button type="button" @click="startCharging(port)" :disabled="port.status !== 'tersedia'"
                            :class="port.status === 'tersedia' ? 'bg-emerald-500 hover:bg-emerald-600 text-slate-950 shadow-sm' : 'cursor-not-allowed bg-slate-200 text-slate-500'"
                            class="shrink-0 rounded-xl px-4 py-2.5 text-xs font-bold transition">
                            <span x-text="port.status === 'tersedia' ? 'Mulai Charging' : 'Tidak tersedia'"></span>
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            var map = L.map('map').setView([-7.7956, 110.3695], 13);
            window.evMap = map;

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            window.evChargeStations.forEach(function(station) {
                if (!station.coords) return;

                var marker = L.marker(station.coords).addTo(map);
                var connectors = [...new Set(station.ports.map(function(port) { return port.connector; }))];
                var popup = document.createElement('div');
                var name = document.createElement('strong');
                name.textContent = station.name;
                var connectorList = document.createElement('div');
                connectorList.textContent = connectors.join(' · ');
                popup.append(name, connectorList);
                marker.bindPopup(popup);
                marker.on('click', function() {
                    window.dispatchEvent(new CustomEvent('station-select', { detail: station.name }));
                });
            });
        });
    </script>
</body>
</html>