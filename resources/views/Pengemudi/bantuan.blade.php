<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bantuan &amp; Chat - EVChargeHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen md:flex">
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col justify-between border-r border-slate-800 bg-slate-900 text-slate-300 shadow-xl transition-transform duration-300 md:relative md:translate-x-0">
            <div>
                <div class="flex items-center justify-between border-b border-slate-800 px-6 py-6">
                    <a href="{{ route('pengemudi.dashboard') }}" class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/10 text-xl text-emerald-300">⚡</span>
                        <span><strong class="block text-white">EVChargeHub</strong><small class="text-xs text-emerald-300">Portal Pengemudi</small></span>
                    </a>
                    <button @click="sidebarOpen = false" class="rounded-lg p-2 text-slate-400 hover:bg-slate-800 md:hidden" aria-label="Tutup menu">✕</button>
                </div>
                <nav class="space-y-1 px-4 py-5 text-sm font-medium" aria-label="Navigasi pengemudi">
                    <a href="{{ route('pengemudi.dashboard') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white">⌂ <span>Beranda</span></a>
                    <a href="{{ route('pengemudi.vehicle.edit') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white">🚘 <span>Kendaraan</span></a>
                    <a href="{{ route('pengemudi.riwayat') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white">▣ <span>Riwayat Pembayaran</span></a>
                    <a href="{{ route('pengemudi.support.index') }}" aria-current="page" class="flex items-center gap-3 rounded-xl border border-emerald-400/20 bg-emerald-400/10 px-4 py-3 text-emerald-300">✉ <span>Bantuan &amp; Chat</span></a>
                    <a href="{{ route('pengemudi.profile.edit') }}" class="flex items-center gap-3 rounded-xl px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white">♙ <span>Profil</span></a>
                </nav>
            </div>
            <div class="flex items-center justify-between border-t border-slate-800 bg-slate-950/40 p-4">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->nama }}</p>
                    <p class="text-xs text-slate-400">Pengemudi</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg p-2 text-slate-300 hover:bg-red-500/10 hover:text-red-300" aria-label="Keluar">⇥</button>
                </form>
            </div>
        </aside>

        <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-950/60 md:hidden" x-transition.opacity x-cloak></div>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            <header class="flex items-center gap-4 border-b border-slate-200 bg-white px-4 py-4 shadow-sm sm:px-6 lg:px-8">
                <button @click="sidebarOpen = true" class="rounded-xl border border-slate-200 p-2.5 text-slate-600 md:hidden" aria-label="Buka menu">☰</button>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 sm:text-2xl">Bantuan &amp; Chat</h1>
                    <p class="mt-1 text-sm text-slate-500">Kirim pertanyaan kepada operator dan lanjutkan percakapan di sini.</p>
                </div>
            </header>

            <main class="mx-auto grid w-full max-w-screen-2xl flex-1 gap-5 p-4 sm:p-6 lg:grid-cols-[0.85fr_1.15fr] lg:p-8">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h2 class="font-bold text-slate-900">Percakapan saya</h2>
                            <p class="mt-1 text-sm text-slate-500">Balasan operator akan muncul di sini.</p>
                        </div>
                        @if ($conversation)
                            <a href="{{ route('pengemudi.support.index') }}" class="text-sm font-semibold text-emerald-800 hover:underline">Pesan baru</a>
                        @endif
                    </div>

                    @if (session('status'))
                        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900" role="status">{{ session('status') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
                            Periksa kembali topik dan pesan Anda.
                        </div>
                    @endif

                    <div class="space-y-2">
                        @forelse ($conversations as $item)
                            <a href="{{ route('pengemudi.support.show', $item) }}"
                                @class([
                                    'block rounded-xl border p-4 transition hover:border-emerald-300 hover:bg-emerald-50/40',
                                    'border-emerald-300 bg-emerald-50/50' => $conversation?->id === $item->id,
                                    'border-slate-200' => $conversation?->id !== $item->id,
                                ])>
                                <span class="flex items-start justify-between gap-3">
                                    <span class="font-semibold text-slate-900">{{ $item->topic }}</span>
                                    <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                        {{ ['open' => 'Menunggu', 'in_progress' => 'Ditangani', 'closed' => 'Selesai'][$item->status] }}
                                    </span>
                                </span>
                                <span class="mt-2 block truncate text-sm text-slate-500">{{ $item->latestMessage?->body }}</span>
                                <span class="mt-2 block text-xs text-slate-400">{{ $item->updated_at->format('d M Y, H:i') }}</span>
                            </a>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center">
                                <p class="text-sm font-semibold text-slate-800">Belum ada percakapan</p>
                                <p class="mt-1 text-xs leading-5 text-slate-500">Gunakan formulir untuk menyampaikan pertanyaan atau kendala.</p>
                            </div>
                        @endforelse
                    </div>
                </section>

                @if ($conversation)
                    <section class="flex min-h-[560px] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
                            <div>
                                <h2 class="font-bold text-slate-900">{{ $conversation->topic }}</h2>
                                <p class="mt-1 text-xs text-slate-500">Dibuat {{ $conversation->created_at->format('d M Y, H:i') }}</p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                {{ ['open' => 'Menunggu operator', 'in_progress' => 'Sedang ditangani', 'closed' => 'Selesai'][$conversation->status] }}
                            </span>
                        </div>

                        <div class="flex-1 space-y-4 overflow-y-auto bg-slate-50/70 p-5 sm:p-6" aria-live="polite">
                            @foreach ($conversation->messages as $message)
                                @php($isDriver = $message->sender_id === auth()->id())
                                <div @class(['flex', 'justify-end' => $isDriver, 'justify-start' => ! $isDriver])>
                                    <div @class([
                                        'max-w-[85%] rounded-2xl px-4 py-3 shadow-sm',
                                        'rounded-br-md bg-emerald-700 text-white' => $isDriver,
                                        'rounded-bl-md border border-slate-200 bg-white text-slate-800' => ! $isDriver,
                                    ])>
                                        <p class="mb-1 text-[11px] font-semibold {{ $isDriver ? 'text-emerald-100' : 'text-slate-500' }}">{{ $isDriver ? 'Anda' : 'Operator' }}</p>
                                        <p class="whitespace-pre-wrap break-words text-sm leading-6">{{ $message->body }}</p>
                                        <p class="mt-2 text-right text-[10px] {{ $isDriver ? 'text-emerald-100' : 'text-slate-400' }}">{{ $message->created_at->format('d M, H:i') }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if ($conversation->status !== 'closed')
                            <form method="POST" action="{{ route('pengemudi.support.reply', $conversation) }}" class="border-t border-slate-100 p-4 sm:p-5">
                                @csrf
                                <label for="reply" class="sr-only">Tulis balasan</label>
                                <div class="flex items-end gap-3">
                                    <textarea id="reply" name="body" rows="2" required maxlength="2000" placeholder="Tulis pesan..."
                                        class="min-h-12 flex-1 resize-y rounded-xl border-slate-200 bg-slate-50 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">{{ old('body') }}</textarea>
                                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-800">Kirim</button>
                                </div>
                                <p class="mt-2 text-xs text-slate-400">Maksimal 2.000 karakter. Pesan akan tersimpan di percakapan ini.</p>
                            </form>
                        @else
                            <div class="border-t border-slate-100 bg-slate-50 p-4 text-center text-sm text-slate-600">Percakapan ini sudah ditutup.</div>
                        @endif
                    </section>
                @else
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <h2 class="font-bold text-slate-900">Mulai percakapan</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-500">Pilih topik dan jelaskan kendala Anda. Jangan kirim kata sandi atau informasi pembayaran sensitif.</p>
                        <form method="POST" action="{{ route('pengemudi.support.store') }}" class="mt-5 space-y-4">
                            @csrf
                            <div>
                                <label for="topic" class="mb-2 block text-sm font-semibold text-slate-700">Topik</label>
                                <select id="topic" name="topic" required class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:ring-emerald-600">
                                    <option value="">Pilih topik bantuan</option>
                                    @foreach ($topics as $topic)
                                        <option value="{{ $topic }}" @selected(old('topic') === $topic)>{{ $topic }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="body" class="mb-2 block text-sm font-semibold text-slate-700">Pesan</label>
                                <textarea id="body" name="body" rows="6" required minlength="5" maxlength="2000" placeholder="Ceritakan kendala Anda secara singkat..."
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 p-3 text-sm focus:border-emerald-600 focus:ring-emerald-600">{{ old('body') }}</textarea>
                                <p class="mt-1 text-xs text-slate-400">Maksimal 2.000 karakter.</p>
                            </div>
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-800">Kirim ke operator</button>
                        </form>
                        <p class="mt-4 rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-500">Operator akan membalas melalui halaman ini. Waktu balasan bergantung pada ketersediaan operator.</p>
                    </section>
                @endif
            </main>
        </div>
    </div>
</body>
</html>
