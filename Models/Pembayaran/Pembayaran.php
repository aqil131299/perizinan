<?php

namespace App\Models\Pembayaran;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class Pembayaran extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_pembayaran';
    protected $fillable = ['uuid', 't_idpermohonan', 't_nobukti', 't_tglpembayaran', 't_via_pembayaran', 't_jmlhpembayaran'];
    protected static $logAttributes = ['uuid', 't_idpermohonan', 't_nobukti', 't_tglpembayaran', 't_via_pembayaran', 't_jmlhpembayaran'];

}
