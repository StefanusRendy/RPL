@extends('admin.layout')

@section('title', 'Ringkasan')
@section('page-title', 'Ringkasan sistem')
@section('page-description', 'Pantau akun operator dan kondisi operasional EVChargeHub.')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Akun operator</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($operatorCount) }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $activeOperatorCount }} akun aktif</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Lokasi SPKLU</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($locationCount) }}</p>
            <p class="mt-1 text-sm text-slate-500">Lokasi yang terdaftar</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Perangkat perlu perhatian</p>
            <p class="mt-2 text-3xl font-bold text-amber-700">{{ number_format($chargerIssueCount) }}</p>
            <p class="mt-1 text-sm text-slate-500">Rusak atau dalam perawatan</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Sesi berlangsung</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">{{ number_format($activeSessionCount) }}</p>
            <p class="mt-1 text-sm text-slate-500">Sesi pengisian aktif</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:col-span-2">
            <p class="text-sm font-medium text-slate-500">Pembayaran berhasil tercatat</p>
            <p class="mt-2 text-3xl font-bold text-slate-900">Rp {{ number_format($recordedRevenue, 0, ',', '.') }}</p>
            <p class="mt-1 text-sm text-slate-500">Total pembayaran dengan status berhasil</p>
        </article>
    </div>

    <section class="grid gap-4 md:grid-cols-3">
        <a href="{{ route('admin.reports.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow">
            <p class="text-sm font-semibold text-emerald-700">FR-07 · Pelaporan</p>
            <h2 class="mt-2 font-bold text-slate-900">Laporan operasional</h2>
            <p class="mt-1 text-sm text-slate-500">Tinjau penggunaan, pendapatan, dan perangkat bermasalah.</p>
        </a>
        <a href="{{ route('admin.audit.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow">
            <p class="text-sm font-semibold text-emerald-700">NFR-05 · Jejak perubahan</p>
            <h2 class="mt-2 font-bold text-slate-900">Log aktivitas</h2>
            <p class="mt-1 text-sm text-slate-500">Lihat siapa mengubah data operasional dan kapan perubahan terjadi.</p>
        </a>
        <a href="{{ route('admin.settings.edit') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-300 hover:shadow">
            <p class="text-sm font-semibold text-emerald-700">Konfigurasi</p>
            <h2 class="mt-2 font-bold text-slate-900">Pengaturan sistem</h2>
            <p class="mt-1 text-sm text-slate-500">Atur nama layanan, jam operasional, dan kontak dukungan.</p>
        </a>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-bold text-slate-900">Operator terbaru</h2>
                <p class="mt-1 text-sm text-slate-500">Akun operator yang baru ditambahkan ke sistem.</p>
            </div>
            <a href="{{ route('admin.operators.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kelola operator</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Nama</th>
                        <th class="px-5 py-3 font-semibold">Email</th>
                        <th class="px-5 py-3 font-semibold">Status akun</th>
                        <th class="px-5 py-3 font-semibold">Didaftarkan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentOperators as $operator)
                        <tr>
                            <td class="px-5 py-4 font-semibold text-slate-800">{{ $operator->nama }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $operator->email }}</td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-800' => $operator->status_akun === 'aktif',
                                    'bg-amber-50 text-amber-800' => $operator->status_akun === 'nonaktif',
                                    'bg-red-50 text-red-800' => $operator->status_akun === 'suspended',
                                ])>{{ ucfirst($operator->status_akun) }}</span>
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $operator->created_at->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada akun operator.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
