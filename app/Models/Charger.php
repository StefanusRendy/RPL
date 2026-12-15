<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Charger extends Model
{
    protected $table = 'chargers';
    protected $primaryKey = 'id_charger';
    
    protected $fillable = [
        'id_locations',
        'kode_perangkat',
        'tipe_konektor',
        'daya_kw',
        'status',
    ];

    // Relasi ke Locations
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'id_locations', 'id_locations');
    }

    public function chargingSessions(): HasMany
    {
        return $this->hasMany(ChargingSession::class, 'id_charger', 'id_charger');
    }
}