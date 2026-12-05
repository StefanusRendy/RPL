<?php

namespace App\Http\Controllers\Pengemudi;

use App\Http\Controllers\Controller;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Payment;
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
    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'charger_id' => ['required', 'integer', 'exists:chargers,id_charger'],
            'target_energy_kwh' => ['required', 'numeric', 'between:0.5,100'],
        ]);

        [$session, $location] = DB::transaction(function () use ($request, $validated): array {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id_user);

            if ($user->chargingSessions()->where('status', 'berlangsung')->exists()) {
                throw ValidationException::withMessages([
                    'charger_id' => 'Selesaikan sesi pengisian yang sedang berlangsung terlebih dahulu.',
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

            $vehicle = Vehicle::query()->where('id_user', $user->id_user)->first();
            if (! $vehicle) {
                throw ValidationException::withMessages([
                    'charger_id' => 'Tambahkan kendaraan sebelum memulai sesi pengisian.',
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

            $session = ChargingSession::create([
                'id_user' => $user->id_user,
                'id_charger' => $charger->id_charger,
                'id_vehicle' => $vehicle->id_vehicle,
                'id_tariff' => $tariff->id_tariff,
                'waktu_mulai' => now(),
                'energi_kwh' => 0,
                'target_energi_kwh' => round((float) $validated['target_energy_kwh'], 2),
                'total_biaya' => 0,
                'status' => 'berlangsung',
            ]);

            $charger->update(['status' => 'digunakan']);

            return [$session, $charger->location];
        });

        $request->user()->notify(new ChargingStatusNotification(
            'Sesi pengisian dimulai',
            'Simulasi pengisian di '.$location->nama_lokasi.' telah dimulai.',
            route('pengemudi.dashboard'),
        ));

        foreach ($location->operators()->where('peran', 'operator')->get() as $operator) {
            $operator->notify(new ChargingStatusNotification(
                'Sesi pengisian baru',
                'Simulasi pengisian dimulai di '.$location->nama_lokasi.'.',
                route('operator.dashboard'),
            ));
        }

        return response()->json([
            'session_id' => $session->id_session,
            'station' => $location->nama_lokasi,
        ], 201);
    }

    public function progress(Request $request, int $session): JsonResponse
    {
        $progress = DB::transaction(function () use ($request, $session): array {
            $record = $request->user()->chargingSessions()
                ->with(['charger', 'tariff'])
                ->lockForUpdate()
                ->findOrFail($session);

            return $this->refreshProgress($record);
        });

        return response()->json($progress);
    }

    public function stop(Request $request, int $session): RedirectResponse
    {
        [$record, $payment] = DB::transaction(function () use ($request, $session): array {
            $record = $request->user()->chargingSessions()
                ->with(['charger', 'tariff'])
                ->lockForUpdate()
                ->findOrFail($session);

            if ($record->status !== 'berlangsung') {
                throw ValidationException::withMessages([
                    'session' => 'Sesi ini sudah selesai atau tidak dapat dihentikan.',
                ]);
            }

            $this->refreshProgress($record);
            $record->update([
                'waktu_selesai' => now(),
                'status' => 'selesai',
            ]);

            $record->charger()->update(['status' => 'tersedia']);
            $payment = Payment::create([
                'id_session' => $record->id_session,
                'metode' => 'simulasi lokal',
                'jumlah' => $record->total_biaya,
                'status' => 'pending',
                'referensi_gateway' => 'LOCAL-DEMO-'.$record->id_session,
            ]);

            return [$record->fresh(['charger.location', 'tariff']), $payment];
        });

        $request->user()->notify(new ChargingStatusNotification(
            'Sesi pengisian selesai',
            'Sesi selesai. Tagihan simulasi menunggu konfirmasi pembayaran.',
            route('pengemudi.payment'),
        ));

        $request->session()->put('pengemudi.checkout', [
            'invoice' => 'EVCH-'.str_pad((string) $record->id_session, 8, '0', STR_PAD_LEFT),
            'station' => $record->charger->location->nama_lokasi,
            'charger' => $record->charger->kode_perangkat,
            'completed_at' => $record->waktu_selesai->toIso8601String(),
            'duration_minutes' => $record->waktu_mulai->diffInMinutes($record->waktu_selesai),
            'energy_kwh' => $record->energi_kwh,
            'tariff' => $record->tariff->harga_per_kwh,
            'energy_cost' => round($record->energi_kwh * $record->tariff->harga_per_kwh, 2),
            'minimum_adjustment' => max(0, $record->tariff->biaya_minimum - round($record->energi_kwh * $record->tariff->harga_per_kwh, 2)),
            'parking_fee' => $record->tariff->biaya_parkir,
            'amount' => $payment->jumlah,
            'managed_station' => true,
            'session_id' => $record->id_session,
            'payment_id' => $payment->id_payment,
        ]);

        return redirect()->route('pengemudi.payment');
    }

    private function refreshProgress(ChargingSession $session): array
    {
        if ($session->status === 'berlangsung') {
            $elapsedSeconds = $session->waktu_mulai->diffInSeconds(now());
            $energy = round(min(
                $session->target_energi_kwh,
                max($session->energi_kwh, $elapsedSeconds * $session->charger->daya_kw / 3600),
            ), 2);
            $energyCost = round($energy * $session->tariff->harga_per_kwh, 2);
            $amount = round(
                $energyCost
                    + max(0, $session->tariff->biaya_minimum - $energyCost)
                    + $session->tariff->biaya_parkir,
                2,
            );
            $session->update([
                'energi_kwh' => $energy,
                'total_biaya' => $amount,
            ]);
        } else {
            $energy = $session->energi_kwh;
            $amount = $session->total_biaya;
        }

        return [
            'session_id' => $session->id_session,
            'status' => $session->status,
            'energy_kwh' => $energy,
            'target_energy_kwh' => $session->target_energi_kwh,
            'progress_percent' => round($energy / $session->target_energi_kwh * 100, 1),
            'estimated_minutes_remaining' => (int) ceil(
                max(0, $session->target_energi_kwh - $energy)
                / max(0.1, $session->charger->daya_kw)
                * 60,
            ),
            'amount' => $amount,
            'simulation' => true,
        ];
    }
}
