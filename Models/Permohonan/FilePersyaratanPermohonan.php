<?php

namespace App\Models\Permohonan;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class FilePersyaratanPermohonan extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_file_persyaratan_permohonan';
    protected $fillable = ['uuid', 't_idpermohonan','t_idpersyaratan','t_idperizinan','t_iduser_upload','t_directory_file', 't_nama_file','t_tglupload','t_keterangan_file'];
    protected static $logAttributes = ['uuid', 't_idpermohonan','t_idpersyaratan','t_idperizinan','t_iduser_upload','t_directory_file', 't_nama_file','t_tglupload','t_keterangan_file'];
}
