<?php

namespace App\Models\Pengesahan;

use App\Models\Permohonan\Permohonan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PersetujuanBupati extends Model
{
    use HasFactory;

    const SETUJU = 1;
    const DITLOKA = 2;

    protected $table = 't_persetujuan_bupati';
    protected $fillable = [
        't_idpermohonan',
        't_tgl_persetujuan',
        't_no_persetujuan',
        't_status_persetujuan'
    ];

    protected static $logAttributes = [
        't_idpermohonan',
        't_tgl_persetujuan',
        't_no_persetujuan',
        't_status_persetujuan'
    ];

    public function permohonan()
    {
        return $this->hasOne(Permohonan::class, 't_idpermohonan');
    }
}
