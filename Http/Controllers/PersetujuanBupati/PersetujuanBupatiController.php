<?php

namespace App\Http\Controllers\PersetujuanBupati;

use App\Http\Controllers\Controller;
use App\Http\Traits\EstimasiWaktuTrait;
use App\Http\Traits\ResponseDatagrid;
use App\Models\Pengesahan\PersetujuanBupati;
use App\Models\Permohonan\DetailPermohonan;
use App\Models\Permohonan\Permohonan;
use App\Models\Setting\SettingPersyaratan;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PersetujuanBupatiController extends Controller
{
    use ResponseDatagrid, EstimasiWaktuTrait;

    public function index()
    {
        $totalBelum = Permohonan::where('t_persetujuan', 1)
            ->whereHas('validasi', function ($q) {
                $q->where('t_status_validasi_pejabat', 'Y');
            })
            ->doesntHave('pengesahan')
            ->doesntHave('persetujuanBupati')->count();

        return view('persetujuan-bupati.index', [
            'sudah' => $totalBelum,
            'belum' => PersetujuanBupati::count()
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

        return view('persetujuan-bupati.add', [
            'waktupelayanan' => $estimasiWaktu,
            'permohonan' => $permohonan,
            'jenis_objek' => $detilePermohonan,
            'persyaratan' => $persyaratan
        ]);
    }

    public function detail(string $uuid)
    {
        $permohonan = Permohonan::with(['filePersyaratan', 'detailobjek', 'detailImb'])->where('uuid', $uuid)->first();
        $detilePermohonan = DetailPermohonan::with(['objek' => function ($query) {
            $query->select('id', 's_field_name', 's_label', 's_input_type', 's_data_input_type', 's_list_data', 's_is_active', 's_required');
        }])->where('t_idpermohonan', $permohonan->id)->orderBy('id')->get();
        $persyaratan = SettingPersyaratan::whereIn('id', $permohonan->filePersyaratan->pluck('t_idpersyaratan')->toArray())->get();

        $waktuPengerjaan = $permohonan->jenisperizinan['s_waktupengerjaan'];
        $startDate = Carbon::parse($permohonan['t_tglpermohonan'])->addDays($waktuPengerjaan);

        $estimasiWaktu = $this->waktuPelayanan($startDate, $waktuPengerjaan);

        return view('persetujuan-bupati.detail', [
            'waktupelayanan' => $estimasiWaktu,
            'permohonan' => $permohonan,
            'jenis_objek' => $detilePermohonan,
            'persyaratan' => $persyaratan
        ]);
    }

    public function datagridBelum(Request $request)
    {
        $response = $this->datagrid(
            $request['sorting'],
            $request['filter'],
            $request['pagination']
        );

        $dataArr = [];
        foreach ($response as $v) {

            $waktuPengerjaan = $v['s_waktupengerjaan'];
            $startDate = Carbon::parse($v['t_tglpermohonan'])->addDays($waktuPengerjaan);
            $aksi = '<a href="' . route('persetujuan-bupati.add', $v['uuid']) . '" class="btn btn-primary btn-sm" title="Verifikasi Permohonan"><i class="fas fa-clipboard-check"></i> Verifikasi</a>
                <a href="' . route('persetujuan-bupati.detail', $v['uuid']) . '" class="btn btn-info btn-sm mt-1" title="Lihat Detal Data"><i class="fas fa-eye"></i> Detail</a>';

            $dataArr[] = [
                'aksi' => $aksi,
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpermohonan' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y'),
                'namapemohon' => $v->pemohon->t_nama_pemohon,
                'jenisperizinan' => $v->jenisperizinan->s_namaperizinan,
                'checkbox' => '<input type="checkbox" class="check-permohonan" onchange="pushData()" data-param="' . $v->uuid . '" name="permohonan-' . $v->id . '" id="permohonan-' . $v->id . '">'
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function store(Permohonan $permohonan, Request $request)
    {
        try {
            $data = [
                't_idpermohonan' => $permohonan->id,
                't_tgl_persetujuan' => date('Y-m-d H:m:s'),
                't_no_persetujuan' => PersetujuanBupati::whereRaw("extract(YEAR FROM t_tgl_persetujuan) =" . date('Y'))->max('t_no_persetujuan') + 1,
                't_status_persetujuan' => $request->status
            ];

            PersetujuanBupati::updateOrCreate([
                't_idpermohonan' => $permohonan->id
            ], $data);

            session()->flash('success', 'Data berhasil direkam');
        } catch (\Throwable $th) {
            report($th);
            session()->flash('error', 'Terjadi kesalahan');
        }

        return redirect('persetujuan-bupati');
    }

    public function storeAll(Request $request)
    {
        try {
            foreach ($request->listPermohonan as $key => $permohonan) {
                $findPermohonan = Permohonan::whereUuid($permohonan)->first();

                $data = [
                    't_idpermohonan' => $findPermohonan->id,
                    't_tgl_persetujuan' => date('Y-m-d H:m:s'),
                    't_no_persetujuan' => PersetujuanBupati::whereRaw("extract(YEAR FROM t_tgl_persetujuan) =" . date('Y'))->max('t_no_persetujuan') + 1,
                    't_status_persetujuan' => $request->persetujuan
                ];
                PersetujuanBupati::updateOrCreate([
                    't_idpermohonan' => $findPermohonan->id
                ], $data);
            }

            return response()->json([
                'success' => true,
                'message' => 'Persetujuan berhasil Disimpan'
            ], 200);
        } catch (\Throwable $th) {
            report($th);
            return response()->json([
                'success' => false,
                'message' => 'Persetujuan gagal Disimpan'
            ], 200);
        }
    }

    public function datagridSudah(Request $request)
    {
        $response = $this->datagrid(
            $request['sorting'],
            $request['filter'],
            $request['pagination'],
            true
        );

        $dataArr = [];
        foreach ($response as $v) {

            $dataArr[] = [
                'aksi' => '<a href="' . route('persetujuan-bupati.detail', $v['uuid']) . '" class="btn btn-info btn-sm mt-1" title="Lihat Detal Data"><i class="fas fa-eye"></i> Detail</a>',
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ?
                    '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' :
                    '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                't_tglrekomendasi' => Carbon::parse($v['t_tglrekomendasi'])->format('d-m-Y H:i:s'),
                'namapemohon' => $v->pemohon->t_nama_pemohon,
                'jenisperizinan' => $v->jenisperizinan->s_namaperizinan,
                't_tglpersetuyjuan' => Carbon::parse($v['t_tglrekomendasi'])->format('d-m-Y H:i:s'),
                'statusPersetujaun' => '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Setuju</span>'
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function datagrid($sorting, $filter, $pagination, $finish = false)
    {
        return Permohonan::select(
            't_permohonan.*',
            's_jenisperizinan.s_rekomendasi',
            's_jenisperizinan.s_biayaretribusi',
            's_jenisperizinan.s_waktupengerjaan',
            's_jenisperizinan.s_idopd',
            's_jenisperizinan.s_rekomendasi_kecamatan',
        )
            ->selectRaw("to_char(t_tglpermohonan, 'YYYYMM') || lpad((t_nopermohonan)::text, 6, '0') as nopermohonan")
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id', '=', 't_permohonan.t_idperizinan')
            ->leftJoin('t_pembayaran', 't_permohonan.id', '=', 't_pembayaran.t_idpermohonan')
            ->when(!empty($sorting), function ($q) use ($sorting) {
                $q->orderBy($sorting['key'], $sorting['order']);
            }, function ($q) {
                $q->orderBy('t_tglpermohonan', 'desc');
            })
            ->whereRaw('CASE WHEN s_jenisperizinan.s_biayaretribusi = 2 THEN
                    t_pembayaran.t_tglpembayaran is not null
                WHEN s_jenisperizinan.s_biayaretribusi = 1 THEN
                    t_pembayaran.t_tglpembayaran is null ELSE FALSE END')

            // ->where('t_persetujuan', 1)

            ->when(!$finish, function ($q) {
                // $q->doesntHave('persetujuanBupati');

                $q->whereHas('validasi', function ($q) {
                    $q->where('t_status_validasi_pejabat', 'Y');
                })
                ->doesntHave('pengesahan')
                ->doesntHave('persetujuanBupati');
            }, function ($q) {
                $q->has('persetujuanBupati');
            })


            ->paginate($pagination['pageSize'], ['*'], 'page', $pagination['pageNumber'] + 1);
    }
}
