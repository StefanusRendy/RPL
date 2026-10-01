<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChargingStation extends Model
{
    protected $fillable = ['name', 'address', 'latitude', 'longitude', 'rating', 'price_per_kwh'];
    protected $casts = ['latitude' => 'float', 'longitude' => 'float', 'rating' => 'float', 'price_per_kwh' => 'integer'];
    public function ports(): HasMany { return $this->hasMany(ChargingPort::class); }
    public function chargingSessions(): HasMany { return $this->hasMany(ChargingSession::class); }
}
