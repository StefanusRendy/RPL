@extends('admin.layout')

@section('title', 'Pengaturan sistem')
@section('page-title', 'Pengaturan sistem')
@section('page-description', 'Kelola identitas layanan dan informasi kontak yang digunakan aplikasi.')

@section('content')
    <section class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <label class="block text-sm font-semibold text-slate-700">
                Nama layanan
                <input type="text" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" required maxlength="100" placeholder="Contoh: EVChargeHub" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 font-normal">
                @error('site_name') <span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-semibold text-slate-700">
                Email dukungan
                <input type="email" name="support_email" value="{{ old('support_email', $settings['support_email']) }}" maxlength="255" placeholder="Contoh: dukungan@example.com" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 font-normal">
                @error('support_email') <span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-semibold text-slate-700">
                Nomor telepon dukungan
                <input type="text" name="support_phone" value="{{ old('support_phone', $settings['support_phone']) }}" maxlength="30" placeholder="Contoh: 081234567890" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 font-normal">
                @error('support_phone') <span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-semibold text-slate-700">
                Jam operasional
                <input type="text" name="operating_hours" value="{{ old('operating_hours', $settings['operating_hours']) }}" required maxlength="100" placeholder="Contoh: 06.00-22.00" class="mt-1 min-h-11 w-full rounded-xl border-slate-300 font-normal">
                @error('operating_hours') <span class="mt-1 block text-sm font-normal text-red-700">{{ $message }}</span> @enderror
            </label>

            <div class="flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500">Setiap penyimpanan dicatat di log aktivitas administrator.</p>
                <button class="min-h-11 rounded-xl bg-emerald-700 px-5 text-sm font-semibold text-white hover:bg-emerald-800">Simpan pengaturan</button>
            </div>
        </form>
    </section>
@endsection
