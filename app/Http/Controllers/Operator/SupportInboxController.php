<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\SupportConversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupportInboxController extends Controller
{
    public function index(): View
    {
        return view('operator.bantuan', [
            'conversations' => $this->conversations(),
            'conversation' => null,
        ]);
    }

    public function show(SupportConversation $conversation): View
    {
        $conversation->load(['messages.sender', 'user']);

        return view('operator.bantuan', [
            'conversations' => $this->conversations(),
            'conversation' => $conversation,
        ]);
    }

    public function reply(Request $request, SupportConversation $conversation): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:2000'],
        ]);

        DB::transaction(function () use ($conversation, $validated) {
            $conversation = SupportConversation::query()
                ->lockForUpdate()
                ->findOrFail($conversation->getKey());

            abort_if($conversation->status === 'closed', 409, 'Percakapan ini sudah ditutup.');

            $conversation->messages()->create([
                'sender_id' => auth()->id(),
                'body' => $validated['body'],
            ]);

            if ($conversation->status === 'open') {
                $conversation->status = 'in_progress';
                $conversation->save();
            } else {
                $conversation->touch();
            }
        });

        return redirect()
            ->route('operator.support.show', $conversation)
            ->with('status', 'Balasan terkirim.');
    }

    public function updateStatus(Request $request, SupportConversation $conversation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,in_progress,closed'],
        ]);

        DB::transaction(function () use ($conversation, $validated) {
            $conversation = SupportConversation::query()
                ->lockForUpdate()
                ->findOrFail($conversation->getKey());
            $conversation->update(['status' => $validated['status']]);
        });

        return redirect()
            ->route('operator.support.show', $conversation)
            ->with('status', 'Status percakapan diperbarui.');
    }

    private function conversations()
    {
        return SupportConversation::query()
            ->with(['user', 'latestMessage'])
            ->latest('updated_at')
            ->get();
    }
}
