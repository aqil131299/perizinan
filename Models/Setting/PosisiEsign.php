<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PosisiEsign extends Model
{
    use HasFactory;

    protected $table = 's_posisi_ttde';
    protected $fillable = [
        'id',
        's_jenisperizinan_id',
        'page_esign',
        'llx_esign',
        'lly_esign',
        'urx_esign',
        'ury_esign',
    ];

    public function posisiEsign()
    {
        return $this->belongsTo(JenisPerizinan::class, 's_jenisperizinan_id');
    }
}
