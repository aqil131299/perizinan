<?php

namespace App\Models\DetailPermohonan;

use App\Models\DetailImb\GunaBangunan;
use App\Models\DetailImb\JenisPembangunan;
use App\Models\DetailImb\KelasLuasBangunan;
use App\Models\DetailImb\PapanNamaBangunan;
use App\Models\DetailImb\PembatasBangunan;
use App\Models\DetailImb\PenandaMasukBangunan;
use App\Models\DetailImb\TarifBangunan;
use App\Models\DetailImb\TingkatBangunan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailImb extends Model
{
    use HasFactory;

    protected $table = 't_detail_imb';
    protected $fillable = [
        't_permohonan_id',
        'panjang_tanah_imb',
        'lebar_tanah_imb',
        'luas_tanah_imb',
        'panjang_bng_imb',
        'lebar_bng_imb',
        'luas_bng_imb',
        'jenis_pembangunanid',
        'tarif_bangunan_id',
        'tarif_bangunan',
        'luas_bangunan_id',
        'koefisien_luas',
        'tingkat_bangunan_id',
        'tingkat_bangunan',
        'koefisien_tingkat',
        'guna_bangunan_id',
        'koefisien_guna',
        'pembatas_bangunan_id',
        'luas_pembatas_imb',
        'tarif_pembatas',
        'penanda_bangunan_id',
        'luas_penanda_masuk_imb',
        'tarif_penanda',
        'papan_nama_id',
        'luas_papan_nama_imb',
        'tarif_papan_nama',
        'total_retribusi',
    ];

    public function jenisPembangunan()
    {
        return $this->belongsTo(jenisPembangunan::class, 'jenis_pembangunanid');
    }

    public function tarifBangunan()
    {
        return $this->belongsTo(TarifBangunan::class, 'tarif_bangunan_id');
    }

    public function kelasLuasBangunan()
    {
        return $this->belongsTo(KelasLuasBangunan::class, 'luas_bangunan_id');
    }

    public function tingkatBangunan()
    {
        return $this->belongsTo(TingkatBangunan::class, 'tingkat_bangunan_id');
    }

    public function pembatasBangunan()
    {
        return $this->belongsTo(PembatasBangunan::class, 'pembatas_bangunan_id');
    }

    public function penandaMasukBangunan()
    {
        return $this->belongsTo(PenandaMasukBangunan::class, 'penanda_bangunan_id');
    }

    public function papanNamaBangunan()
    {
        return $this->belongsTo(PapanNamaBangunan::class, 'papan_nama_id');
    }

    public function gunaBanguna()
    {
        return $this->belongsTo(GunaBangunan::class, 'guna_bangunan_id');
    }

    protected $with = [
        'jenisPembangunan',
        'tarifBangunan',
        'kelasLuasBangunan',
        'tingkatBangunan',
        'penandaMasukBangunan',
        'pembatasBangunan',
        'papanNamaBangunan',
        'gunaBanguna'
    ];
}
