<?php

namespace App\Models\View;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrackingView extends Model
{
    use HasFactory;

    protected $table = 't_permohonan';

    public function getdataByIdpermohonan($id)
    {
        $res = self::select(
                't_permohonan.uuid',
                't_jenispermohonan',
                't_tglpermohonan',
                't_nopermohonan',
                't_tahap_pendaftaran',
                't_status_permohonan',
                't_nama_pemohon',
                't_nama_pic',
                's_jenisperizinan.s_rekomendasi',
                's_jenisperizinan.s_biayaretribusi',
                't_tglvalidasi_berkas',
                't_status_validasi_berkas',
                't_keterangan_validasi_berkas',
                't_tglvalidasi_pejabat',
                't_status_validasi_pejabat',
                't_keterangan_validasi_pejabat',
                't_tglpengesahan',
                't_pengesahan.t_lokasi_file',
                't_pengesahan.t_statuscetak',
                't_pembayaran.t_tglpembayaran',

                't_validasi_teknis.t_skvalidasi_teknis',
                't_validasi_teknis.t_bapvalidasi_teknis',
                't_validasi_teknis.t_status_validasi_teknis',
                't_validasi_teknis.t_keterangan_validasi_teknis',
                't_validasi_teknis.t_tglvalidasi_teknis',

                's_opd.s_kodeopd',
                's_opd.s_namaopd',
                's_opd.s_singkatanopd',
            )
            ->leftJoin('t_pemohon', 't_pemohon.id', '=', 't_permohonan.t_idpemohon')
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id','=','t_permohonan.t_idperizinan')
            ->leftJoin('s_opd', 's_opd.id','=','s_jenisperizinan.s_idopd')
            ->leftJoin('t_validasi_berkas', 't_validasi_berkas.t_idpermohonan', '=', 't_permohonan.id')
            ->leftJoin('t_validasi_teknis', 't_validasi_teknis.t_idpermohonan', '=', 't_permohonan.id')
            ->leftJoin('t_validasi_pejabat', 't_validasi_pejabat.t_idpermohonan', '=', 't_permohonan.id')
            ->leftJoin('t_pengesahan', 't_pengesahan.t_idpermohonan', '=', 't_permohonan.id')
            ->leftJoin('t_pembayaran', 't_permohonan.id', '=', 't_pembayaran.t_idpermohonan')
            ->where('t_permohonan.id', $id)
            ->first();
            return $res;
    }

    public function getdata($request)
    {
        $tahun = substr($request->t_nopermohonan, 0, 4);
        $bulan = substr($request->t_nopermohonan, 4, 2);
        $noUrut = substr($request->t_nopermohonan, -6);

        $res = TrackingView::select(
                't_jenispermohonan',
                't_tglpermohonan',
                't_nopermohonan',
                't_tahap_pendaftaran',
                't_status_permohonan',
                't_nama_pemohon',
                't_nama_pic',
                's_jenisperizinan.s_rekomendasi',
                's_jenisperizinan.s_biayaretribusi',
                't_tglvalidasi_berkas',
                't_status_validasi_berkas',
                't_keterangan_validasi_berkas',
                't_tglvalidasi_pejabat',
                't_status_validasi_pejabat',
                't_keterangan_validasi_pejabat',
                't_tglpengesahan',
                't_pengesahan.t_lokasi_file',
                't_pengesahan.t_statuscetak',
                't_pembayaran.t_tglpembayaran',

                't_validasi_teknis.t_skvalidasi_teknis',
                't_validasi_teknis.t_bapvalidasi_teknis',
                't_validasi_teknis.t_status_validasi_teknis',
                't_validasi_teknis.t_keterangan_validasi_teknis',
                't_validasi_teknis.t_tglvalidasi_teknis',

                's_opd.s_kodeopd',
                's_opd.s_namaopd',
                's_opd.s_singkatanopd',
            )
            ->leftJoin('t_pemohon', 't_pemohon.id', '=', 't_permohonan.t_idpemohon')
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id','=','t_permohonan.t_idperizinan')
            ->leftJoin('s_opd', 's_opd.id','=','s_jenisperizinan.s_idopd')
            ->leftJoin('t_validasi_berkas', 't_validasi_berkas.t_idpermohonan', '=', 't_permohonan.id')
            ->leftJoin('t_validasi_teknis', 't_validasi_teknis.t_idpermohonan', '=', 't_permohonan.id')
            ->leftJoin('t_validasi_pejabat', 't_validasi_pejabat.t_idpermohonan', '=', 't_permohonan.id')
            ->leftJoin('t_pengesahan', 't_pengesahan.t_idpermohonan', '=', 't_permohonan.id')
            ->leftJoin('t_pembayaran', 't_permohonan.id', '=', 't_pembayaran.t_idpermohonan')
            ->where('t_nopermohonan', (int) $noUrut)
            ->whereYear('t_tglpermohonan', $tahun)
            ->whereMonth('t_tglpermohonan', $bulan)
            ->first();
            return $res;
    }
}
