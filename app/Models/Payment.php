<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = ['charging_session_id', 'method', 'amount', 'status', 'reference', 'paid_at'];
    protected $casts = ['amount' => 'integer', 'paid_at' => 'datetime'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ChargingSession::class, 'charging_session_id');
    }
}
