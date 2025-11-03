<?php

namespace App\Helpers;

use App\Models\Setting\Pemda;

class MenuHelper
{

    function terbilang($number)
    {
        $x = abs($number);
        $angka = array(
            "", "Satu", "Dua", "Tiga", "Empat", "Lima",
            "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"
        );
        $temp = "";
        if ($x < 12) {
            $temp = " " . $angka[$x];
        } else if ($x < 20) {
            $temp = $this->terbilang($x - 10) . " Belas";
        } else if ($x < 100) {
            $temp = $this->terbilang($x / 10) . " Puluh" . $this->terbilang($x % 10);
        } else if ($x < 200) {
            $temp = " Seratus" . $this->terbilang($x - 100);
        } else if ($x < 1000) {
            $temp = $this->terbilang($x / 100) . " Ratus" . $this->terbilang($x % 100);
        } else if ($x < 2000) {
            $temp = " Seribu" . $this->terbilang($x - 1000);
        } else if ($x < 1000000) {
            $temp = $this->terbilang($x / 1000) . " Ribu" . $this->terbilang($x % 1000);
        } else if ($x < 1000000000) {
            $temp = $this->terbilang($x / 1000000) . " Juta" . $this->terbilang($x % 1000000);
        } else if ($x < 1000000000000) {
            $temp = $this->terbilang($x / 1000000000) . " Milyar" . $this->terbilang(fmod($x, 1000000000));
        } else if ($x < 1000000000000000) {
            $temp = $this->terbilang($x / 1000000000000) . " Trilyun" . $this->terbilang(fmod($x, 1000000000000));
        }
        return $temp;
    }

    public static function hitungDenda($jmlhpajak, $tgljatuhtempo)
    {
        $jatuhtempo = date('Y-m-d', strtotime($tgljatuhtempo));
        $tglsekarang = date('Y-m-d');
        $ts1 = strtotime($jatuhtempo);
        $ts2 = strtotime($tglsekarang);

        $year1 = date('Y', $ts1);
        $year2 = date('Y', $ts2);

        $month1 = date('m', $ts1);
        $month2 = date('m', $ts2);

        $day1 = date('d', $ts1);
        $day2 = date('d', $ts2);
        if ($day1 < $day2) {
            $tambahanbulan = 1;
        } else {
            $tambahanbulan = 0;
        }

        $jmlbulan = (($year2 - $year1) * 12) + ($month2 - $month1 + $tambahanbulan);
        if ($jmlbulan > 24) {
            $jmlbulan = 24;
            $jmldenda = $jmlbulan * 2 / 100 * $jmlhpajak;
        } elseif ($jmlbulan <= 0) {
            $jmlbulan = 0;
            $jmldenda = $jmlbulan * 2 / 100 * $jmlhpajak;
        } else {
            $jmldenda = $jmlbulan * 2 / 100 * $jmlhpajak;
        }

        $data = [
            'jmlbulan' => $jmlbulan,
            'jmldenda' => round($jmldenda)
        ];

        return $data;
    }

    public static function namaBulan($a)
    {
        $aBulan = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'Nopember',
            '12' => 'Desember',
        ];
        return $aBulan[$a];
    }

    public static function logoPemda(): string
    {
        $pemda = Pemda::first()->toArray();

        return (is_null($pemda['s_logo']) || $pemda['s_logo'] == "") ?
            'img/default-logo.png' :
            'storage/' . $pemda['s_logo'];
    }

    public static function formatNoPendaftaran($tglpendaftaran, $nopendaftaran): string
    {
        return date('Y', strtotime($tglpendaftaran)) . '.' .
            date('m', strtotime($tglpendaftaran)) . '.' .
            str_pad($nopendaftaran, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @param int $number
     * @return string
     */
    public static function numberToRomanRepresentation($number)
    {
        $map = array('M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1);
        $returnValue = '';
        while ((int) $number > 0) {
            foreach ($map as $roman => $int) {
                if ($number >= $int) {
                    $number -= $int;
                    $returnValue .= $roman;
                    break;
                }
            }
        }
        return $returnValue;
    }

    // public static function getAlamatPemohon(array $pemohon): string
    // {

    //     return $pemohon['t_golonganpemohon'] == 1 ?
    //     $pemohon['t_jalan_pemohon'] . :
    //     $pemohon['t_jalan_pemohon']
    // }

    public function cariDataArray($id, $dataArr, $keycari) {
        $result  = null;
        foreach ($dataArr as $key => $value) {
            if ($id == $value->$keycari) {
                $result = $value->t_isiobjek;
            }
        }
        return $result;
    }
}
