<?php

namespace App\Models\Validasi;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class ValidasiPejabat extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_validasi_pejabat';
    protected $fillable = [
        't_idpermohonan',
        't_tglvalidasi_pejabat',
        't_iduser_validasi_pejabat',
        't_keterangan_validasi_pejabat',
        't_status_validasi_pejabat',
        't_novalidasi',
        't_tgljatuhtempo'
    ];
    protected static $logAttributes = [
        't_idpermohonan',
        't_tglvalidasi_pejabat',
        't_iduser_validasi_pejabat',
        't_keterangan_validasi_pejabat',
        't_status_validasi_pejabat',
        't_novalidasi',
        't_tgljatuhtempo'
    ];
}
