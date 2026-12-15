<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'nama',
    'email',
    'password',
    'nomor_telepon',
    'peran',
    'status_akun',
])]
#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $primaryKey = 'id_user';

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'id_user', 'id_user');
    }

    public function chargingSessions(): HasMany
    {
        return $this->hasMany(ChargingSession::class, 'id_user', 'id_user');
    }

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'operator_location', 'id_user', 'id_locations')
            ->withTimestamps();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function assignedLocations(): BelongsToMany
    {
        return $this->belongsToMany(
            Location::class,
            'operator_location',
            'id_user',
            'id_locations',
            'id_user',
            'id_locations',
        )->withTimestamps();
    }

    public function chargingSessions(): HasMany
    {
        return $this->hasMany(ChargingSession::class, 'id_user', 'id_user');
    }

    public function ewalletBalances(): HasMany
    {
        return $this->hasMany(EwalletBalance::class, 'id_user', 'id_user');
    }
}
