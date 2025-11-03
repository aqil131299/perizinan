<?php

namespace App\Http\Controllers\Pembayaran;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pembayaran\PembayaranRequest;
use App\Http\Traits\ResponseDatagrid;
use App\Models\Pembayaran\Pembayaran;
use App\Models\Permohonan\Permohonan;
use App\Models\Setting\JenisPerizinan;
use App\Models\Setting\Pemda;
use App\Models\View\PermohonanView;
use Doctrine\DBAL\Schema\View;
use Illuminate\Http\Request;
use Carbon\Carbon;
use MPDF;
use Ramsey\Uuid\Uuid;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PembayaranController extends Controller
{
    use ResponseDatagrid;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('pembayaran.index', [
            'countBelum' => (new PermohonanView())->getdata()->where('t_status_validasi_pejabat', 'Y')->whereNull('t_tglpembayaran')->where('s_biayaretribusi', '2')->count(),
            'countSudah' => Pembayaran::whereNotNull('id')->count()
        ]);
    }

    public function add(string $uuid)
    {
        $permohonan = Permohonan::with(['pemohon', 'detailobjek' => function ($q) {
            $q->select(
                't_detail_permohonan.id',
                't_idpermohonan',
                't_idobjek',
                't_isiobjek',
                's_field_name',
                's_label',
                's_input_type',
                's_data_input_type',
                's_list_data'
            );
            $q->join('s_jenisobjek', 's_jenisobjek.id', '=', 't_detail_permohonan.t_idobjek');
        }])->where('uuid', $uuid)->first();


        return view('pembayaran.add', [
            'permohonan' => $permohonan,
            't_jmlhpembayaran' => number_format($permohonan->t_jmlh_retribusi, 0, ',', '.')
        ]);
    }

    public function store(PembayaranRequest $request, string $uuid)
    {
        $permohonan = Permohonan::firstWhere('uuid', $uuid);
        $pembayaran = new Pembayaran();

        try {

            $attr = [
                "uuid" => Uuid::uuid4()->getHex(),
                "t_idpermohonan" => $permohonan->id,
                "t_nobukti" => $pembayaran->max('t_nobukti') + 1,
                "t_tglpembayaran" => Carbon::parse($request->t_tglpembayaran),
                "t_via_pembayaran" => $request->t_via_pembayaran,
                "t_jmlhpembayaran" => (int) str_replace(".", "", $request->t_jmlhpembayaran)
            ];

            $pembayaran->create($attr);
            $permohonan->update(['t_status_permohonan' => 5]);

            session()->flash('success', 'pembayaran berhasil!');
        } catch (\Throwable $th) {
            session()->flash('error', $th->getMessage());
        }

        return redirect('pembayaran');
    }

    public function datagridBelum(Request $request)
    {
        $response = (new PermohonanView())->datagrid($request);
        $response = $response->where('t_status_validasi_pejabat', 'Y');
        $response = $response->whereNull('t_tglpembayaran')->where('s_biayaretribusi', '2');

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
        $response = !empty($request['filter']['idbilling']) ? $response->where('t_kodebilling', 'like', "%" . $request['filter']['idbilling'] . "%") : $response;

        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);

        $dataArr = [];
        foreach ($response as $v) {

            $dataArr[] = [
                'aksi' => '<a href="' . route('pembayaran.add', $v['uuid']) . '" class="btn btn-primary btn-sm" title="Input Pembayaran"><i class="fas fa-money-check-alt"></i> Bayar</a>',
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpermohonan' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y H:i:s'),
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'idbilling' => '<strong class="text-blue">' . $v['t_kodebilling'] . '</strong>',
                'jmlhretribusi' => number_format($v['t_jmlh_retribusi']),
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function datagridSudah(Request $request)
    {
        $response = (new PermohonanView())->datagrid($request);
        $response = $response->where('t_status_validasi_pejabat', 'Y');
        $response = $response->whereNotNull('t_tglpembayaran')->where('s_biayaretribusi', '2');

        if (!empty($request['filter']['tglpembayaran'])) {
            $tgl = explode(" - ", $request['filter']['tglpembayaran']);
            $tgl_0 = Carbon::parse($tgl[0])->format('Y-m-d');
            $tgl_1 = Carbon::parse($tgl[1])->format('Y-m-d');
            $response = $response->whereBetween('t_tglpembayaran', [$tgl_0, $tgl_1]);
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
        $response = !empty($request['filter']['idbilling']) ? $response->where('t_kodebilling', 'like', "%" . $request['filter']['idbilling'] . "%") : $response;

        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {

            $dataArr[] = [
                'tgl_bayar' => Carbon::parse($v['t_tglpembayaran'])->format('d-m-Y'),
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpermohonan' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y H:i:s'),
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'kodebilling' => '<strong class="text-blue">' . $v['t_kodebilling'] . '</strong>',
                'jmlhbayar' => number_format($v['t_jmlhpembayaran'], 0, ',', '.'),
                'aksi' => '<a href="' . route('pembayaran.cetak-ssrd', $v['uuid']) . '" target="_blank" class="btn btn-warning btn-sm" title="Cetak SSRD"><i class="fa fa-print"></i> SSRD</a>',
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function cetakSsrd(string $uuid)
    {
        $data = Permohonan::with(['pembayaran', 'pemohon' => function ($q) {
            $q->select("*");
            $q->selectRaw("(t_jalan_pemohon || ', RT/RW ' || t_rt_pemohon || '/' || t_rw_pemohon || ' Kel. ' || t_kelurahan_pemohon || ' Kec. ' || t_kecamatan_pemohon || ' Kab./Kota ' || t_kabupaten_pemohon) as t_alamat_pemohon");
        }])->firstWhere('uuid', $uuid);

        $perizinan = JenisPerizinan::with(['rekening' => function ($q) {
            $q->select("*");
            $q->selectRaw("(s_tipekorek || '.' || s_kelompokkorek || '.' || s_jeniskorek || '.' || s_objekkorek || '.' || s_rinciankorek || '.' || s_sub1korek || '.' || s_sub2korek || '.' || s_sub3korek) as korek");
        }])->firstWhere('id', $data->t_idperizinan);

        $nopermohonan = date('Y.m.', strtotime($data->t_tglpermohonan)) . str_pad($data->t_nopermohonan, 6, '0', STR_PAD_LEFT);
        $qrcode = QrCode::size(120)->generate($nopermohonan);
        $config = [
            'title' => 'SSRD',
            'format' => [210, 297]
        ];

        $pdf = MPDF::loadView('pembayaran.cetak-ssrd', [
            'data' => $data,
            'perizinan' => $perizinan,
            'nopermohonan' => $nopermohonan,
            'qrcode' => $qrcode,
            'pemda' => Pemda::first()
        ], [], $config);
        return $pdf->stream();
    }
}
