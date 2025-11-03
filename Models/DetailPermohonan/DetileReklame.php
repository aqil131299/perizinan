<?php

namespace App\Models\DetailPermohonan;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class DetileReklame extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_detile_reklame';
    protected $fillable = [
        't_permohonan_id',
        't_njopr',
        't_nspr',
        't_nsr',
        't_jmlh_retribusi',

    ];

    protected $logAttributes = [
        't_permohonan_id',
        't_njopr',
        't_nspr',
        't_nsr',
        't_jmlh_retribusi',

    ];

}
