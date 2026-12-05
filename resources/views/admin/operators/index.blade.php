@extends('admin.layout')

@section('title', 'Akun Operator')
@section('page-title', 'Akun Operator')
@section('page-description', 'Buat akun, perbarui informasi, dan atur status akses operator.')

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Permintaan tidak dapat diproses. Periksa kembali filter yang dipilih.</div>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 class="font-bold text-slate-900">Daftar akun</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $operators->total() }} akun operator</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <form method="GET" action="{{ route('admin.operators.index') }}" class="flex flex-col gap-2 sm:flex-row">
                    <label class="sr-only" for="search">Cari operator</label>
                    <input id="search" type="search" name="search" value="{{ request('search') }}" maxlength="100" placeholder="Cari nama, email, atau telepon"
                        class="min-h-10 rounded-xl border-slate-200 bg-slate-50 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                    <label class="sr-only" for="status-filter">Filter status</label>
                    <select id="status-filter" name="status" class="min-h-10 rounded-xl border-slate-200 bg-slate-50 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                        <option value="">Semua status</option>
                        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                        <option value="suspended" @selected(request('status') === 'suspended')>Ditangguhkan</option>
                    </select>
                    <button type="submit" class="min-h-10 rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cari</button>
                </form>
                <a href="{{ route('admin.operators.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-emerald-700 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800">Tambah operator</a>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Nama operator</th>
                        <th class="px-5 py-3 font-semibold">Email</th>
                        <th class="px-5 py-3 font-semibold">Nomor telepon</th>
                        <th class="px-5 py-3 font-semibold">Hak akses</th>
                        <th class="px-5 py-3 font-semibold">Lokasi yang dikelola</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($operators as $operator)
                        <tr>
                            <td class="px-5 py-4 font-semibold text-slate-800">{{ $operator->nama }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $operator->email }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $operator->nomor_telepon ?: '—' }}</td>
                            <td class="px-5 py-4"><span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800">Operator</span></td>
                            <td class="px-5 py-4 text-slate-600">{{ $operator->locations->pluck('nama_lokasi')->join(', ') ?: 'Belum ditetapkan' }}</td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-800' => $operator->status_akun === 'aktif',
                                    'bg-amber-50 text-amber-800' => $operator->status_akun === 'nonaktif',
                                    'bg-red-50 text-red-800' => $operator->status_akun === 'suspended',
                                ])>{{ ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'suspended' => 'Ditangguhkan'][$operator->status_akun] }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.operators.edit', $operator->id_user) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">Ubah</a>
                                    @if ($operator->status_akun !== 'nonaktif')
                                        <form method="POST" action="{{ route('admin.operators.destroy', $operator->id_user) }}" onsubmit="return confirm('Nonaktifkan akun operator ini? Riwayat aktivitasnya tetap disimpan.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-9 items-center rounded-lg border border-red-200 px-3 text-xs font-semibold text-red-700 hover:bg-red-50">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center">
                            <p class="font-semibold text-slate-800">Operator tidak ditemukan</p>
                            <p class="mt-1 text-sm text-slate-500">Ubah kata kunci atau tambahkan akun operator baru.</p>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($operators->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $operators->links() }}</div>
        @endif
    </section>
@endsection
