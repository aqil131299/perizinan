<?php

namespace App\Http\Controllers\Verifikasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Validasi\ValidasiTeknisRequest;
use App\Http\Traits\EstimasiWaktuTrait;
use App\Models\Permohonan\DetailPermohonan;
use App\Models\Permohonan\Permohonan;
use App\Models\Setting\JenisObjek;
use App\Models\Setting\JenisPerizinan;
use App\Models\Setting\Pemda;
use App\Models\Setting\SettingPersyaratan;
use App\Models\Validasi\ValidasiTeknis;
use App\Models\View\PermohonanView;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use MPDF;
use Ramsey\Uuid\Uuid;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class VerifikasiTeknisController extends Controller
{
    use EstimasiWaktuTrait;

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('verifikasi-skpd.index', [
            'belumCount' => (new PermohonanView())->getdata()->where([['t_tahap_pendaftaran', 5], ['s_rekomendasi', 1]])
                ->whereNotNull('t_tglvalidasi_berkas')
                ->whereNull(['t_tglvalidasi_teknis'])->count(),
            'setujuCount' => ValidasiTeknis::where('t_status_validasi_teknis', 'Y')->count(),
            'tidakSetujuCount' => ValidasiTeknis::where('t_status_validasi_teknis', 'N')->count()
        ]);
    }

    public function add(string $uuid)
    {
        $permohonan = Permohonan::with(['filePersyaratan', 'detailobjek', 'rekomendasiKecamtan', 'jenisperizinan'])->where('uuid', $uuid)->first();
        $detilePermohonan = DetailPermohonan::with(['objek' => function ($query) {
            $query->select('id', 's_field_name', 's_label', 's_input_type', 's_data_input_type', 's_list_data', 's_is_active', 's_required');
        }])->where('t_idpermohonan', $permohonan->id)->get();
        $persyaratan = SettingPersyaratan::whereIn('id', $permohonan->filePersyaratan->pluck('t_idpersyaratan')->toArray())->get();
        $jenisPerizinan = JenisPerizinan::where('id', $permohonan->t_idperizinan)->with('objekPerizinan', function ($q) {
            $q->where('s_tahap_permohonan', 2)->orderBy('id');
        })->first();

        $waktuPengerjaan = $permohonan->jenisperizinan['s_waktupengerjaan'];
        $startDate = Carbon::parse($permohonan['t_tglpermohonan'])->addDays($waktuPengerjaan);

        $estimasiWaktu = $this->waktuPelayanan($startDate, $waktuPengerjaan);

        $izinIputRetibusi = ['IPP', 'IT', 'KP-IT'];
        $isInputRetribus = false;

        if (
            $permohonan->jenisperizinan['s_biayaretribusi'] == 2 &&
            in_array($permohonan->jenisperizinan['s_namasingkatperizinan'], $izinIputRetibusi)
        ) {
            $isInputRetribus = true;
        }

        return view('verifikasi-skpd.add', [
            'waktupelayanan' => $estimasiWaktu,
            'permohonan' => $permohonan,
            'jenis_objek' => $detilePermohonan,
            'persyaratan' => $persyaratan,
            'is_input_retribusi' => $isInputRetribus,
            'objek_ijin' => $jenisPerizinan->objekPerizinan
        ]);
    }

    public function datagridBelum(Request $request)
    {
        $response = (new PermohonanView())->datagrid($request);

        $response->where('t_persetujuan', 1)
            ->where('s_rekomendasi', 1)
            ->whereNotNull('t_tglvalidasi_berkas')
            ->where('t_validasi_berkas.t_status_validasi_berkas', '=', 'Y')
            ->whereNull('t_tglvalidasi_teknis');

        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);

        $dataArr = [];
        foreach ($response as $v) {

            $waktuPengerjaan = $v['s_waktupengerjaan'];
            $startDate = Carbon::parse($v['t_tglpermohonan'])->addDays($waktuPengerjaan);
            $estimasiWaktu = $this->waktuPelayanan($startDate, $waktuPengerjaan);
            $aksiBtn = '<a href="' . route('verif-skpd.add', $v['uuid']) . '" class="btn btn-primary btn-sm" title="Verifikasi Permohonan"><i class="fas fa-clipboard-check"></i> Verifikasi</a>';
            $detileBtn = '<a href="' . route('pendaftaran.detail-permohonan', $v['uuid']) . '" class="btn btn-info btn-sm m-1" title="Lihat Detail Permohoann" target="_blank">
            <span class="fas fa-eye"></span> Detail</a>';

            $dataArr[] = [
                'aksi' => $aksiBtn . $detileBtn,
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpermohonan' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y H:i:s'),
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'estimasi' => $estimasiWaktu,
            ];
        }

        $data = [
            'data' => [
                'content' => $dataArr,
                'number' => $response->currentPage() - 1,
                'size' => $response->perPage(),
                'first' => $response->onFirstPage(),
                'last' => $response->lastPage() == $response->currentPage() ? true : false,
                'totalPages' => $response->lastPage(),
                'numberOfElements' => $response->count(),
                'totalElements' => $response->total()
            ]
        ];

        return response()->json($data, 200);
    }

    public function datagridSudah(Request $request)
    {
        $response = (new PermohonanView())->datagrid($request);

        $response->where('t_persetujuan', 1)
            ->where('s_rekomendasi', 1)
            ->whereNotNull('t_tglvalidasi_teknis');

        if (!empty($request['filter']['tglverifikasi'])) {
            $tgl = explode(" - ", $request['filter']['tglverifikasi']);
            $tgl_0 = Carbon::parse($tgl[0])->format('Y-m-d');
            $tgl_1 = Carbon::parse($tgl[1])->format('Y-m-d');
            $response = $response->whereBetween('t_tglvalidasi_teknis', [$tgl_0, $tgl_1]);
        }
        $response = !empty($request['filter']['status']) ? $response->where('t_status_validasi_teknis', '=', $request['filter']['status']) : $response;

        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {

            $aksiBtn = '<a href="' . route('verif-skpd.cetak', $v['uuid']) . '" target="_blank" class="btn btn-warning btn-sm" title="Cetak Hasil Verifikasi Rekomendasi"><i class="fa fa-print"></i> Hasil Verifikasi</a>';
            $detileBtn = '<a href="' . route('pendaftaran.detail-permohonan', $v['uuid']) . '" class="btn btn-info btn-sm m-1" title="Lihat Detail Permohoann" target="_blank">
            <span class="fas fa-eye"></span> Detail</a>';

            $dataArr[] = [
                'aksi' => $aksiBtn . $detileBtn,
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpermohonan' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y H:i:s'),
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'status' => ($v['t_status_validasi_teknis'] == 'Y') ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Disetujui</span>' : '<span class="btn btn-xs btn-danger"><i class="fa fa-minus-circle"></i> Tidak Disetujui</span>'
            ];
        }
        $response = [
            'data' => [
                'content' => $dataArr,
                'number' => $response->currentPage() - 1,
                'size' => $response->perPage(),
                'first' => $response->onFirstPage(),
                'last' => $response->lastPage() == $response->currentPage() ? true : false,
                'totalPages' => $response->lastPage(),
                'numberOfElements' => $response->count(),
                'totalElements' => $response->total()
            ]
        ];

        return response()->json($response, 200);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(ValidasiTeknisRequest $request, string $uuid)
    {
        $permohonan = Permohonan::select('id', 't_idperizinan')->firstWhere('uuid', $uuid)->toArray();
        $persyaratan = SettingPersyaratan::where('s_idperizinan', $request->t_idperizinan)->get('id')->toArray();
        $post = $request->except('_token');

        try {

            if (isset($request->t_jmlh_retribusi)) {
                $updatePermohonan['t_jmlh_retribusi'] = str_replace(".", "", $request->t_jmlh_retribusi);
            }

            $updatePermohonan['t_status_permohonan'] = 3;

            foreach ($post as $key => $value) {
                $jenisObjek = JenisObjek::where('s_field_name', $key)->first();

                if ($jenisObjek) {
                    $detail = DetailPermohonan::where(['t_idpermohonan' => $permohonan['id'], 't_idobjek' => $jenisObjek->id])->first();
                    if ($detail) {
                        DetailPermohonan::where('id', $detail->id)->update(['t_isiobjek' => $value]);
                    } else {
                        $attr = [
                            'uuid' => Uuid::uuid4()->getHex(),
                            't_idpermohonan' => $permohonan['id'],
                            't_idperizinan' => $permohonan['t_idperizinan'],
                            't_idobjek' => $jenisObjek->id,
                            't_isiobjek' => $value
                        ];
                        DetailPermohonan::create($attr);
                    }
                }
            }

            Permohonan::where('uuid', $uuid)->update($updatePermohonan);


            if ($request->hasFile('t_skvalidasi_teknis')) {
                $files = $request->file('t_skvalidasi_teknis');
                $destinationPath = 'upload/skrekomendasi';
                $file = Storage::putFile($destinationPath, $files);
            }

            if ($request->hasFile('t_bapvalidasi_teknis')) {
                $bap = $request->file('t_bapvalidasi_teknis');
                $destinationPathBap = 'upload/bapteknis';
                $fileBap = Storage::putFile($destinationPathBap, $bap);
            }

            $attr = [
                't_idpermohonan' => $permohonan['id'],
                't_tglvalidasi_teknis' => Carbon::now(),
                't_iduser_validasi_teknis' => Auth::user()->id,
                't_keterangan_validasi_teknis' => $request->t_keterangan_validasi,
                't_status_validasi_teknis' => $request->status,
                't_skvalidasi_teknis' => $file ?? null,
                't_bapvalidasi_teknis' => $fileBap ?? null,
                't_nomorsk' => $request->t_nomorsk,
                't_tglsk' => Carbon::parse($request->t_tglsk)->format('Y-m-d'),
            ];

            ValidasiTeknis::create($attr);

            session::flash('success', 'Data Berhasil Diverifikasi!');
        } catch (\Throwable $e) {
            Log::info('ERROR : ' . $e);
            session::flash('error', $e->getMessage());
        }

        return redirect('verifikasi-skpd');
    }

    public function cetakhasilverif(string $uuid)
    {
        $data = Permohonan::where('uuid', $uuid)->first();
        $nopermohonan = date('Ym', strtotime($data->t_tglpermohonan)) . str_pad($data->t_nopermohonan, 6, '0', STR_PAD_LEFT);
        $qrcode = QrCode::size(120)->generate($nopermohonan);
        $config = [
            'title' => 'Hasil Verifikasi',
            'format' => 'A4'
        ];
        $pdf = MPDF::loadView('verifikasi-skpd.exports.cetakhasilverifikasi', [
            'data' => $data,
            'nopermohonan' => $nopermohonan,
            'qrcode' => $qrcode,
            'pemda' => Pemda::first()
        ], [], $config);
        return $pdf->stream();
    }
}
