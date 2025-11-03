<?php

namespace App\Models\DetailImb;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KelasLuasBangunan extends Model
{
    use HasFactory;

    protected $table = 's_kelas_luas_imb';
    protected $fillable = [
        'min_luas',
        'max_luas',
        'koefisien'
    ];
}
