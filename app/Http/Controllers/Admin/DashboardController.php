<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChargingSession;
use App\Models\Charger;
use App\Models\Location;
use App\Models\Payment;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'operatorCount' => User::query()->where('peran', 'operator')->count(),
            'activeOperatorCount' => User::query()
                ->where('peran', 'operator')
                ->where('status_akun', 'aktif')
                ->count(),
            'locationCount' => Location::query()->count(),
            'chargerIssueCount' => Charger::query()
                ->whereIn('status', ['rusak', 'maintenance'])
                ->count(),
            'activeSessionCount' => ChargingSession::query()
                ->where('status', 'berlangsung')
                ->count(),
            'recordedRevenue' => Payment::query()
                ->where('status', 'berhasil')
                ->sum('jumlah'),
            'recentOperators' => User::query()
                ->where('peran', 'operator')
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
