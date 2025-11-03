<?php

namespace App\Http\Controllers\Verifikasi;

use App\Http\Controllers\Controller;
use App\Http\Traits\DatagridVerifiaksiBerkas;
use App\Http\Traits\EstimasiWaktuTrait;
use App\Http\Traits\ResponseDatagrid;
use App\Models\Permohonan\DetailPermohonan;
use App\Models\Permohonan\Permohonan;
use App\Models\Setting\JenisObjek;
use App\Models\Setting\Pemda;
use App\Models\Setting\SettingPersyaratan;
use App\Models\Validasi\ValidasiBerkas;
use App\Models\View\PermohonanView;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use MPDF;

class VerifikasiBerkasController extends Controller
{
    use ResponseDatagrid, DatagridVerifiaksiBerkas, EstimasiWaktuTrait;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('verifikasi-berkas.index', [
            'belumCount' => (new PermohonanView())->getdata()->where('t_tahap_pendaftaran', 5)->whereNull(['t_tglvalidasi_berkas'])->count(),
            'setujuCount' => ValidasiBerkas::where('t_status_validasi_berkas', 'Y')->count(),
            'tidakSetujuCount' => ValidasiBerkas::where('t_status_validasi_berkas', 'T')->count()
        ]);
    }

    public function datagridBelum(Request $request): JsonResponse
    {
        $response = (new PermohonanView)->datagrid($request);
        $response = $response->where('t_persetujuan', 1)->whereNull('t_tglvalidasi_berkas');

        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);

        $dataArr = [];
        foreach ($response as $v) {

            $waktuPengerjaan = $v['s_waktupengerjaan'];
            $startDate = Carbon::parse($v['t_tglpermohonan'])->addDays($waktuPengerjaan);

            $estimasiWaktu = $this->waktuPelayanan($startDate, $waktuPengerjaan);

            $dataArr[] = [
                'aksi' => '<a href="' . route('verif-berkas.add', $v['uuid']) . '" class="btn btn-primary btn-sm" title="Verifikasi Permohonan"><i class="fas fa-clipboard-check"></i> Verifikasi</a><a href="' . route('pendaftaran.detail-permohonan', $v['uuid']) . '" class="btn btn-info btn-sm m-1" title="Lihat Detail Permohoann" target="_blank">
                <span class="fas fa-eye"></span> Detail</a>',
                'jenispermohonan' => (($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>'),
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpermohonan' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y H:i:s'),
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'estimasi' => $estimasiWaktu,
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function add(string $uuid): View
    {
        $permohonan = Permohonan::with(['filePersyaratan', 'verifikasiTeknis', 'rekomendasiKecamtan', 'detailImb', 'jenisperizinan', 'detailobjek' => function ($q) {
            $q->select(
                't_detail_permohonan.id',
                // 't_rekomendasi_kecamatan.id',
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
        }])
            ->where('uuid', $uuid)->first();
        $persyaratan = SettingPersyaratan::where([
            's_idperizinan' => $permohonan->t_idperizinan,
            's_idjenispermohonan' => $permohonan->t_jenispermohonan
        ])->get();

        $detilePermohonan = DetailPermohonan::with(['objek' => function ($query) {
            $query->select('id', 's_field_name', 's_label', 's_input_type', 's_data_input_type', 's_list_data', 's_is_active', 's_required');
        }])->where('t_idpermohonan', $permohonan->id)->orderBy('id')->get();

        $waktuPengerjaan = $permohonan->jenisperizinan['s_waktupengerjaan'];
        $startDate = Carbon::parse($permohonan['t_tglpermohonan'])->addDays($waktuPengerjaan);
        $estimasiWaktu = $this->waktuPelayanan($startDate, $waktuPengerjaan);

        return view('verifikasi-berkas.add', [
            'waktupelayanan' => $estimasiWaktu,
            'permohonan' => $permohonan,
            'jenis_objek' => $detilePermohonan,
            'persyaratan' => $persyaratan
        ]);
    }

    public function store(Request $request, string $uuid)
    {
        $permohonan = Permohonan::with('filePersyaratan')->select('id', 't_jenispermohonan')->firstWhere('uuid', $uuid);

        $persyaratan = SettingPersyaratan::where('s_idperizinan', $request->t_idperizinan)
            ->where(['s_is_aktip' => true, 's_idjenispermohonan' => $permohonan['t_jenispermohonan'], 's_is_wajib' => true])
            ->pluck('id')->toArray();
        $persyaratanDiupload = $permohonan->filePersyaratan->pluck('t_idpersyaratan')->toArray();

        if ($persyaratan == []) {
            $cekSyarat = isset($request->persyaratan) ?
                array_diff($persyaratanDiupload, $request->persyaratan) :
                $persyaratanDiupload;
        } else {
            $cekSyarat = isset($request->persyaratan) ?
                array_diff($persyaratan, $request->persyaratan) :
                $persyaratan;
        }

        try {
            $attr = [
                't_idpermohonan' => $permohonan['id'],
                't_tglvalidasi_berkas' => now(),
                't_iduser_validasi_berkas' => Auth::user()->id,
                't_keterangan_validasi_berkas' => $request->t_keterangan_validasi,
                't_status_validasi_berkas' => $cekSyarat == [] ? 'Y' : 'T',
                't_persyaratan_validasi_berkas' => collect($request->persyaratan)->implode(',')
            ];

            if (is_null($permohonan->verifikasiBerkas)) {
                ValidasiBerkas::create($attr);
            } else {
                unset($attr['t_idpermohonan']);
                ValidasiBerkas::where('id', $permohonan->verifikasiBerkas->id)->update($attr);
            }

            Permohonan::where('id', $permohonan['id'])->update([
                't_status_permohonan' => 4,
            ]);

            if ($cekSyarat == []) {
                session()->flash('success', 'Verifikasi berkas berhasil di proses');
            } else {
                session()->flash('info', 'Verifikasi berkas ditolak');
            }
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());
        }

        return redirect('verifikasi-berkas');
    }

    public function datagridSudah(Request $request)
    {
        $response = $this->gridSudah($request);

        if (!empty($request['filter']['tglverifikasi'])) {
            $tgl = explode(" - ", $request['filter']['tglverifikasi']);
            $tgl_0 = Carbon::parse($tgl[0])->format('Y-m-d');
            $tgl_1 = Carbon::parse($tgl[1])->format('Y-m-d');
            $response = $response->whereBetween('t_tglvalidasi_berkas', [$tgl_0, $tgl_1]);
        }

        $response = !empty($request['filter']['jenispermohonan']) ? $response->where('t_jenispermohonan', '=', $request['filter']['jenispermohonan']) : $response;
        $response = !empty($request['filter']['nopermohonan']) ? $response = $response->whereRaw(" to_char(t_tglpermohonan, 'YYYYMM')||LPAD(t_nopermohonan::text, 6, '0') like '%" . $request['filter']['nopermohonan'] . "%' ") : $response;
        $response = !empty($request['filter']['namapemohon']) ? $response->where('t_nama_pemohon', 'ilike', "%" . $request['filter']['namapemohon'] . "%") : $response;
        $response = !empty($request['filter']['jenisperizinan']) ? $response->where('s_namaperizinan', 'ilike', "%" . $request['filter']['jenisperizinan'] . "%") : $response;
        $response = !empty($request['filter']['status']) ? $response->where('t_status_validasi_berkas', '=', $request['filter']['status']) : $response;

        $response = $response->when(!empty($request['sorting']), function ($q) use ($request) {
            $q->orderBy($request['sorting']['key'], $request['sorting']['order']);
        }, function ($q) {
            $q->orderBy('t_tglvalidasi_berkas', 'desc');
        })->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);

        $dataArr = [];
        foreach ($response as $v) {
            $btnAksi = '<a href="' . route('verif-berkas.cetak', $v['uuid']) . '" target="_blank" class="btn btn-warning btn-sm" title="Cetak Daftar Kontrol Kelengkapan Administrasi"><i class="fa fa-print"></i> Daftar Kontrol</a><a href="' . route('pendaftaran.detail-permohonan', $v['uuid']) . '" class="btn btn-info btn-sm m-1" title="Lihat Detail Permohoann" target="_blank"><span class="fas fa-eye"></span> Detail</a>';

            if ($v['t_status_validasi_berkas'] == 'T') {
                $btnAksi .= '<a href="' . route('verif-berkas.add', $v['uuid']) . '" class="btn btn-primary btn-sm" title="Verifikasi Permohonan"><i class="fas fa-clipboard-check"></i> Verifikasi Ulang</a>';
            }

            $dataArr[] = [
                'aksi' => $btnAksi,
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpermohonan' => $v['t_tglvalidasi_berkas'],
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'status' => ($v['t_status_validasi_berkas'] == 'Y') ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Lengkap</span>' : '<span class="btn btn-xs btn-danger"><i class="fa fa-minus-circle"></i> Tidak Lengkap</span>'
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function cetakhasilverif(string $uuid)
    {
        $data = Permohonan::with('jenisperizinan', 'verifikasiBerkas')->where('uuid', $uuid)->first();
        $nopermohonan = date('Ym', strtotime($data->t_tglpermohonan)) . str_pad($data->t_nopermohonan, 6, '0', STR_PAD_LEFT);
        $qrcode = QrCode::format('svg')->margin(0)->size(120)->generate($nopermohonan);

        $persyaratan = SettingPersyaratan::where([['s_idperizinan', $data->t_idperizinan], ['s_idjenispermohonan', $data->t_jenispermohonan]]);
        $persyaratan = $persyaratan->select('*');

        $data_persyaratan = empty($data->verifikasiBerkas['t_persyaratan_validasi_berkas'])
            ? $persyaratan->selectRaw("false as status")->get()
            : $persyaratan->selectRaw("(CASE WHEN id IN (" . $data->verifikasiBerkas['t_persyaratan_validasi_berkas'] . ") THEN true ELSE false END) as status")->get();

        if (!empty($data->verifikasiBerkas['t_persyaratan_validasi_berkas'])) {
            $persyaratan_notIn = $persyaratan->whereNotIn('id', explode(',', $data->verifikasiBerkas['t_persyaratan_validasi_berkas']))->orderBy('s_order')->get();
        } else {
            $persyaratan_notIn = $persyaratan->orderBy('s_order')->get();
        }

        $detilePermohonan = DetailPermohonan::with(['objek' => function ($query) {
            $query->select('id', 's_field_name', 's_label', 's_input_type', 's_data_input_type', 's_list_data', 's_is_active', 's_required');
        }])->where('t_idpermohonan', $data->id)->orderBy('id')->get();

        $config = [
            'title' => 'Hasil Verifikasi Berkas',
            'format' => 'A4'
        ];

        $pdf = MPDF::loadView('verifikasi-berkas.exports.cetakhasilverifikasi', [
            'data' => $data,
            'nopermohonan' => $nopermohonan,
            'qrcode' => $qrcode,
            'persyaratan' => $persyaratan_notIn,
            'data_persyaratan' => $data_persyaratan,
            'pemda' => Pemda::first(),
            'detail_permohonan' => $detilePermohonan
        ], [], $config);
        return $pdf->stream();
    }
}
