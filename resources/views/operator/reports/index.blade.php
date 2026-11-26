@extends('operator.layout')

@section('title', 'Laporan & transaksi')
@section('page-title', 'Laporan & transaksi')
@section('page-description', 'Pantau transaksi Pengemudi, utilisasi charger, pendapatan, dan gangguan perangkat.')

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Periksa kembali rentang tanggal dan filter laporan.</div>
    @endif
    <form method="GET" action="{{ route('operator.reports.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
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
                Charger
                <select name="charger_id" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
                    <option value="">Semua charger</option>
                    @foreach ($chargers as $charger)
                        <option value="{{ $charger->id_charger }}" @selected((string) $filters['charger_id'] === (string) $charger->id_charger)>{{ $charger->kode_perangkat }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-slate-700">
                Status pembayaran
                <select name="payment_status" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
                    <option value="">Semua status</option>
                    @foreach (['pending' => 'Pending', 'berhasil' => 'Berhasil', 'gagal' => 'Gagal', 'kadaluarsa' => 'Kedaluwarsa'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['payment_status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-slate-700">
                Pengemudi / charger
                <input type="search" name="search" value="{{ $filters['search'] }}" maxlength="100" placeholder="Nama, email, kode" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
            </label>
        </div>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-500">Rentang tanggal mengikuti waktu mulai sesi. Pendapatan dihitung dari transaksi berhasil.</p>
            <div class="flex gap-2">
                <a href="{{ route('operator.reports.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
                <button class="min-h-10 rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800">Terapkan filter</button>
            </div>
        </div>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Sesi pengisian</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($summary['sessions']) }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Sesi selesai</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($summary['completed_sessions']) }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Energi dari sesi selesai</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($summary['energy'], 2, ',', '.') }} <span class="text-base">kWh</span></p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Pendapatan berhasil</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</p>
        </article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-amber-900">Gangguan perangkat</p>
            <p class="mt-2 text-3xl font-bold text-amber-800">{{ number_format($summary['faults']) }}</p>
        </article>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-900">Transaksi Pengemudi</h2>
                <p class="mt-1 text-sm text-slate-500">{{ number_format($summary['failed_payments']) }} pembayaran gagal atau kedaluwarsa pada periode ini. Sesi selesai tetap tercantum meski pembayarannya belum tercatat.</p>
            </div>
            <a href="{{ route('operator.reports.export', request()->query()) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-emerald-200 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50">Unduh CSV</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-3 font-semibold">Waktu sesi</th><th class="px-5 py-3 font-semibold">Pengemudi</th><th class="px-5 py-3 font-semibold">Lokasi / charger</th><th class="px-5 py-3 font-semibold">Energi / biaya sesi</th><th class="px-5 py-3 font-semibold">Pembayaran</th><th class="px-5 py-3 font-semibold">Waktu pembayaran</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ \Illuminate\Support\Carbon::parse($transaction->waktu_mulai)->format('d M Y H:i') }}<span class="mt-1 block text-xs text-slate-400">Sesi #{{ $transaction->id_session }}</span></td>
                            <td class="px-5 py-4"><p class="font-semibold text-slate-800">{{ $transaction->nama_pengemudi }}</p><p class="mt-1 text-xs text-slate-500">{{ $transaction->email_pengemudi }}</p></td>
                            <td class="px-5 py-4"><p class="font-semibold text-slate-800">{{ $transaction->nama_lokasi }}</p><p class="mt-1 text-xs text-slate-500">{{ $transaction->kode_perangkat }}</p></td>
                            <td class="px-5 py-4 text-slate-600">{{ number_format((float) $transaction->energi_kwh, 2, ',', '.') }} kWh<p class="mt-1 text-xs text-slate-500">Biaya sesi Rp {{ number_format((float) $transaction->total_biaya, 0, ',', '.') }}</p></td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-800' => $transaction->status_pembayaran === 'berhasil',
                                    'bg-red-50 text-red-800' => $transaction->status_pembayaran === 'gagal',
                                    'bg-amber-50 text-amber-800' => in_array($transaction->status_pembayaran, ['pending', 'kadaluarsa'], true),
                                    'bg-slate-100 text-slate-700' => $transaction->status_pembayaran === null,
                                ])>{{ ucfirst($transaction->status_pembayaran ?? 'Belum tercatat') }}</span>
                                <p class="mt-2 text-xs text-slate-600">{{ $transaction->metode ?? '—' }} · {{ $transaction->jumlah === null ? '—' : 'Rp '.number_format((float) $transaction->jumlah, 0, ',', '.') }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $transaction->waktu_pembayaran ? \Illuminate\Support\Carbon::parse($transaction->waktu_pembayaran)->format('d M Y H:i') : 'Belum dibayar' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Tidak ada transaksi yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transactions->hasPages())
            <div class="border-t border-slate-100 p-5">{{ $transactions->links() }}</div>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-5">
            <h2 class="font-bold text-slate-900">Utilisasi per charger</h2>
            <p class="mt-1 text-sm text-slate-500">Jumlah sesi, energi selesai, dan pendapatan berhasil pada periode filter.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[800px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-3 font-semibold">Lokasi / charger</th><th class="px-5 py-3 font-semibold">Status</th><th class="px-5 py-3 font-semibold">Sesi</th><th class="px-5 py-3 font-semibold">Energi selesai</th><th class="px-5 py-3 font-semibold">Pendapatan</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($usageRows as $row)
                        <tr>
                            <td class="px-5 py-4"><p class="font-semibold text-slate-800">{{ $row->nama_lokasi }}</p><p class="mt-1 text-xs text-slate-500">{{ $row->kode_perangkat }} · {{ $row->tipe_konektor }} · {{ number_format((float) $row->daya_kw, 1, ',', '.') }} kW</p></td>
                            <td class="px-5 py-4 text-slate-600">{{ ucfirst($row->status_charger) }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ number_format($row->total_sesi) }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ number_format((float) $row->energi_kwh, 2, ',', '.') }} kWh</td>
                            <td class="px-5 py-4 font-semibold text-slate-800">Rp {{ number_format((float) $row->pendapatan, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Tidak ada sesi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
        <div class="border-b border-amber-100 p-5">
            <h2 class="font-bold text-slate-900">Gangguan perangkat saat ini</h2>
            <p class="mt-1 text-sm text-slate-500">Charger berstatus rusak atau maintenance, mengikuti filter lokasi dan perangkat.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[650px] text-left text-sm">
                <thead class="bg-amber-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-3 font-semibold">Lokasi</th><th class="px-5 py-3 font-semibold">Charger</th><th class="px-5 py-3 font-semibold">Konektor</th><th class="px-5 py-3 font-semibold">Status</th><th class="px-5 py-3 font-semibold">Diperbarui</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($faults as $fault)
                        <tr><td class="px-5 py-4 text-slate-700">{{ $fault->nama_lokasi }}</td><td class="px-5 py-4 font-semibold text-slate-800">{{ $fault->kode_perangkat }}</td><td class="px-5 py-4 text-slate-600">{{ $fault->tipe_konektor }}</td><td class="px-5 py-4 text-amber-800">{{ ucfirst($fault->status) }}</td><td class="px-5 py-4 text-slate-500">{{ \Illuminate\Support\Carbon::parse($fault->updated_at)->format('d M Y H:i') }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Tidak ada perangkat yang perlu perhatian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
