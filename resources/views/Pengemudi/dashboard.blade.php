<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Beranda Dashboard - EVChargeHub</title>
    <!-- Tailwind CSS & Alpine.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>window.evChargeStations = @js($stations);</script>
    <script>window.evChargeVehicleConnectors = @js($compatibleConnectors);</script>
    <script>window.evActiveSession = @js($activeSessionData);</script>
    <script>
        window.evChargingEndpoints = {
            start: @js(route('pengemudi.charging.start')),
            progress: @js(route('pengemudi.charging.progress', ['session' => 'SESSION_ID'])),
            stop: @js(route('pengemudi.charging.stop', ['session' => 'SESSION_ID']))
        };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Leaflet CSS untuk Peta Interaktif -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans" data-vehicle-connector="{{ $vehicle?->tipe_konektor }}"
      x-data="{ 
          sidebarOpen: false, 
          modalPortOpen: false, 
          selectedStation: window.evActiveSession ? window.evActiveSession.station : '',
          selectedPort: null,
          sessionId: null,
          stationNotice: '',
          sessionNotice: '',
          vehicleConnector: $el.dataset.vehicleConnector,
          compatibleConnectors: window.evChargeVehicleConnectors,
          isCharging: Boolean(window.evActiveSession),
          sessionId: window.evActiveSession ? window.evActiveSession.session_id : null,
          targetEnergyKwh: window.evActiveSession ? window.evActiveSession.target_energy_kwh : 20,
          batteryProgress: 0,
          progressTarget: 0,
          progressAnimationTimer: null,
          energyCharged: 0,
          estimatedCost: 0,
          timeRemaining: 0,
          starting: false,
          finishing: false,
          localLastUpdated: Date.now(),
          timer: null,
          stationSearch: '',
          stationFilter: 'semua',
          userCoords: null,
          locationStatus: 'idle',
          stations: window.evChargeStations,
          get filteredStations() {
              const query = this.stationSearch.trim().toLowerCase();

              const filtered = this.stations.filter((station) => {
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

              if (!this.userCoords) {
                  return filtered;
              }

              return [...filtered].sort((a, b) => {
                  const distA = this.stationDistanceKm(a);
                  const distB = this.stationDistanceKm(b);

                  if (distA === null && distB === null) return 0;
                  if (distA === null) return 1;
                  if (distB === null) return -1;

                  return distA - distB;
              });
          },
          requestUserLocation() {
              if (!navigator.geolocation) {
                  this.userCoords = null;
                  this.locationStatus = 'unsupported';
                  return;
              }

              this.locationStatus = 'requesting';
              navigator.geolocation.getCurrentPosition(
                  (position) => {
                      this.userCoords = [position.coords.latitude, position.coords.longitude];
                      this.locationStatus = 'granted';
                      window.evUserCoords = this.userCoords;
                      window.dispatchEvent(new CustomEvent('user-location-updated', { detail: this.userCoords }));
                  },
                  () => {
                      this.userCoords = null;
                      this.locationStatus = 'denied';
                  },
                  { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 }
              );
          },
          stationDistanceKm(station) {
              if (!this.userCoords || !Array.isArray(station.coords) || station.coords.length < 2) {
                  return null;
              }

              const toRad = (deg) => (deg * Math.PI) / 180;
              const [lat1, lon1] = this.userCoords;
              const [lat2, lon2] = station.coords;
              const dLat = toRad(lat2 - lat1);
              const dLon = toRad(lon2 - lon1);
              const a = Math.sin(dLat / 2) ** 2
                  + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;

              return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
          },
          distanceLabel(station) {
              const km = this.stationDistanceKm(station);

              if (km === null) {
                  return '';
              }

              if (km < 1) {
                  return `${Math.round(km * 1000)} m`;
              }

              return `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(km)} km`;
          },
          powerRangeLabel(station) {
              const powers = [...new Set(station.ports.map((port) => Number(port.power_kw)).filter((kw) => kw > 0))]
                  .sort((a, b) => a - b);

              if (!powers.length) {
                  return '';
              }

              return powers.length === 1
                  ? `${powers[0]} kW`
                  : `${powers[0]}–${powers[powers.length - 1]} kW`;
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
          stationAvailabilityLabel(station) {
              const statuses = station.ports.map((port) => port.status);
              const availableCount = this.availablePortCount(station);
              let faultLabel = null;

              if (statuses.includes('rusak') && statuses.includes('maintenance')) {
                  faultLabel = 'Ada port rusak/maintenance';
              } else if (statuses.includes('rusak')) {
                  faultLabel = 'Ada port rusak';
              } else if (statuses.includes('maintenance')) {
                  faultLabel = 'Ada port maintenance';
              }

              if (faultLabel && availableCount > 0) {
                  return `${faultLabel} · ${availableCount} port cocok tersedia`;
              }
              if (faultLabel) {
                  return faultLabel;
              }

              if (!this.stationSupportsVehicle(station)) {
                  return 'Tidak cocok';
              }

              if (availableCount > 0) {
                  return `${availableCount} port cocok tersedia`;
              }

              const compatibleStatuses = station.ports
                  .filter((port) =>
                      !this.compatibleConnectors.length || this.compatibleConnectors.includes(port.connector))
                  .map((port) => port.status);

              if (compatibleStatuses.includes('digunakan')) {
                  return 'Port cocok sedang digunakan';
              }

              return 'Port cocok sedang penuh';
          },
          stationAvailabilityClass(station) {
              const statuses = station.ports.map((port) => port.status);

              if (statuses.includes('rusak') || statuses.includes('maintenance')) {
                  return 'bg-amber-50 text-amber-800';
              }

              if (!this.stationSupportsVehicle(station)) {
                  return 'bg-slate-200 text-slate-700';
              }
              if (this.availablePortCount(station) > 0) {
                  return 'bg-emerald-50 text-emerald-800';
              }

              return 'bg-amber-50 text-amber-800';
          },
          portIsCompatible(port) {
              return !this.compatibleConnectors.length || this.compatibleConnectors.includes(port.connector);
          },
          connectorTypes(station) {
              return [...new Set(station.ports.map((port) => port.connector))];
          },
          selectedPorts() {
              const station = this.stations.find((item) => item.name === this.selectedStation);

              return station ? station.ports : [];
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
          init() {
              this.requestUserLocation();

              if (!window.evActiveSession) return;

              const station = this.stations.find((item) => item.name === window.evActiveSession.station);
              this.selectedPort = station
                  ? station.ports.find((item) => item.id === window.evActiveSession.charger_id)
                  : null;
              this.selectedPort = this.selectedPort || {
                  id: window.evActiveSession.charger_id,
                  name: window.evActiveSession.charger,
                  connector: window.evActiveSession.connector,
                  power_kw: window.evActiveSession.power_kw,
                  status: 'digunakan'
              };
              this.startProgressPolling();
          },
          formatMoney(amount) {
              return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Math.round(amount || 0));
          },
          applyProgress(progress) {
              this.targetEnergyKwh = Number(progress.target_energy_kwh);
              this.progressTarget = Math.max(1, Number(progress.progress_percent));
              this.batteryProgress = Math.max(1, this.batteryProgress);
              this.energyCharged = Number(progress.energy_kwh);
              this.timeRemaining = Number(progress.estimated_seconds_remaining);
              this.estimatedCost = Number(progress.amount);
              this.animateProgress();
          },
          animateProgress() {
              if (this.progressAnimationTimer) {
                  window.clearInterval(this.progressAnimationTimer);
              }

              if (this.batteryProgress >= this.progressTarget) {
                  this.progressAnimationTimer = null;
                  return;
              }

              this.progressAnimationTimer = window.setInterval(() => {
                  if (this.batteryProgress >= this.progressTarget) {
                      window.clearInterval(this.progressAnimationTimer);
                      this.progressAnimationTimer = null;
                      return;
                  }

                  this.batteryProgress = Math.min(this.progressTarget, this.batteryProgress + 1);
              }, 200);
          },
          progressUrl(sessionId) {
              return window.evChargingEndpoints.progress.replace('SESSION_ID', sessionId);
          },
          stopUrl(sessionId) {
              return window.evChargingEndpoints.stop.replace('SESSION_ID', sessionId);
          },
          startProgressPolling() {
              if (this.timer) window.clearInterval(this.timer);
              this.refreshProgress();
              this.timer = window.setInterval(() => this.refreshProgress(), 1000);
          },
          async refreshProgress() {
              if (!this.sessionId) {
                  const elapsedSeconds = Math.max(0, Date.now() - this.localLastUpdated) / 1000;
                  const progress = Math.min(1, elapsedSeconds / 20);
                  this.progressTarget = Math.max(1, progress * 100);
                  this.energyCharged = Number((this.targetEnergyKwh * progress).toFixed(2));
                  this.timeRemaining = Math.ceil(Math.max(0, 20 - elapsedSeconds));
                  const station = this.selectedStationDetails();
                  this.estimatedCost = this.energyCharged * Number(station?.tariff?.rate || 2467);
                  this.animateProgress();
                  return;
              }

              try {
                  const response = await fetch(this.progressUrl(this.sessionId), {
                      headers: { 'Accept': 'application/json' }
                  });
                  const progress = await response.json().catch(() => null);

                  if (!response.ok) {
                      throw new Error(progress?.message || 'Progres sesi tidak dapat dimuat.');
                  }

                  this.applyProgress(progress);
              } catch (error) {
                  this.sessionNotice = error.message || 'Progres sesi tidak dapat dimuat.';
              }
          },
          async startCharging(port) {
              if (this.starting) return;

              this.starting = true;
              this.sessionNotice = '';
              this.selectedPort = port;
              try {
                  if (this.selectedStationDetails()?.managed) {
                      const response = await fetch(window.evChargingEndpoints.start, {
                          method: 'POST',
                          headers: {
                              'Accept': 'application/json',
                              'Content-Type': 'application/json',
                              'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                          },
                          body: JSON.stringify({
                              charger_id: port.id,
                              target_energy_kwh: this.targetEnergyKwh
                          })
                      });
                      const payload = await response.json().catch(() => null);

                      if (!response.ok) {
                          const validationMessage = payload?.errors
                              ? Object.values(payload.errors)[0][0]
                              : null;
                          throw new Error(validationMessage || payload?.message || 'Sesi pengisian tidak dapat dimulai.');
                      }

                      this.sessionId = payload.session_id;
                      port.status = 'digunakan';
                      this.applyProgress(payload);
                  } else {
                      this.sessionId = null;
                      this.energyCharged = 0;
                      this.batteryProgress = 1;
                      this.progressTarget = 1;
                      this.localLastUpdated = Date.now();
                  }
                  this.isCharging = true;
                  this.modalPortOpen = false;
                  this.startProgressPolling();
              } catch (error) {
                  this.sessionNotice = error.message || 'Sesi pengisian tidak dapat dimulai.';
              } finally {
                  this.starting = false;
              }
          },
          async stopCharging() {
              if (!this.sessionId) {
                  this.$refs.localCheckout.submit();
                  return;
              }

              if (this.finishing) return;
              this.finishing = true;
              this.sessionNotice = '';

              try {
                  const response = await fetch(this.stopUrl(this.sessionId), {
                      method: 'POST',
                      headers: {
                          'Accept': 'application/json',
                          'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                      }
                  });
                  const payload = await response.json().catch(() => null);

                  if (!response.ok) {
                      const validationMessage = payload?.errors
                          ? Object.values(payload.errors)[0][0]
                          : null;
                      throw new Error(validationMessage || payload?.message || 'Sesi tidak dapat diselesaikan.');
                  }

                  if (this.timer) window.clearInterval(this.timer);
                  if (this.progressAnimationTimer) window.clearInterval(this.progressAnimationTimer);
                  window.location.assign(payload.redirect_url);
              } catch (error) {
                  this.sessionNotice = error.message || 'Sesi tidak dapat diselesaikan.';
              } finally {
                  this.finishing = false;
              }
          }
      }"
      @station-select.window="selectStationByName($event.detail)">

    <div class="min-h-screen flex">
        
        <!-- SIDEBAR UTAMA -->
        @include('Pengemudi.partials.sidebar')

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
                @include('partials.notification-button')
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
                                    <span class="text-slate-300 font-medium">Progres target energi</span>
                                    <span class="font-bold text-emerald-400 text-sm" x-text="batteryProgress + '%'"></span>
                                </div>
                                <div class="w-full bg-slate-800 h-3 rounded-full overflow-hidden p-0.5 border border-slate-700/60">
                                    <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full transition-all duration-200" :style="'width: ' + batteryProgress + '%'"></div>
                                </div>
                                <p class="text-[11px] text-slate-400" x-text="`Target ${Number(targetEnergyKwh).toFixed(1)} kWh`"></p>
                            </div>

                            <div class="grid grid-cols-3 gap-3 text-xs">
                                <div class="bg-slate-950/30 p-3 rounded-xl border border-slate-800/80">
                                    <span class="text-slate-400 block text-[11px]">Estimasi biaya</span>
                                    <span class="font-bold text-white text-base mt-0.5 block" x-text="'Rp ' + formatMoney(estimatedCost)"></span>
                                </div>
                                <div class="bg-slate-950/30 p-3 rounded-xl border border-slate-800/80">
                                    <span class="text-slate-400 block text-[11px]">Estimasi selesai</span>
                                    <span class="font-bold text-white text-base mt-0.5 block" x-text="timeRemaining + ' dtk'"></span>
                                </div>
                                <div class="bg-slate-950/30 p-3 rounded-xl border border-slate-800/80">
                                    <span class="text-slate-400 block text-[11px]">Energi Masuk</span>
                                    <span class="font-bold text-emerald-400 text-base mt-0.5 block" x-text="Number(energyCharged).toFixed(2) + ' kWh'"></span>
                                </div>
                            </div>

                            <div x-show="sessionNotice" x-cloak class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="alert" x-text="sessionNotice"></div>

                            <div class="pt-2 flex flex-col items-stretch justify-between gap-3 sm:flex-row sm:items-center">
                                <form x-ref="localCheckout" x-show="!sessionId" method="POST" action="{{ route('pengemudi.charging.finish') }}">
                                    @csrf
                                    <input type="hidden" name="station" x-bind:value="selectedStation">
                                    <input type="hidden" name="location_id" x-bind:value="selectedStationDetails()?.location_id || ''">
                                    <input type="hidden" name="charger" x-bind:value="selectedPort ? selectedPort.id : ''">
                                    <input type="hidden" name="energy_kwh" x-bind:value="energyCharged">
                                    <button type="button" @click="stopCharging()" class="inline-flex items-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-slate-950 text-xs font-bold px-5 py-2.5 rounded-xl transition shadow-lg shadow-emerald-500/20">
                                    <span>Hentikan Charging & Bayar</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                    </button>
                                </form>
                                <button x-show="sessionId" type="button" @click="stopCharging()" :disabled="finishing"
                                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-5 py-2.5 text-xs font-bold text-slate-950 shadow-lg shadow-emerald-500/20 transition hover:bg-emerald-600 disabled:cursor-wait disabled:opacity-60">
                                    <span x-text="finishing ? 'Menghentikan...' : 'Hentikan Charging & Bayar'"></span>
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                </button>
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
                        </div>
                        <label class="relative block w-full sm:max-w-sm">
                            <span class="sr-only">Cari nama stasiun atau alamat</span>
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke-width="2"/><path stroke-linecap="round" stroke-width="2" d="m16 16 4 4"/></svg>
                            <input type="search" x-model="stationSearch" placeholder="Cari stasiun atau alamat"
                                class="w-full rounded-xl border-slate-200 bg-slate-50 py-3 pl-10 pr-4 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                        </label>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter ketersediaan stasiun">
                            <button type="button" @click="stationFilter = 'semua'" :aria-pressed="stationFilter === 'semua'"
                                :class="stationFilter === 'semua' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                class="rounded-full border px-4 py-2 text-xs font-semibold transition">Semua stasiun</button>
                            <button type="button" @click="stationFilter = 'tersedia'" :aria-pressed="stationFilter === 'tersedia'"
                                :class="stationFilter === 'tersedia' ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                class="rounded-full border px-4 py-2 text-xs font-semibold transition">Ada port cocok tersedia</button>
                            <button type="button" @click="stationFilter = 'penuh'" :aria-pressed="stationFilter === 'penuh'"
                                :class="stationFilter === 'penuh' ? 'border-amber-700 bg-amber-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                                class="rounded-full border px-4 py-2 text-xs font-semibold transition">Sedang penuh</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span x-show="locationStatus === 'granted'" x-cloak class="rounded-full bg-emerald-50 px-3 py-1.5 font-semibold text-emerald-800">
                                Diurutkan dari lokasi Anda
                            </span>
                            <span x-show="locationStatus === 'requesting'" x-cloak class="rounded-full bg-slate-100 px-3 py-1.5 font-medium text-slate-600">
                                Mengambil lokasi...
                            </span>
                            <span x-show="locationStatus === 'denied' || locationStatus === 'unsupported'" x-cloak class="text-slate-500">
                                Izin lokasi tidak aktif — daftar tampil tanpa jarak
                            </span>
                            <button x-show="locationStatus === 'denied'" x-cloak type="button" @click="requestUserLocation()"
                                class="rounded-full border border-slate-200 bg-white px-3 py-1.5 font-semibold text-slate-700 transition hover:bg-slate-50">
                                Aktifkan lokasi
                            </button>
                        </div>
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
                                            :class="stationAvailabilityClass(station)"
                                            x-text="stationAvailabilityLabel(station)"></span>
                                    </span>
                                    <span class="mt-2 block text-sm text-slate-500" x-text="station.address"></span>
                                    <span x-show="station.managed" class="mt-2 block text-xs font-semibold text-emerald-800" x-text="tariffLabel(station)"></span>
                                    <span x-show="station.location_status && station.location_status !== 'buka'" class="mt-2 block text-xs font-semibold text-amber-800" x-text="`Lokasi ${station.location_status}`"></span>
                                    <span class="mt-3 flex flex-wrap items-center gap-1.5">
                                        <template x-for="connector in connectorTypes(station)" :key="connector">
                                            <span class="rounded-full border px-2 py-1 text-[10px] font-semibold"
                                                :class="compatibleConnectors.includes(connector) ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-50 text-slate-600'"
                                                x-text="connector"></span>
                                        </template>
                                        <span x-show="powerRangeLabel(station)" class="rounded-full border border-slate-200 bg-slate-50 px-2 py-1 text-[10px] font-semibold text-slate-600" x-text="powerRangeLabel(station)"></span>
                                    </span>
                                </span>
                                <span class="mt-5 flex items-center justify-between gap-2 text-xs">
                                    <span class="font-medium text-slate-600" x-show="distanceLabel(station)" x-text="distanceLabel(station)"></span>
                                    <span class="ml-auto font-semibold text-emerald-800 group-hover:text-emerald-950" x-text="stationCanStart(station) ? 'Pilih port →' : 'Tidak dapat dipilih'"></span>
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
                <label class="block rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs font-semibold text-slate-700">
                    Target energi (kWh)
                    <input type="number" min="0.5" max="100" step="0.5" x-model.number="targetEnergyKwh"
                        placeholder="Contoh: 20"
                        class="mt-2 w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                </label>
                <template x-for="port in selectedPorts()" :key="port.id">
                    <div class="p-4 border rounded-2xl flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                        :class="!portIsCompatible(port) ? 'border-slate-200 bg-slate-100 opacity-70' : (port.status === 'tersedia' ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-slate-50')">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-xs text-slate-800" x-text="port.name"></span>
                                <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold"
                                    :class="!portIsCompatible(port) ? 'bg-slate-200 text-slate-600' : (port.status === 'tersedia' ? 'bg-emerald-500 text-white' : (port.status === 'rusak' ? 'bg-red-100 text-red-800' : 'bg-slate-200 text-slate-700'))"
                                    x-text="!portIsCompatible(port) ? 'Tidak sesuai' : (port.status === 'tersedia' ? 'Tersedia' : (port.status === 'digunakan' ? 'Sedang digunakan' : (port.status === 'rusak' ? 'Rusak' : 'Maintenance')))"></span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1" x-text="`Konektor ${port.connector} · ${port.power_kw} kW`"></p>
                        </div>
                        <button type="button" @click="startCharging(port)" :disabled="!portIsCompatible(port) || port.status !== 'tersedia' || starting"
                            :class="portIsCompatible(port) && port.status === 'tersedia' && !starting ? 'bg-emerald-500 hover:bg-emerald-600 text-slate-950 shadow-sm' : 'cursor-not-allowed bg-slate-200 text-slate-500'"
                            class="shrink-0 rounded-xl px-4 py-2.5 text-xs font-bold transition">
                            <span x-text="starting ? 'Memulai...' : (!portIsCompatible(port) ? 'Tidak sesuai' : (port.status === 'tersedia' ? 'Mulai Charging' : 'Tidak tersedia'))"></span>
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

            var userMarker = null;
            function updateUserLocation(coords) {
                if (!Array.isArray(coords) || coords.length < 2) return;

                if (userMarker) {
                    userMarker.setLatLng(coords);
                } else {
                    userMarker = L.circleMarker(coords, {
                        radius: 8,
                        color: '#047857',
                        fillColor: '#10b981',
                        fillOpacity: 0.9,
                        weight: 2
                    }).addTo(map).bindPopup('Lokasi Anda');
                }

                map.setView(coords, 13);
            }

            window.addEventListener('user-location-updated', function(event) {
                updateUserLocation(event.detail);
            });

            if (Array.isArray(window.evUserCoords)) {
                updateUserLocation(window.evUserCoords);
            }
        });
    </script>
</body>
</html>