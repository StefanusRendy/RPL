<?php

namespace App\Http\Controllers\Pengemudi;

use App\Http\Controllers\Controller;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Location;
use App\Models\Payment;
use App\Models\Tariff;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DemoPaymentController extends Controller
{
    private const BANKS = ['BCA', 'Mandiri', 'BNI', 'BRI', 'Permata'];

    private const EWALLETS = ['GoPay', 'OVO', 'DANA', 'ShopeePay'];

    public function finishCharging(Request $request): RedirectResponse
    {
        if ($request->filled('location_id')) {
            return $this->finishManagedCharging($request);
        }

        $stationNames = array_column(config('spklu.stations'), 'name');
        $stationName = $request->validate([
            'station' => ['required', Rule::in($stationNames)],
        ])['station'];
        $station = collect(config('spklu.stations'))->firstWhere('name', $stationName);
        $vehicleConnector = Vehicle::query()
            ->where('id_user', $request->user()->id_user)
            ->value('tipe_konektor');
        $compatibleConnectors = $vehicleConnector
            ? config('spklu.compatibility.'.$vehicleConnector, [$vehicleConnector])
            : null;
        $compatiblePorts = collect($station['ports'])
            ->filter(fn (array $port) => $port['status'] === 'tersedia'
                && (! $compatibleConnectors || in_array($port['connector'], $compatibleConnectors, true)))
            ->pluck('id')
            ->all();

        $validated = $request->validate([
            'charger' => ['required', 'string', Rule::in($compatiblePorts)],
            'energy_kwh' => ['required', 'numeric', 'min:0.1', 'max:100'],
        ]);
        $charger = collect($station['ports'])->firstWhere('id', $validated['charger']);
        $energy = round((float) $validated['energy_kwh'], 1);
        $tariff = 2467;

        $request->session()->put('pengemudi.checkout', [
            'invoice' => 'EVCH-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
            'station' => $stationName,
            'charger' => $charger['name'],
            'completed_at' => now()->toIso8601String(),
            'energy_kwh' => $energy,
            'duration_minutes' => 25,
            'tariff' => $tariff,
            'amount' => (int) round($energy * $tariff),
        ]);

        return redirect()->route('pengemudi.payment');
    }

    private function finishManagedCharging(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id_locations')],
            'charger' => ['required', 'integer'],
            'energy_kwh' => ['required', 'numeric', 'min:0.1', 'max:100'],
        ]);
        $location = Location::query()
            ->where('status', 'buka')
            ->find($validated['location_id']);

        if (! $location) {
            throw ValidationException::withMessages([
                'location_id' => 'Lokasi ini sedang tidak beroperasi.',
            ]);
        }

        $charger = Charger::query()
            ->where('id_locations', $location->id_locations)
            ->where('status', 'tersedia')
            ->find($validated['charger']);

        if (! $charger) {
            throw ValidationException::withMessages([
                'charger' => 'Port sudah tidak tersedia. Pilih port lain.',
            ]);
        }

        $vehicle = Vehicle::query()
            ->where('id_user', $request->user()->id_user)
            ->first();

        if (! $vehicle) {
            throw ValidationException::withMessages([
                'charger' => 'Tambahkan kendaraan sebelum memulai pengisian di lokasi ini.',
            ]);
        }

        $compatibleConnectors = config('spklu.compatibility.'.$vehicle->tipe_konektor, [$vehicle->tipe_konektor]);
        if (! in_array($charger->tipe_konektor, $compatibleConnectors, true)) {
            throw ValidationException::withMessages([
                'charger' => 'Tipe konektor charger tidak sesuai dengan kendaraan Anda.',
            ]);
        }

        $tariff = Tariff::query()
            ->where('id_locations', $location->id_locations)
            ->whereDate('periode_berlaku', '<=', today())
            ->orderByDesc('periode_berlaku')
            ->first();

        if (! $tariff) {
            throw ValidationException::withMessages([
                'location_id' => 'Tarif aktif untuk lokasi ini belum ditetapkan.',
            ]);
        }

        $energy = round((float) $validated['energy_kwh'], 1);
        $energyCost = round($energy * (float) $tariff->harga_per_kwh, 2);
        $minimumAdjustment = max(0, (float) $tariff->biaya_minimum - $energyCost);
        $parkingFee = (float) $tariff->biaya_parkir;

        $request->session()->put('pengemudi.checkout', [
            'invoice' => 'EVCH-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
            'station' => $location->nama_lokasi,
            'charger' => $charger->kode_perangkat,
            'completed_at' => now()->toIso8601String(),
            'duration_minutes' => 25,
            'energy_kwh' => $energy,
            'tariff' => (float) $tariff->harga_per_kwh,
            'energy_cost' => $energyCost,
            'minimum_adjustment' => $minimumAdjustment,
            'parking_fee' => $parkingFee,
            'amount' => round($energyCost + $minimumAdjustment + $parkingFee, 2),
            'managed_station' => true,
            'location_id' => $location->id_locations,
            'charger_id' => $charger->id_charger,
            'tariff_id' => $tariff->id_tariff,
            'vehicle_id' => $vehicle->id_vehicle,
        ]);

        return redirect()->route('pengemudi.payment');
    }

    public function checkout(Request $request): View|RedirectResponse
    {
        $checkout = $request->session()->get('pengemudi.checkout');

        if (! is_array($checkout)) {
            return redirect()
                ->route('pengemudi.dashboard')
                ->with('status', 'Belum ada sesi pengisian yang perlu dibayar.');
        }

        $checkout['invoice'] = preg_replace('/^DEMO-/', 'EVCH-', $checkout['invoice']);
        $request->session()->put('pengemudi.checkout', $checkout);

        return view('pengemudi.payment', ['checkout' => $checkout]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $checkout = $request->session()->get('pengemudi.checkout');

        if (! is_array($checkout)) {
            return redirect()
                ->route('pengemudi.dashboard')
                ->with('status', 'Sesi pembayaran tidak ditemukan. Silakan mulai dari dashboard.');
        }

        $method = $request->validate([
            'method' => ['required', Rule::in(['qris', 'va', 'ewallet'])],
        ])['method'];

        $providerOptions = match ($method) {
            'va' => self::BANKS,
            'ewallet' => self::EWALLETS,
            default => [],
        };

        $provider = $request->validate([
            'provider' => [
                Rule::requiredIf($method !== 'qris'),
                'nullable',
                Rule::in($providerOptions),
            ],
        ])['provider'] ?? 'QRIS';

        $paymentId = $this->recordManagedTransaction($checkout, $provider, $request);
        $history = $request->session()->get('pengemudi.payment_history', []);
        array_unshift($history, [
            ...$checkout,
            'payment_id' => $paymentId,
            'method' => $method,
            'provider' => $provider,
            'paid_at' => now()->toIso8601String(),
            'status' => 'Tercatat',
        ]);

        $request->session()->put('pengemudi.payment_history', array_slice($history, 0, 50));
        $request->session()->forget('pengemudi.checkout');

        return redirect()
            ->route('pengemudi.riwayat')
            ->with('payment_recorded', 'Transaksi berhasil dicatat.');
    }

    private function recordManagedTransaction(array $checkout, string $provider, Request $request): ?int
    {
        if (! ($checkout['managed_station'] ?? false)) {
            return null;
        }

        $vehicleExists = Vehicle::query()
            ->where('id_user', $request->user()->id_user)
            ->whereKey($checkout['vehicle_id'])
            ->exists();

        if (! $vehicleExists) {
            throw ValidationException::withMessages([
                'payment' => 'Kendaraan terkait sesi ini tidak lagi tersedia. Silakan mulai sesi baru.',
            ]);
        }

        return DB::transaction(function () use ($checkout, $provider, $request): int {
            $completedAt = Carbon::parse($checkout['completed_at']);
            $session = ChargingSession::create([
                'id_user' => $request->user()->id_user,
                'id_charger' => $checkout['charger_id'],
                'id_vehicle' => $checkout['vehicle_id'],
                'id_tariff' => $checkout['tariff_id'],
                'waktu_mulai' => $completedAt->copy()->subMinutes($checkout['duration_minutes']),
                'waktu_selesai' => $completedAt,
                'energi_kwh' => $checkout['energy_kwh'],
                'total_biaya' => $checkout['amount'],
                'status' => 'selesai',
            ]);

            $payment = Payment::create([
                'id_session' => $session->id_session,
                'metode' => $provider,
                'jumlah' => $checkout['amount'],
                'status' => 'berhasil',
                'waktu_pembayaran' => now(),
            ]);

            return $payment->id_payment;
        });
    }

    public function history(Request $request): View
    {
        $payments = $request->session()->get('pengemudi.payment_history', []);

        foreach ($payments as &$payment) {
            $payment['invoice'] = preg_replace('/^DEMO-/', 'EVCH-', $payment['invoice']);

            if (str_contains($payment['status'], 'simulasi')) {
                $payment['status'] = 'Tercatat';
            }
        }

        return view('pengemudi.riwayat', [
            'payments' => $payments,
        ]);
    }
}
