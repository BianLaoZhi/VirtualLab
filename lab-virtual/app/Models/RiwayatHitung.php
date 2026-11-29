<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatHitung extends Model
{
    protected $table    = 'riwayat_hitungs';
    protected $fillable = ['user_id', 'mode', 'ekspresi', 'x0', 'xn', 'y0', 'steps', 'hasil_utama', 'turunan_latex', 'points', 'terverifikasi'];
    protected $casts    = ['points' => 'array', 'terverifikasi' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
