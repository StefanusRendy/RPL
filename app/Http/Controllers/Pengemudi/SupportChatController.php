<?php

namespace App\Http\Controllers\Pengemudi;

use App\Http\Controllers\Controller;
use App\Models\SupportConversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupportChatController extends Controller
{
    private const TOPICS = [
        'Charger dan stasiun',
        'Sesi pengisian',
        'Pembayaran',
        'Akun dan kendaraan',
        'Lainnya',
    ];

    public function index(): View
    {
        $conversations = SupportConversation::query()
            ->where('id_user', auth()->id())
            ->with('latestMessage')
            ->latest('updated_at')
            ->get();

        return view('Pengemudi.bantuan', [
            'conversations' => $conversations,
            'conversation' => null,
            'topics' => self::TOPICS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'topic' => ['required', 'string', 'in:'.implode(',', self::TOPICS)],
            'body' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $conversation = DB::transaction(function () use ($validated) {
            $conversation = SupportConversation::create([
                'id_user' => auth()->id(),
                'topic' => $validated['topic'],
                'status' => 'open',
            ]);

            $conversation->messages()->create([
                'sender_id' => auth()->id(),
                'body' => $validated['body'],
            ]);

            return $conversation;
        });

        return redirect()
            ->route('pengemudi.support.show', $conversation)
            ->with('status', 'Pesan terkirim. Balasan operator akan muncul di percakapan ini.');
    }

    public function show(SupportConversation $conversation): View
    {
        abort_unless($conversation->id_user === auth()->id(), 404);

        $conversation->load(['messages.sender', 'user']);

        return view('Pengemudi.bantuan', [
            'conversations' => SupportConversation::query()
                ->where('id_user', auth()->id())
                ->with('latestMessage')
                ->latest('updated_at')
                ->get(),
            'conversation' => $conversation,
            'topics' => self::TOPICS,
        ]);
    }

    public function reply(Request $request, SupportConversation $conversation): RedirectResponse
    {
        abort_unless($conversation->id_user === auth()->id(), 404);

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:2000'],
        ]);

        DB::transaction(function () use ($conversation, $validated) {
            $conversation = SupportConversation::query()
                ->lockForUpdate()
                ->findOrFail($conversation->getKey());

            abort_unless($conversation->id_user === auth()->id(), 404);
            abort_if($conversation->status === 'closed', 409, 'Percakapan ini sudah ditutup.');

            $conversation->messages()->create([
                'sender_id' => auth()->id(),
                'body' => $validated['body'],
            ]);

            $conversation->touch();
        });

        return redirect()
            ->route('pengemudi.support.show', $conversation)
            ->with('status', 'Pesan terkirim.');
    }
}
