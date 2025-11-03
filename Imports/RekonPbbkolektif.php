<?php

namespace App\Imports;

use App\Models\Pbb\PembayaranKodebayar;
use Maatwebsite\Excel\Concerns\ToModel;

class RekonPbbkolektif implements ToModel
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        return new PembayaranKodebayar([
            'KODE_BAYAR' => $row[0],
            'TGL_BAYAR_BANK' => $row[1],
            'TOTAL_POKOK' => $row[2],
            'TOTAL_DENDA' => $row[3],
            'JUMLAH_TOTAL' => $row[4],
            'GW_REFNUM' => $row[5],
            'SWITCHER_ID' => $row[6],
            'SETTLEMENT_DATE' => $row[7],
            'KD_BANK' => $row[8],
            'FLAG_DB' => $row[9],
        ]);
    }
}
