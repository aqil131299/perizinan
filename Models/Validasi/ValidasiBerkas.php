<?php

namespace App\Models\Validasi;

use App\Models\Permohonan\Permohonan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class ValidasiBerkas extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_validasi_berkas';
    protected $fillable = [
        't_idpermohonan',
        't_tglvalidasi_berkas',
        't_iduser_validasi_berkas',
        't_keterangan_validasi_berkas',
        't_status_validasi_berkas',
        't_persyaratan_validasi_berkas'
    ];
    protected static $logAttributes = ['t_idpermohonan', 't_tglvalidasi_berkas', 't_iduser_validasi_berkas','t_keterangan_validasi_berkas','t_status_validasi_berkas','t_persyaratan_validasi_berkas'];

    public function permohonan()
    {
        return $this->belongsTo(Permohonan::class, 't_idpermohonan');
    }
}
