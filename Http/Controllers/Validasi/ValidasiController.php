<?php

namespace App\Http\Controllers\Validasi;

use App\Http\Controllers\Controller;
use App\Http\Traits\DatagridValidasiPejabat;
use App\Http\Traits\EstimasiWaktuTrait;
use App\Http\Traits\ResponseDatagrid;
use App\Http\Traits\RetribusiIzin\IzinReklame;
use App\Http\Traits\RetribusiIzin\PerhitunganRetribusi;
use App\Models\DetailPermohonan\DetailImb;
use App\Models\Permohonan\DetailPermohonan;
use App\Models\Permohonan\Permohonan;
use App\Models\Setting\JenisPerizinan;
use App\Models\Setting\Pemda;
use App\Models\Setting\SettingPersyaratan;
use App\Models\Validasi\ValidasiBerkas;
use App\Models\Validasi\ValidasiPejabat;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use MPDF;

class ValidasiController extends Controller
{
    use DatagridValidasiPejabat, ResponseDatagrid, PerhitunganRetribusi;
    use EstimasiWaktuTrait;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $permohonan = Permohonan::join('t_validasi_berkas', 't_validasi_berkas.t_idpermohonan', '=', 't_permohonan.id')
            ->leftJoin('t_validasi_teknis', 't_permohonan.id', '=', 't_validasi_teknis.t_idpermohonan')
            ->join('s_jenisperizinan', 's_jenisperizinan.id', '=', 't_permohonan.t_idperizinan')
            ->where('t_status_validasi_berkas', 'Y')
            ->doesntHave('validasi')
            ->whereRaw('CASE WHEN s_jenisperizinan.s_rekomendasi = 1 THEN
                t_validasi_teknis.t_tglvalidasi_teknis is not null ELSE FALSE END')
            ->count();

        return view('validasi-pejabat.index', [
            'infoBelumValidasi' => $permohonan,
            'infoDisetujui' => ValidasiPejabat::where('t_status_validasi_pejabat', 'Y')->count(),
            'infoTidakDisetujui' => ValidasiPejabat::where('t_status_validasi_pejabat', 'N')->count()
        ]);
    }

    public function add(string $uuid)
    {
        $permohonan = Permohonan::query()->with(['filePersyaratan', 'verifikasiTeknis', 'detailobjek.objek'])
            ->firstWhere('uuid', $uuid);

        $waktuPengerjaan = $permohonan->jenisperizinan['s_waktupengerjaan'];
        $startDate = Carbon::parse($permohonan['t_tglpermohonan'])->addDays($waktuPengerjaan);

        $estimasiWaktu = $this->waktuPelayanan($startDate, $waktuPengerjaan);

        return view('validasi-pejabat.add', [
            'waktupelayanan' => $estimasiWaktu,
            'permohonan' => $permohonan,
            'persyaratan' => SettingPersyaratan::whereIn('id', $permohonan->filePersyaratan->pluck('t_idpersyaratan')->toArray())->get()
        ]);
    }

