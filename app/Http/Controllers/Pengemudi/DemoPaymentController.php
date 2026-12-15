<?php

namespace App\Http\Controllers\Pengemudi;

use App\Http\Controllers\Controller;
use App\Models\EwalletBalance;
use App\Models\Payment;
use App\Models\Vehicle;
use App\Notifications\ChargingStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            throw ValidationException::withMessages([
                'charger' => 'Mulai dan hentikan sesi dari dashboard agar progres dan biaya tercatat dengan benar.',
            ]);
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

        $ewalletBalances = $request->user()->ewalletBalances()
            ->orderBy('provider')
            ->get(['provider', 'saldo'])
            ->map(fn (EwalletBalance $balance): array => [
                'provider' => $balance->provider,
                'balance' => (float) $balance->saldo,
                'balance_label' => 'Rp '.number_format((float) $balance->saldo, 0, ',', '.'),
            ])
            ->all();

        return view('Pengemudi.payment', compact('checkout', 'ewalletBalances'));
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
        $outcome = $request->validate([
            'outcome' => ['required', Rule::in(['success', 'failure'])],
        ])['outcome'];

        $paymentResult = $this->recordPayment($checkout, $method, $provider, $request);
        $outcome = $paymentResult['outcome'];
        $paymentId = $paymentResult['payment_id'];
        $history = $request->session()->get('pengemudi.payment_history', []);
        array_unshift($history, [
            ...$checkout,
            'payment_id' => $paymentId,
            'method' => $method,
            'provider' => $provider,
            'paid_at' => now()->toIso8601String(),
            'status' => $outcome === 'berhasil' ? 'Tercatat' : 'Gagal',
        ]);

        $request->session()->put('pengemudi.payment_history', array_slice($history, 0, 50));
        $request->user()->notify(new ChargingStatusNotification(
            'payment.'.$outcome,
            $outcome === 'berhasil' ? 'Pembayaran tercatat' : 'Pembayaran gagal',
            $outcome === 'berhasil'
                ? 'Pembayaran untuk sesi pengisian berhasil dicatat.'
                : 'Pembayaran gagal. Anda dapat mencoba kembali.',
            route($outcome === 'berhasil' ? 'pengemudi.riwayat' : 'pengemudi.payment'),
        ));

        if ($outcome === 'gagal') {
            return redirect()
                ->route('pengemudi.payment')
                ->with(
                    'payment_failed',
                    $method === 'ewallet'
                        ? 'Saldo e-wallet tidak mencukupi.'
                        : 'Pembayaran gagal. Anda dapat mencoba kembali.',
                );
        }

        $request->session()->forget('pengemudi.checkout');
        $request->user()->notify(new ChargingStatusNotification(
            'Hasil pembayaran simulasi',
            'Status pembayaran '.$checkout['invoice'].' diperbarui menjadi '.$paymentStatus.'.',
            route('pengemudi.riwayat'),
        ));

        return redirect()
            ->route('pengemudi.riwayat')
            ->with('payment_recorded', 'Hasil simulasi pembayaran berhasil dicatat.');
    }

    private function recordPayment(array $checkout, string $method, string $provider, Request $request): array
    {
        if ($checkout['managed_station'] ?? false) {
            return $this->recordManagedPayment($checkout, $method, $provider, $request);
        }

        return DB::transaction(function () use ($method, $provider, $checkout, $request): array {
            return [
                'payment_id' => null,
                'outcome' => $this->resolvePaymentOutcome(
                    $request,
                    $method,
                    $provider,
                    (float) $checkout['amount'],
                ),
            ];
        });
    }

    private function recordManagedPayment(array $checkout, string $method, string $provider, Request $request): array
    {
        $session = $request->user()->chargingSessions()
            ->where('status', 'selesai')
            ->find($checkout['session_id'] ?? null);

        if (! $session) {
            throw ValidationException::withMessages([
                'payment' => 'Sesi pengisian tidak ditemukan. Silakan mulai sesi baru.',
            ]);
        }

        return DB::transaction(function () use ($session, $method, $provider, $request): array {
            $outcome = $this->resolvePaymentOutcome(
                $request,
                $method,
                $provider,
                (float) $session->total_biaya,
            );
            $payment = Payment::create([
                'id_session' => $session->id_session,
                'metode' => $provider,
                'jumlah' => $session->total_biaya,
                'status' => $outcome,
                'waktu_pembayaran' => now(),
            ]);

            return [
                'payment_id' => $payment->id_payment,
                'outcome' => $outcome,
            ];
        });
    }

    private function resolvePaymentOutcome(
        Request $request,
        string $method,
        string $provider,
        float $amount,
    ): string {
        if ($method !== 'ewallet') {
            return 'berhasil';
        }

        $balance = EwalletBalance::query()
            ->where('id_user', $request->user()->id_user)
            ->where('provider', $provider)
            ->lockForUpdate()
            ->first();

        if (! $balance || (float) $balance->saldo < $amount) {
            return 'gagal';
        }

        $balance->update([
            'saldo' => (float) $balance->saldo - $amount,
        ]);

        return 'berhasil';
    }

    public function history(Request $request): View
    {
        $sessionPayments = $request->session()->get('pengemudi.payment_history', []);
        $sessionPayments = array_values(array_filter(
            $sessionPayments,
            fn (array $payment): bool => empty($payment['payment_id']),
        ));

        foreach ($sessionPayments as &$payment) {
            $payment['invoice'] = preg_replace('/^DEMO-/', 'EVCH-', $payment['invoice']);

            if ($payment['status'] === 'berhasil (simulasi)') {
                $payment['status'] = 'Tercatat';
            }
        }
        unset($payment);

        $persistentPayments = Payment::query()
            ->whereHas('session', fn ($query) => $query->where('id_user', $request->user()->id_user))
            ->with(['session.charger.location'])
            ->latest('created_at')
            ->get()
            ->map(function (Payment $payment): array {
                [$method, $provider] = array_pad(explode(':', $payment->metode, 2), 2, '');

                return [
                    'invoice' => 'EVCH-'.str_pad((string) $payment->id_session, 8, '0', STR_PAD_LEFT),
                    'station' => $payment->session->charger->location->nama_lokasi,
                    'charger' => $payment->session->charger->kode_perangkat,
                    'paid_at' => ($payment->waktu_pembayaran ?? $payment->created_at)->toIso8601String(),
                    'energy_kwh' => $payment->session->energi_kwh,
                    'amount' => $payment->jumlah,
                    'method' => $method,
                    'provider' => $provider,
                    'status' => match ($payment->status) {
                        'berhasil' => 'Berhasil (simulasi)',
                        'gagal' => 'Gagal (simulasi)',
                        'kadaluarsa' => 'Kedaluwarsa',
                        default => 'Menunggu pembayaran',
                    },
                ];
            })
            ->all();

        $payments = collect([...$persistentPayments, ...$payments])
            ->sortByDesc('paid_at')
            ->values()
            ->all();

        $managedPayments = DB::table('payments as p')
            ->join('charging_sessions as s', 's.id_session', '=', 'p.id_session')
            ->join('chargers as c', 'c.id_charger', '=', 's.id_charger')
            ->join('locations as l', 'l.id_locations', '=', 'c.id_locations')
            ->where('s.id_user', $request->user()->id_user)
            ->orderByDesc('p.created_at')
            ->get([
                'p.id_payment',
                'p.metode',
                'p.jumlah',
                'p.status as payment_status',
                'p.waktu_pembayaran',
                'p.created_at',
                's.id_session',
                's.energi_kwh',
                'c.kode_perangkat',
                'l.nama_lokasi',
            ])
            ->map(fn (object $payment): array => [
                'payment_id' => $payment->id_payment,
                'invoice' => 'EVCH-'.str_pad((string) $payment->id_session, 8, '0', STR_PAD_LEFT),
                'station' => $payment->nama_lokasi,
                'charger' => $payment->kode_perangkat,
                'paid_at' => $payment->waktu_pembayaran ?? $payment->created_at,
                'energy_kwh' => (float) $payment->energi_kwh,
                'amount' => (float) $payment->jumlah,
                'method' => $payment->metode,
                'provider' => '',
                'status' => match ($payment->payment_status) {
                    'berhasil' => 'Tercatat',
                    'gagal' => 'Gagal',
                    'kadaluarsa' => 'Kedaluwarsa',
                    default => 'Menunggu',
                },
            ])
            ->all();

        $payments = collect($managedPayments)
            ->concat($sessionPayments)
            ->sortByDesc('paid_at')
            ->values()
            ->all();

        return view('Pengemudi.riwayat', [
            'payments' => $payments,
        ]);
    }
}
