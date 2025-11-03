<?php

namespace App\Http\Traits;

use App\Models\Validasi\ValidasiBerkas;

/**
 *  Trait
 */
trait DatagridValidasiPejabat
{
    public function dataGridBelum($filter)
    {
        $data = ValidasiBerkas::select(
            't_permohonan.id',
            't_permohonan.uuid',
            't_jenispermohonan',
            's_namaperizinan',
            't_nama_pemohon',
            't_tglvalidasi_berkas',
            't_tglpermohonan',
            't_validasi_pejabat.t_status_validasi_pejabat',
            't_validasi_pejabat.t_tglvalidasi_pejabat',
            's_biayaretribusi',
            's_waktupengerjaan',
        );
        $data = $data->join('t_permohonan', 't_permohonan.id', '=', 't_validasi_berkas.t_idpermohonan')
            ->leftJoin('t_rekomendasi_desa', 't_permohonan.id', '=', 't_rekomendasi_desa.t_idpermohonan')
            ->join('t_pemohon', 't_pemohon.id', '=', 't_permohonan.t_idpemohon')
            ->join('s_jenisperizinan', 's_jenisperizinan.id', '=', 't_permohonan.t_idperizinan')
            ->leftJoin('t_validasi_teknis', 't_permohonan.id', '=', 't_validasi_teknis.t_idpermohonan')
            ->leftJoin('t_validasi_pejabat', 't_permohonan.id', '=', 't_validasi_pejabat.t_idpermohonan')
            ->selectRaw("to_char(t_tglpermohonan, 'YYYYMM') || lpad((t_nopermohonan)::text, 6, '0') as nopermohonan");

        return $data;
    }
}
