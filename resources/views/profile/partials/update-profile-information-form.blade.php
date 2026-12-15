<section>
    <header>
        <h2 class="text-lg font-bold text-slate-900">Informasi akun</h2>

        <p class="mt-1 text-sm text-slate-500">Perbarui nama dan alamat email yang terhubung ke akun Anda.</p>
    </header>

    <form method="post" action="{{ route('pengemudi.profile.update') }}" class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="nama" value="Nama lengkap" />
            <x-text-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $user->nama)" required autofocus autocomplete="name" placeholder="Contoh: Budi Santoso" />
            <x-input-error class="mt-2" :messages="$errors->get('nama')" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" placeholder="Contoh: budi@example.com" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

        </div>

        <div class="flex flex-wrap items-center gap-4 md:col-span-2">
            <x-primary-button>Simpan perubahan</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >Perubahan tersimpan.</p>
            @endif
        </div>
    </form>
</section>