<?php

namespace App\Models\Setting;

use App\Models\Dropdown\Status;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class LoginBackground extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 's_background';
    protected $fillable = ['s_thumbnail', 's_id_status', 's_iduser'];
    protected static $logAttributes = ['s_thumbnail', 's_id_status', 's_iduser'];

    public function Status()
    {
        return $this->belongsTo(Status::class, 's_id_status', 's_id_status');
    }
}
