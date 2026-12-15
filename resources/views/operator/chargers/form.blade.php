@extends('operator.layout')

@php($editing = $charger->exists)

@section('title', $editing ? 'Ubah charger' : 'Tambah charger')
@section('page-title', $editing ? 'Ubah unit charger' : 'Tambah unit charger')
@section('page-description', 'Atur identitas perangkat, lokasi, konektor, daya, dan kondisi perangkat.')

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Periksa kembali data unit charger.</div>
    @endif
    <section class="mx-auto max-w-3xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form method="POST" action="{{ $editing ? route('operator.chargers.update', $charger->id_charger) : route('operator.chargers.store') }}" class="space-y-5 p-5 sm:p-7">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="kode_perangkat" class="mb-2 block text-sm font-semibold text-slate-700">Kode perangkat</label>
                    <input id="kode_perangkat" name="kode_perangkat" required maxlength="255" value="{{ old('kode_perangkat', $charger->kode_perangkat) }}" placeholder="Contoh: SAGAN-CCS2-01" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    @error('kode_perangkat')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="id_locations" class="mb-2 block text-sm font-semibold text-slate-700">Lokasi SPKLU</label>
                    <select id="id_locations" name="id_locations" required class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                        <option value="">Pilih lokasi</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id_locations }}" @selected((string) old('id_locations', $charger->id_locations) === (string) $location->id_locations)>{{ $location->nama_lokasi }}{{ $location->status !== 'buka' ? ' · '.ucfirst($location->status) : '' }}</option>
                        @endforeach
                    </select>
                    @error('id_locations')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    @if ($locations->isEmpty())
                        <p class="mt-1 text-sm text-amber-800">Tambahkan lokasi SPKLU sebelum menambahkan charger.</p>
                    @endif
                </div>
                <div>
                    <label for="tipe_konektor" class="mb-2 block text-sm font-semibold text-slate-700">Tipe konektor</label>
                    <select id="tipe_konektor" name="tipe_konektor" required class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                        <option value="">Pilih konektor</option>
                        @foreach ($connectors as $connector)
                            <option value="{{ $connector }}" @selected(old('tipe_konektor', $charger->tipe_konektor) === $connector)>{{ $connector }}</option>
                        @endforeach
                    </select>
                    @error('tipe_konektor')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="daya_kw" class="mb-2 block text-sm font-semibold text-slate-700">Daya maksimal (kW)</label>
                    <input id="daya_kw" name="daya_kw" type="number" min="0.1" max="999999.99" step="0.01" required value="{{ old('daya_kw', $charger->daya_kw) }}" placeholder="Contoh: 50" class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                    @error('daya_kw')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="status" class="mb-2 block text-sm font-semibold text-slate-700">Status perangkat</label>
                    <select id="status" name="status" required class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm">
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(old('status', $charger->status ?: 'tersedia') === $status)>{{ ucfirst($status) }}{{ $status === 'digunakan' ? ' · sesi berjalan' : '' }}</option>
                        @endforeach
                    </select>
                    @error('status')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm leading-6 text-blue-900">Pilih Tersedia, Rusak, atau Maintenance. Status Digunakan dipertahankan selama sesi aktif dan tidak dapat diubah menjadi Tersedia sebelum sesi selesai.</div>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-between">
                <a href="{{ route('operator.chargers.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</a>
                <button class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 text-sm font-bold text-white hover:bg-emerald-800">{{ $editing ? 'Simpan perubahan' : 'Tambah charger' }}</button>
            </div>
        </form>
    </section>
@endsection
