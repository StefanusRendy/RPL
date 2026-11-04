<?php

namespace App\Http\Controllers;

use App\Models\ChargingStation;
use App\Models\ChargingPort;
use App\Models\ChargingSession;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();

        // Tracking is limited to vehicles owned by the signed-in driver.
        $trackingPlate = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $request->query('plate_number', '')));
        $trackingVehicle = null;
        $trackingSessions = collect();

        if ($trackingPlate !== '') {
            $trackingVehicle = $user->vehicles()->get()->first(function ($vehicle) use ($trackingPlate) {
                $storedPlate = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $vehicle->plate_number));

                return $storedPlate === $trackingPlate;
            });

            if ($trackingVehicle) {
                $trackingSessions = $trackingVehicle->chargingSessions()
                    ->with(['station', 'port', 'payment'])
                    ->latest()
                    ->take(10)
                    ->get();
            }
        }

        $activeSession = $user->chargingSessions()
                ->with(['station', 'port', 'vehicle'])
                ->where('status', 'active')
                ->latest()
                ->first();

        $stations = ChargingStation::with('ports')->orderBy('name')->get();
        $stationData = $stations->map(fn (ChargingStation $station) => [
            'id' => $station->id,
            'name' => $station->name,
            'address' => $station->address,
            'lat' => $station->latitude,
            'lng' => $station->longitude,
            'rating' => $station->rating,
            'price' => $station->price_per_kwh,
            'totalPorts' => $station->ports->count(),
            'availablePorts' => $station->ports->where('status', 'available')->count(),
            'ports' => $station->ports->map(fn (ChargingPort $port) => [
                'id' => $port->id,
                'name' => $port->name,
                'type' => $port->type,
                'power' => $port->power,
                'status' => $port->status,
            ])->values(),
        ])->values();

        return view('dashboard', [
            'vehicle' => $user->vehicles()->latest()->first(),
            'trackingPlate' => $request->query('plate_number', ''),
            'trackingVehicle' => $trackingVehicle,
            'trackingSessions' => $trackingSessions,
            'stations' => $stations,
            'stationData' => $stationData,
            'activeSession' => $activeSession,
            'recentSessions' => $user->chargingSessions()->with(['station', 'port', 'payment'])->latest()->take(10)->get(),
            'wallet' => $user->wallet()->firstOrCreate([], ['balance' => 0]),
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate(['charging_port_id' => ['required', 'integer', 'exists:charging_ports,id']]);
        $user = $request->user();

        if ($user->chargingSessions()->where('status', 'active')->exists()) {
            return back()->with('error', 'Kamu masih memiliki sesi charging yang aktif.');
        }

        $vehicle = $user->vehicles()->latest()->first();
        if (! $vehicle) {
            return back()->with('error', 'Tambahkan kendaraan terlebih dahulu sebelum memulai charging.');
        }
        if ($vehicle->battery_percent >= 100) {
            return back()->with('error', 'Baterai kendaraan sudah penuh.');
        }

        $session = DB::transaction(function () use ($data, $user, $vehicle) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($lockedUser->chargingSessions()->where('status', 'active')->exists()) {
                throw ValidationException::withMessages(['charging_port_id' => 'Kamu sudah memiliki sesi charging aktif.']);
            }

            $port = ChargingPort::query()->lockForUpdate()->findOrFail($data['charging_port_id']);
            if ($port->status !== 'available') {
                throw ValidationException::withMessages(['charging_port_id' => 'Port tersebut sudah tidak tersedia.']);
            }

            preg_match('/[A-Z0-9]+/i', $vehicle->compatible_port, $vehicleConnector);
            preg_match('/[A-Z0-9]+/i', $port->type, $portConnector);
            if (isset($vehicleConnector[0], $portConnector[0]) && strtoupper($vehicleConnector[0]) !== strtoupper($portConnector[0])) {
                throw ValidationException::withMessages(['charging_port_id' => 'Tipe konektor port tidak cocok dengan kendaraan.']);
            }

            $port->update(['status' => 'occupied']);

            return ChargingSession::create([
                'user_id' => $user->id,
                'vehicle_id' => $vehicle->id,
                'charging_station_id' => $port->charging_station_id,
                'charging_port_id' => $port->id,
                'started_at' => now(),
                'energy_kwh' => 0,
                'total_cost' => 0,
                'status' => 'active',
            ]);
        });

        return redirect()->route('dashboard')->with('success', 'Sesi charging dimulai.')
            ->with('active_session_id', $session->id);
    }

    public function stop(Request $request, ChargingSession $session): RedirectResponse
    {
        abort_unless($session->user_id === $request->user()->id, 404);

        DB::transaction(function () use ($session) {
            $session = ChargingSession::query()->lockForUpdate()->with(['port', 'station', 'vehicle'])->findOrFail($session->id);
            if ($session->status !== 'active') {
                throw ValidationException::withMessages(['session' => 'Sesi ini sudah dihentikan.']);
            }

            preg_match('/([0-9]+(?:\\.[0-9]+)?)/', $session->port->power, $matches);
            $powerKw = isset($matches[1]) ? (float) $matches[1] : 0;
            $capacity = max(1, (float) $session->vehicle->battery_capacity_kwh);
            $remainingKwh = $capacity * (100 - $session->vehicle->battery_percent) / 100;
            $elapsedSeconds = max(1, $session->started_at->diffInSeconds(now()));
            $energy = min($remainingKwh, $powerKw * $elapsedSeconds / 3600);
            $energy = round($energy, 2);
            $electricityCost = (int) round($energy * $session->station->price_per_kwh);
            $serviceFee = 2500;

            $session->update([
                'ended_at' => now(),
                'energy_kwh' => $energy,
                'total_cost' => $electricityCost + $serviceFee,
                'status' => 'completed',
            ]);
            $session->vehicle->update([
                'battery_percent' => min(100, $session->vehicle->battery_percent + (int) round($energy / $capacity * 100)),
                'range_km' => (int) round(($session->vehicle->battery_percent + ($energy / $capacity * 100)) / 100 * 480),
            ]);
            $session->port->update(['status' => 'available']);
        });

        return redirect()->route('dashboard')->with('success', 'Sesi dihentikan. Rincian tagihan tersedia di dashboard.');
    }

    public function pay(Request $request, ChargingSession $session): RedirectResponse
    {
        abort_unless($session->user_id === $request->user()->id, 404);
        $data = $request->validate(['method' => ['required', 'in:qris,virtual_account,card,wallet']]);
        $result = DB::transaction(function () use ($request, $session, $data) {
            $lockedSession = ChargingSession::query()->lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== 'completed') {
                return 'not_completed';
            }

            if ($lockedSession->payment()->where('status', 'paid')->exists()) {
                return 'already_paid';
            }

            if ($data['method'] === 'wallet') {
                $wallet = $request->user()->wallet()->firstOrCreate([], ['balance' => 0]);
                $wallet = Wallet::query()->lockForUpdate()->findOrFail($wallet->id);

                if ($wallet->balance < $lockedSession->total_cost) {
                    return 'insufficient_balance';
                }

                $newBalance = $wallet->balance - $lockedSession->total_cost;
                $wallet->update(['balance' => $newBalance]);
                $wallet->transactions()->create([
                    'charging_session_id' => $lockedSession->id,
                    'type' => 'charging_payment',
                    'amount' => $lockedSession->total_cost,
                    'balance_after' => $newBalance,
                    'description' => 'Pembayaran charging · '.$lockedSession->id,
                ]);
            }

            $lockedSession->payment()->updateOrCreate([], [
                'method' => $data['method'],
                'amount' => $lockedSession->total_cost,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            return 'paid';
        });

        return match ($result) {
            'not_completed' => back()->with('error', 'Pembayaran hanya tersedia untuk sesi yang sudah selesai.'),
            'already_paid' => back()->with('error', 'Tagihan sesi ini sudah dibayar.'),
            'insufficient_balance' => back()->with('error', 'Saldo dompet digital tidak cukup. Silakan isi saldo terlebih dahulu.'),
            default => redirect()->route('dashboard')->with('success', $data['method'] === 'wallet'
                ? 'Pembayaran berhasil. Saldo dompet digital telah diperbarui.'
                : 'Pembayaran demo berhasil dicatat. Integrasi gateway pembayaran belum digunakan.'),
        };
    }
}
