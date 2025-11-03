<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rekening extends Model
{
    use HasFactory;

    protected $table = 's_rekening';
    protected $fillable = [
        's_idperizinan',
        's_tipekorek',
        's_kelompokkorek',
        's_jeniskorek',
        's_objekkorek',
        's_rinciankorek',
        's_sub1korek',
        's_sub2korek',
        's_sub3korek',
        's_namakorek',
    ];

    public function perizinan()
    {
        return $this->belongsTo(JenisPerizinan::class, 's_idperizinan');
    }
}
