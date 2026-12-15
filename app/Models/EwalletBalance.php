<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EwalletBalance extends Model
{
    public const PROVIDERS = ['GoPay', 'OVO', 'DANA', 'ShopeePay'];

    public const DEFAULT_BALANCE = 100000;

    protected $table = 'ewallet_balances';

    protected $primaryKey = 'id_ewallet_balance';

    protected $fillable = [
        'id_user',
        'provider',
        'saldo',
    ];

    protected function casts(): array
    {
        return [
            'saldo' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
