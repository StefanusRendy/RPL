<x-guest-layout>
    <div class="flex flex-col justify-between min-h-[550px]">
        
        <!-- 1. Gambar Ilustrasi (Dibuat Utuh & Warna Background Menyatu) -->
        <div class="-mx-6 -mt-4 mb-4 overflow-hidden rounded-t-lg bg-[#203947] flex justify-center items-center py-3">
            <img src="{{ asset('images/hero-login.jpg') }}?v={{ time() }}" 
                 alt="EV Charging Illustration" 
                 class="w-full h-72 object-contain">
        </div>

        <!-- 2. Form Login WhatsApp / Nomor HP -->
        <form method="POST" action="{{ route('login') }}" class="flex-1 flex flex-col justify-between">
            @csrf

            <div>
                <!-- Judul & Subjudul -->
                <div class="text-center mb-5">
                    <h2 class="text-base font-bold text-gray-900 leading-snug">Masuk dengan nomor whatsapp</h2>
                    <p class="text-xs text-gray-400 mt-1">Masukan nomor HP</p>
                </div>

                <!-- Input Nomor HP -->
                <div class="mb-3">
                    <div class="flex items-center bg-gray-200/80 rounded-2xl px-3.5 py-2.5 focus-within:ring-2 focus-within:ring-[#46A2C7] transition">
                        <!-- Prefix +62 -->
                        <div class="flex items-center space-x-1.5 pr-3 border-r border-gray-300 select-none">
                            <span class="text-base">🇮🇩</span>
                            <span class="text-xs font-semibold text-gray-700">+62</span>
                        </div>
                        <!-- Input Field -->
                        <input type="tel" 
                               name="nomor_telepon" 
                               id="nomor_telepon"
                               placeholder="isikan nomor HP Anda!" 
                               value="{{ old('nomor_telepon') }}"
                               required 
                               autofocus
                               class="w-full bg-transparent border-none text-xs text-gray-800 font-medium pl-3 focus:outline-none focus:ring-0 p-0">
                    </div>
                    <x-input-error :messages="$errors->get('nomor_telepon')" class="mt-1 text-center" />
                </div>

                <!-- Link Daftar -->
                <div class="text-center mb-6">
                    <span class="text-xs text-gray-700">Belum punya akun? </span>
                    <a href="{{ route('register') }}" class="text-xs text-[#38A3CA] font-semibold hover:underline">Daftar di sini</a>
                </div>

                <!-- Tombol Kirim -->
                <button type="submit" class="w-full bg-[#46A2C7] hover:bg-[#3b8db0] active:scale-[0.98] text-white font-semibold py-2.5 rounded-xl text-xs transition shadow-sm">
                    Kirim
                </button>

                <!-- Link Metode Lain -->
                <div class="text-center mt-3.5">
                    <a href="#" class="text-xs text-[#2C7B9B] font-semibold hover:underline">Masuk menggunakan metode lain</a>
                </div>
            </div>

            <!-- 3. Checkbox Syarat & Ketentuan -->
            <div class="flex items-start space-x-2 mt-6 pt-4">
                <input type="checkbox" 
                       name="terms" 
                       id="terms" 
                       required 
                       class="rounded border-sky-400 text-[#46A2C7] focus:ring-[#46A2C7] h-4 w-4 mt-0.5 cursor-pointer">
                <label for="terms" class="text-[10px] text-gray-700 leading-tight cursor-pointer">
                    Dengan masuk, Anda menyetujui <a href="#" class="text-[#38A3CA] font-semibold hover:underline">Syarat dan ketentuan</a> serta <a href="#" class="text-[#38A3CA] font-semibold hover:underline">kebijakan privasi</a>
                </label>
            </div>
        </form>

    </div>
</x-guest-layout>