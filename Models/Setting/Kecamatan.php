<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kecamatan extends Model
{
    use HasFactory;

    protected $table = 's_kecamatan';
    protected $fillable = [
        'id',
        's_kabkotaid',
        's_kode_kecamatan',
        's_nama_kecamatan',
        's_latitude',
        's_longitude',
    ];
}
