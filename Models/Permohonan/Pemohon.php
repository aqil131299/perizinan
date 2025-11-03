<?php

namespace App\Models\Permohonan;

use App\Models\Dropdown\Golongan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class Pemohon extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_pemohon';
    protected $primaryKey = 'id';
    protected $fillable = ['uuid', 't_golonganpemohon','t_nik','t_nib','t_npwp','t_nama_pemohon','t_jalan_pemohon','t_rt_pemohon','t_rw_pemohon','t_kelurahan_pemohon','t_kecamatan_pemohon','t_kabupaten_pemohon','t_propinsi_pemohon','t_kodepos_pemohon','t_email_pemohon','t_nohp_pemohon','t_jabatan_pic','t_nik_pic','t_nama_pic','t_jalan_pic','t_rt_pic','t_rw_pic','t_kelurahan_pic','t_kecamatan_pic','t_kabupaten_pic','t_propinsi_pic','t_kodepos_pic','t_email_pic','t_nohp_pic', 't_userid', 't_npwpd'];
    protected static $logAttributes = ['uuid', 't_golonganpemohon','t_nik','t_nib','t_npwp','t_nama_pemohon','t_jalan_pemohon','t_rt_pemohon','t_rw_pemohon','t_kelurahan_pemohon','t_kecamatan_pemohon','t_kabupaten_pemohon','t_propinsi_pemohon','t_kodepos_pemohon','t_email_pemohon','t_nohp_pemohon','t_jabatan_pic','t_nik_pic','t_nama_pic','t_jalan_pic','t_rt_pic','t_rw_pic','t_kelurahan_pic','t_kecamatan_pic','t_kabupaten_pic','t_propinsi_pic','t_kodepos_pic','t_email_pic','t_nohp_pic', 't_userid', 't_npwpd'];

    public function golonganpemohon()
    {
        return $this->belongsTo(Golongan::class, 't_golonganpemohon');
    }
}
