<?php

namespace App\Http\Controllers\Rekomendasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rekomendasi\RekomendasiKecamatanRequest;
use App\Http\Traits\EstimasiWaktuTrait;
use App\Models\Permohonan\DetailPermohonan;
use App\Models\Permohonan\Permohonan;
use App\Models\Setting\SettingPersyaratan;
use App\Models\Validasi\RekomendasiKecamatan;
use App\Models\View\PermohonanView;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;

class RekomendasiKecamatanController extends Controller
{
    use EstimasiWaktuTrait;

    public function index()
    {
        return view('rekomendasi-kecamatan.index');
    }

    public function add(string $uuid)
    {
        $permohonan = Permohonan::with(['filePersyaratan', 'detailobjek', 'detailImb'])->where('uuid', $uuid)->first();
        $detilePermohonan = DetailPermohonan::with(['objek' => function ($query) {
            $query->select('id', 's_field_name', 's_label', 's_input_type', 's_data_input_type', 's_list_data', 's_is_active', 's_required');
        }])->where('t_idpermohonan', $permohonan->id)->orderBy('id')->get();
        $persyaratan = SettingPersyaratan::whereIn('id', $permohonan->filePersyaratan->pluck('t_idpersyaratan')->toArray())->get();

        $waktuPengerjaan = $permohonan->jenisperizinan['s_waktupengerjaan'];
        $startDate = Carbon::parse($permohonan['t_tglpermohonan'])->addDays($waktuPengerjaan);

        $estimasiWaktu = $this->waktuPelayanan($startDate, $waktuPengerjaan);

        return view('rekomendasi-kecamatan.add', [
            'waktupelayanan' => $estimasiWaktu,
            'permohonan' => $permohonan,
            'jenis_objek' => $detilePermohonan,
            'persyaratan' => $persyaratan
        ]);
    }

    public function store(RekomendasiKecamatanRequest $request, string $uuid)
    {
        $permohonan = Permohonan::firstWhere('uuid', $uuid)->toArray();
        $persyaratan = SettingPersyaratan::where('s_idperizinan', $request->t_idperizinan)->get('id')->toArray();

        try {

            if ($request->hasFile('t_surat_rekomendasi')) {
                $files = $request->file('t_surat_rekomendasi');
                $destinationPath = 'upload/rekomendasi_kecamatan';

                $file = Storage::putFile($destinationPath, $files);
            }

            $updatePermohonan['t_status_permohonan'] = 2;

            Permohonan::where('uuid', $uuid)->update($updatePermohonan);

            $attr = [
                't_idpermohonan' => $permohonan['id'],
                't_kecamatanid' => $permohonan['t_kecamatanid'],
                't_tglrekomendasi' => Carbon::now(),
                't_iduser_rekomendasi' => Auth::user()->id,
                't_keterangan_rekomendasi' => $request->t_keterangan_rekomendasi,
                't_norekomendasi' => $request->t_norekomendasi,
                't_surat_rekomendasi' => $file
            ];

            RekomendasiKecamatan::create($attr);

            Session::flash('success', 'Data Berhasil Diverifikasi!');
        } catch (\Throwable $e) {
            Log::info($e);
            Session::flash('error', $e->getMessage());
        }

        return redirect('rekomendasi-kecamatan');
    }

    public function datagridBelum(Request $request)
    {
        $response = (new PermohonanView())->datagrid($request);

        $response = $response->where('t_persetujuan', 1)
            ->where(['s_rekomendasi_kecamatan' => true, 't_jenispermohonan' => 1])
            // ->where('s_rekomendasi_kecamatan', true)
            ->whereNull('t_rekomendasi_kecamatan.t_tglrekomendasi');

        if (auth()->user()->s_idrole == 9) {
            $response = $response->where('t_permohonan.t_kecamatanid', auth()->user()->s_idkecamatan);
        }

        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);

        $dataArr = [];
        foreach ($response as $v) {

            $waktuPengerjaan = $v['s_waktupengerjaan'];
            $startDate = Carbon::parse($v['t_tglpermohonan'])->addDays($waktuPengerjaan);

            $estimasiWaktu = $this->waktuPelayanan($startDate, $waktuPengerjaan);

            $dataArr[] = [
                'aksi' => '<a href="' . route('rekomendasi-kecamatan.add', $v['uuid']) . '" class="btn btn-primary btn-sm" title="Verifikasi Permohonan"><i class="fas fa-clipboard-check"></i> Verifikasi</a>',
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpermohonan' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y'),
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'estimasi' => $estimasiWaktu,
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

    public function datagridSudah(Request $request)
    {
        $response = (new PermohonanView())->datagrid($request);

        $response = $response->where('t_persetujuan', 1);
        $response = $response->whereNotNull('t_rekomendasi_kecamatan.t_tglrekomendasi');
        if (auth()->user()->s_idrole == 9) {
            $response = $response->where('t_permohonan.t_kecamatanid', auth()->user()->s_idkecamatan);
        }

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

            $dataArr[] = [
                'aksi' => '<a href="' . asset('storage/' . $v['t_surat_rekomendasi']) . '" target="_blank" class="btn btn-warning btn-sm" title="Surat Rekomendasi Kecamatan"><i class="fa fa-print"></i> Surat Rekomendasi</a>',
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'jenisperizinan' => $v['s_namaperizinan'],
                'namapemohon' => $v['t_nama_pemohon'],
                't_tglrekomendasi' => Carbon::parse($v['t_tglrekomendasi'])->format('d-m-Y H:i:s'),
                't_norekomendasi' => $v['t_norekomendasi']
                // 'status' => ($v['t_status_validasi_teknis'] == 'Y') ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Disetujui</span>' : '<span class="btn btn-xs btn-danger"><i class="fa fa-minus-circle"></i> Tidak Disetujui</span>'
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
}
