@extends('operator.layout')

@section('title', 'Bantuan & chat')
@section('page-title', 'Bantuan & chat')
@section('page-description', 'Tinjau laporan dan balas pesan dari Pengemudi.')

@section('content')
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">Pesan belum terkirim. Periksa kembali isi balasan.</div>
    @endif
    <div class="grid min-h-[620px] gap-5 lg:grid-cols-[0.8fr_1.2fr]">
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4">
                <h2 class="font-bold text-slate-900">Kotak masuk</h2>
                <p class="mt-1 text-xs text-slate-500">{{ $conversations->count() }} percakapan</p>
            </div>
            <div class="space-y-2">
                @forelse ($conversations as $item)
                    <a href="{{ route('operator.support.show', $item) }}"
                        @class([
                            'block rounded-xl border p-4 transition hover:border-emerald-300 hover:bg-emerald-50/40',
                            'border-emerald-300 bg-emerald-50/50' => $conversation?->id === $item->id,
                            'border-slate-200' => $conversation?->id !== $item->id,
                        ])>
                        <span class="flex items-start justify-between gap-3">
                            <span class="font-semibold text-slate-900">{{ $item->user->nama }}</span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">{{ ['open' => 'Baru', 'in_progress' => 'Ditangani', 'closed' => 'Selesai'][$item->status] }}</span>
                        </span>
                        <span class="mt-1 block text-xs font-medium text-emerald-800">{{ $item->topic }}</span>
                        <span class="mt-2 block truncate text-sm text-slate-500">{{ $item->latestMessage?->body }}</span>
                        <span class="mt-2 block text-xs text-slate-400">{{ $item->updated_at->format('d M Y, H:i') }}</span>
                    </a>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">Belum ada pesan dari pengemudi.</div>
                @endforelse
            </div>
        </section>

        @if ($conversation)
            <section class="flex min-h-[620px] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 class="font-bold text-slate-900">{{ $conversation->topic }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $conversation->user->nama }} · {{ $conversation->user->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('operator.support.status', $conversation) }}" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <label for="status" class="sr-only">Status percakapan</label>
                        <select id="status" name="status" class="rounded-lg border-slate-200 py-2 text-xs focus:border-emerald-600 focus:ring-emerald-600">
                            <option value="open" @selected($conversation->status === 'open')>Baru</option>
                            <option value="in_progress" @selected($conversation->status === 'in_progress')>Ditangani</option>
                            <option value="closed" @selected($conversation->status === 'closed')>Selesai</option>
                        </select>
                        <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Simpan</button>
                    </form>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto bg-slate-50/70 p-5 sm:p-6" aria-live="polite">
                    @foreach ($conversation->messages as $message)
                        @php($isOperator = $message->sender_id === auth()->id())
                        <div @class(['flex', 'justify-end' => $isOperator, 'justify-start' => ! $isOperator])>
                            <div @class([
                                'max-w-[85%] rounded-2xl px-4 py-3 shadow-sm',
                                'rounded-br-md bg-emerald-700 text-white' => $isOperator,
                                'rounded-bl-md border border-slate-200 bg-white text-slate-800' => ! $isOperator,
                            ])>
                                <p class="mb-1 text-[11px] font-semibold {{ $isOperator ? 'text-emerald-100' : 'text-slate-500' }}">{{ $isOperator ? 'Anda · Operator' : 'Pengemudi' }}</p>
                                <p class="whitespace-pre-wrap break-words text-sm leading-6">{{ $message->body }}</p>
                                <p class="mt-2 text-right text-[10px] {{ $isOperator ? 'text-emerald-100' : 'text-slate-400' }}">{{ $message->created_at->format('d M, H:i') }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($conversation->status !== 'closed')
                    <form method="POST" action="{{ route('operator.support.reply', $conversation) }}" class="border-t border-slate-100 p-4 sm:p-5">
                        @csrf
                        <label for="reply" class="sr-only">Tulis balasan untuk pengemudi</label>
                        <div class="flex items-end gap-3">
                            <textarea id="reply" name="body" rows="2" required maxlength="2000" placeholder="Tulis balasan..." class="min-h-12 flex-1 resize-y rounded-xl border-slate-200 bg-slate-50 text-sm focus:border-emerald-600 focus:bg-white focus:ring-emerald-600">{{ old('body') }}</textarea>
                            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-800">Kirim balasan</button>
                        </div>
                    </form>
                @else
                    <div class="border-t border-slate-100 bg-slate-50 p-4 text-center text-sm text-slate-600">Percakapan ditutup. Ubah status untuk membalas kembali.</div>
                @endif
            </section>
        @else
            <section class="flex min-h-[500px] items-center justify-center rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                <div>
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-2xl text-emerald-800">✉</span>
                    <h2 class="mt-4 font-bold text-slate-900">Pilih percakapan</h2>
                    <p class="mt-1 max-w-sm text-sm leading-6 text-slate-500">Pilih pesan di kotak masuk untuk membaca dan membalas Pengemudi.</p>
                </div>
            </section>
        @endif
    </div>
@endsection
