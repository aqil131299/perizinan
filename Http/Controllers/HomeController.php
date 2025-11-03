<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran\Pembayaran;
use App\Models\Pengesahan\Pengesahan;
use App\Models\Penyerahan\Penyerahan;
use App\Models\Permohonan\Pemohon;
use App\Models\Permohonan\Permohonan;
use Illuminate\Http\Request;
use App\Models\Setting\Pemda;
use App\Models\Validasi\ValidasiPejabat;
use App\Models\View\PermohonanView;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $month = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nop', 'Des'];

        $permohonan_perizinan = [
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '01')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '02')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '03')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '04')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '05')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '06')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '07')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '08')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '09')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '10')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '11')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '12')->where('s_jenisizin', 1)->count()
        ];

        $permohonan_nonperizinan = [
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '01')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '02')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '03')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '04')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '05')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '06')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '07')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '08')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '09')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '10')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '11')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereMonth('t_tglpermohonan', '12')->where('s_jenisizin', 2)->count()
        ];

        $izinterbit_perizinan = [
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '01')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '02')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '03')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpermohonan', '04')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpermohonan', '05')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpermohonan', '06')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpermohonan', '07')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpermohonan', '08')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpermohonan', '09')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpermohonan', '10')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpermohonan', '11')->where('s_jenisizin', 1)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpermohonan', '12')->where('s_jenisizin', 1)->count()
        ];

        $izinterbit_nonperizinan = [
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '01')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '02')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '03')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '04')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '05')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '06')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '07')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '08')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '09')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '10')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '11')->where('s_jenisizin', 2)->count(),
            (new PermohonanView())->chartPermohonan()->whereNotNull('t_tglpengesahan')->whereMonth('t_tglpengesahan', '12')->where('s_jenisizin', 2)->count()
        ];

        return view('home', [
            'data_pemda' => Pemda::orderBy('updated_at', 'desc')->first(),
            'countPemohon' => Pemohon::whereRaw("EXTRACT(YEAR from created_at)=" . date('Y'))->count(),
            'countPermohonan' => (Auth::user()->s_idrole == 3)
                ? Permohonan::where([['t_tahap_pendaftaran', 5], ['t_iduser_permohonan', Auth::user()->id]])->count()
                : Permohonan::where('t_tahap_pendaftaran', 5)->count(),
            'countValidasi' => (Auth::user()->s_idrole == 3)
                ? (new PermohonanView())->getdata()->whereNotNull('t_tglvalidasi_pejabat')->where('t_iduser_permohonan', Auth::user()->id)->count()
                : ValidasiPejabat::whereNotNull('id')->count(),
            'countPembayaran' => (Auth::user()->s_idrole == 3)
                ? (new PermohonanView())->getdata()->whereNotNull('t_tglpembayaran')->where('t_iduser_permohonan', Auth::user()->id)->count()
                : Pembayaran::whereNotNull('id')->count(),
            'countIzinTerbit' => (Auth::user()->s_idrole == 3)
                ? (new PermohonanView())->getdata()->whereNotNull('t_tglpengesahan')->where('t_iduser_permohonan', Auth::user()->id)->count()
                : Pengesahan::whereNotNull('id')->count(),
            'month' => json_encode($month),
            'chartPermohonanPerizinan' => json_encode($permohonan_perizinan, JSON_NUMERIC_CHECK),
            'chartPermohonanNonPerizinan' => json_encode($permohonan_nonperizinan, JSON_NUMERIC_CHECK),
            'chartizinterbitPerizinan' => json_encode($izinterbit_perizinan, JSON_NUMERIC_CHECK),
            'chartizinterbitNonPerizinan' => json_encode($izinterbit_nonperizinan, JSON_NUMERIC_CHECK)
        ]);
    }

    public function conterData(Request $request)
    {
        try {
            $data = [
                'success' => true,
                'message' => "Success",
                'counter' => [
                    'countPermohonan' => (Auth::user()->s_idrole == 3)
                        ? Permohonan::where([['t_tahap_pendaftaran', 5], ['t_iduser_permohonan', Auth::user()->id]])->whereYear(date('Y'))->count()
                        : Permohonan::where('t_tahap_pendaftaran', 5)->whereYear(date('Y'))->count(),
                    'countValidasi' => (Auth::user()->s_idrole == 3)
                        ? (new PermohonanView())->getdata()->whereNotNull('t_tglvalidasi_pejabat')->whereYear(date('Y'))->where('t_iduser_permohonan', Auth::user()->id)->count()
                        : ValidasiPejabat::whereNotNull('id')->whereYear(date('Y'))->count(),
                    'countPembayaran' => (Auth::user()->s_idrole == 3)
                        ? (new PermohonanView())->getdata()->whereNotNull('t_tglpembayaran')->whereYear(date('Y'))->where('t_iduser_permohonan', Auth::user()->id)->count()
                        : Pembayaran::whereNotNull('id')->whereYear(date('Y'))->count(),
                    'countIzinTerbit' => (Auth::user()->s_idrole == 3)
                        ? (new PermohonanView())->getdata()->whereNotNull('t_tglpengesahan')->whereYear(date('Y'))->where('t_iduser_permohonan', Auth::user()->id)->count()
                        : Pengesahan::whereNotNull('id')->whereYear(date('Y'))->count(),
                ]
            ];

            return response()->json($data, 200);
        } catch (\Throwable $th) {
            report($th);
            return response()->json([
                'success' => true,
                'message' => "Error",
            ], 200);
        }
    }

    public function getNotifikasi()
    {
        $user = Auth()->user();

        $permohonan = new Permohonan;

        $permohonanMasuk =  $permohonan->with(['pemohon', 'jenisperizinan'])->where('t_persetujuan', 1)
            ->where('t_status_permohonan', 1)->get();

        $permohonanKecamatan =  $permohonan->with(['pemohon', 'jenisperizinan'])->where('t_persetujuan', 1)
            ->where('t_status_permohonan', 2)->get();

        $permohonanValidasiTeknis =  $permohonan->with(['pemohon', 'jenisperizinan'])->where('t_persetujuan', 1)
            ->where('t_status_permohonan', 3)->get();

        $response = [
            'jumlah_permohonan_masuk' => $permohonanMasuk->count(),
            'jumlah_permohonan_validkecamatan' => $permohonanKecamatan->count(),
            'jumlah_permohonan_validteknis' => $permohonanValidasiTeknis->count(),
            'permohonan_masuk' => $permohonanMasuk->toArray(),
            'permohonan_validkecamatan' => $permohonanKecamatan->toArray(),
            'permohonan_validteknis' => $permohonanValidasiTeknis->toArray(),
        ];

        return response()->json($response);
    }
}
