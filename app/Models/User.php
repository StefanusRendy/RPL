<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'id_user';

    /**
     * Kolom yang boleh diisi melalui form (Mass Assignment)
     */
    protected $fillable = [
        'nama',
        'email',
        'password',
        'peran',
        'status_akun',
    ];

    /**
     * Kolom yang disembunyikan dari Array / JSON
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];
}
