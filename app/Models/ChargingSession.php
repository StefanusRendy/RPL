<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChargingSession extends Model
{
    protected $table = 'charging_sessions';

    protected $primaryKey = 'id_session';

    protected $fillable = [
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

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'energi_kwh' => 'float',
            'target_energi_kwh' => 'float',
            'total_biaya' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function charger(): BelongsTo
    {
        return $this->belongsTo(Charger::class, 'id_charger', 'id_charger');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'id_vehicle', 'id_vehicle');
    }

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class, 'id_tariff', 'id_tariff');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'id_session', 'id_session');
    }
}
