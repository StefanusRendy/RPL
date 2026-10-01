<?php

namespace App\Http\Controllers;

use App\Models\ChargingStation;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        return view('dashboard', [
            'vehicle' => $user->vehicles()->latest()->first(),
            'stations' => ChargingStation::with('ports')->get(),
            'activeSession' => $user->chargingSessions()
                ->with(['station', 'port', 'vehicle'])
                ->where('status', 'active')
                ->latest()
                ->first(),
        ]);
    }
}
