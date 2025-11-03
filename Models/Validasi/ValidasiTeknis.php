<?php

namespace App\Models\Validasi;

use App\Models\Permohonan\Permohonan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class ValidasiTeknis extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_validasi_teknis';
    protected $fillable = [
        't_idpermohonan',
        't_tglvalidasi_teknis',
        't_iduser_validasi_teknis',
        't_keterangan_validasi_teknis',
        't_status_validasi_teknis',
        't_skvalidasi_teknis',
        't_bapvalidasi_teknis',
        't_nomorsk',
        't_tglsk'
    ];
    protected static $logAttributes = ['t_idpermohonan', 't_tglvalidasi_teknis', 't_iduser_validasi_teknis', 't_keterangan_validasi_teknis', 't_status_validasi_teknis', 't_skvalidasi_teknis', 't_bapvalidasi_teknis', 't_nomorsk', 't_tglsk'];

    public function permohonan()
    {
        return $this->belongsTo(Permohonan::class, 't_idpermohonan');
    }
}
