<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class JenisObjek extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 's_jenisobjek';
    protected $fillable = [
        'uuid',
        's_idperizinan',
        's_field_name',
        's_label',
        's_input_type',
        's_data_input_type',
        's_list_data',
        's_option_inputtext',
        's_tahap_permohonan',
        's_is_active',
    ];

    protected static $logAttributes = [
        'uuid',
        's_idperizinan',
        's_field_name',
        's_label',
        's_input_type',
        's_data_input_type',
        's_option_inputtext',
        's_tahap_permohonan'
    ];

    public function perizinan()
    {
        // return $this->belongsTo(JenisPerizinan::class, 's_idperizinan');
        return $this->belongsToMany(
            JenisPerizinan::class,
            'jenisobjek_jenisperijinan',
            'jenisperijinan_id',
            'jenisobjek_id'
        );
    }
}