    public function store(Request $request, string $uuid)
    {
        $request->validate([
            't_keterangan_validasi' => 'required'
        ]);
        $permohonan = Permohonan::firstWhere('uuid', $uuid);
        $kodeBilling = null;
        $jmlhretribusi = null;

        try {
            ValidasiPejabat::create([
                't_idpermohonan' => $permohonan->id,
                't_tglvalidasi_pejabat' => Carbon::now(),
                't_iduser_validasi_pejabat' => Auth::user()->id,
                't_keterangan_validasi_pejabat' => $request->t_keterangan_validasi,
                't_status_validasi_pejabat' => $request->t_status_validasi_pejabat,
                't_novalidasi' => ValidasiPejabat::whereYear('t_tglvalidasi_pejabat', date('Y'))->max('t_novalidasi') + 1,
                't_tgljatuhtempo' => Carbon::now()->addDay(15)
            ]);

            $jmlhretribusi = (int) str_replace('.', '', $request['t_jmlh_retribusi']);
            if ($permohonan->t_idperizinan == 3) {
                $jmlhRetribusi = (int) str_replace('.', '', $request['t_jmlh_retribusi']);
                $this->simpanRetribusiReklame([
                    't_permohonan_id' => $permohonan->id,
                    't_njopr' => (int) str_replace('.', '', $request['njopr']),
                    't_nspr' => (int) str_replace('.', '', $request['nspr']),
                    't_nsr' => (int) str_replace('.', '', $request['nsr']),
                    't_jmlh_retribusi' => $jmlhRetribusi
                ]);
            } elseif ($permohonan->t_idperizinan == 12) {
                $detailImb = DetailImb::where('t_permohonan_id', $permohonan->id)->first();
                $jmlhretribusi = $detailImb['total_retribusi'];
            }

            $kodeBilling = Carbon::now()->isoFormat('YYMM')
                . str_pad($permohonan->t_idperizinan, 3, '0', STR_PAD_LEFT)
                . str_pad($permohonan->t_nopermohonan, 5, '0', STR_PAD_LEFT);


            $permohonan->update([
                't_status_permohonan' => 5,
                't_kodebilling' => $kodeBilling,
                't_jmlh_retribusi' => $jmlhretribusi
            ]);

            session()->flash('success', 'Validasi Berhasil Diproses!');
        } catch (\Throwable $th) {
            session()->flash('error', $th->getMessage());
            Log::info($th);
        }

        return redirect('validasi-pejabat');
    }

