<?php

namespace App\Http\Traits;

use App\Models\Validasi\ValidasiBerkas;

/**
 * Datagrid Verifikasi Berkas
 */
trait DatagridVerifiaksiBerkas
{

    public function gridSudah($request)
    {
        $data = ValidasiBerkas::select(
            't_permohonan.id',
            't_permohonan.uuid',
            't_permohonan.t_jenispermohonan',
            's_namaperizinan',
            't_nama_pemohon',
            't_tglvalidasi_berkas',
            't_status_validasi_berkas'
        );
        $data = $data->join('t_permohonan', 't_permohonan.id', '=', 't_validasi_berkas.t_idpermohonan')
            ->leftJoin('t_pemohon', 't_pemohon.id', '=', 't_permohonan.t_idpemohon')
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id', '=', 't_permohonan.t_idperizinan')
            ->selectRaw("to_char(t_tglpermohonan, 'YYYYMM') || lpad((t_nopermohonan)::text, 6, '0') as nopermohonan");

        return $data;
    }
}
