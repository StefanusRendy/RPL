@extends('operator.layout')

@section('title', 'Beranda')
@section('page-title', 'Beranda')
@section('page-description', 'Pantau lokasi, ketersediaan charger, sesi pengisian, dan transaksi terbaru.')

@section('content')
    @if ($notifications->isNotEmpty())
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" aria-label="Notifikasi operator">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-bold text-slate-900">Notifikasi operasional</h2>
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
                            <form method="POST" action="{{ route('operator.notifications.read', $notification->id) }}">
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

    @if ($todayFailedPayments > 0)
        <a href="{{ route('operator.reports.index', ['from' => today()->toDateString(), 'until' => today()->toDateString()]) }}" class="flex items-center justify-between gap-4 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="status">
            <span><strong>{{ number_format($todayFailedPayments) }} pembayaran gagal atau kedaluwarsa</strong> perlu ditinjau pada laporan transaksi.</span>
            <span class="shrink-0 font-semibold">Buka laporan →</span>
        </a>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Lokasi SPKLU</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($locationCount) }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ number_format($openLocationCount) }} lokasi beroperasi</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Charger tersedia</p>
            <p class="mt-2 text-3xl font-bold text-emerald-700">{{ number_format($availableChargerCount) }}</p>
            <p class="mt-1 text-sm text-slate-500">Dari {{ number_format($chargerCount) }} unit</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Sedang digunakan</p>
            <p class="mt-2 text-3xl font-bold text-blue-700">{{ number_format($inUseChargerCount) }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ number_format($activeSessionCount) }} sesi berlangsung</p>
        </article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <p class="text-sm font-medium text-amber-900">Perlu perhatian</p>
            <p class="mt-2 text-3xl font-bold text-amber-800">{{ number_format($faultyChargerCount) }}</p>
            <p class="mt-1 text-sm text-amber-800">Charger rusak atau maintenance</p>
        </article>
    </div>

    <section class="grid gap-4 md:grid-cols-3">
        <a href="{{ route('operator.locations.create') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow">
            <p class="text-sm font-semibold text-emerald-700">Data SPKLU</p>
            <h2 class="mt-2 font-bold text-slate-900">Tambah lokasi</h2>
            <p class="mt-1 text-sm text-slate-500">Daftarkan lokasi, alamat, koordinat, dan jam operasional.</p>
        </a>
        <a href="{{ route('operator.chargers.create') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow">
            <p class="text-sm font-semibold text-emerald-700">Pengelolaan perangkat</p>
            <h2 class="mt-2 font-bold text-slate-900">Tambah unit charger</h2>
            <p class="mt-1 text-sm text-slate-500">Atur lokasi, konektor, daya, dan status perangkat.</p>
        </a>
        <a href="{{ route('operator.tariffs.create') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow">
            <p class="text-sm font-semibold text-emerald-700">Pengaturan tarif</p>
            <h2 class="mt-2 font-bold text-slate-900">Tetapkan tarif</h2>
            <p class="mt-1 text-sm text-slate-500">Buat tarif per lokasi dan tanggal berlaku.</p>
        </a>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-amber-100 p-5">
                <div>
                    <h2 class="font-bold text-slate-900">Perangkat perlu perhatian</h2>
                    <p class="mt-1 text-sm text-slate-500">Status gangguan ditampilkan agar segera ditindaklanjuti.</p>
                </div>
                <a href="{{ route('operator.chargers.index') }}" class="text-sm font-semibold text-emerald-800 hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($faults as $fault)
                    <div class="flex items-center justify-between gap-4 px-5 py-4">
                        <div>
                            <p class="font-semibold text-slate-800">{{ $fault->kode_perangkat }} · {{ $fault->nama_lokasi }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $fault->tipe_konektor }} · Diperbarui {{ \Illuminate\Support\Carbon::parse($fault->updated_at)->format('d M Y H:i') }}</p>
                        </div>
                        <span @class([
                            'shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-red-50 text-red-800' => $fault->status === 'rusak',
                            'bg-amber-50 text-amber-800' => $fault->status === 'maintenance',
                        ])>{{ ucfirst($fault->status) }}</span>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Semua charger berstatus normal.</p>
                @endforelse
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 p-5">
                <div>
                    <h2 class="font-bold text-slate-900">Sesi terbaru</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ number_format($todaySessionCount) }} sesi dimulai hari ini</p>
                </div>
                <a href="{{ route('operator.reports.index') }}" class="text-sm font-semibold text-emerald-800 hover:underline">Laporan transaksi</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($recentSessions as $session)
                    <div class="flex items-start justify-between gap-4 px-5 py-4">
                        <div>
                            <p class="font-semibold text-slate-800">{{ $session->nama_pengemudi }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $session->nama_lokasi }} · {{ $session->kode_perangkat }}</p>
                            <p class="mt-1 text-xs text-slate-400">{{ \Illuminate\Support\Carbon::parse($session->waktu_mulai)->format('d M Y H:i') }}</p>
                        </div>
                        <span class="shrink-0 text-right text-xs text-slate-600">{{ ucfirst($session->status_sesi) }}<br>{{ number_format((float) $session->energi_kwh, 2, ',', '.') }} kWh</span>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada sesi pengisian.</p>
                @endforelse
            </div>
            <div class="border-t border-slate-100 bg-slate-50 px-5 py-4 text-sm">
                <span class="text-slate-500">Pembayaran berhasil hari ini</span>
                <strong class="float-right text-slate-900">Rp {{ number_format((float) $todayRevenue, 0, ',', '.') }}</strong>
            </div>
        </section>
    </div>
@endsection
