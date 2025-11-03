<?php

namespace App\Http\Traits;

use App\Models\Penyerahan\Penyerahan;
use App\Models\Validasi\ValidasiBerkas;
use App\Models\Validasi\ValidasiPejabat;

/**
 *
 */
trait DatagridPenyerahan
{
    public function pengesaahan($filter)
    {
        $penyerahan = ValidasiPejabat::select(
            't_permohonan.id',
            't_permohonan.uuid',
            's_namaperizinan',
            't_nama_pemohon',
            't_tglpermohonan'
        );
        $penyerahan = $penyerahan->join('t_permohonan', 't_permohonan.id', '=', 't_validasi_pejabat.t_idpermohonan')
            ->leftJoin('t_pemohon', 't_pemohon.id', '=', 't_permohonan.t_idpemohon')
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id', '=', 't_permohonan.t_idperizinan')
            ->leftJoin('t_penyerahan', 't_pemohon.id', '=', 't_penyerahan.t_idpermohonan')
            ->selectRaw("to_char(t_tglpermohonan, 'YYYYMM') || lpad((t_nopermohonan)::text, 6, '0') as nopermohonan");

        return $penyerahan;
    }
}
