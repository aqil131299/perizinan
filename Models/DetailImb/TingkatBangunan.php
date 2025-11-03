<?php

namespace App\Models\DetailImb;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TingkatBangunan extends Model
{
    use HasFactory;

    protected $table = 's_tigkat_bangunan_imb';
    protected $fillable = [
        'tingkat_bng',
        'keterangan',
        'koefisien',
    ];
}
