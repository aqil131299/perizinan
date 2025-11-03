<?php

namespace App\Models\DetailImb;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PembatasBangunan extends Model
{
    use HasFactory;

    protected $table = 's_pembatas_imb';
    protected $fillable = [
        'keterangan',
        'tarif'
    ];
}
