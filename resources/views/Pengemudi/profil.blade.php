<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Pengemudi - EVChargeHub</title>
    <!-- Tailwind CSS & Alpine.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans" x-data="{ sidebarOpen: false }">

    <div class="min-h-screen flex">
        
        <!-- SIDEBAR KONSISTEN -->
        @include('Pengemudi.partials.sidebar')

        <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-40 md:hidden" x-transition.opacity></div>

        <!-- KONTEN UTAMA PROFIL -->
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            
            <header class="bg-white border-b border-slate-200 py-4 px-4 sm:px-6 lg:px-8 flex justify-between items-center sticky top-0 z-30 shadow-sm">
                <div class="flex items-center gap-4">
                    <button @click="sidebarOpen = !sidebarOpen" class="p-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 focus:outline-none transition md:hidden">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <h2 class="font-bold text-slate-800 text-lg sm:text-xl">Profil pengemudi</h2>
                        <p class="text-sm text-slate-500">Perbarui informasi akun dan keamanan kata sandi Anda.</p>
                    </div>
                </div>
                @include('partials.notification-button')
            </header>

            <main class="mx-auto w-full max-w-5xl space-y-5 p-4 sm:p-6 lg:p-8">
                
                <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    @include('profile.partials.update-profile-information-form')
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    @include('profile.partials.update-password-form')
                </div>

                <div class="rounded-3xl border border-red-100 bg-white p-5 shadow-sm sm:p-7">
                    @include('profile.partials.delete-user-form')
                </div>

            </main>
        </div>
    </div>
</body>
</html>