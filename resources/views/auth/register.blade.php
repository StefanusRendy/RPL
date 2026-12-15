<x-guest-layout>
    <section class="mx-auto w-full max-w-xl overflow-hidden rounded-[2rem] border border-white/10 bg-white shadow-2xl shadow-black/30">
        <div class="bg-gradient-to-br from-slate-900 to-emerald-950 px-6 py-7 text-center text-white sm:px-10">
            <a href="{{ url('/') }}" class="mx-auto inline-flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl border border-emerald-300/30 bg-emerald-300/10 text-xl text-emerald-300">⚡</span>
                <span class="text-lg font-extrabold tracking-wide">EVChargeHub</span>
            </a>
            <h1 class="mt-5 text-2xl font-extrabold">Buat akun pengemudi</h1>
            <p class="mt-1 text-sm text-slate-300">Daftar untuk mulai menggunakan layanan pengisian EV.</p>
        </div>

        <form method="POST" action="{{ route('register') }}" class="space-y-4 p-6 sm:p-8">
        @csrf

        <div>
            <x-input-label for="nama" value="Nama lengkap" />
            <x-text-input id="nama" class="mt-1 block w-full" type="text" name="nama" :value="old('nama')" required autofocus autocomplete="name" placeholder="Contoh: Budi Santoso" />
            <x-input-error :messages="$errors->get('nama')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="Contoh: budi@example.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="nomor_telepon" value="Nomor telepon" />
            <x-text-input id="nomor_telepon" class="mt-1 block w-full" type="tel" name="nomor_telepon" :value="old('nomor_telepon')" required minlength="9" maxlength="20" autocomplete="tel" placeholder="Contoh: 081234567890" />
            <x-input-error :messages="$errors->get('nomor_telepon')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Kata sandi" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password"
                            placeholder="Minimal 8 karakter" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" value="Konfirmasi kata sandi" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password"
                            placeholder="Ulangi kata sandi" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex flex-col-reverse items-center justify-between gap-4 pt-2 sm:flex-row">
            <a class="text-sm font-semibold text-slate-600 hover:text-emerald-700" href="{{ route('login') }}">
                Sudah punya akun? Masuk
            </a>

            <x-primary-button class="ms-4">
                Daftar
            </x-primary-button>
        </div>
        </form>
    </section>
</x-guest-layout>
