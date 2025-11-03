<?php

namespace App\Models\Setting;

use App\Models\Dropdown\JenisPermohonan;
use App\Models\Permohonan\FilePersyaratanPermohonan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class SettingPersyaratan extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 's_persyaratan';
    protected $fillable = ['uuid', 's_idperizinan','s_idjenispermohonan','s_namapersyaratan','s_order', 's_is_wajib', 's_is_aktip'];
    protected static $logAttributes = ['uuid', 's_idperizinan','s_idjenispermohonan','s_namapersyaratan','s_order'];

    public function filePersyaratan()
    {
        return $this->hasMany(FilePersyaratanPermohonan::class, 't_idpersyaratan');
    }

    public function jenispermohonan()
    {
        return $this->belongsTo(JenisPermohonan::class, 's_idjenispermohonan');
    }
}
