<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class DasarHukum extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 's_dasar_hukum';
    protected $fillable = ['uuid', 's_idperizinan','s_keterangan','s_tahun', 's_status', 's_dir_file'];
    protected static $logAttributes = ['uuid', 's_idperizinan','s_keterangan','s_tahun', 's_status', 's_dir_file'];
}
