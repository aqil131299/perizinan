<?php

namespace App\Models\DetailImb;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GunaBangunan extends Model
{
    use HasFactory;

    protected $table = 's_guna_bangunan_imb';
    protected $fillable = [
        'guna_bangunan',
        'koefisien'
    ];
}
