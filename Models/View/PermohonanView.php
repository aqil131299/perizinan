<?php

namespace App\Models\View;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class PermohonanView extends Model
{
    use HasFactory;

    protected $table = 't_permohonan';

    public function datagrid($request, $sudahPengesahan = false)
    {
        $response = PermohonanView::select(
            't_permohonan.id',
            't_permohonan.uuid',
            't_permohonan.t_stts_retribusi',
            't_jenispermohonan',
            't_tglpermohonan',
            's_namaperizinan',
            't_nama_pemohon',
            't_persetujuan',
            't_latitude',
            't_longitude',
            't_kodebilling',
            't_tahap_pendaftaran',
            't_status_permohonan',
            't_iduser_permohonan',
            't_tglvalidasi_berkas',
            't_status_validasi_berkas',
            's_jenisperizinan.s_rekomendasi',
            's_jenisperizinan.s_biayaretribusi',
            's_jenisperizinan.s_waktupengerjaan',
            's_jenisperizinan.s_idopd',
            's_jenisperizinan.s_rekomendasi_kecamatan',
            't_tglvalidasi_teknis',
            't_status_validasi_teknis',
            't_tglvalidasi_pejabat',
            't_status_validasi_pejabat',
            't_pengesahan.id as pengesahanId',
            't_pengesahan.t_lokasi_file',
            't_pengesahan.t_tglpengesahan',
            't_pengesahan.t_statuscetak',
            't_pengesahan.t_nosurat',
            'users.s_idrole',
            't_pembayaran.t_nobukti',
            't_pembayaran.t_tglpembayaran',
            't_pembayaran.t_nobukti',
            't_pembayaran.t_jmlhpembayaran',
            't_permohonan.t_jmlh_retribusi',
            't_rekomendasi_kecamatan.t_tglrekomendasi',
            't_rekomendasi_kecamatan.t_norekomendasi',
            't_rekomendasi_kecamatan.t_surat_rekomendasi',

            't_rekomendasi_desa.t_tglrekomendasi as rekomendasi_desa',
            't_rekomendasi_desa.t_norekomendasi as norekomendasi_desa',
            't_rekomendasi_desa.t_surat_rekomendasi as srat_rekomendasi_desa',
            's_opd.s_namaopd'
        )
            ->selectRaw("to_char(t_tglpermohonan, 'YYYYMM') || lpad((t_nopermohonan)::text, 6, '0') as nopermohonan")
            ->leftJoin('t_pemohon', 't_pemohon.id', '=', 't_permohonan.t_idpemohon')
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id', '=', 't_permohonan.t_idperizinan')
            ->leftJoin('s_opd', 's_opd.id', '=', 's_jenisperizinan.s_idopd')
            ->leftJoin('t_rekomendasi_desa', 't_permohonan.id', '=', 't_rekomendasi_desa.t_idpermohonan')
            ->leftJoin('t_rekomendasi_kecamatan', 't_permohonan.id', '=', 't_rekomendasi_kecamatan.t_idpermohonan')
            ->leftJoin('t_validasi_berkas', 't_permohonan.id', '=', 't_validasi_berkas.t_idpermohonan')
            ->leftJoin('t_validasi_teknis', 't_permohonan.id', '=', 't_validasi_teknis.t_idpermohonan')
            ->leftJoin('t_validasi_pejabat', 't_permohonan.id', '=', 't_validasi_pejabat.t_idpermohonan')
            ->leftJoin('t_pengesahan', 't_permohonan.id', '=', 't_pengesahan.t_idpermohonan')
            ->leftJoin('t_pembayaran', 't_permohonan.id', '=', 't_pembayaran.t_idpermohonan')
            ->leftJoin('t_persetujuan_bupati', 't_permohonan.id', '=', 't_persetujuan_bupati.t_idpermohonan')
            ->leftJoin('users', 'users.id', '=', 't_permohonan.t_iduser_permohonan');

        if (!$sudahPengesahan) {
            $response = !empty($request['sorting']) ?
                $response->orderBy($request['sorting']['key'], $request['sorting']['order']) :
                $response->orderBy('t_tglpermohonan', 'desc');
        } else {
            $response = $response->orderBy('t_pengesahan.t_tglpengesahan', 'desc');
        }

        $response = !empty($request['filter']['jenispermohonan']) ? $response->where('t_jenispermohonan', '=', $request['filter']['jenispermohonan']) : $response;

        $response = !empty($request['filter']['nopermohonan']) ? $response = $response->whereRaw(" to_char(t_tglpermohonan, 'YYYYMM')||LPAD(t_nopermohonan::text, 6, '0') like '%" . $request['filter']['nopermohonan'] . "%' ") : $response;

        if (!empty($request['filter']['tglpermohonan'])) {
            $tgl = explode(" - ", $request['filter']['tglpermohonan']);
            $tgl_0 = Carbon::parse($tgl[0])->format('Y-m-d');
            $tgl_1 = Carbon::parse($tgl[1])->format('Y-m-d');
            $response = $response->whereBetween('t_tglpermohonan', [$tgl_0, $tgl_1]);
        }

        $response = !empty($request['filter']['jenisperizinan']) ? $response->where('s_namaperizinan', 'ilike', "%" . $request['filter']['jenisperizinan'] . "%") : $response;
        $response = !empty($request['filter']['namapemohon']) ? $response->where('t_nama_pemohon', 'ilike', "%" . $request['filter']['namapemohon'] . "%") : $response;

        if (Auth::user()->hasRole('pejabat-skpd')) {
            $response = $response->where('s_jenisperizinan.s_idopd', Auth::user()->s_idopd);
        }

        if (!empty($request['filter']['status'])) {
            if ($request['filter']['status'] == 1) {
                $response->where('t_persetujuan', 0);
            } elseif ($request['filter']['status'] == 2) {
                $response->where('t_persetujuan', 1);
                $response->where('t_status_permohonan', 1)->orWhere('t_status_permohonan', 3);
                // $response->where('s_rekomendasi', 2);
            } elseif ($request['filter']['status'] == 3) {
                $response->where('t_persetujuan', 1);
                $response->where('t_status_permohonan', 1);
                $response->where('s_rekomendasi', 1);
            } elseif ($request['filter']['status'] == 4) {
                $response->where('t_persetujuan', 1)
                    ->where('t_status_permohonan', 2)
                    ->orWhere('t_status_permohonan', 3);
                $response->where('t_status_validasi_berkas', '=', 'Y')->orWhere('t_status_validasi_teknis', '=', 'Y');
            } elseif ($request['filter']['status'] == 5) {
                $response->where('t_persetujuan', 1);
                $response->where('t_status_permohonan', 4);
                $response->where('s_biayaretribusi', 2);
            } elseif ($request['filter']['status'] == 6) {
                $response->where('t_persetujuan', 1);
                $response->where('t_status_permohonan', 4)->orWhere('t_status_permohonan', 5);
            } elseif ($request['filter']['status'] == 7) {
                $response->where('t_persetujuan', 1);
                $response->where('t_status_permohonan', 6);
            } else {
                $response->where('t_persetujuan', 1);
                $response->where('t_status_permohonan', 2);
                $response->where('t_status_validasi_berkas', 'T');
            }
        }

        // $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        return $response;
    }

