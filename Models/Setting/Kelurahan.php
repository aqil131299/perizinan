<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kelurahan extends Model
{
    use HasFactory;

    protected $table = 's_kelurahan';
    protected $fillable = [
        'id',
        's_kecamatanid',
        's_nama_kelurahan',
        's_kode_kelurahan',
        's_latitude',
        's_longitude',
    ];

    public function kecamatan()
    {
        return $this->belongsTo(Kecamatan::class, 's_kecamatanid')->orderBy('id');
    }
}
