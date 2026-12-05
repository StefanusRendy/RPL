<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentHistory extends Model
{
    protected $table = 'payments_history';

    protected $primaryKey = 'id_history';

    protected $fillable = [
        'id_payment',
        'id_user',
        'status_sebelumnya',
        'status_baru',
        'waktu_perubahan',
        'keterangan',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
