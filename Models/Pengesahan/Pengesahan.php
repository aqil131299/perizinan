<?php

namespace App\Models\Pengesahan;

use App\Models\Permohonan\Permohonan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class Pengesahan extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_pengesahan';
    protected $fillable = [
        't_idpermohonan',
        't_tglpengesahan',
        't_iduser_pengesahan',
        't_idusercetak',
        't_statuscetak',
        't_nourut_izin',
        't_nosurat',
        't_lokasi_file',
    ];

    protected static $logAttributes = [
        't_idpermohonan',
        't_tglpengesahan',
        't_iduser_pengesahan',
        't_idusercetak',
        't_statuscetak',
        't_nourut_izin',
        't_nosurat',
        't_lokasi_file'
    ];

    public function permohonan()
    {
        return $this->belongsTo(Permohonan::class, 't_idpermohonan');
    }
}
