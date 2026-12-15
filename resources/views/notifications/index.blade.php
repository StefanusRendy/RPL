<div>
    <!-- Walk as if you are kissing the Earth with your feet. - Thich Nhat Hanh -->
</div>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi - EVChargeHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <main class="mx-auto max-w-3xl space-y-6 p-4 sm:p-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-emerald-700">EVChargeHub</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Notifikasi</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $unreadCount }} notifikasi belum dibaca</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route($dashboardRoute) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-100">Kembali</a>
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="inline-flex min-h-10 items-center rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800">Tandai semua dibaca</button>
                    </form>
                @endif
            </div>
        </header>

        <section class="space-y-3">
            @forelse ($notifications as $notification)
                <article @class([
                    'rounded-2xl border bg-white p-5 shadow-sm',
                    'border-emerald-200' => is_null($notification->read_at),
                    'border-slate-200' => ! is_null($notification->read_at),
                ])>
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-bold text-slate-900">{{ $notification->data['title'] ?? 'Pemberitahuan' }}</h2>
                                @if (is_null($notification->read_at))
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">Baru</span>
                                @endif
                            </div>
                            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
                            <p class="mt-3 text-xs text-slate-400">{{ $notification->created_at?->format('d M Y · H:i') }}</p>
                        </div>
                        @if (is_null($notification->read_at))
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="shrink-0 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Tandai dibaca</button>
                            </form>
                        @else
                            <span class="shrink-0 text-xs font-medium text-slate-400">Sudah dibaca</span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center">
                    <p class="font-semibold text-slate-800">Belum ada notifikasi</p>
                    <p class="mt-1 text-sm text-slate-500">Pemberitahuan sesi dan pembayaran akan muncul di sini.</p>
                </div>
            @endforelse
        </section>

        @if ($notifications->hasPages())
            <div>{{ $notifications->links() }}</div>
        @endif
    </main>
</body>
</html>
