<?php

namespace App\Http\Traits;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Estimasi Waktu
 */

trait EstimasiWaktuTrait
{
    public function waktuPelayanan($startDate, $waktupengerjaan)
    {
        try {

            $endDate = Carbon::now();

            $day = Carbon::parse($startDate)->diffInDays($endDate);
            $hour = Carbon::parse($startDate)->diffInHours($endDate);
            $minute = Carbon::parse($startDate)->diffInMinutes($endDate);
            $second = Carbon::parse($startDate)->diffInSeconds($endDate);

            $selisihHari = $day - $waktupengerjaan;

            if($selisihHari < 0){
                $color = 'text-green';
                $text = '';
            }else{
                $color = 'text-red';
                $text = 'Lebih ';
            }

            $res = '<span class="'.$color.'">'. $text . $selisihHari .' Hari, '
            . Carbon::parse($hour)->format('H') .' Jam, '
            . Carbon::parse($minute)->format('i') .' Menit, '
            . Carbon::parse($second)->format('s') .' Detik</span>';

        } catch (\Throwable $th) {
            $res = $th->getMessage();
        }

        return $res;
    }

}
