@php($unreadNotificationCount = Auth::user()->unreadNotifications()->count())

<a href="{{ route('notifications.index') }}"
    data-notification-button
    aria-label="Buka notifikasi"
    class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-emerald-800">
    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0"/>
    </svg>
    <span>Notifikasi</span>
    @if ($unreadNotificationCount > 0)
        <span class="rounded-full bg-red-500 px-2 py-0.5 text-[10px] font-bold text-white">{{ $unreadNotificationCount }}</span>
    @endif
</a>
