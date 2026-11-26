<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $statusCounts = DB::table('chargers')
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('operator.dashboard', [
            'locationCount' => DB::table('locations')->count(),
            'openLocationCount' => DB::table('locations')->where('status', 'buka')->count(),
            'chargerCount' => DB::table('chargers')->count(),
            'availableChargerCount' => (int) ($statusCounts['tersedia'] ?? 0),
            'inUseChargerCount' => (int) ($statusCounts['digunakan'] ?? 0),
            'faultyChargerCount' => DB::table('chargers')->whereIn('status', ['rusak', 'maintenance'])->count(),
            'activeSessionCount' => DB::table('charging_sessions')->where('status', 'berlangsung')->count(),
            'todaySessionCount' => DB::table('charging_sessions')->whereDate('waktu_mulai', today())->count(),
            'todayRevenue' => DB::table('payments')
                ->where('status', 'berhasil')
                ->whereDate('waktu_pembayaran', today())
                ->sum('jumlah'),
            'todayFailedPayments' => DB::table('payments as p')
                ->join('charging_sessions as s', 's.id_session', '=', 'p.id_session')
                ->whereIn('p.status', ['gagal', 'kadaluarsa'])
                ->whereDate('s.waktu_mulai', today())
                ->count(),
            'faults' => DB::table('chargers as c')
                ->join('locations as l', 'l.id_locations', '=', 'c.id_locations')
                ->whereIn('c.status', ['rusak', 'maintenance'])
                ->orderByRaw("CASE WHEN c.status = 'rusak' THEN 0 ELSE 1 END")
                ->orderBy('c.updated_at', 'desc')
                ->limit(5)
                ->get(['c.kode_perangkat', 'c.tipe_konektor', 'c.status', 'c.updated_at', 'l.nama_lokasi']),
            'recentSessions' => DB::table('charging_sessions as s')
                ->join('users as u', 'u.id_user', '=', 's.id_user')
                ->join('chargers as c', 'c.id_charger', '=', 's.id_charger')
                ->join('locations as l', 'l.id_locations', '=', 'c.id_locations')
                ->orderByDesc('s.waktu_mulai')
                ->limit(5)
                ->get([
                    's.id_session',
                    's.waktu_mulai',
                    's.energi_kwh',
                    's.total_biaya',
                    's.status as status_sesi',
                    'u.nama as nama_pengemudi',
                    'c.kode_perangkat',
                    'l.nama_lokasi',
                ]),
        ]);
    }
}
