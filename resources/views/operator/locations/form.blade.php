@extends('operator.layout')

@php($editing = $location->exists)

@section('title', $editing ? 'Ubah lokasi' : 'Tambah lokasi')
@section('page-title', $editing ? 'Ubah lokasi SPKLU' : 'Tambah lokasi SPKLU')
@section('page-description', 'Data lokasi membantu pengemudi menemukan stasiun dan melihat status operasionalnya.')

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
                <input id="nama_lokasi" name="nama_lokasi" required maxlength="255" value="{{ old('nama_lokasi', $location->nama_lokasi) }}" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                @error('nama_lokasi')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="alamat" class="mb-2 block text-sm font-semibold text-slate-700">Alamat lengkap</label>
                <textarea id="alamat" name="alamat" required rows="3" maxlength="2000" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">{{ old('alamat', $location->alamat) }}</textarea>
                @error('alamat')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="latitude" class="mb-2 block text-sm font-semibold text-slate-700">Latitude <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $location->latitude) }}" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    @error('latitude')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="longitude" class="mb-2 block text-sm font-semibold text-slate-700">Longitude <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $location->longitude) }}" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    @error('longitude')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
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
