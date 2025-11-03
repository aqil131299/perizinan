<?php

namespace App\Models\Permohonan;

use App\Models\DetailPermohonan\DetailImb;
use App\Models\Pembayaran\Pembayaran;
use App\Models\Pengesahan\Pengesahan;
use App\Models\Pengesahan\PersetujuanBupati;
use App\Models\Setting\JenisObjek;
use App\Models\Setting\JenisPerizinan;
use App\Models\Validasi\RekomendasiDesa;
use App\Models\Validasi\RekomendasiKecamatan;
use App\Models\Validasi\ValidasiBerkas;
use App\Models\Validasi\ValidasiPejabat;
use App\Models\Validasi\ValidasiTeknis;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Ramsey\Uuid\Uuid;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class Permohonan extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_permohonan';
    protected $primaryKey = 'id';
    protected $fillable = [
        'uuid', 't_tglpermohonan', 't_nopermohonan', 't_idperizinan', 't_idpemohon', 't_jenispermohonan', 't_latitude', 't_longitude', 't_persetujuan', 't_tahap_pendaftaran', 't_iduser_permohonan', 't_status_permohonan', 't_kodebilling', 't_jmlh_retribusi', 't_jalanobjek',
        't_rtobjek',
        't_rwobjek',
        't_kecamatanid',
        't_namakecamatan_objek',
        't_kelurahanid',
        't_namakelurahan_objek',
        't_noppbb_objek',
        't_masaberlaku_awal',
        't_masaberlaku_akhir',
        't_stts_retribusi',
        't_tglupload_stts'
    ];
    protected static $logAttributes = ['uuid', 't_tglpermohonan', 't_nopermohonan', 't_idperizinan', 't_idpemohon', 't_jenispermohonan', 't_latitude', 't_longitude', 't_persetujuan', 't_tahap_pendaftaran', 't_tahap_pendaftaran', 't_iduser_permohonan', 't_masaberlaku_awal', 't_masaberlaku_akhir'];

    public function pemohon()
    {
        return $this->belongsTo(Pemohon::class, 't_idpemohon');
    }

    public function rekomendasiKecamtan()
    {
        return $this->hasOne(RekomendasiKecamatan::class, 't_idpermohonan');
    }

    public function rekomendasiDesa()
    {
        return $this->hasOne(RekomendasiDesa::class, 't_idpermohonan');
    }

    public function jenisperizinan()
    {
        return $this->belongsTo(JenisPerizinan::class, 't_idperizinan');
    }

    public function detailobjek()
    {
        return $this->hasMany(DetailPermohonan::class, 't_idpermohonan');
    }

    public function savePermohonan($jenispermohonan, $idperizinan, $idpemohon)
    {
        $data = [
            'uuid' => uuid::uuid4()->getHex(),
            't_jenispermohonan' => $jenispermohonan,
            't_tglpermohonan' => Carbon::now(),
            't_nopermohonan' => Permohonan::whereRaw("EXTRACT(year from t_tglpermohonan)=" . date('Y'))->max('t_nopermohonan') + 1,
            't_idperizinan' => $idperizinan,
            't_idpemohon' => $idpemohon,
            't_persetujuan' => 0,
            't_tahap_pendaftaran' => 1,
            't_status_permohonan' => 1,
            't_iduser_permohonan' => Auth::user()->id
        ];

        return self::create($data);
    }

    public function getsyaratFileupload($data_get)
    {
        return FilePersyaratanPermohonan::where([
            't_idpermohonan' => $data_get['t_idpermohonan'],
            't_idpersyaratan' => $data_get['t_idpersyaratan'],
            't_idperizinan' => $data_get['t_idperizinan'],
        ])->get();
    }

    public function getImageuploadPersyaratan($file_name)
    {
        return FilePersyaratanPermohonan::where('t_nama_file', $file_name)->count();
    }

    public function filePersyaratan()
    {
        return $this->hasMany(FilePersyaratanPermohonan::class, 't_idpermohonan');
    }

    public function verifikasiBerkas()
    {
        return $this->belongsTo(ValidasiBerkas::class, 'id', 't_idpermohonan');
    }

    public function verifikasiTeknis()
    {
        return $this->belongsTo(ValidasiTeknis::class, 'id', 't_idpermohonan');
    }

    public function validasi()
    {
        return $this->hasOne(ValidasiPejabat::class, 't_idpermohonan');
    }

    public function pembayaran()
    {
        return $this->hasOne(Pembayaran::class, 't_idpermohonan');
    }

    public function pengesahan()
    {
        return $this->hasOne(Pengesahan::class, 't_idpermohonan');
    }

    public function persetujuanBupati()
    {
        return $this->hasOne(PersetujuanBupati::class, 't_idpermohonan');
    }

    public function detailImb()
    {
        return $this->hasOne(DetailImb::class, 't_permohonan_id');
    }

    public function verifikasiBerkasApproved()
    {
        return $this->verifikasiBerkas()->where('t_status_validasi_berkas', 'Y');
    }

    public function scopeWhereYear($q, $year)
    {
        return $q->whereRaw("EXTRACT(YEAR from t_tglpermohonan) = ?", [$year]);
    }

    public static function boot()
    {
        parent::boot();

        self::deleting(function ($permohonan) {

            if (!is_null($permohonan->pengesahan)) {
                $permohonan->pengesahan->delete();
            }

            if (!is_null($permohonan->detailImb)) {
                $permohonan->detailImb->delete();
            }

            if (!is_null($permohonan->verifikasiBerkas)) {
                $permohonan->verifikasiBerkas->delete();
            }

            if (!is_null($permohonan->verifikasiTeknis)) {
                $permohonan->verifikasiTeknis->delete();
            }

            if (!is_null($permohonan->validasi)) {
                $permohonan->validasi->delete();
            }

            if (!is_null($permohonan->pembayaran)) {
                $permohonan->pembayaran->delete();
            }

            if (!is_null($permohonan->pengesahan)) {
                $permohonan->pengesahan->delete();
            }

            $permohonan->filePersyaratan->each(function ($filePersyaratan) {
                $filePersyaratan->delete();
            });

            $permohonan->detailobjek->each(function ($detailObjek) {
                $detailObjek->delete();
            });
        });
    }
}
