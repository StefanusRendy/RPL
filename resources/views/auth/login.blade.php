<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="max-w-md mx-auto bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100">
        
        <!-- Banner Gambar / Ilustrasi Header -->
        <div class="bg-slate-900 p-6 text-center relative">
            <div class="w-16 h-16 bg-emerald-500/20 text-emerald-400 rounded-2xl flex items-center justify-center mx-auto mb-2 text-3xl font-black border border-emerald-500/30">
                ⚡
            </div>
            <h2 class="text-xl font-bold text-white">EVChargeHub</h2>
            <p class="text-xs text-gray-400 mt-0.5">Masuk ke Akun Pengemudi Anda</p>
        </div>

        <!-- Form Login Utama -->
        <form method="POST" action="{{ route('login') }}" class="p-6 space-y-4">
            @csrf

            <!-- Input Nomor Telepon / Email -->
            <div>
                <label for="email" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                    Nomor Telepon / Email
                </label>
                <div class="relative">
                    <input id="email" type="text" name="email" :value="old('email')" required autofocus
                        placeholder="Masukkan nomor telepon atau email Anda"
                        class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-xl focus:ring-emerald-500 focus:border-emerald-500 block p-3 transition" />
                </div>
                <x-input-error :messages="$errors->get('email')" class="mt-1 text-xs" />
            </div>

            <!-- Input Password -->
            <div>
                <div class="flex justify-between items-center mb-1">
                    <label for="password" class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                        Kata Sandi (Password)
                    </label>
                    @if (Route::has('password.request'))
                        <a class="text-xs text-emerald-600 hover:text-emerald-700 font-semibold" href="{{ route('password.request') }}">
                            Lupa Password?
                        </a>
                    @endif
                </div>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                    placeholder="Masukkan kata sandi Anda"
                    class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-xl focus:ring-emerald-500 focus:border-emerald-500 block p-3 transition" />
                <x-input-error :messages="$errors->get('password')" class="mt-1 text-xs" />
            </div>

            <!-- Remember Me & Syarat Ketentuan -->
            <div class="flex items-center justify-between pt-1">
                <label for="remember_me" class="inline-flex items-center cursor-pointer">
                    <input id="remember_me" type="checkbox" name="remember" 
                        class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500 w-4 h-4">
                    <span class="ms-2 text-xs text-gray-600 font-medium">Ingat Saya</span>
                </label>
            </div>

            <!-- Tombol Submit Login -->
            <button type="submit" 
                class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-3 px-4 rounded-xl shadow-lg transition duration-200 text-sm flex items-center justify-center gap-2">
                Masuk Sekarang
            </button>

            <!-- Link Register / Daftar Baru -->
            <div class="text-center pt-2 border-t border-gray-100">
                <p class="text-xs text-gray-500">
                    Belum punya akun? 
                    <a href="{{ route('register') }}" class="text-emerald-600 font-bold hover:underline">
                        Daftar Akun Baru
                    </a>
                </p>
            </div>
        </form>
    </div>
</x-guest-layout>