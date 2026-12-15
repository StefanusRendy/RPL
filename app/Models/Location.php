<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    protected $table = 'locations';

    protected $primaryKey = 'id_locations';

    protected $fillable = [
        'nama_lokasi',
        'alamat',
        'latitude',
        'longitude',
        'jam_operasional',
        'status',
    ];

    public function chargers(): HasMany
    {
        return $this->hasMany(Charger::class, 'id_locations', 'id_locations');
    }

    public function tariffs(): HasMany
    {
        return $this->hasMany(Tariff::class, 'id_locations', 'id_locations');
    }

    public function operators(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'operator_location',
            'id_locations',
            'id_user',
            'id_locations',
            'id_user',
        )->withTimestamps();
    }
}
