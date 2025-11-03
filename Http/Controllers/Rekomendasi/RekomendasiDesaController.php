<?php

namespace App\Http\Controllers\Rekomendasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\RekomendasiDesaRequest;
use App\Http\Traits\EstimasiWaktuTrait;
use App\Http\Traits\ResponseDatagrid;
use App\Models\Permohonan\DetailPermohonan;
use App\Models\Permohonan\Permohonan;
use App\Models\Setting\SettingPersyaratan;
use App\Models\Validasi\RekomendasiDesa;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class RekomendasiDesaController extends Controller
{
    use ResponseDatagrid, EstimasiWaktuTrait;

    public function index()
    {
        return view('rekomendasi-desa.index', [
            'countBelum' => $this->datagrid(null, null, null, false, true),
            'countSudah' => $this->datagrid(null, null, null, true, true)
        ]);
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

        return view('rekomendasi-desa.add', [
            'waktupelayanan' => $estimasiWaktu,
            'permohonan' => $permohonan,
            'jenis_objek' => $detilePermohonan,
            'persyaratan' => $persyaratan
        ]);
    }

    public function store(RekomendasiDesaRequest $request, string $uuid)
    {
        $permohonan = Permohonan::firstWhere('uuid', $uuid)->toArray();
        $persyaratan = SettingPersyaratan::where('s_idperizinan', $request->t_idperizinan)->get('id')->toArray();

        DB::beginTransaction();
        try {

            if ($request->hasFile('t_surat_rekomendasi')) {
                $files = $request->file('t_surat_rekomendasi');
                $destinationPath = 'upload/rekomendasi_desa';

                $file = Storage::putFile($destinationPath, $files);
            }

            // $updatePermohonan['t_status_permohonan'] = 9;
            // Permohonan::where('uuid', $uuid)->update($updatePermohonan);

            $attr = [
                't_idpermohonan' => $permohonan['id'],
                't_desaid' => $permohonan['t_kelurahanid'],
                't_tglrekomendasi' => Carbon::now(),
                't_iduser_rekomendasi' => auth()->user()->id,
                't_norekomendasi' => $request->t_norekomendasi,
                't_surat_rekomendasi' => $file,
                't_keterangan_rekomendasi' => $request->t_keterangan_rekomendasi
            ];
            RekomendasiDesa::create($attr);

            session()->flash('success', 'Data Berhasil Diverifikasi!');
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::info($e);
            session()->flash('error', $e->getMessage());
        }

        return redirect('rekomendasi-desa');
    }

    public function datagridBelum(Request $request)
    {
        $response = $this->datagrid($request['sorting'], $request['filter'], $request['pagination']);

        $dataArr = [];
        foreach ($response as $v) {

            $waktuPengerjaan = $v['s_waktupengerjaan'];
            $startDate = Carbon::parse($v['t_tglpermohonan'])->addDays($waktuPengerjaan);

            $dataArr[] = [
                'aksi' => '<a href="' . route('rekomendasi-desa.add', $v['uuid']) . '" class="btn btn-primary btn-sm" title="Verifikasi Permohonan"><i class="fas fa-clipboard-check"></i> Verifikasi</a>',
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpermohonan' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y'),
                'namapemohon' => $v->pemohon->t_nama_pemohon,
                'jenisperizinan' => $v->jenisperizinan->s_namaperizinan,
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function datagridSudah(Request $request)
    {
        $response = $this->datagrid($request['sorting'], $request['filter'], $request['pagination'], true);

        $dataArr = [];
        foreach ($response as $v) {

            $dataArr[] = [
                'aksi' => '<a href="' . asset('storage/' . $v->rekomendasiDesa->t_surat_rekomendasi) . '" target="_blank" class="btn btn-warning btn-sm" title="Surat Rekomendasi Kecamatan"><i class="fa fa-print"></i> Surat Rekomendasi</a>',
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'jenisperizinan' => $v->jenisperizinan->s_namaperizinan,
                'namapemohon' => $v->pemohon->t_nama_pemohon,
                't_tglrekomendasi' => Carbon::parse($v['t_tglrekomendasi'])->format('d-m-Y H:i:s'),
                't_norekomendasi' => $v->rekomendasiDesa->t_norekomendasi
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function datagrid($sorting, $filter, $pagination, $finish = false, $conter = false)
    {
        $user = Auth::user();

        $permohonan = Permohonan::select(
            't_permohonan.*',
            's_jenisperizinan.s_rekomendasi',
            's_jenisperizinan.s_biayaretribusi',
            's_jenisperizinan.s_waktupengerjaan',
            's_jenisperizinan.s_idopd',
            's_jenisperizinan.s_rekomendasi_kecamatan',
        )
            ->selectRaw("to_char(t_tglpermohonan, 'YYYYMM') || lpad((t_nopermohonan)::text, 6, '0') as nopermohonan")
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id', '=', 't_permohonan.t_idperizinan')
            ->when(!empty($sorting), function ($q) use ($sorting) {
                $q->orderBy($sorting['key'], $sorting['order']);
            }, function ($q) {
                $q->orderBy('t_tglpermohonan', 'desc');
            })
            ->where('t_persetujuan', 1)
            ->where('s_rekomendasi_desa', true)
            ->when($user->hasRole('desa-kelurahan'), function ($q) use ($user) {
                $q->where('t_kelurahanid', $user->s_idkelurahan);
            })
            ->when(!$finish, function ($q) {
                $q->doesntHave('rekomendasiDesa');
            }, function ($q) {
                $q->has('rekomendasiDesa');
            });

        if ($conter) {
            return $permohonan->count();
        }

        return $permohonan->paginate($pagination['pageSize'], ['*'], 'page', $pagination['pageNumber'] + 1);
    }
}
