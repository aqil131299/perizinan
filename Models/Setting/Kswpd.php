<?php

namespace App\Models\Setting;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class Kswpd extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 's_kswpd';
    protected $fillable = ['s_active'];
    protected static $logAttributes = ['s_active'];
}