    public function dataGridBelumValidasi(Request $request)
    {
        $response = $this->dataGridBelum($request['filter'])
            ->whereNull('t_tglvalidasi_pejabat')
            ->where('t_status_validasi_berkas', 'Y')
            ->whereRaw('CASE WHEN s_jenisperizinan.s_rekomendasi = 1 THEN
                t_validasi_teknis.t_tglvalidasi_teknis is not null ELSE FALSE END');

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

        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];

        foreach ($response as $v) {

            $waktuPengerjaan = $v['s_waktupengerjaan'];
            $startDate = Carbon::parse($v['t_tglpermohonan'])->addDays($waktuPengerjaan);

            $estimasiWaktu = $this->waktuPelayanan($startDate, $waktuPengerjaan);

            $dataArr[] = [
                'aksi' => '<a href="' . route('validasi-pejabat.add', $v['uuid']) . '" class="btn btn-primary btn-xs" title="Validasi Permohonan"> <i class="fas fa-clipboard-check"></i> Validasi </a> <a href="' . route('pendaftaran.detail-permohonan', $v['uuid']) . '" class="btn btn-info btn-xs m-1" title="Lihat Detail Permohoann" target="_blank">
                <span class="fas fa-eye"></span> Detail</a>',
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglverifikasi' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y H:i:s'),
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'estimasi' => $estimasiWaktu,
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function dataGridSudahValidasi(Request $request)
    {
        $response = $this->dataGridBelum($request)
            ->whereNotNull('t_tglvalidasi_pejabat');

        $response = !empty($request['filter']['jenispermohonan']) ? $response->where('t_jenispermohonan', '=', $request['filter']['jenispermohonan']) : $response;

        $response = !empty($request['filter']['nopermohonan']) ? $response = $response->whereRaw(" to_char(t_tglpermohonan, 'YYYYMM')||LPAD(t_nopermohonan::text, 6, '0') like '%" . $request['filter']['nopermohonan'] . "%' ") : $response;

        if (!empty($request['filter']['tglvalidasi'])) {
            $tgl = explode(" - ", $request['filter']['tglvalidasi']);
            $tgl_0 = Carbon::parse($tgl[0])->format('Y-m-d');
            $tgl_1 = Carbon::parse($tgl[1])->format('Y-m-d');
            $response = $response->whereBetween('t_tglvalidasi_pejabat', [$tgl_0, $tgl_1]);
        }

        $response = !empty($request['filter']['jenisperizinan']) ? $response->where('s_namaperizinan', 'ilike', "%" . $request['filter']['jenisperizinan'] . "%") : $response;
        $response = !empty($request['filter']['namapemohon']) ? $response->where('t_nama_pemohon', 'ilike', "%" . $request['filter']['namapemohon'] . "%") : $response;
        $response = !empty($request['filter']['status']) ? $response->where('t_status_validasi_pejabat', '=', $request['filter']['status']) : $response;

        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);

        $dataArr = [];
        foreach ($response as $v) {

            $bntValidasi = '<a href="' . route('validasi-pejabat.cetak', $v['uuid']) . '" target="_blank" class="btn btn-warning btn-xs" title="Cetak Hasil Validasi Permohonan"><i class="fa fa-print"></i> Hasil Validasi</a>';
            $btnSkrd = ($v['s_biayaretribusi'] == 2) ? '<a href="' . route('validasi-pejabat.cetakskrd', $v['uuid']) . '" target="_blank" class="btn btn-warning btn-xs" title="Cetak SKRD"><i class="fa fa-print"></i> SKRD </a>' : '';
            $btnDetile = '<a href="' . route('pendaftaran.detail-permohonan', $v['uuid']) . '" class="btn btn-info btn-xs m-1" title="Lihat Detail Permohoann" target="_blank">
            <span class="fas fa-eye"></span> Detail</a>';

            $dataArr[] = [
                'aksi' => $bntValidasi . ' ' . $btnSkrd .' ' . $btnDetile,
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tgl_verifikasi' => Carbon::parse($v['t_tglvalidasi_pejabat'])->format('d-m-Y H:i:s'),
                'namap_emohon' => $v['t_nama_pemohon'],
                'jensi_perizinan' => $v['s_namaperizinan'],
                'status_validasi_pejabat' => ($v['t_status_validasi_pejabat'] == 'Y')
                    ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Disetujui</span>'
                    : '<span class="btn btn-xs btn-danger"><i class="fa fa-minus-circle"></i> Tidak Disetujui</span>'
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function cetakhasilvalidasi(string $uuid)
    {
        $data = Permohonan::where('uuid', $uuid)->first();
        $nopermohonan = date('Ym', strtotime($data->t_tglpermohonan)) . str_pad($data->t_nopermohonan, 6, '0', STR_PAD_LEFT);
        $qrcode = QrCode::format('svg')->margin(0)->size(120)->generate($nopermohonan);

        $config = [
            'title' => 'Hasil Validasi',
            'format' => 'A4'
        ];
        $pdf = MPDF::loadView('validasi-pejabat.exports.cetakhasilvalidasi', [
            'data' => $data,
            'nopermohonan' => $nopermohonan,
            'qrcode' => $qrcode,
            'pemda' => Pemda::first()
        ], [], $config);
        return $pdf->stream();
    }

    public function cetakskrd(string $uuid)
    {
        $data = Permohonan::with(['pembayaran', 'pemohon' => function ($q) {
            $q->select("*");
            $q->selectRaw("(t_jalan_pemohon || ', RT/RW ' || t_rt_pemohon || '/' || t_rw_pemohon || ' Kel. ' || t_kelurahan_pemohon || ' Kec. ' || t_kecamatan_pemohon || ' Kab./Kota ' || t_kabupaten_pemohon) as t_alamat_pemohon");
        }])->firstWhere('uuid', $uuid);
        $perizinan = JenisPerizinan::with(['rekening' => function ($q) {
            $q->select("*");
            $q->selectRaw("(s_tipekorek || '.' || s_kelompokkorek || '.' || s_jeniskorek || '.' || s_objekkorek || '.' || s_rinciankorek || '.' || s_sub1korek || '.' || s_sub2korek || '.' || s_sub3korek) as korek");
        }])->firstWhere('id', $data->t_idperizinan);

        $nopermohonan = date('Ym', strtotime($data->t_tglpermohonan)) . str_pad($data->t_nopermohonan, 6, '0', STR_PAD_LEFT);
        $qrcode = QrCode::size(100);

        $config = [
            'title' => 'SKRD',
            'format' => 'A4'
        ];
        $pdf = MPDF::loadView('validasi-pejabat.exports.cetakskrd', [
            'data' => $data,
            'perizinan' => $perizinan,
            'nopermohonan' => $nopermohonan,
            'qrcode' => $qrcode,
            'pemda' => Pemda::first()
        ], [], $config);
        return $pdf->stream();
    }
}
