<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = ['name', 'email', 'role', 'password'];
    protected $hidden   = ['password', 'remember_token'];

    public function agendas()
    {
        return $this->hasMany(Agenda::class, 'user_id');
    }

    public function riwayatHitungs()
    {
        return $this->hasMany(RiwayatHitung::class, 'user_id');
    }
}
