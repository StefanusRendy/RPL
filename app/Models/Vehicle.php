<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    protected $fillable = ['user_id', 'name', 'plate_number', 'compatible_port', 'battery_percent', 'range_km', 'battery_capacity_kwh'];
    protected $casts = ['battery_percent' => 'integer', 'range_km' => 'integer', 'battery_capacity_kwh' => 'float'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function chargingSessions(): HasMany { return $this->hasMany(ChargingSession::class); }
}