    public function getdata()
    {
        $response = PermohonanView::select('t_permohonan.id')
            ->leftJoin('t_validasi_berkas', 't_permohonan.id', '=', 't_validasi_berkas.t_idpermohonan')
            ->leftJoin('t_validasi_teknis', 't_permohonan.id', '=', 't_validasi_teknis.t_idpermohonan')
            ->leftJoin('t_validasi_pejabat', 't_permohonan.id', '=', 't_validasi_pejabat.t_idpermohonan')
            ->leftJoin('t_pembayaran', 't_permohonan.id', '=', 't_pembayaran.t_idpermohonan')
            ->leftJoin('t_pengesahan', 't_permohonan.id', '=', 't_pengesahan.t_idpermohonan')
            ->leftJoin('t_persetujuan_bupati', 't_permohonan.id', '=', 't_persetujuan_bupati.t_idpermohonan')
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id', '=', 't_permohonan.t_idperizinan');

        if (Auth::user()->s_idrole == 7) {
            $response = $response->where('s_jenisperizinan.s_idopd', Auth::user()->s_idopd);
        }
        return $response;
    }

    public function chartPermohonan()
    {
        $response = PermohonanView::select('t_permohonan.id')
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id', '=', 't_permohonan.t_idperizinan')
            ->leftJoin('t_pengesahan', 't_permohonan.id', '=', 't_pengesahan.t_idpermohonan')
            ->whereYear('t_tglpermohonan', date('Y'))
            ->where('t_persetujuan', 1);

        if (Auth::user()->s_idrole == 3) {
            $response->where('t_iduser_permohonan', Auth::user()->id);
        }

        return $response;
    }
}
