<section class="space-y-6">
    <header>
        <h2 class="text-lg font-bold text-slate-900">Hapus akun</h2>

        <p class="mt-1 text-sm text-slate-600">Tindakan ini menghapus akun Anda secara permanen. Masukkan kata sandi untuk mengonfirmasi.</p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Hapus akun</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('pengemudi.profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold text-slate-900">Yakin ingin menghapus akun?</h2>

            <p class="mt-1 text-sm text-slate-600">Data akun dan sumber daya terkait akan dihapus permanen. Masukkan kata sandi untuk melanjutkan.</p>

            <div class="mt-6">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="Kata sandi"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Batal
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    Hapus akun secara permanen
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>