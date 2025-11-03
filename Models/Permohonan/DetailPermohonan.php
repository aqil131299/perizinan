<?php

namespace App\Models\Permohonan;

use App\Http\Controllers\Setting\SettingJenisObjekController;
use App\Models\Setting\JenisObjek;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class DetailPermohonan extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_detail_permohonan';
    protected $primaryKey = 'id';
    protected $fillable = ['uuid', 't_idpermohonan','t_idperizinan','t_idobjek','t_isiobjek'];
    protected static $logAttributes = ['uuid', 't_idpermohonan','t_idperizinan','t_idobjek','t_isiobjek'];

    public function objek()
    {
        return $this->belongsTo(JenisObjek::class, 't_idobjek');
    }
}
