<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mosque extends Model
{
    // Nama tabel jika tidak mengikuti konvensi jamak (opsional)
    protected $table = 'mosques';

    // Kolom yang boleh diisi secara massal (Mass Assignment)
    protected $fillable = [
        'name',
        'address',
        'region',
        'phone',
        'email',
        'pic_name',
        'is_active',
    ];

    // Konversi tipe data otomatis
    protected $casts = [
        'is_active' => 'boolean',
    ];
      public function users()
    {
        return $this->hasMany(User::class);
    }
 
    public function fasilitas()
    {
        return $this->hasMany(Fasilitas::class);
    }
}