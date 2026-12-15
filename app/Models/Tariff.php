<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tariff extends Model
{
    protected $table = 'tariffs';
    protected $primaryKey = 'id_tariff';
    
    protected $fillable = [
        'id_locations',
        'harga_per_kwh',
        'biaya_minimum',
        'biaya_parkir',
        'periode_berlaku',
    ];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'id_locations', 'id_locations');
    }

    public function chargingSessions(): HasMany
    {
        return $this->hasMany(ChargingSession::class, 'id_tariff', 'id_tariff');
    }
}