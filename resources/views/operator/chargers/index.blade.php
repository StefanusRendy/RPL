@extends('operator.layout')

@section('title', 'Unit charger')
@section('page-title', 'Unit charger')
@section('page-description', 'Kelola unit, konektor, daya, serta status ketersediaan dan gangguan perangkat.')

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Periksa kembali filter yang dipilih.</div>
    @endif
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 class="font-bold text-slate-900">Daftar unit charger</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $chargers->total() }} unit terdaftar</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <form method="GET" action="{{ route('operator.chargers.index') }}" class="flex flex-col gap-2 sm:flex-row">
                    <label class="sr-only" for="charger-search">Cari kode charger</label>
                    <input id="charger-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="100" placeholder="Cari kode charger" class="min-h-10 rounded-xl border-slate-200 bg-slate-50 text-sm">
                    <label class="sr-only" for="charger-location">Filter lokasi</label>
                    <select id="charger-location" name="location_id" class="min-h-10 rounded-xl border-slate-200 bg-slate-50 text-sm">
                        <option value="">Semua lokasi</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id_locations }}" @selected((string) ($filters['location_id'] ?? '') === (string) $location->id_locations)>{{ $location->nama_lokasi }}</option>
                        @endforeach
                    </select>
                    <label class="sr-only" for="charger-status">Filter status</label>
                    <select id="charger-status" name="status" class="min-h-10 rounded-xl border-slate-200 bg-slate-50 text-sm">
                        <option value="">Semua status</option>
                        @foreach (['tersedia' => 'Tersedia', 'digunakan' => 'Digunakan', 'rusak' => 'Rusak', 'maintenance' => 'Maintenance'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="min-h-10 rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filter</button>
                </form>
                @if ($hasAssignedLocations)
                    <a href="{{ route('operator.chargers.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800">Tambah charger</a>
                @endif
            </div>
        </div>
        @if (! $hasAssignedLocations)
            <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">Akun Anda belum memiliki lokasi tugas. Minta administrator menugaskan lokasi terlebih dahulu sebelum menambah unit charger.</p>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-3 font-semibold">Perangkat</th><th class="px-5 py-3 font-semibold">Lokasi</th><th class="px-5 py-3 font-semibold">Konektor / daya</th><th class="px-5 py-3 font-semibold">Status</th><th class="px-5 py-3 text-right font-semibold">Tindakan</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($chargers as $charger)
                        <tr>
                            <td class="px-5 py-4 font-semibold text-slate-800">{{ $charger->kode_perangkat }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $charger->location->nama_lokasi }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $charger->tipe_konektor }} · {{ number_format((float) $charger->daya_kw, 1, ',', '.') }} kW</td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-800' => $charger->status === 'tersedia',
                                    'bg-blue-50 text-blue-800' => $charger->status === 'digunakan',
                                    'bg-red-50 text-red-800' => $charger->status === 'rusak',
                                    'bg-amber-50 text-amber-800' => $charger->status === 'maintenance',
                                ])>{{ ucfirst($charger->status) }}</span>
                            </td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('operator.chargers.edit', $charger->id_charger) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">Ubah status/data</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-slate-500">Belum ada unit charger yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($chargers->hasPages())
            <div class="border-t border-slate-100 p-5">{{ $chargers->links() }}</div>
        @endif
    </section>
    <p class="text-xs text-slate-500">Unit charger tidak dihapus agar referensi sesi dan riwayat transaksi tetap terjaga. Status Digunakan diperbarui oleh aktivitas sesi.</p>
@endsection
