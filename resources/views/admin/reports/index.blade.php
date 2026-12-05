@extends('admin.layout')

@section('title', 'Laporan operasional')
@section('page-title', 'Laporan operasional')
@section('page-description', 'Ringkasan sesi pengisian, energi, pembayaran, dan kondisi perangkat.')

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Periksa kembali rentang tanggal dan filter yang dipilih.</div>
    @endif
    <form method="GET" action="{{ route('admin.reports.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <label class="text-sm font-medium text-slate-700">
                Mulai
                <input type="date" name="from" value="{{ $filters['from']->toDateString() }}" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
            </label>
            <label class="text-sm font-medium text-slate-700">
                Sampai
                <input type="date" name="until" value="{{ $filters['until']->toDateString() }}" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
            </label>
            <label class="text-sm font-medium text-slate-700">
                Lokasi
                <select name="location_id" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
                    <option value="">Semua lokasi</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id_locations }}" @selected((string) $filters['location_id'] === (string) $location->id_locations)>{{ $location->nama_lokasi }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-slate-700">
                Perangkat
                <select name="charger_id" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
                    <option value="">Semua perangkat</option>
                    @foreach ($chargers as $charger)
                        <option value="{{ $charger->id_charger }}" @selected((string) $filters['charger_id'] === (string) $charger->id_charger)>{{ $charger->kode_perangkat }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end gap-2">
                <button class="min-h-11 flex-1 rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800">Terapkan</button>
                <a href="{{ route('admin.reports.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        </div>
        <p class="mt-3 text-xs text-slate-500">Periode laporan mengikuti waktu mulai sesi. Pendapatan hanya menghitung pembayaran berstatus berhasil.</p>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Jumlah sesi</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($summary['sessions']) }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Energi dari sesi selesai</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($summary['energy'], 2, ',', '.') }} <span class="text-base font-semibold">kWh</span></p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Pendapatan tercatat</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Perangkat perlu perhatian</p>
            <p class="mt-2 text-3xl font-bold text-amber-700">{{ number_format($summary['faults']) }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Pembayaran gagal/kedaluwarsa</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($summary['failed_payments']) }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Total biaya sesi selesai</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">Rp {{ number_format($summary['amount'], 0, ',', '.') }}</p>
        </article>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-900">Penggunaan dan pendapatan per perangkat</h2>
                <p class="mt-1 text-sm text-slate-500">Data dikelompokkan berdasarkan lokasi dan charger.</p>
            </div>
            <a href="{{ route('admin.reports.export', request()->query()) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-emerald-200 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50">Unduh CSV</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Lokasi / perangkat</th>
                        <th class="px-5 py-3 font-semibold">Konektor / daya</th>
                        <th class="px-5 py-3 font-semibold">Status charger</th>
                        <th class="px-5 py-3 font-semibold">Sesi</th>
                        <th class="px-5 py-3 font-semibold">Energi selesai</th>
                        <th class="px-5 py-3 font-semibold">Pendapatan berhasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $row->nama_lokasi }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $row->kode_perangkat }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $row->tipe_konektor }} · {{ number_format((float) $row->daya_kw, 1, ',', '.') }} kW</td>
                            <td class="px-5 py-4 text-slate-600">{{ ucfirst($row->status_charger) }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ number_format($row->total_sesi) }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ number_format((float) $row->energi_kwh, 2, ',', '.') }} kWh</td>
                            <td class="px-5 py-4 font-semibold text-slate-800">Rp {{ number_format((float) $row->pendapatan, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Tidak ada sesi pada filter dan periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <div class="border-b border-amber-100 p-5">
            <h2 class="font-bold text-slate-900">Perangkat rusak atau dalam perawatan</h2>
            <p class="mt-1 text-sm text-slate-500">Daftar kondisi perangkat saat ini, mengikuti filter lokasi dan perangkat.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-amber-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-3 font-semibold">Lokasi</th><th class="px-5 py-3 font-semibold">Perangkat</th><th class="px-5 py-3 font-semibold">Konektor</th><th class="px-5 py-3 font-semibold">Status</th><th class="px-5 py-3 font-semibold">Pembaruan</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($faults as $fault)
                        <tr>
                            <td class="px-5 py-4 text-slate-700">{{ $fault->nama_lokasi }}</td>
                            <td class="px-5 py-4 font-semibold text-slate-800">{{ $fault->kode_perangkat }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $fault->tipe_konektor }}</td>
                            <td class="px-5 py-4 text-amber-800">{{ ucfirst($fault->status) }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $fault->updated_at ? \Illuminate\Support\Carbon::parse($fault->updated_at)->format('d M Y H:i') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Tidak ada perangkat yang perlu perhatian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
