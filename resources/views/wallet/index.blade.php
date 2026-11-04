<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="flex items-center gap-2 text-xl font-bold leading-tight text-gray-900">
                    <span class="text-emerald-500">⚡</span> EVChargeHub
                </h2>
                <p class="mt-1 text-xs text-gray-500">Dompet Digital Pengemudi</p>
            </div>
            <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">← Kembali ke Dashboard</a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-gray-800 bg-gray-900 text-white shadow-xl">
            <div class="grid gap-6 p-6 sm:p-8 md:grid-cols-[1.2fr_0.8fr] md:items-center">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-xs font-bold text-emerald-300">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span> Dompet Pengemudi
                    </span>
                    <p class="mt-5 text-sm font-medium text-gray-400">Saldo tersedia</p>
                    <h1 class="mt-1 text-3xl font-black tracking-tight sm:text-4xl">Rp {{ number_format($wallet->balance, 0, ',', '.') }}</h1>
                    <p class="mt-3 max-w-lg text-sm text-gray-400">Gunakan saldo untuk membayar tagihan charging. Isi saldo di halaman ini tercatat sebagai simulasi lokal.</p>
                </div>

                <form method="POST" action="{{ route('wallet.top-up') }}" class="rounded-xl border border-gray-700 bg-gray-800/80 p-4 sm:p-5">
                    @csrf
                    <label for="amount" class="block text-sm font-bold text-white">Isi saldo simulasi</label>
                    <p class="mt-1 text-xs text-gray-400">Minimal Rp 10.000 · Maksimal Rp 1.000.000 per transaksi</p>
                    <div class="mt-4 flex gap-2">
                        <span class="inline-flex items-center rounded-lg border border-gray-600 bg-gray-900 px-3 text-sm font-bold text-gray-400">Rp</span>
                        <input id="amount" name="amount" type="number" min="10000" max="1000000" step="1000" value="{{ old('amount', 50000) }}" required class="min-w-0 flex-1 rounded-lg border-gray-600 bg-gray-900 text-sm font-semibold text-white placeholder-gray-500 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>
                    <button type="submit" class="mt-3 w-full rounded-lg bg-emerald-500 px-4 py-3 text-sm font-bold text-white shadow transition hover:bg-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2 focus:ring-offset-gray-800">
                        + Tambah Saldo
                    </button>
                    <p class="mt-3 text-center text-[11px] text-gray-500">Demo lokal — tidak ada uang sungguhan yang diproses.</p>
                </form>
            </div>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-lg sm:p-6">
            <div class="mb-5 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Riwayat Transaksi</h2>
                    <p class="text-xs text-gray-500">Catatan isi saldo dan pembayaran charging</p>
                </div>
                <span class="text-xs font-semibold text-gray-500">{{ $transactions->total() }} transaksi</span>
            </div>

            <div class="space-y-3">
                @forelse ($transactions as $transaction)
                    @php($isTopUp = $transaction->type === 'top_up')
                    <article class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $isTopUp ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                <span class="text-lg">{{ $isTopUp ? '↙' : '⚡' }}</span>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-gray-900">{{ $transaction->description }}</p>
                                <p class="mt-0.5 text-xs text-gray-500">{{ $transaction->created_at->format('d M Y, H:i') }} · Saldo setelah transaksi Rp {{ number_format($transaction->balance_after, 0, ',', '.') }}</p>
                            </div>
                        </div>
                        <p class="text-sm font-black {{ $isTopUp ? 'text-emerald-700' : 'text-gray-900' }}">
                            {{ $isTopUp ? '+' : '−' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                        </p>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-4 py-10 text-center">
                        <div class="text-3xl">🧾</div>
                        <p class="mt-2 text-sm font-semibold text-gray-700">Belum ada transaksi</p>
                        <p class="mt-1 text-xs text-gray-500">Transaksi isi saldo atau pembayaran charging akan muncul di sini.</p>
                    </div>
                @endforelse
            </div>

            @if ($transactions->hasPages())
                <div class="mt-5">{{ $transactions->links() }}</div>
            @endif
        </section>
    </div>
</x-app-layout>
