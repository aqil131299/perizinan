<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Propinsi extends Model
{
    use HasFactory;

    protected $table = 's_propinsi';
    protected $fillable = [
        'id',
        's_kode_propinsi',
        's_nama_propinsi',
    ];
}
