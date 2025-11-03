<?php

namespace App\Models\DetailPermohonan;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;

class IjinGangguan extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 't_detile_izin_gangguan';
    protected $fillable = [
        't_permohonan_id',
        't_index_lokasi',
        't_tarif_dasar',
        't_index_gangguan',
        't_luas_usaha',
        't_panjang',
        't_lebar'
    ];
    protected $logAttributes = [
        't_permohonan_id',
        't_index_lokasi',
        't_tarif_dasar',
        't_index_gangguan',
    ];
}
