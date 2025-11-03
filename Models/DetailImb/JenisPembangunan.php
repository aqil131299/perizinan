<?php

namespace App\Models\DetailImb;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JenisPembangunan extends Model
{
    use HasFactory;

    protected $table = 's_jenis_pembangunan_imb';
    protected $fillable = [
        'keterangan',
    ];

    public function tarifBangunan()
    {
        return $this->hasMany(TarifBangunan::class, 'jenispembangunanid');
    }

    // protected $with = ['tarifBangunan'];
}
