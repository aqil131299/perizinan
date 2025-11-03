<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kabkota extends Model
{
    use HasFactory;

    protected $table = 's_kabkota';
    protected $fillable = [
        'id',
        's_propinsiid',
        's_kode_kabkota',
        's_nama_kabkota',
    ];
}
