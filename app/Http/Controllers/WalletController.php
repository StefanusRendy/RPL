<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request): View
    {
        $wallet = $request->user()->wallet()->firstOrCreate([], ['balance' => 0]);

        return view('wallet.index', [
            'wallet' => $wallet,
            'transactions' => $wallet->transactions()->latest()->paginate(10),
        ]);
    }

    public function topUp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:1000000'],
        ], [
            'amount.min' => 'Minimal isi saldo adalah Rp 10.000.',
            'amount.max' => 'Maksimal isi saldo sekali transaksi adalah Rp 1.000.000.',
        ]);

        DB::transaction(function () use ($request, $data) {
            $wallet = $request->user()->wallet()->firstOrCreate([], ['balance' => 0]);
            $wallet = Wallet::query()->lockForUpdate()->findOrFail($wallet->id);
            $newBalance = $wallet->balance + (int) $data['amount'];

            $wallet->update(['balance' => $newBalance]);
            $wallet->transactions()->create([
                'type' => 'top_up',
                'amount' => $data['amount'],
                'balance_after' => $newBalance,
                'description' => 'Isi saldo (simulasi lokal)',
            ]);
        });

        return redirect()->route('wallet.index')->with('success', 'Saldo berhasil ditambahkan pada simulasi lokal.');
    }
}
