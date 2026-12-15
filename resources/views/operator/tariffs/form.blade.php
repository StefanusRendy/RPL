@extends('operator.layout')

@php($editing = $tariff->exists)

@section('title', $editing ? 'Ubah tarif' : 'Tambah tarif')
@section('page-title', $editing ? 'Ubah tarif pengisian' : 'Tambah tarif pengisian')
@section('page-description', 'Tarif berlaku per lokasi dan tanggal, serta perubahan harga dicatat otomatis.')

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Periksa kembali nilai tarif yang dimasukkan.</div>
    @endif
    <section class="mx-auto max-w-3xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form method="POST" action="{{ $editing ? route('operator.tariffs.update', $tariff->id_tariff) : route('operator.tariffs.store') }}" class="space-y-5 p-5 sm:p-7">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div>
                <label for="id_locations" class="mb-2 block text-sm font-semibold text-slate-700">Lokasi SPKLU</label>
                <select id="id_locations" name="id_locations" required class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    <option value="">Pilih lokasi</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id_locations }}" @selected((string) old('id_locations', $tariff->id_locations) === (string) $location->id_locations)>{{ $location->nama_lokasi }}</option>
                    @endforeach
                </select>
                @error('id_locations')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                @if ($locations->isEmpty())
                    <p class="mt-1 text-sm text-amber-800">Tambahkan lokasi SPKLU sebelum menentukan tarif.</p>
                @endif
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="harga_per_kwh" class="mb-2 block text-sm font-semibold text-slate-700">Harga energi per kWh (Rp)</label>
                    <input id="harga_per_kwh" name="harga_per_kwh" type="number" min="0.01" max="99999999.99" step="0.01" required value="{{ old('harga_per_kwh', $tariff->harga_per_kwh) }}" placeholder="Contoh: 3000" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    @error('harga_per_kwh')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="periode_berlaku" class="mb-2 block text-sm font-semibold text-slate-700">Tanggal mulai berlaku</label>
                    <input id="periode_berlaku" name="periode_berlaku" type="date" required value="{{ old('periode_berlaku', $tariff->periode_berlaku) }}" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    @error('periode_berlaku')<p class="mt-1 text-sm text-red-700">Tanggal tersebut sudah memiliki tarif untuk lokasi ini.</p>@enderror
                </div>
                <div>
                    <label for="biaya_minimum" class="mb-2 block text-sm font-semibold text-slate-700">Biaya minimum (Rp)</label>
                    <input id="biaya_minimum" name="biaya_minimum" type="number" min="0" max="99999999.99" step="0.01" required value="{{ old('biaya_minimum', $tariff->biaya_minimum ?? 0) }}" placeholder="Contoh: 35000" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    @error('biaya_minimum')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="biaya_parkir" class="mb-2 block text-sm font-semibold text-slate-700">Biaya parkir (Rp)</label>
                    <input id="biaya_parkir" name="biaya_parkir" type="number" min="0" max="99999999.99" step="0.01" required value="{{ old('biaya_parkir', $tariff->biaya_parkir ?? 0) }}" placeholder="Contoh: 2000" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    @error('biaya_parkir')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm leading-6 text-blue-900">Tarif yang telah dipakai sesi tidak dapat dihapus. Tambahkan tanggal berlaku baru untuk mempertahankan jejak tarif sebelumnya.</div>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-between">
                <a href="{{ route('operator.tariffs.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</a>
                <button class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 text-sm font-bold text-white hover:bg-emerald-800">{{ $editing ? 'Simpan perubahan' : 'Tambah tarif' }}</button>
            </div>
        </form>
    </section>
@endsection
