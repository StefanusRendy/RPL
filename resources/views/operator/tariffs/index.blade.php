@extends('operator.layout')

@section('title', 'Tarif pengisian')
@section('page-title', 'Tarif pengisian')
@section('page-description', 'Atur biaya energi dan biaya tambahan untuk masing-masing lokasi SPKLU.')

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Periksa kembali filter yang dipilih.</div>
    @endif
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-900">Daftar tarif</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $tariffs->total() }} tarif tercatat</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <form method="GET" action="{{ route('operator.tariffs.index') }}" class="flex flex-col gap-2 sm:flex-row">
                    <label class="sr-only" for="tariff-location">Filter lokasi</label>
                    <select id="tariff-location" name="location_id" class="min-h-10 rounded-xl border-slate-200 bg-slate-50 text-sm">
                        <option value="">Semua lokasi</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id_locations }}" @selected((string) ($filters['location_id'] ?? '') === (string) $location->id_locations)>{{ $location->nama_lokasi }}</option>
                        @endforeach
                    </select>
                    <button class="min-h-10 rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filter</button>
                </form>
                @if ($hasAssignedLocations)
                    <a href="{{ route('operator.tariffs.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800">Tambah tarif</a>
                @endif
            </div>
        </div>
        @if (! $hasAssignedLocations)
            <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">Akun Anda belum memiliki lokasi tugas. Minta administrator menugaskan lokasi terlebih dahulu sebelum menetapkan tarif.</p>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-3 font-semibold">Lokasi</th><th class="px-5 py-3 font-semibold">Harga energi</th><th class="px-5 py-3 font-semibold">Biaya minimum</th><th class="px-5 py-3 font-semibold">Biaya parkir</th><th class="px-5 py-3 font-semibold">Mulai berlaku</th><th class="px-5 py-3 text-right font-semibold">Tindakan</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tariffs as $tariff)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $tariff->location->nama_lokasi }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ number_format($tariff->charging_sessions_count) }} sesi memakai tarif ini</p>
                            </td>
                            <td class="px-5 py-4 font-semibold text-slate-800">Rp {{ number_format((float) $tariff->harga_per_kwh, 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">/ kWh</span></td>
                            <td class="px-5 py-4 text-slate-600">Rp {{ number_format((float) $tariff->biaya_minimum, 0, ',', '.') }}</td>
                            <td class="px-5 py-4 text-slate-600">Rp {{ number_format((float) $tariff->biaya_parkir, 0, ',', '.') }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ \Illuminate\Support\Carbon::parse($tariff->periode_berlaku)->format('d M Y') }}</td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('operator.tariffs.edit', $tariff->id_tariff) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">Ubah</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Belum ada tarif. Tambahkan tarif pertama untuk lokasi SPKLU.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($tariffs->hasPages())
            <div class="border-t border-slate-100 p-5">{{ $tariffs->links() }}</div>
        @endif
    </section>
    <p class="text-xs text-slate-500">Perubahan tarif dicatat dalam audit log. Data tarif tidak dihapus agar sesi terdahulu tetap dapat dirujuk.</p>
@endsection
