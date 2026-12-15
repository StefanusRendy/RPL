<?php

namespace App\Http\Controllers\Pengemudi;

use App\Http\Controllers\Controller;
use App\Models\ChargingSession;
use App\Models\Location;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $vehicle = Vehicle::query()->where('id_user', $user->id_user)->first();
        $activeSession = ChargingSession::query()
            ->where('id_user', $user->id_user)
            ->where('status', 'berlangsung')
            ->with(['charger.location'])
            ->first();
        $locations = Location::query()->with('chargers')->orderBy('nama_lokasi')->get();

        if ($locations->isEmpty()) {
            $stations = collect(config('spklu.stations'))
                ->map(fn (array $station): array => [
                    ...$station,
                    'distance' => 'Aktifkan lokasi',
                    'managed' => false,
                ])
                ->all();
        } else {
            $latestTariffDates = DB::table('tariffs')
                ->select('id_locations')
                ->selectRaw('MAX(periode_berlaku) as periode_berlaku')
                ->whereDate('periode_berlaku', '<=', today())
                ->whereIn('id_locations', $locations->pluck('id_locations'))
                ->groupBy('id_locations');
            $tariffs = DB::table('tariffs as t')
                ->joinSub($latestTariffDates, 'latest', function ($join) {
                    $join->on('latest.id_locations', '=', 't.id_locations')
                        ->on('latest.periode_berlaku', '=', 't.periode_berlaku');
                })
                ->get([
                    't.id_locations',
                    't.harga_per_kwh',
                    't.biaya_minimum',
                    't.biaya_parkir',
                ])
                ->keyBy('id_locations');

            $stations = $locations->map(function (Location $location) use ($tariffs): array {
                $tariff = $tariffs->get($location->id_locations);

                return [
                    'name' => $location->nama_lokasi,
                    'address' => $location->alamat,
                    'distance' => null,
                    'coords' => $location->latitude !== null && $location->longitude !== null
                        ? [(float) $location->latitude, (float) $location->longitude]
                        : null,
                    'managed' => true,
                    'location_id' => $location->id_locations,
                    'location_status' => $location->status,
                    'tariff' => $tariff ? [
                        'id' => $tariff->id_locations,
                        'rate' => (float) $tariff->harga_per_kwh,
                        'minimum' => (float) $tariff->biaya_minimum,
                        'parking' => (float) $tariff->biaya_parkir,
                    ] : null,
                    'ports' => $location->chargers->map(fn ($charger): array => [
                        'id' => $charger->id_charger,
                        'name' => $charger->kode_perangkat,
                        'connector' => $charger->tipe_konektor,
                        'power_kw' => (float) $charger->daya_kw,
                        'status' => $charger->status,
                    ])->values()->all(),
                ];
            })->values()->all();
        }

        $compatibleConnectors = $vehicle
            ? config('spklu.compatibility.'.$vehicle->tipe_konektor, [$vehicle->tipe_konektor])
            : [];
        $activeSessionData = $activeSession ? [
            'session_id' => $activeSession->id_session,
            'station' => $activeSession->charger->location->nama_lokasi,
            'charger_id' => $activeSession->id_charger,
            'charger' => $activeSession->charger->kode_perangkat,
            'connector' => $activeSession->charger->tipe_konektor,
            'power_kw' => (float) $activeSession->charger->daya_kw,
            'target_energy_kwh' => (float) $activeSession->target_energi_kwh,
        ] : null;

        return view('Pengemudi.dashboard', compact('vehicle', 'stations', 'compatibleConnectors', 'activeSessionData'));
    }
}
