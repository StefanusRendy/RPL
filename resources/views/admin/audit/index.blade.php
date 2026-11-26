@extends('admin.layout')

@section('title', 'Log aktivitas')
@section('page-title', 'Log aktivitas')
@section('page-description', 'Riwayat perubahan operasional beserta pelaku dan waktunya.')

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Periksa kembali filter aktivitas dan tanggal.</div>
    @endif
    <form method="GET" action="{{ route('admin.audit.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <label class="text-sm font-medium text-slate-700">
                Jenis aktivitas
                <select name="action" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
                    <option value="">Semua aktivitas</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-medium text-slate-700">
                Dari tanggal
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
            </label>
            <label class="text-sm font-medium text-slate-700">
                Sampai tanggal
                <input type="date" name="until" value="{{ $filters['until'] ?? '' }}" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 text-sm">
            </label>
            <div class="flex items-end gap-2">
                <button class="min-h-11 flex-1 rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800">Terapkan</button>
                <a href="{{ route('admin.audit.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        </div>
    </form>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">Pelaku</th>
                        <th class="px-5 py-3 font-semibold">Aktivitas</th>
                        <th class="px-5 py-3 font-semibold">Keterangan</th>
                        <th class="px-5 py-3 font-semibold">Perubahan</th>
                        <th class="px-5 py-3 font-semibold">Alamat IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $log->actor?->nama ?? 'Akun dihapus/sistem' }}</p>
                                @if ($log->actor)
                                    <p class="mt-1 text-xs text-slate-500">{{ $log->actor->email }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $log->action }}</span></td>
                            <td class="max-w-sm px-5 py-4 text-slate-600">{{ $log->description }}</td>
                            <td class="px-5 py-4">
                                @if ($log->old_values || $log->new_values)
                                    <details>
                                        <summary class="cursor-pointer font-semibold text-emerald-800">Lihat detail</summary>
                                        <dl class="mt-2 space-y-2 text-xs">
                                            @foreach (($log->old_values ?? []) as $key => $value)
                                                <div><dt class="font-semibold text-slate-700">{{ $key }}</dt><dd class="break-all text-slate-500">{{ is_scalar($value) ? ($value ?? '—') : json_encode($value) }} → {{ is_scalar($log->new_values[$key] ?? null) ? ($log->new_values[$key] ?? '—') : json_encode($log->new_values[$key] ?? null) }}</dd></div>
                                            @endforeach
                                            @foreach (array_diff_key($log->new_values ?? [], $log->old_values ?? []) as $key => $value)
                                                <div><dt class="font-semibold text-slate-700">{{ $key }}</dt><dd class="break-all text-slate-500">{{ is_scalar($value) ? ($value ?? '—') : json_encode($value) }}</dd></div>
                                            @endforeach
                                        </dl>
                                    </details>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada aktivitas yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="border-t border-slate-100 p-5">{{ $logs->links() }}</div>
        @endif
    </section>
@endsection
