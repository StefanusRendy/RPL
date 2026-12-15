@extends('operator.layout')

@section('title', 'Lokasi SPKLU')
@section('page-title', 'Lokasi SPKLU')
@section('page-description', 'Kelola alamat, jam operasional, dan status lokasi pengisian.')

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Periksa kembali filter yang dipilih.</div>
    @endif
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 class="font-bold text-slate-900">Daftar lokasi</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $locations->total() }} lokasi terdaftar</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <form method="GET" action="{{ route('operator.locations.index') }}" class="flex flex-col gap-2 sm:flex-row">
                    <label class="sr-only" for="location-search">Cari lokasi</label>
                    <input id="location-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="100" placeholder="Cari nama atau alamat" class="min-h-10 rounded-xl border-slate-200 bg-slate-50 text-sm">
                    <label class="sr-only" for="location-status">Filter status</label>
                    <select id="location-status" name="status" class="min-h-10 rounded-xl border-slate-200 bg-slate-50 text-sm">
                        <option value="">Semua status</option>
                        <option value="buka" @selected(($filters['status'] ?? '') === 'buka')>Buka</option>
                        <option value="tutup" @selected(($filters['status'] ?? '') === 'tutup')>Tutup</option>
                        <option value="maintenance" @selected(($filters['status'] ?? '') === 'maintenance')>Maintenance</option>
                    </select>
                    <button class="min-h-10 rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cari</button>
                </form>
                @if ($hasAssignedLocations)
                    <a href="{{ route('operator.locations.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800">Tambah lokasi</a>
                @endif
            </div>
        </div>
        @if (! $hasAssignedLocations)
            <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">Akun Anda belum memiliki lokasi tugas. Minta administrator menugaskan lokasi terlebih dahulu sebelum menambah lokasi baru.</p>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Lokasi</th>
                        <th class="px-5 py-3 font-semibold">Jam operasional</th>
                        <th class="px-5 py-3 font-semibold">Unit charger</th>
                        <th class="px-5 py-3 font-semibold">Status lokasi</th>
                        <th class="px-5 py-3 text-right font-semibold">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($locations as $location)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $location->nama_lokasi }}</p>
                                <p class="mt-1 max-w-md text-xs leading-5 text-slate-500">{{ $location->alamat }}</p>
                                @if ($location->latitude !== null && $location->longitude !== null)
                                    <p class="mt-1 text-xs text-slate-400">{{ $location->latitude }}, {{ $location->longitude }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $location->jam_operasional }}</td>
                            <td class="px-5 py-4">
                                <span class="font-semibold text-slate-800">{{ $location->available_chargers_count }}/{{ $location->chargers_count }}</span>
                                <span class="text-xs text-slate-500"> tersedia</span>
                            </td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-800' => $location->status === 'buka',
                                    'bg-slate-100 text-slate-700' => $location->status === 'tutup',
                                    'bg-amber-50 text-amber-800' => $location->status === 'maintenance',
                                ])>{{ ucfirst($location->status) }}</span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('operator.locations.edit', $location->id_locations) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-slate-500">Belum ada lokasi. Tambahkan lokasi SPKLU pertama.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($locations->hasPages())
            <div class="border-t border-slate-100 p-5">{{ $locations->links() }}</div>
        @endif
    </section>
    <p class="text-xs text-slate-500">Lokasi tidak dihapus agar riwayat sesi dan tarif tetap terhubung. Gunakan status Tutup atau Maintenance bila lokasi tidak beroperasi.</p>
@endsection
