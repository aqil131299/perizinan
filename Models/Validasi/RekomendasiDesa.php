<?php

namespace App\Models\Validasi;

use App\Models\Permohonan\Permohonan;
use App\Models\Setting\Kelurahan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class RekomendasiDesa extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_rekomendasi_desa';
    protected $fillable = [
        't_idpermohonan',
        't_desaid',
        't_tglrekomendasi',
        't_iduser_rekomendasi',
        't_norekomendasi',
        't_surat_rekomendasi',
        't_keterangan_rekomendasi',
    ];
    protected static $logAttributes = [
        't_idpermohonan',
        't_desaid',
        't_tglrekomendasi',
        't_iduser_rekomendasi',
        't_norekomendasi',
        't_keterangan_rekomendasi',
    ];

    public function user()
    {
        return $this->hasOne(User::class, 't_iduser_rekomendasi');
    }

    public function permohonan()
    {
        return $this->hasOne(Permohonan::class, 't_idpermohonan');
    }

    public function desaKel()
    {
        return $this->hasOne(Kelurahan::class, 't_desaid');
    }

}
