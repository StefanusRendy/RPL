<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $locationIds = $request->user()->assignedLocations()->pluck('locations.id_locations');
        $todayFailedPaymentIds = DB::table('payments as p')
            ->join('charging_sessions as s', 's.id_session', '=', 'p.id_session')
            ->join('chargers as c', 'c.id_charger', '=', 's.id_charger')
            ->whereIn('c.id_locations', $locationIds)
            ->whereIn('p.status', ['gagal', 'kadaluarsa'])
            ->whereDate('s.waktu_mulai', today())
            ->pluck('p.id_payment')
            ->map(fn (int $id): string => (string) $id)
            ->all();
        $reviewedFailedPaymentIds = array_map(
            'strval',
            $request->session()->get('operator.reviewed_failed_payment_ids', []),
        );
        $statusCounts = DB::table('chargers')
            ->whereIn('id_locations', $locationIds)
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('operator.dashboard', [
            'locationCount' => $locationIds->count(),
            'openLocationCount' => DB::table('locations')->whereIn('id_locations', $locationIds)->where('status', 'buka')->count(),
            'chargerCount' => DB::table('chargers')->whereIn('id_locations', $locationIds)->count(),
            'availableChargerCount' => (int) ($statusCounts['tersedia'] ?? 0),
            'inUseChargerCount' => (int) ($statusCounts['digunakan'] ?? 0),
            'faultyChargerCount' => DB::table('chargers')
                ->whereIn('id_locations', $locationIds)
                ->whereIn('status', ['rusak', 'maintenance'])
                ->count(),
            'activeSessionCount' => DB::table('charging_sessions as s')
                ->join('chargers as c', 'c.id_charger', '=', 's.id_charger')
                ->whereIn('c.id_locations', $locationIds)
                ->where('s.status', 'berlangsung')
                ->count(),
            'todaySessionCount' => DB::table('charging_sessions as s')
                ->join('chargers as c', 'c.id_charger', '=', 's.id_charger')
                ->whereIn('c.id_locations', $locationIds)
                ->whereDate('s.waktu_mulai', today())
                ->count(),
            'todayRevenue' => DB::table('payments as p')
                ->join('charging_sessions as s', 's.id_session', '=', 'p.id_session')
                ->join('chargers as c', 'c.id_charger', '=', 's.id_charger')
                ->whereIn('c.id_locations', $locationIds)
                ->where('p.status', 'berhasil')
                ->whereDate('p.waktu_pembayaran', today())
                ->sum('p.jumlah'),
            'todayFailedPayments' => count(array_diff($todayFailedPaymentIds, $reviewedFailedPaymentIds)),
            'faults' => DB::table('chargers as c')
                ->join('locations as l', 'l.id_locations', '=', 'c.id_locations')
                ->whereIn('c.id_locations', $locationIds)
                ->whereIn('c.status', ['rusak', 'maintenance'])
                ->orderByRaw("CASE WHEN c.status = 'rusak' THEN 0 ELSE 1 END")
                ->orderBy('c.updated_at', 'desc')
                ->limit(5)
                ->get(['c.kode_perangkat', 'c.tipe_konektor', 'c.status', 'c.updated_at', 'l.nama_lokasi']),
            'recentSessions' => DB::table('charging_sessions as s')
                ->join('users as u', 'u.id_user', '=', 's.id_user')
                ->join('chargers as c', 'c.id_charger', '=', 's.id_charger')
                ->join('locations as l', 'l.id_locations', '=', 'c.id_locations')
                ->whereIn('c.id_locations', $locationIds)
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
            'notifications' => $notifications,
            'unreadNotificationCount' => $unreadNotificationCount,
        ]);
    }
}
