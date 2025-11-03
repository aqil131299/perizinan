<?php

namespace App\Models\DetailIzjinGangguan;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IndexGangguan extends Model
{
    use HasFactory;

    protected $table = 's_indexgangguan_ho';

    public function keterangan()
    {
        return $this->hasMany(KeteranganGangguan::class, 's_indexgangguanid');
    }

    protected $with = ['keterangan'];
}
