<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Agenda extends Model
{
    protected $fillable = ['user_id', 'judul', 'tanggal', 'kategori', 'prioritas', 'catatan', 'selesai'];
    protected $casts    = ['selesai' => 'boolean', 'prioritas' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
