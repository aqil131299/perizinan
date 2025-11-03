<?php

namespace App\Http\Controllers\Penomoran;

use App\Http\Controllers\Controller;
use App\Http\Traits\ResponseDatagrid;
use App\Models\Pengesahan\Pengesahan;
use App\Models\Permohonan\Permohonan;
use App\Models\View\PermohonanView;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenomoranController extends Controller
{
    use ResponseDatagrid;

    public function index()
    {
        return view('penomoran.index', [
            'belum' => Permohonan::has('persetujuanBupati')->doesntHave('pengesahan')->count(),
            'sudah' => Permohonan::has('validasi')->has('pengesahan')->count()
        ]);
    }

    public function datagridBelum(Request $request)
    {
        $response = (new PermohonanView())->datagrid($request);

        $response = $response->where('t_status_validasi_pejabat', 'Y')
            ->whereNull('t_nosurat')
            ->whereNotNull('t_persetujuan_bupati.id')
            // ->whereRaw('CASE WHEN s_jenisperizinan.s_biayaretribusi = 2 THEN
            //         t_pembayaran.t_tglpembayaran is not null
            //     WHEN s_jenisperizinan.s_biayaretribusi = 1 THEN
            //         t_pembayaran.t_tglpembayaran is null ELSE FALSE END')
            // ->whereRaw('CASE WHEN s_jenisperizinan.s_rekomendasi_desa = TRUE THEN
            //         t_rekomendasi_desa.t_norekomendasi IS NOT NULL
            //     WHEN s_jenisperizinan.s_rekomendasi_desa = FALSE THEN
            //         t_rekomendasi_desa.t_norekomendasi IS NULL ELSE FALSE END')
            // ->whereRaw('CASE WHEN s_jenisperizinan.s_rekomendasi_kecamatan = TRUE THEN
            //         t_rekomendasi_kecamatan.t_tglrekomendasi IS NOT NULL
            //     WHEN s_jenisperizinan.s_rekomendasi_kecamatan = FALSE THEN
            //         t_rekomendasi_kecamatan.t_tglrekomendasi IS NULL ELSE FALSE END')
            // ->dd();

            ->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);

        $dataArr = [];

        foreach ($response as $v) {
            $aksiBtn = '<a href="javascript:openDialog(\'' . $v['uuid'] . '\')" class="btn btn-primary btn-xs" title="Input Nomor Surat Izin">
                <i class="fas fa-file-signature"></i> Input Nomor</a>';

            $dataArr[] = [
                'aksi' => $aksiBtn,
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpermohonan' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y H:i:s'),
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'statusretribusi' => ($v['s_biayaretribusi'] == 1) ? '<strong class="text-red">Tidak Ada Biaya</strong>' : '<strong class="text-green">Ada Biaya</strong>',
                'statuspembayaran' => ($v['s_biayaretribusi'] == 1) ? '-' : (!empty($v['t_tglpembayaran']) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check"></i> Lunas</span>' : '<span class="btn btn-xs btn-danger"><i class="fa fa-minus"></i> Belum</span>')
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function datagridSudah(Request $request)
    {
        $response = (new PermohonanView())->datagrid($request);

        $response = $response->where('t_status_validasi_pejabat', 'Y')
            ->whereNotNull('t_nosurat')
            // ->whereNull('t_tglpengesahan')
            ->whereRaw('CASE WHEN s_jenisperizinan.s_biayaretribusi = 2 THEN
                    t_pembayaran.t_tglpembayaran is not null
                WHEN s_jenisperizinan.s_biayaretribusi = 1 THEN
                    t_pembayaran.t_tglpembayaran is null
                ELSE FALSE END')

            ->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);

        $dataArr = [];

        foreach ($response as $v) {
            $aksiBtn = '';
            if (auth()->user()->hasRole('admin')) {
                $aksiBtn = '<a href="javascript:openDialogDelete(\'' . $v['pengesahanId'] . '\')" class="btn btn-primary btn-xs" title="Batalkan Penomoran">
                <i class="fas fa-trash"></i> Batal</a>';
            }

            $dataArr[] = [
                'aksi' => $aksiBtn,
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['t_nosurat'] . '</strong></center>',
                'tglpermohonan' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y H:i:s'),
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'statusretribusi' => ($v['s_biayaretribusi'] == 1) ? '<strong class="text-red">Tidak Ada Biaya</strong>' : '<strong class="text-green">Ada Biaya</strong>',
                'statuspembayaran' => ($v['s_biayaretribusi'] == 1) ? '-' : (!empty($v['t_tglpembayaran']) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check"></i> Lunas</span>' : '<span class="btn btn-xs btn-danger"><i class="fa fa-minus"></i> Belum</span>')
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function store(Permohonan $permohonan, Request $request)
    {
        DB::beginTransaction();
        try {
            $penomoran = Pengesahan::create([
                't_idpermohonan' => $permohonan->id,
                't_nosurat' => $request->nosurat
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil direkam'
            ], 200);
        } catch (\Throwable $th) {
            report($th);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan'
            ], 200);
        }
    }

    public function delete($id)
    {
        try {
            Pengesahan::destroy($id);

            return response()->json([
                'success' => true,
                'message' => 'Penomoran dibatalkan'
            ], 200);
        } catch (\Throwable $th) {
            report($th);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan'
            ], 200);
        }
    }
}
