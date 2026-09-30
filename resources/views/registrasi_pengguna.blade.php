<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Page - EV Charging Station</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Font: Inter & Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Poppins', 'Inter', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            blue: '#3BA1C5',
                            darkBlue: '#121F45',
                            green: '#00875A',
                            bgInput: '#EAEAEA',
                            textGray: '#8A8A8A',
                            linkBlue: '#3BA1C5'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #1e1e1e;
        }
        /* Custom scrollbar for mobile preview */
        .mobile-screen::-webkit-scrollbar {
            width: 0px;
            background: transparent;
        }
        /* Custom Checkbox Styling */
        .custom-checkbox {
            accent-color: #3BA1C5;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-2 sm:p-6 text-gray-800">

    <!-- Mode Toggle Bar for Laragon Developer -->
    <div class="mb-4 flex gap-3 bg-gray-800 p-2 rounded-xl text-xs sm:text-sm text-gray-300 shadow-lg border border-gray-700">
        <button id="btnMobileView" onclick="setMode('mobile')" class="px-3 py-1.5 rounded-lg bg-brand-blue text-white font-medium transition">
            📱 Tampilan Mobile Frame
        </button>
        <button id="btnFullView" onclick="setMode('full')" class="px-3 py-1.5 rounded-lg hover:bg-gray-700 font-medium transition">
            🖥️ Tampilan Fullscreen
        </button>
        <button onclick="copyFormStructure()" class="px-3 py-1.5 rounded-lg bg-gray-700 hover:bg-gray-600 text-gray-200 font-medium transition flex items-center gap-1">
            📋 Salin Kode Blade/PHP
        </button>
    </div>

    <!-- Main Device Outer Frame -->
    <div id="appContainer" class="w-full max-w-[390px] bg-white rounded-[40px] shadow-2xl overflow-hidden border-[8px] border-gray-900 relative transition-all duration-300">
        
        <!-- Status Bar Mobile (iOS style like screenshot) -->
        <div class="bg-white px-6 pt-3 pb-1 flex justify-between items-center text-xs font-semibold text-black select-none">
            <span>9:41</span>
            <div class="flex items-center gap-1.5">
                <!-- Cellular Signal -->
                <svg class="w-4 h-3" viewBox="0 0 17 11" fill="currentColor">
                    <rect x="0" y="8" width="3" height="3" rx="0.5"/>
                    <rect x="4" y="6" width="3" height="5" rx="0.5"/>
                    <rect x="8" y="3" width="3" height="8" rx="0.5"/>
                    <rect x="12" y="0" width="3" height="11" rx="0.5"/>
                </svg>
                <!-- Wifi Icon -->
                <svg class="w-4 h-3" viewBox="0 0 16 12" fill="currentColor">
                    <path d="M8 12a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm-4.24-3.24a6 6 0 0 1 8.48 0 .75.75 0 0 0 1.06-1.06 7.5 7.5 0 0 0-10.6 0 .75.75 0 0 0 1.06 1.06zm-2.12-2.12a9 9 0 0 1 12.72 0 .75.75 0 0 0 1.06-1.06 10.5 10.5 0 0 0-14.84 0 .75.75 0 0 0 1.06 1.06z"/>
                </svg>
                <!-- Battery Icon -->
                <div class="w-5 h-2.5 border border-black rounded-sm p-0.5 flex items-center">
                    <div class="h-full w-full bg-black rounded-[1px]"></div>
                </div>
            </div>
        </div>

        <!-- Scrollable Mobile Screen Content -->
        <div class="mobile-screen overflow-y-auto max-h-[800px] pb-8">
            
            <!-- Header Banner Section (Persis Gambar) -->
            <div class="relative w-full bg-gray-100 overflow-hidden border-b border-gray-100">
                <!-- Top Right Logo "iid" -->
                <div class="absolute top-2 right-4 z-20">
                    <span class="text-xl font-black italic tracking-tighter text-[#1b3b6f]">ii<span class="text-[#00875A]">d</span></span>
                </div>

                <div class="flex items-center justify-between pt-4 px-4 pb-2 bg-gradient-to-r from-gray-100 via-gray-50 to-gray-200">
                    <!-- Left Banner Text -->
                    <div class="w-7/12 pr-1 z-10 my-2">
                        <!-- Badge "DON'T BE LATE!" -->
                        <div class="inline-block bg-[#1B2559] text-white font-extrabold text-[10px] px-2 py-0.5 rounded-sm tracking-wider mb-1">
                            DON'T BE LATE!
                        </div>
                        
                        <!-- Main Title -->
                        <h1 class="text-lg font-black leading-tight tracking-tight text-gray-900">
                            START YOUR<br>
                            <span class="text-[#00875A] font-black">EV CHARGING</span><br>
                            <span class="text-[#00875A] font-black">STATION</span>
                        </h1>
                    </div>

                    <!-- Right Banner Illustration / Image -->
                    <div class="w-5/12 relative flex justify-end items-end h-36">
                        <!-- EV Charger Box Graphic -->
                        <div class="absolute left-0 bottom-0 w-24 h-32 bg-gray-300 rounded-t-lg border-2 border-gray-400 p-1 flex flex-col justify-between shadow-sm">
                            <div class="text-[7px] font-bold text-center bg-gray-700 text-white py-0.5 rounded">EV CHARGER</div>
                            <div class="bg-black text-[6px] text-green-400 p-1 rounded font-mono text-center">
                                AC FAST CHARGER<br>
                                <span class="text-green-300 font-bold">AVAILABLE</span><br>
                                <span class="text-white">CHARGE HERE</span>
                            </div>
                            <div class="w-2 h-2 bg-green-500 rounded-full mx-auto"></div>
                        </div>

                        <!-- Person Graphic -->
                        <div class="relative z-10 w-20 h-32">
                            <img src="https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&q=80&w=200" 
                                 alt="EV Businessman" 
                                 class="w-full h-full object-cover rounded-b-md object-top"
                                 onerror="this.src='https://placehold.co/100x150/121F45/ffffff?text=User'">
                        </div>

                        <!-- Green Decorative Sidebar -->
                        <div class="absolute right-0 top-6 w-3 h-20 bg-[#00875A] rounded-l-md"></div>
                    </div>
                </div>
            </div>

            <!-- Form Title -->
            <div class="text-center mt-6 mb-5">
                <h2 class="text-base font-bold text-black tracking-wide">Daftar Akun Baru</h2>
            </div>

            <!-- Registration Form -->
            <form id="registerForm" onsubmit="handleDummySubmit(event)" class="px-7 space-y-3.5">
                
                <!-- Field 1: Nama Lengkap / User Input -->
                <div class="flex flex-col items-center">
                    <label class="text-[11px] text-gray-400 font-medium mb-1 text-center">Masukan nama Lengkap</label>
                    <input type="text" 
                           id="fullname"
                           name="fullname"
                           required
                           placeholder="" 
                           class="w-full bg-[#EAEAEA] text-center text-xs py-2.5 px-4 rounded-md focus:outline-none focus:ring-2 focus:ring-brand-blue transition">
                </div>

                <!-- Field 2: Password -->
                <div class="flex flex-col items-center">
                    <label class="text-[11px] text-gray-400 font-medium mb-1 text-center">Password (Max; 8 Character)</label>
                    <input type="password" 
                           id="password"
                           name="password"
                           maxlength="8"
                           required
                           placeholder="" 
                           class="w-full bg-[#EAEAEA] text-center text-xs py-2.5 px-4 rounded-md focus:outline-none focus:ring-2 focus:ring-brand-blue transition">
                </div>

                <!-- Field 3: Alamat Email -->
                <div class="flex flex-col items-center">
                    <label class="text-[11px] text-gray-400 font-medium mb-1 text-center">Alamat Email</label>
                    <input type="email" 
                           id="email"
                           name="email"
                           required
                           placeholder="" 
                           class="w-full bg-[#EAEAEA] text-center text-xs py-2.5 px-4 rounded-md focus:outline-none focus:ring-2 focus:ring-brand-blue transition">
                </div>

                <!-- Field 4: Nomor HP dengan Flag Indonesia (+62) -->
                <div class="flex flex-col items-center">
                    <label class="text-[11px] text-gray-400 font-medium mb-1 text-center">Masukan nomor HP</label>
                    <div class="relative w-full">
                        <!-- Indonesia Flag & Prefix inside Input -->
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none gap-1">
                            <!-- Flag Indonesia Icon (SVG) -->
                            <svg class="w-5 h-3.5 rounded-sm shadow-sm" viewBox="0 0 640 480">
                                <g fill-rule="evenodd" stroke-width="1pt">
                                    <path fill="#e70011" d="M0 0h640v240H0z"/>
                                    <path fill="#fff" d="M0 240h640v240H0z"/>
                                </g>
                            </svg>
                            <span class="text-xs font-medium text-gray-700 ml-1">+62</span>
                        </div>
                        <input type="tel" 
                               id="phone"
                               name="phone"
                               required
                               placeholder="" 
                               class="w-full bg-[#EAEAEA] pl-16 pr-4 text-xs py-2.5 rounded-md focus:outline-none focus:ring-2 focus:ring-brand-blue transition font-medium">
                    </div>
                </div>

                <!-- Field 5: Masukan Nomor Plat -->
                <div class="flex flex-col items-center">
                    <label class="text-[11px] text-gray-400 font-medium mb-1 text-center">Masukan Nomor Plat</label>
                    <input type="text" 
                           id="plate_number"
                           name="plate_number"
                           required
                           placeholder="" 
                           class="w-full bg-[#EAEAEA] text-center text-xs py-2.5 px-4 rounded-md focus:outline-none focus:ring-2 focus:ring-brand-blue uppercase tracking-wider transition">
                </div>

                <!-- Login Redirect Link -->
                <div class="text-center pt-1 pb-1">
                    <p class="text-[11px] text-black font-semibold">
                        Sudah ada akun? 
                        <a href="#" onclick="showDummyToast('Navigasi ke Halaman Login')" class="text-brand-linkBlue hover:underline font-bold">Login disini</a>
                    </p>
                </div>

                <!-- Submit Button -->
                <div class="pt-1">
                    <button type="submit" 
                            class="w-full bg-[#3BA1C5] hover:bg-[#328fae] active:scale-[0.99] text-white font-semibold text-xs py-2.5 rounded-md shadow-sm transition duration-150">
                        Kirim
                    </button>
                </div>

                <!-- Terms & Privacy Checkbox -->
                <div class="pt-3 flex items-start gap-2 text-left">
                    <input type="checkbox" 
                           id="terms" 
                           required 
                           checked
                           class="custom-checkbox mt-0.5 w-3.5 h-3.5 rounded text-brand-blue focus:ring-brand-blue cursor-pointer">
                    <label for="terms" class="text-[10px] text-black leading-snug cursor-pointer select-none">
                        <span class="font-bold">Dengan masuk, Anda menyetujui</span><br>
                        <a href="#" onclick="showDummyToast('Membuka Syarat & Ketentuan')" class="text-brand-linkBlue font-semibold hover:underline">Syarat dan ketentuan</a> 
                        <span class="text-black font-medium">serta</span> 
                        <a href="#" onclick="showDummyToast('Membuka Kebijakan Privasi')" class="text-brand-linkBlue font-semibold hover:underline">kebijakan privasi</a>
                    </label>
                </div>

            </form>

            <!-- Bottom Indicator Home Bar (iOS style) -->
            <div class="mt-8 flex justify-center">
                <div class="w-32 h-1 bg-black rounded-full"></div>
            </div>

        </div>
    </div>

    <!-- Custom Modal / Toast Notification (No alert()) -->
    <div id="toastModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl p-5 max-w-sm w-full shadow-2xl text-center transform transition-all scale-95 border border-gray-100">
            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3 text-green-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="linecap" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
            <h3 id="modalTitle" class="text-base font-bold text-gray-900 mb-1">Pendaftaran Berhasil!</h3>
            <p id="modalMessage" class="text-xs text-gray-600 mb-4 leading-relaxed">Data pendaftaran sementara berhasil diproses.</p>
            <div id="modalDataSummary" class="bg-gray-50 p-3 rounded-lg text-left text-[11px] font-mono text-gray-700 mb-4 hidden space-y-1"></div>
            <button onclick="closeToast()" class="w-full bg-brand-blue hover:bg-[#328fae] text-white text-xs font-semibold py-2.5 rounded-lg transition">
                Tutup / OK
            </button>
        </div>
    </div>

    <script>
        
        // Mode switch between Mobile Frame and Full View
        function setMode(mode) {
            const container = document.getElementById('appContainer');
            const btnMobile = document.getElementById('btnMobileView');
            const btnFull = document.getElementById('btnFullView');

            if (mode === 'full') {
                container.classList.remove('max-w-[390px]', 'rounded-[40px]', 'border-[8px]');
                container.classList.add('max-w-md', 'rounded-xl', 'border-0');
                btnFull.classList.add('bg-brand-blue', 'text-white');
                btnFull.classList.remove('hover:bg-gray-700');
                btnMobile.classList.remove('bg-brand-blue', 'text-white');
                btnMobile.classList.add('hover:bg-gray-700');
            } else {
                container.classList.add('max-w-[390px]', 'rounded-[40px]', 'border-[8px]');
                container.classList.remove('max-w-md', 'rounded-xl', 'border-0');
                btnMobile.classList.add('bg-brand-blue', 'text-white');
                btnMobile.classList.remove('hover:bg-gray-700');
                btnFull.classList.remove('bg-brand-blue', 'text-white');
                btnFull.classList.add('hover:bg-gray-700');
            }
        }

        // Handle Form Submission (Dummy Data)
        function handleDummySubmit(event) {
            event.preventDefault();
            
            const fullname = document.getElementById('fullname').value;
            const email = document.getElementById('email').value;
            const phone = document.getElementById('phone').value;
            const plate = document.getElementById('plate_number').value;

            const summary = document.getElementById('modalDataSummary');
            summary.innerHTML = `
                <div><strong>Nama:</strong> ${fullname}</div>
                <div><strong>Email:</strong> ${email}</div>
                <div><strong>No HP:</strong> +62 ${phone}</div>
                <div><strong>Plat EV:</strong> ${plate.toUpperCase()}</div>
            `;
            summary.classList.remove('hidden');

            document.getElementById('modalTitle').innerText = 'Daftar Akun Berhasil!';
            document.getElementById('modalMessage').innerText = 'Data form dummy Anda berhasil ditangkap. Tampilan siap diintegrasikan dengan Database Laravel!';
            
            const modal = document.getElementById('toastModal');
            modal.classList.remove('hidden');
        }

        // Display quick info toasts for links
        function showDummyToast(msg) {
            document.getElementById('modalTitle').innerText = 'Informasi Navigasi';
            document.getElementById('modalMessage').innerText = msg;
            document.getElementById('modalDataSummary').classList.add('hidden');
            document.getElementById('toastModal').classList.remove('hidden');
        }

        // Close toast modal
        function closeToast() {
            document.getElementById('toastModal').classList.add('hidden');
        }

        // Copy HTML/Blade code snippet helper for Laragon
        function copyFormStructure() {
            const formHtml = document.getElementById('registerForm').outerHTML;
            
            // Dummy input copy
            const dummyTextArea = document.createElement("textarea");
            dummyTextArea.value = formHtml;
            document.body.appendChild(dummyTextArea);
            dummyTextArea.select();
            document.execCommand("copy");
            document.body.removeChild(dummyTextArea);

            showDummyToast('Kode Form HTML/Blade berhasil disalin ke clipboard! Siap di-paste ke file Blade di Laragon.');
        }
    </script>
</body>
</html>