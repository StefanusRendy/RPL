@extends('admin.layout')

@php($editing = $operator->exists)

@section('title', $editing ? 'Ubah Operator' : 'Tambah Operator')
@section('page-title', $editing ? 'Ubah akun operator' : 'Tambah operator')
@section('page-description', 'Akun operator hanya dapat mengakses fitur yang disediakan untuk peran operator.')

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Periksa kembali data yang Anda masukkan.</div>
    @endif

    <section class="mx-auto max-w-3xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-7">
            <h2 class="font-bold text-slate-900">Informasi akun</h2>
            <p class="mt-1 text-sm text-slate-500">Alamat email operator harus menggunakan domain @operator.com.</p>
        </div>

        <form method="POST" action="{{ $editing ? route('admin.operators.update', $operator->id_user) : route('admin.operators.store') }}" class="space-y-5 p-5 sm:p-7">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="nama" class="mb-2 block text-sm font-semibold text-slate-700">Nama lengkap</label>
                    <input id="nama" name="nama" type="text" required maxlength="255" value="{{ old('nama', $operator->nama) }}" autocomplete="name"
                        class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                    @error('nama')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email operator</label>
                    <input id="email" name="email" type="email" required maxlength="255" value="{{ old('email', $operator->email) }}" placeholder="nama@operator.com" autocomplete="email"
                        class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                    @error('email')<p class="mt-1 text-sm text-red-700">Gunakan email unik dengan akhiran @operator.com.</p>@enderror
                </div>
                <div>
                    <label for="nomor_telepon" class="mb-2 block text-sm font-semibold text-slate-700">Nomor telepon <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="nomor_telepon" name="nomor_telepon" type="tel" maxlength="20" value="{{ old('nomor_telepon', $operator->nomor_telepon) }}" autocomplete="tel"
                        class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                    @error('nomor_telepon')<p class="mt-1 text-sm text-red-700">Nomor telepon sudah digunakan atau formatnya tidak valid.</p>@enderror
                </div>
                <div>
                    <label for="peran" class="mb-2 block text-sm font-semibold text-slate-700">Hak akses</label>
                    <input id="peran" type="text" value="Operator" disabled
                        class="w-full rounded-xl border-slate-200 bg-slate-100 p-3 text-sm font-semibold text-slate-600">
                    <p class="mt-1 text-xs text-slate-500">Peran ini membatasi akses ke portal operator.</p>
                </div>
                <div>
                    <label for="status_akun" class="mb-2 block text-sm font-semibold text-slate-700">Status akun</label>
                    <select id="status_akun" name="status_akun" required
                        class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                        <option value="aktif" @selected(old('status_akun', $operator->status_akun ?: 'aktif') === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(old('status_akun', $operator->status_akun) === 'nonaktif')>Nonaktif</option>
                        <option value="suspended" @selected(old('status_akun', $operator->status_akun) === 'suspended')>Ditangguhkan</option>
                    </select>
                    @error('status_akun')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="location_ids" class="mb-2 block text-sm font-semibold text-slate-700">Lokasi yang dapat dikelola</label>
                    <select id="location_ids" name="location_ids[]" multiple size="5"
                        class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                        @foreach ($locations as $location)
                            <option value="{{ $location->id_locations }}" @selected(in_array($location->id_locations, array_map('intval', old('location_ids', $selectedLocationIds)), true))>{{ $location->nama_lokasi }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Operator hanya dapat melihat dan mengelola lokasi yang dipilih. Pilihan boleh kosong saat akun awal dibuat.</p>
                    @error('location_ids')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    @error('location_ids.*')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">{{ $editing ? 'Kata sandi baru' : 'Kata sandi' }}</label>
                    <input id="password" name="password" type="password" @required(! $editing) minlength="8" autocomplete="new-password"
                        class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                    @if ($editing)<p class="mt-1 text-xs text-slate-500">Kosongkan jika tidak ingin mengganti kata sandi.</p>@endif
                    @error('password')<p class="mt-1 text-sm text-red-700">Kata sandi belum memenuhi ketentuan atau konfirmasinya tidak cocok.</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">Konfirmasi kata sandi</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" @required(! $editing) minlength="8" autocomplete="new-password"
                        class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-between">
                <a href="{{ route('admin.operators.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali ke daftar</a>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-800">
                    {{ $editing ? 'Simpan perubahan' : 'Buat akun operator' }}
                </button>
            </div>
        </form>
    </section>
@endsection
