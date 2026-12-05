<?php

namespace App\Observers;

use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Location;
use App\Models\Payment;
use App\Models\PaymentHistory;
use App\Models\Tariff;
use App\Notifications\ChargingStatusNotification;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class OperationalAuditObserver
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function created(Model $model): void
    {
        if ($model instanceof ChargingSession && $model->status === 'selesai') {
            $this->recordCompletedSession($model, null);

            return;
        }

        if ($model instanceof ChargingSession) {
            return;
        }

        $this->auditLogger->record(
            $this->actionFor($model, 'created'),
            $this->descriptionFor($model, 'ditambahkan'),
            $model,
            null,
            $this->trackedValues($model),
        );
    }

    public function updated(Model $model): void
    {
        if ($model instanceof ChargingSession) {
            if ($model->status === 'selesai' && array_key_exists('status', $model->getChanges())) {
                $this->recordCompletedSession(
                    $model,
                    array_intersect_key($model->getPrevious(), array_flip($this->sessionFields())),
                );
            }

            return;
        }

        $trackedFields = $this->trackedFields($model);
        $changes = array_intersect_key($model->getChanges(), array_flip($trackedFields));

        if ($changes === []) {
            return;
        }

        $oldValues = array_intersect_key($model->getPrevious(), $changes);
        $newValues = array_intersect_key($changes, $oldValues);

        $this->auditLogger->record(
            $this->actionFor($model, 'updated'),
            $this->descriptionFor($model, 'diubah'),
            $model,
            $oldValues,
            $newValues,
        );

        if ($model instanceof Payment && array_key_exists('status', $changes)) {
            PaymentHistory::create([
                'id_payment' => $model->getKey(),
                'id_user' => Auth::id(),
                'status_sebelumnya' => $oldValues['status'] ?? null,
                'status_baru' => $newValues['status'],
                'waktu_perubahan' => now(),
                'keterangan' => 'Status pembayaran diperbarui.',
            ]);
        }

        if (
            $model instanceof Charger
            && array_key_exists('status', $changes)
            && in_array($changes['status'], ['rusak', 'maintenance'], true)
            && ! in_array($oldValues['status'] ?? null, ['rusak', 'maintenance'], true)
        ) {
            $this->notifyChargerFault($model, $changes['status']);
        }
    }

    public function deleted(Model $model): void
    {
        $this->auditLogger->record(
            $this->actionFor($model, 'deleted'),
            $this->descriptionFor($model, 'dihapus'),
            $model,
            $this->trackedValues($model),
            null,
        );
    }

    private function trackedFields(Model $model): array
    {
        return match (true) {
            $model instanceof Charger => ['id_locations', 'kode_perangkat', 'tipe_konektor', 'daya_kw', 'status'],
            $model instanceof Tariff => ['id_locations', 'harga_per_kwh', 'biaya_minimum', 'biaya_parkir', 'periode_berlaku'],
            $model instanceof Payment => ['metode', 'jumlah', 'status', 'waktu_pembayaran', 'referensi_gateway'],
            default => [],
        };
    }

    private function recordCompletedSession(ChargingSession $session, ?array $oldValues): void
    {
        $this->auditLogger->record(
            'sesi.transaksi_selesai',
            'Riwayat transaksi sesi pengisian selesai disimpan.',
            $session,
            $oldValues,
            array_intersect_key($session->getAttributes(), array_flip($this->sessionFields())),
        );
    }

    private function notifyChargerFault(Charger $charger, string $status): void
    {
        $location = Location::query()->findOrFail($charger->id_locations);
        $message = 'Charger '.$charger->kode_perangkat.' di '.$location->nama_lokasi.' ditandai '.$status.'.';

        $operators = $location->operators()
            ->where('users.peran', 'operator')
            ->where('users.status_akun', 'aktif')
            ->get();

        foreach ($operators as $operator) {
            $operator->notify(new ChargingStatusNotification(
                'Charger bermasalah',
                $message,
                route('operator.chargers.index'),
            ));
        }

        $charger->chargingSessions()
            ->where('status', 'berlangsung')
            ->with('user')
            ->get()
            ->each(function (ChargingSession $session) use ($charger, $location, $status): void {
                $session->user?->notify(new ChargingStatusNotification(
                    'Charger bermasalah',
                    'Charger '.$charger->kode_perangkat.' di '.$location->nama_lokasi.' ditandai '.$status.'. Hubungi operator terkait.',
                    route('pengemudi.dashboard'),
                ));
            });
    }

    private function sessionFields(): array
    {
        return [
            'id_user',
            'id_charger',
            'id_vehicle',
            'id_tariff',
            'waktu_mulai',
            'waktu_selesai',
            'energi_kwh',
            'target_energi_kwh',
            'total_biaya',
            'status',
        ];
    }

    private function trackedValues(Model $model): array
    {
        return array_intersect_key($model->getAttributes(), array_flip($this->trackedFields($model)));
    }

    private function actionFor(Model $model, string $event): string
    {
        $entity = match (true) {
            $model instanceof Charger => 'charger',
            $model instanceof Tariff => 'tarif',
            $model instanceof Payment => 'pembayaran',
            default => 'operasional',
        };

        return $entity.'.'.$event;
    }

    private function descriptionFor(Model $model, string $verb): string
    {
        $entity = match (true) {
            $model instanceof Charger => 'Data charger',
            $model instanceof Tariff => 'Data tarif',
            $model instanceof Payment => 'Data pembayaran',
            default => 'Data operasional',
        };

        return $entity.' '.$verb.'.';
    }
}
