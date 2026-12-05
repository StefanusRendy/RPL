<x-guest-layout>
    <section class="grid w-full overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10 lg:min-h-[610px] lg:grid-cols-2">
        <div class="hidden flex-col justify-between bg-[#103c34] p-9 text-white sm:p-11 lg:flex">
            <div>
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-xl text-emerald-300" aria-hidden="true">⚡</span>
                    <span class="text-lg font-bold tracking-tight">EVChargeHub</span>
                </a>

                <h1 class="mt-14 max-w-md text-4xl font-bold leading-tight tracking-tight xl:text-[2.75rem]">
                    Isi daya.<br>
                    <span class="text-emerald-300">Lanjutkan perjalanan.</span>
                </h1>
                <p class="mt-4 max-w-sm text-sm leading-6 text-emerald-50/75">
                    Masuk untuk mengakses layanan pengisian kendaraan listrik.
                </p>

                <div class="mt-9 overflow-hidden rounded-2xl bg-[#e8f1eb]">
                    <svg viewBox="0 0 560 300" class="block h-auto w-full" role="img" aria-label="Ilustrasi kendaraan listrik sedang mengisi daya">
                        <rect width="560" height="300" fill="#e8f1eb"/>
                        <circle cx="455" cy="72" r="31" fill="#f3c76a"/>
                        <path d="M0 204c94-35 157 19 246-3s167-62 314-18v117H0z" fill="#d2e6d9"/>
                        <path d="M0 237c102-22 159 14 254-4 101-19 179-41 306-14v81H0z" fill="#bdd8c7"/>
                        <path d="M0 265h560v35H0z" fill="#647f70"/>
                        <path d="M0 281h560" stroke="#f5f1df" stroke-width="3" stroke-dasharray="22 18" opacity=".8"/>

                        <g transform="translate(390 60)">
                            <rect x="0" y="0" width="72" height="151" rx="13" fill="#173f37"/>
                            <rect x="11" y="14" width="50" height="55" rx="7" fill="#d8efe1"/>
                            <path d="M40 23 27 44h10l-5 15 15-22H37z" fill="#15966b"/>
                            <circle cx="36" cy="91" r="5" fill="#69d3a7"/>
                            <path d="M71 105h10c14 0 20 9 20 22v8" fill="none" stroke="#173f37" stroke-width="8" stroke-linecap="round"/>
                            <path d="M101 134v15" stroke="#173f37" stroke-width="9" stroke-linecap="round"/>
                            <path d="M101 147h-9v12h17v-12z" fill="#173f37"/>
                        </g>

                        <g>
                            <path d="M89 213l19-43c5-12 16-19 29-19h122c13 0 25 6 33 17l30 45 21 9c9 4 15 13 15 23v17H63v-22c0-12 10-23 26-27z" fill="#fbfdfb" stroke="#173f37" stroke-width="7" stroke-linejoin="round"/>
                            <path d="M127 174c3-8 9-12 17-12h43v41H111zM198 162h57c8 0 14 4 19 11l22 30h-98z" fill="#b9d8c6" stroke="#173f37" stroke-width="5" stroke-linejoin="round"/>
                            <path d="M69 213h-13v20h27M333 212h13v20h-21" fill="none" stroke="#173f37" stroke-width="6" stroke-linecap="round"/>
                            <circle cx="119" cy="258" r="21" fill="#173f37"/>
                            <circle cx="119" cy="258" r="9" fill="#dcebe1"/>
                            <circle cx="292" cy="258" r="21" fill="#173f37"/>
                            <circle cx="292" cy="258" r="9" fill="#dcebe1"/>
                            <path d="M337 225c15-4 25-2 34 3" fill="none" stroke="#15966b" stroke-width="5" stroke-linecap="round"/>
                        </g>
                    </svg>
                </div>
            </div>

            <div class="mt-8 border-t border-white/15 pt-5">
                <p class="text-xs font-medium tracking-wide text-emerald-50/75">Akses untuk</p>
                <p class="mt-1 text-sm font-semibold text-white">Pengemudi <span class="px-1.5 text-emerald-300">·</span> Operator <span class="px-1.5 text-emerald-300">·</span> Admin</p>
            </div>
        </div>

        <div class="flex items-center justify-center px-6 py-9 sm:px-10 lg:px-12">
            <div class="w-full max-w-sm">
                <a href="{{ url('/') }}" class="mb-9 inline-flex items-center gap-3 lg:hidden">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#103c34] text-xl text-emerald-300" aria-hidden="true">⚡</span>
                    <span class="text-lg font-bold tracking-tight text-slate-900">EVChargeHub</span>
                </a>

                <div>
                    <p class="text-sm font-semibold text-emerald-800">Selamat datang kembali</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Masuk</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-500">Gunakan detail masuk yang terdaftar untuk peran Anda.</p>
                    <p class="mt-2 text-xs font-medium text-slate-500 lg:hidden">Pengemudi <span class="px-1 text-emerald-700">·</span> Operator <span class="px-1 text-emerald-700">·</span> Admin</p>
                </div>

                <x-auth-session-status class="mt-5" :status="session('status')" />

                @if ($errors->any())
                    <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        Detail masuk tidak sesuai dengan peran akun, kata sandi salah, atau akun tidak aktif. Periksa kembali format email dan data Anda.
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email atau nomor telepon</label>
                        <input id="email" type="text" name="email" value="{{ old('email') }}" required autofocus
                            autocomplete="username" inputmode="text" placeholder="Email atau nomor telepon"
                            class="block min-h-12 w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-600 focus:bg-white focus:ring-emerald-600" />
                        <x-input-error :messages="$errors->get('email')" class="mt-2 text-xs" />
                        <p class="mt-2 text-xs leading-5 text-slate-500">
                            Pengemudi: email atau telepon.
                            Operator: <span class="font-medium text-slate-700">@operator.com</span>.
                            Admin: <span class="font-medium text-slate-700">@admin.com</span>.
                        </p>
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <label for="password" class="block text-sm font-semibold text-slate-700">Kata sandi</label>
                            @if (Route::has('password.request'))
                                <a class="text-xs font-semibold text-emerald-800 transition hover:text-emerald-950 hover:underline" href="{{ route('password.request') }}">
                                    Lupa kata sandi?
                                </a>
                            @endif
                        </div>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            class="block min-h-12 w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-emerald-600 focus:bg-white focus:ring-emerald-600" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2 text-xs" />
                    </div>

                    <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                        <input id="remember_me" type="checkbox" name="remember" value="1"
                            class="h-4 w-4 rounded border-slate-300 text-emerald-700 shadow-sm focus:ring-emerald-600">
                        <span>Ingat saya</span>
                    </label>

                    <button type="submit"
                        class="flex min-h-12 w-full items-center justify-center rounded-xl bg-[#087f5b] px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#066b4d] focus:outline-none focus:ring-2 focus:ring-emerald-700 focus:ring-offset-2">
                        Masuk
                    </button>

                    <div class="border-t border-slate-100 pt-5 text-center">
                        <p class="text-sm text-slate-500">
                            Pengemudi baru?
                            <a href="{{ route('register') }}" class="font-bold text-emerald-800 hover:text-emerald-950 hover:underline">Daftar akun</a>
                        </p>
                    </div>
                </form>

                <p class="mt-5 text-center text-xs leading-5 text-slate-400">Akun operator dan admin disiapkan oleh pengelola.</p>
            </div>
        </div>
    </section>
</x-guest-layout>
