<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class Opd extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 's_opd';
    protected $fillable = ['uuid', 's_kodeopd','s_namaopd','s_singkatanopd'];
    protected static $logAttributes = ['uuid', 's_kodeopd','s_namaopd','s_singkatanopd'];

}
