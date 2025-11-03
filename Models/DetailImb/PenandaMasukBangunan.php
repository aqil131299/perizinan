<?php

namespace App\Models\DetailImb;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenandaMasukBangunan extends Model
{
    use HasFactory;

    protected $table = 's_penanda_masuk_imb';
    protected $fillable = [
        'keterangan',
        'tarif'
    ];
}
