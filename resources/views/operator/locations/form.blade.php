@extends('operator.layout')

@php($editing = $location->exists)

@section('title', $editing ? 'Ubah lokasi' : 'Tambah lokasi')
@section('page-title', $editing ? 'Ubah lokasi SPKLU' : 'Tambah lokasi SPKLU')
@section('page-description', 'Data lokasi membantu pengemudi menemukan stasiun dan melihat status operasionalnya.')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Periksa kembali data lokasi yang dimasukkan.</div>
    @endif
    <section class="mx-auto max-w-3xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form method="POST" action="{{ $editing ? route('operator.locations.update', $location->id_locations) : route('operator.locations.store') }}" class="space-y-5 p-5 sm:p-7">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div>
                <label for="nama_lokasi" class="mb-2 block text-sm font-semibold text-slate-700">Nama lokasi</label>
                <input id="nama_lokasi" name="nama_lokasi" required maxlength="255" value="{{ old('nama_lokasi', $location->nama_lokasi) }}" placeholder="Contoh: SPKLU Area Sagan" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                @error('nama_lokasi')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="alamat" class="mb-2 block text-sm font-semibold text-slate-700">Alamat lengkap</label>
                <textarea id="alamat" name="alamat" required rows="3" maxlength="2000" placeholder="Contoh: Jl. Malioboro No. 52, Yogyakarta" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">{{ old('alamat', $location->alamat) }}</textarea>
                @error('alamat')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="latitude" class="mb-2 block text-sm font-semibold text-slate-700">Latitude <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $location->latitude) }}" placeholder="Contoh: -7.7956" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    @error('latitude')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="longitude" class="mb-2 block text-sm font-semibold text-slate-700">Longitude <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $location->longitude) }}" placeholder="Contoh: 110.3695" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    @error('longitude')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <div class="mb-2 flex items-center justify-between gap-3">
                    <label class="text-sm font-semibold text-slate-700">Pilih titik lokasi pada peta</label>
                    <span class="text-xs text-slate-500">Klik peta untuk mengisi koordinat</span>
                </div>
                <div id="location-picker" class="h-80 w-full overflow-hidden rounded-2xl border border-slate-200 bg-slate-100" aria-label="Peta pemilih lokasi SPKLU"></div>
                <p class="mt-2 text-xs text-slate-500">Anda juga dapat mengisi Latitude dan Longitude secara manual.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="jam_operasional" class="mb-2 block text-sm font-semibold text-slate-700">Jam operasional</label>
                    <input id="jam_operasional" name="jam_operasional" required maxlength="100" value="{{ old('jam_operasional', $location->jam_operasional ?: '24 Jam') }}" placeholder="Contoh: 06.00-22.00" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    @error('jam_operasional')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="status" class="mb-2 block text-sm font-semibold text-slate-700">Status lokasi</label>
                    <select id="status" name="status" required class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                        <option value="buka" @selected(old('status', $location->status ?: 'buka') === 'buka')>Buka</option>
                        <option value="tutup" @selected(old('status', $location->status) === 'tutup')>Tutup</option>
                        <option value="maintenance" @selected(old('status', $location->status) === 'maintenance')>Maintenance</option>
                    </select>
                    @error('status')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-between">
                <a href="{{ route('operator.locations.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</a>
                <button class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 text-sm font-bold text-white hover:bg-emerald-800">{{ $editing ? 'Simpan perubahan' : 'Tambah lokasi' }}</button>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var latitudeInput = document.getElementById('latitude');
            var longitudeInput = document.getElementById('longitude');
            var initialLatitude = Number(latitudeInput.value);
            var initialLongitude = Number(longitudeInput.value);
            var hasInitialCoordinates = Number.isFinite(initialLatitude)
                && Number.isFinite(initialLongitude)
                && latitudeInput.value !== ''
                && longitudeInput.value !== '';
            var initialCoordinates = hasInitialCoordinates
                ? [initialLatitude, initialLongitude]
                : [-7.7956, 110.3695];
            var map = L.map('location-picker').setView(initialCoordinates, hasInitialCoordinates ? 15 : 13);
            var marker = null;

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            function updateMarker(coords) {
                if (marker) {
                    marker.setLatLng(coords);
                } else {
                    marker = L.marker(coords, { draggable: true }).addTo(map);
                    marker.on('dragend', function () {
                        updateCoordinates(marker.getLatLng());
                    });
                }
            }

            function updateCoordinates(coords) {
                latitudeInput.value = coords.lat.toFixed(8);
                longitudeInput.value = coords.lng.toFixed(8);
                updateMarker([coords.lat, coords.lng]);
            }

            if (hasInitialCoordinates) {
                updateMarker(initialCoordinates);
            }

            map.on('click', function (event) {
                updateCoordinates(event.latlng);
            });

            [latitudeInput, longitudeInput].forEach(function (input) {
                input.addEventListener('change', function () {
                    var latitude = Number(latitudeInput.value);
                    var longitude = Number(longitudeInput.value);

                    if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) return;
                    if (latitudeInput.value === '' || longitudeInput.value === '') return;

                    var coords = [latitude, longitude];
                    updateMarker(coords);
                    map.setView(coords, 15);
                });
            });
        });
    </script>
@endpush
