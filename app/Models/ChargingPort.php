<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChargingPort extends Model
{
    protected $fillable = ['charging_station_id', 'name', 'type', 'power', 'status'];
    public function station(): BelongsTo { return $this->belongsTo(ChargingStation::class, 'charging_station_id'); }
}
