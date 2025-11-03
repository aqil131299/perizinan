<?php

namespace App\Models\Setting;

use App\Models\Dropdown\BiayaRetribusi;
use App\Models\Dropdown\Rekomendasi;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class JenisPerizinan extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 's_jenisperizinan';
    protected $fillable = [
        'uuid', 's_nourut', 's_jenisizin', 's_namaperizinan', 's_namasingkatperizinan', 's_masaberlaku', 's_waktupengerjaan', 's_biayaretribusi', 's_rekomendasi', 's_idopd', 's_status', 's_file_template',
        'page_esign',
        'llx_esign',
        'lly_esign',
        'urx_esign',
        'ury_esign',
        'format_noizin_baru',
        'format_noizin_perpanjang',
        's_rekomendasi_kecamatan',
        's_rekomendasi_desa'
    ];

    protected static $logAttributes = ['*'];
    protected static $logAttributesToIgnore = ['created_at', 'updated_at'];
    protected static $logOnlyDirty = true;

    public function objekPerizinan()
    {
        return $this->belongsToMany(
            JenisObjek::class,
            'jenisobjek_jenisperijinan',
            'jenisobjek_id',
            'jenisperijinan_id',
        );
    }

    public function biayaRetribusi()
    {
        return $this->belongsTo(BiayaRetribusi::class, 's_biayaretribusi');
    }

    public function rekomendasi()
    {
        return $this->belongsTo(Rekomendasi::class, 's_rekomendasi');
    }

    public function dasarHukum()
    {
        return $this->hasOne(DasarHukum::class, 's_idperizinan');
    }

    public function rekening()
    {
        return $this->hasOne(Rekening::class, 's_idperizinan', 'id');
    }

    public function posisiEsign()
    {
        return $this->hasMany(PosisiEsign::class, 's_jenisperizinan_id');
    }

    public function dinas() {
        return $this->belongsTo(Opd::class, 's_idopd');
    }

    // protected $with = ['posisiEsign'];
}
