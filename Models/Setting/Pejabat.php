<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class Pejabat extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 's_pejabat';
    protected $fillable = ['uuid', 's_nippejabat','s_namapejabat', 's_jabatanpejabat', 's_pangkatpejabat', 's_ttd', 's_active'];
    protected static $logAttributes = ['uuid', 's_nippejabat','s_namapejabat', 's_jabatanpejabat', 's_pangkatpejabat', 's_ttd', 's_active'];

}
