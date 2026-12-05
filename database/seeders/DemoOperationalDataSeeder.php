<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Payment;
use App\Models\PaymentHistory;
use App\Models\SupportConversation;
use App\Models\Tariff;
use App\Models\User;
use App\Notifications\ChargingStatusNotification;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoOperationalDataSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo data can only be seeded in local or testing environments.');
        }

        $driver = User::query()
            ->where('peran', 'pengemudi')
            ->where('status_akun', 'aktif')
            ->orderBy('id_user')
            ->firstOrFail();
        $operator = User::query()
            ->where('peran', 'operator')
            ->where('status_akun', 'aktif')
            ->orderBy('id_user')
            ->firstOrFail();

        $this->seedCompletedTransactions($driver);
        $this->seedSupportConversation($driver, $operator);
        $this->seedNotifications($driver, $operator);
    }

    private function seedCompletedTransactions(User $driver): void
    {
        $transactions = [
            [
                'charger' => 'MAL-CCS2-01',
                'energy' => 12.5,
                'method' => 'va:BRI',
                'reference' => 'EV-SEED-TRX-001',
                'status' => 'berhasil',
                'hours_ago' => 6,
            ],
            [
                'charger' => 'UGM-CCS2-01',
                'energy' => 18.2,
                'method' => 'qris:QRIS',
                'reference' => 'EV-SEED-TRX-002',
                'status' => 'berhasil',
                'hours_ago' => 4,
            ],
            [
                'charger' => 'KTB-CCS2-01',
                'energy' => 8.0,
                'method' => 'ewallet:DANA',
                'reference' => 'EV-SEED-TRX-003',
                'status' => 'gagal',
                'hours_ago' => 2,
            ],
            [
                'charger' => 'MAL-T2-02',
                'energy' => 3.2,
                'target_energy' => 25,
                'method' => 'va:Mandiri',
                'reference' => 'EV-SEED-TRX-004',
                'status' => 'berhasil',
                'hours_ago' => 1,
            ],
            [
                'charger' => 'GDN-CCS2-01',
                'energy' => 10.0,
                'method' => 'qris:QRIS',
                'reference' => 'EV-SEED-TRX-005',
                'status' => 'berhasil',
                'hours_ago' => 1,
            ],
        ];

        foreach ($transactions as $transaction) {
            DB::transaction(function () use ($driver, $transaction): void {
                if (Payment::query()->where('referensi_gateway', $transaction['reference'])->exists()) {
                    return;
                }

                $charger = Charger::query()
                    ->where('kode_perangkat', $transaction['charger'])
                    ->firstOrFail();
                $tariff = Tariff::query()
                    ->where('id_locations', $charger->id_locations)
                    ->whereDate('periode_berlaku', '<=', today())
                    ->orderByDesc('periode_berlaku')
                    ->firstOrFail();
                $finishedAt = now()->subHours($transaction['hours_ago']);
                $startedAt = $finishedAt->copy()->subMinutes(24);
                $energyCost = round($transaction['energy'] * (float) $tariff->harga_per_kwh, 2);
                $total = round(
                    $energyCost
                        + max(0, (float) $tariff->biaya_minimum - $energyCost)
                        + (float) $tariff->biaya_parkir,
                    2,
                );
                $sessionAttributes = [
                    'id_user' => $driver->id_user,
                    'id_charger' => $charger->id_charger,
                    'id_vehicle' => $driver->vehicles()->firstOrFail()->id_vehicle,
                    'id_tariff' => $tariff->id_tariff,
                    'waktu_mulai' => $startedAt,
                    'waktu_selesai' => $finishedAt,
                    'energi_kwh' => $transaction['energy'],
                    'target_energi_kwh' => $transaction['target_energy'] ?? $transaction['energy'] + 10,
                    'total_biaya' => $total,
                    'status' => 'selesai',
                ];
                $session = ChargingSession::query()->create($sessionAttributes);

                $payment = Payment::query()->create([
                    'id_session' => $session->id_session,
                    'metode' => $transaction['method'],
                    'jumlah' => $total,
                    'status' => $transaction['status'],
                    'waktu_pembayaran' => $finishedAt,
                    'referensi_gateway' => $transaction['reference'],
                ]);

                PaymentHistory::query()->create([
                    'id_payment' => $payment->id_payment,
                    'id_user' => $driver->id_user,
                    'status_sebelumnya' => 'pending',
                    'status_baru' => $transaction['status'],
                    'waktu_perubahan' => $finishedAt,
                    'keterangan' => 'Hasil pembayaran simulasi untuk data uji.',
                ]);

                AuditLog::query()->firstOrCreate(
                    [
                        'action' => 'sesi.transaksi_selesai',
                        'target_type' => ChargingSession::class,
                        'target_id' => (string) $session->id_session,
                    ],
                    [
                        'actor_id' => $driver->id_user,
                        'description' => 'Riwayat transaksi sesi pengisian selesai disimpan.',
                        'new_values' => [
                            'id_user' => $driver->id_user,
                            'id_charger' => $charger->id_charger,
                            'id_vehicle' => $session->id_vehicle,
                            'id_tariff' => $tariff->id_tariff,
                            'waktu_mulai' => $startedAt->toDateTimeString(),
                            'waktu_selesai' => $finishedAt->toDateTimeString(),
                            'energi_kwh' => $transaction['energy'],
                            'target_energi_kwh' => $session->target_energi_kwh,
                            'total_biaya' => $total,
                            'status' => 'selesai',
                        ],
                    ],
                );
            });
        }
    }

    private function seedSupportConversation(User $driver, User $operator): void
    {
        $conversation = SupportConversation::query()->firstOrCreate(
            [
                'id_user' => $driver->id_user,
                'topic' => 'Status pengisian',
            ],
            ['status' => 'in_progress'],
        );

        $conversation->messages()->firstOrCreate([
            'sender_id' => $driver->id_user,
            'body' => 'Saya ingin memastikan status transaksi pengisian saya.',
        ]);
        $conversation->messages()->firstOrCreate([
            'sender_id' => $operator->id_user,
            'body' => 'Transaksi simulasi sudah tercatat. Silakan periksa riwayat pembayaran.',
        ]);
    }

    private function seedNotifications(User $driver, User $operator): void
    {
        $faultyCharger = Charger::query()
            ->with('location')
            ->where('kode_perangkat', 'BAC-CHD-02')
            ->firstOrFail();

        $this->notifyOnce(
            $operator,
            'Charger dalam perawatan',
            'Charger '.$faultyCharger->kode_perangkat.' di '.$faultyCharger->location->nama_lokasi.' berstatus maintenance.',
            route('operator.chargers.index', [], false),
        );

        $this->notifyOnce(
            $driver,
            'Pembayaran berhasil',
            'Riwayat transaksi simulasi Anda telah diperbarui.',
            route('pengemudi.riwayat', [], false),
        );
    }

    private function notifyOnce(User $user, string $title, string $message, string $url): void
    {
        $existingNotification = $user->notifications()
            ->where('type', ChargingStatusNotification::class)
            ->where('data->title', $title)
            ->first();

        if ($existingNotification) {
            $data = $existingNotification->data;
            if (($data['url'] ?? null) !== $url) {
                $existingNotification->forceFill([
                    'data' => [...$data, 'url' => $url],
                ])->save();
            }

            return;
        }

        $user->notify(new ChargingStatusNotification($title, $message, $url));
    }
}
