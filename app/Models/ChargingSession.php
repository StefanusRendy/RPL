<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChargingSession extends Model
{
    protected $fillable = ['user_id', 'vehicle_id', 'charging_station_id', 'charging_port_id', 'started_at', 'ended_at', 'energy_kwh', 'total_cost', 'status'];
    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime', 'energy_kwh' => 'float', 'total_cost' => 'integer'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function station(): BelongsTo { return $this->belongsTo(ChargingStation::class, 'charging_station_id'); }
    public function port(): BelongsTo { return $this->belongsTo(ChargingPort::class, 'charging_port_id'); }
    public function payment(): HasOne { return $this->hasOne(Payment::class); }
}
