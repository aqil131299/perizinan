<?php

namespace App\Models\DetailImb;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TarifBangunan extends Model
{
    use HasFactory;

    protected $table = 's_tarif_bangunan_imb';
    protected $fillable = [
        'jenispembangunanid',
        'keterangan',
        'tarif'
    ];
}
