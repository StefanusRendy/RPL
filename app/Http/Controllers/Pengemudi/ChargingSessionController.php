<?php

namespace App\Http\Controllers\Pengemudi;

use App\Http\Controllers\Controller;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Tariff;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\ChargingStatusNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChargingSessionController extends Controller
{
    private const SIMULATION_DURATION_SECONDS = 20;

    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'charger_id' => ['required', 'integer', 'exists:chargers,id_charger'],
            'target_energy_kwh' => ['required', 'numeric', 'between:0.5,100'],
        ]);

        [$session, $operators] = DB::transaction(function () use ($request, $validated): array {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id_user);

            if ($user->chargingSessions()->where('status', 'berlangsung')->exists()) {
                throw ValidationException::withMessages([
                    'charger_id' => 'Selesaikan sesi pengisian yang sedang berlangsung terlebih dahulu.',
                ]);
            }

            $vehicle = Vehicle::query()->where('id_user', $user->id_user)->first();
            if (! $vehicle) {
                throw ValidationException::withMessages([
                    'charger_id' => 'Tambahkan kendaraan sebelum memulai sesi pengisian.',
                ]);
            }

            $charger = Charger::query()
                ->with('location')
                ->lockForUpdate()
                ->findOrFail($validated['charger_id']);

            if ($charger->status !== 'tersedia') {
                throw ValidationException::withMessages([
                    'charger_id' => 'Port sudah tidak tersedia. Pilih port lain.',
                ]);
            }

            if ($charger->location->status !== 'buka') {
                throw ValidationException::withMessages([
                    'charger_id' => 'Lokasi ini sedang tidak beroperasi.',
                ]);
            }

            $compatibleConnectors = config('spklu.compatibility.'.$vehicle->tipe_konektor, [$vehicle->tipe_konektor]);
            if (! in_array($charger->tipe_konektor, $compatibleConnectors, true)) {
                throw ValidationException::withMessages([
                    'charger_id' => 'Tipe konektor charger tidak sesuai dengan kendaraan Anda.',
                ]);
            }

            $tariff = Tariff::query()
                ->where('id_locations', $charger->id_locations)
                ->whereDate('periode_berlaku', '<=', today())
                ->orderByDesc('periode_berlaku')
                ->first();

            if (! $tariff) {
                throw ValidationException::withMessages([
                    'charger_id' => 'Tarif aktif untuk lokasi ini belum ditetapkan.',
                ]);
            }

            $session = $user->chargingSessions()->create([
                'id_charger' => $charger->id_charger,
                'id_vehicle' => $vehicle->id_vehicle,
                'id_tariff' => $tariff->id_tariff,
                'waktu_mulai' => now(),
                'energi_kwh' => 0,
                'target_energi_kwh' => $validated['target_energy_kwh'],
                'total_biaya' => 0,
                'status' => 'berlangsung',
            ]);

            $charger->update(['status' => 'digunakan']);

            $operators = $charger->location->operators()
                ->where('peran', 'operator')
                ->where('status_akun', 'aktif')
                ->get();

            return [$session->load(['charger.location', 'tariff']), $operators];
        });

        $request->user()->notify(new ChargingStatusNotification(
            'charging.started',
            'Sesi pengisian dimulai',
            'Pengisian dimulai di '.$session->charger->location->nama_lokasi.'.',
            route('pengemudi.dashboard'),
        ));

        foreach ($operators as $operator) {
            $operator->notify(new ChargingStatusNotification(
                'charging.started',
                'Sesi pengisian baru',
                'Pengemudi memulai sesi pengisian di '.$session->charger->location->nama_lokasi.'.',
                route('operator.dashboard'),
            ));
        }

        return response()->json([
            'session_id' => $session->id_session,
            'station' => $session->charger->location->nama_lokasi,
            'charger' => $session->charger->kode_perangkat,
            'power_kw' => (float) $session->charger->daya_kw,
            ...$this->progressData($session),
        ], 201);
    }

    public function progress(Request $request, int $session): JsonResponse
    {
        $progress = DB::transaction(function () use ($request, $session): array {
            $record = $request->user()->chargingSessions()
                ->with(['charger', 'tariff'])
                ->lockForUpdate()
                ->findOrFail($session);

            if ($record->status !== 'berlangsung') {
                abort(404);
            }

            return $this->progressData($record);
        });

        return response()->json($progress);
    }

    public function stop(Request $request, int $session): JsonResponse|RedirectResponse
    {
        $checkout = DB::transaction(function () use ($request, $session): array {
            $record = $request->user()->chargingSessions()
                ->with(['charger.location', 'tariff'])
                ->lockForUpdate()
                ->findOrFail($session);

            if ($record->status !== 'berlangsung') {
                throw ValidationException::withMessages([
                    'session' => 'Sesi ini sudah selesai atau tidak dapat dihentikan.',
                ]);
            }

            $progress = $this->progressData($record);
            $completedAt = now();
            $record->update([
                'waktu_selesai' => $completedAt,
                'energi_kwh' => $progress['energy_kwh'],
                'total_biaya' => $progress['amount'],
                'status' => 'selesai',
            ]);

            if ($record->charger->status === 'digunakan') {
                $record->charger->update(['status' => 'tersedia']);
            }

            return [
                'invoice' => 'EVCH-'.str_pad((string) $record->id_session, 8, '0', STR_PAD_LEFT),
                'station' => $record->charger->location->nama_lokasi,
                'charger' => $record->charger->kode_perangkat,
                'completed_at' => $completedAt->toIso8601String(),
                'duration_minutes' => (int) ceil($record->waktu_mulai->diffInSeconds($completedAt) / 60),
                'energy_kwh' => $progress['energy_kwh'],
                'tariff' => (float) $record->tariff->harga_per_kwh,
                'energy_cost' => $progress['energy_cost'],
                'minimum_adjustment' => $progress['minimum_adjustment'],
                'parking_fee' => $progress['parking_fee'],
                'amount' => $progress['amount'],
                'managed_station' => true,
                'session_id' => $record->id_session,
                'location_id' => $record->charger->id_locations,
                'charger_id' => $record->id_charger,
                'tariff_id' => $record->id_tariff,
                'vehicle_id' => $record->id_vehicle,
            ];
        });

        $request->session()->put('pengemudi.checkout', $checkout);
        $request->user()->notify(new ChargingStatusNotification(
            'charging.completed',
            'Sesi pengisian selesai',
            'Sesi selesai. Tagihan siap diperiksa.',
            route('pengemudi.payment'),
        ));

        if ($request->expectsJson()) {
            return response()->json(['redirect_url' => route('pengemudi.payment')]);
        }

        return redirect()->route('pengemudi.payment');
    }

    private function progressData(ChargingSession $session): array
    {
        $elapsedSeconds = max(0, $session->waktu_mulai->diffInSeconds(now()));
        $targetEnergy = (float) $session->target_energi_kwh;
        $progress = min(1, $elapsedSeconds / self::SIMULATION_DURATION_SECONDS);
        $progressPercent = round($progress * 100, 1);
        $energy = round($targetEnergy * $progress, 2);
        $secondsRemaining = (int) ceil((1 - $progress) * self::SIMULATION_DURATION_SECONDS);
        $energyCost = round($energy * (float) $session->tariff->harga_per_kwh, 2);
        $minimumAdjustment = max(0, (float) $session->tariff->biaya_minimum - $energyCost);
        $parkingFee = (float) $session->tariff->biaya_parkir;
        $amount = round($energyCost + $minimumAdjustment + $parkingFee, 2);

        if (
            (float) $session->energi_kwh !== $energy
            || (float) $session->total_biaya !== $amount
        ) {
            $session->update([
                'energi_kwh' => $energy,
                'total_biaya' => $amount,
            ]);
        }

        return [
            'target_energy_kwh' => $targetEnergy,
            'energy_kwh' => $energy,
            'progress_percent' => $progressPercent,
            'estimated_seconds_remaining' => $secondsRemaining,
            'energy_cost' => $energyCost,
            'minimum_adjustment' => $minimumAdjustment,
            'parking_fee' => $parkingFee,
            'amount' => $amount,
            'simulation' => true,
        ];
    }
}
