<?php

namespace App\Models\DetailImb;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PapanNamaBangunan extends Model
{
    use HasFactory;

    protected $table = 's_papan_nama_imb';
    protected $fillable = [
        'keterangan',
        'tarif'
    ];
}
