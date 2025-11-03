<?php

namespace App\Models\Validasi;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class RekomendasiKecamatan extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_rekomendasi_kecamatan';
    protected $fillable = [
        't_idpermohonan',
        't_kecamatanid',
        't_tglrekomendasi',
        't_iduser_rekomendasi',
        't_norekomendasi',
        't_surat_rekomendasi',
        't_keterangan_rekomendasi',
    ];
    protected static $logAttributes = [
        't_idpermohonan',
        't_kecamatanid',
        't_tglrekomendasi',
        't_iduser_rekomendasi',
        't_norekomendasi',
        't_keterangan_rekomendasi',
    ];
}
