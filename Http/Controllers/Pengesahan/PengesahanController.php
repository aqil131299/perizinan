<?php

namespace App\Http\Controllers\Pengesahan;

use App\Helpers\EsignBsreHelper;
use App\Helpers\MenuHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengesahan\PengesahanRequest;
use App\Http\Traits\Cetakan\CetakIzin;
use App\Http\Traits\Cetakan\CetakSuratIzin;
use App\Http\Traits\ResponseDatagrid;
use App\Http\Traits\SignIzin;
use App\Library\BsreSignCli;
use App\Models\Pengesahan\Passphrase;
use App\Models\Pengesahan\Pengesahan;
use App\Models\Permohonan\Permohonan;
use App\Models\Setting\JenisObjek;
use App\Models\Setting\Pejabat;
use App\Models\Setting\SettingPersyaratan;
use App\Models\View\PermohonanView;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use PhpOffice\PhpWord\TemplateProcessor;
use Alert;
use App\Models\Setting\Opd;

class PengesahanController extends Controller
{
    use ResponseDatagrid, CetakSuratIzin, CetakIzin, SignIzin;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('penandatanganan.index', [
            'dinas' => Opd::get(),
            'countBelum' => (new PermohonanView())->getdata()->where('t_status_validasi_pejabat', 'Y')->whereNull('t_tglpengesahan')
                ->whereNotNull('t_nosurat')
                ->whereNotNull('t_persetujuan_bupati.id')
                ->whereRaw('CASE WHEN s_jenisperizinan.s_biayaretribusi = 2 THEN
                                        t_pembayaran.t_tglpembayaran is not null
                                    WHEN s_jenisperizinan.s_biayaretribusi = 1 THEN
                                        t_pembayaran.t_tglpembayaran is null
                                    ELSE FALSE END')->count(),
            'countSudah' => (new PermohonanView())->getdata()->where('t_status_validasi_pejabat', 'Y')->whereNotNull('t_tglpengesahan')->count()
        ]);
    }

    public function add(string $uuid): View
    {
        $permohonan = Permohonan::with(['filePersyaratan', 'detailobjek'])->where('uuid', $uuid)->first();

        return view('penandatanganan.add', [
            'permohonan' => $permohonan,
            'persyaratan' => SettingPersyaratan::where('s_idperizinan', $permohonan->t_idperizinan)->get()
        ]);
    }


    public function store(PengesahanRequest $request, string $uuid)
    {
        $attr = $request->validated();
        $ping = (new EsignBsreHelper)->pingEsignServer();
        if ($ping['health'] == 404) {
            Alert::error('Proses Pengesahan Gagal', 'Terjadi masalah di server Esign!');
            return redirect()->back();
        }
        // if (!$ping['httpresult']) {
        //     Alert::error('Proses Pengesahan Gagal', 'Terjadi masalah di server Esign!');
        //     return redirect()->back();
        // }
        $permohonan = Permohonan::with('jenisperizinan')->firstWhere('uuid', $uuid)->toArray();
        $masaberlaku = $permohonan['jenisperizinan']['s_masaberlaku'];
        // try {
        $pengesahan = new Pengesahan;
        $now = Carbon::now();
        $noijin = $pengesahan->whereRaw("to_char(t_tglpengesahan, 'YYYY-MM') = '" . $now->format('Y-m') . "'")
            ->max('t_nourut_izin');
        $cekSudahsah = $pengesahan->where('t_idpermohonan', $permohonan['id'])->whereNotNull('t_tglpengesahan')->first();
        $bulanTahunRomawi = MenuHelper::numberToRomanRepresentation($now->format('m')) . '/' . $now->format('Y');
        // $no_register = $permohonan['t_jenispermohonan'] == 2
        //     ? str_replace(['NO_IZIN', 'BLN_TAHUN_IZIN'], [$noijin + 1, $bulanTahunRomawi], $permohonan['jenisperizinan']['format_noizin_perpanjang'])
        //     : str_replace(['NO_IZIN', 'BLN_TAHUN_IZIN'], [$noijin + 1, $bulanTahunRomawi], $permohonan['jenisperizinan']['format_noizin_baru']);

        if (!$cekSudahsah) {
            $attr_data = [
                // 't_idpermohonan' => $permohonan['id'],
                't_tglpengesahan' => Carbon::now(),
                't_iduser_pengesahan' => Auth::user()->id,
                't_nourut_izin' => $noijin + 1,
                // 't_nosurat' => $no_register
            ];

            $pengesahan = Pengesahan::where('t_idpermohonan', $permohonan['id'])->update($attr_data);
            $tgl_masa_awal = Carbon::now()->format('Y-m-d');
            $tgl_masa_akhir = Carbon::now()->addYears($masaberlaku)->format('Y-m-d');

            Permohonan::where('uuid', $uuid)->update([
                't_status_permohonan' => 7,
                't_masaberlaku_awal' => $tgl_masa_awal,
                't_masaberlaku_akhir' => $tgl_masa_akhir,
            ]);
        }
        $data = $this->cetakSuratIzin($uuid, false, $pengesahan);
        $pejabat = Pejabat::where('s_ttd', true)->first();

        $esign = (new EsignBsreHelper)->signVisible(
            $pejabat->s_nip,
            $attr['t_passphrase'],
            $data['nama_file'],
            $data['nama_file']
        );

        // if (array_key_exists('error', $esign)) {
	if (isset($esign['error'])) {
            $reset = [
                't_tglpengesahan' => null,
                't_iduser_pengesahan' => null,
                't_nourut_izin' => null,
                't_lokasi_file' => null,
            ];
            Pengesahan::where('t_idpermohonan', $permohonan['id'])->update($reset);
            Alert::error('Proses Pengesahan Gagal', 'Proses signing gagal : Passphrase anda salah 2031');
            return redirect()->back();
        }


        // if ($esign->getStatusCode() == 200) {
        $sah = [
            't_statuscetak' => 1
        ];
        Pengesahan::where('t_idpermohonan', $permohonan['id'])->update($sah);
        Alert::success('Proses Pengesahan Berhasil', 'Permohonan Izin Sudah ditandatangani!');
        return redirect('pengesahan');
        // }

        session()->flash('error', 'Gagal penandatanganan!');
        return Redirect::route('pengesahan.add', $uuid);

        // } catch (\Throwable $th) {
        //     Log::error($th);
        //     session()->flash('error', $th->getMessage());
        //     return redirect('pengesahan');
        // }
    }

    public function datagridPengesahan(Request $request)
    {
        $response = (new PermohonanView())->datagrid($request);

        $response = $response->where('t_status_validasi_pejabat', 'Y')
            ->whereNull('t_tglpengesahan')
            ->whereNotNull('t_nosurat')
            ->whereNotNull('t_persetujuan_bupati.id')
            ->whereRaw('CASE WHEN s_jenisperizinan.s_biayaretribusi = 2 THEN
                    t_pembayaran.t_tglpembayaran is not null
                WHEN s_jenisperizinan.s_biayaretribusi = 1 THEN
                    t_pembayaran.t_tglpembayaran is null
                ELSE FALSE END');

        $response = !empty($request['filter']['jenispermohonan']) ?
            $response->where('t_jenispermohonan', '=', $request['filter']['jenispermohonan']) : $response;
        $response = !empty($request['filter']['nopermohonan']) ?
            $response->whereRaw(" to_char(t_tglpermohonan, 'YYYYMM')||LPAD(t_nopermohonan::text, 6, '0') like '%" . $request['filter']['nopermohonan'] . "%' ") : $response;
        $response = !empty($request['filter']['dinas']) ?
            $response->where('s_jenisperizinan.s_idopd', $request['filter']['dinas']) : $response;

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
            $aksiBtn = '<a href="' . route('pengesahan.add', $v['uuid']) . '" class="btn btn-primary btn-xs" title="Pengesahan Surat Izin">
                <i class="fas fa-file-signature"></i> Pengesahan</a>
                <a href="' . route('pengesahan.preview', $v['uuid']) . '" class="btn btn-warning btn-xs m-1" title="Preview Surat Izin" target="_blank">
                <span class="fas fa-file-invoice"></span> Preview</a>';

            $dataArr[] = [
                'ceklis' => '<input class="form-check-input check-permohonan" type="checkbox" id="' . $v['nopermohonan'] . '" value="' . $v['uuid'] . '">',
                'aksi' => $aksiBtn,
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpermohonan' => Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y H:i:s'),
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'dinas' => $v['s_namaopd'],
                'statusretribusi' => ($v['s_biayaretribusi'] == 1) ? '<strong class="text-red">Tidak Ada Biaya</strong>' : '<strong class="text-green">Ada Biaya</strong>',
                'statuspembayaran' => ($v['s_biayaretribusi'] == 1) ? '-' : (!empty($v['t_tglpembayaran']) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check"></i> Lunas</span>' : '<span class="btn btn-xs btn-danger"><i class="fa fa-minus"></i> Belum</span>')
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function datagridSudahPengesahan(Request $request)
    {
        $response = (new PermohonanView())->datagrid($request, true);
        $response = !empty($request['filter']['dinas']) ?
            $response->where('s_jenisperizinan.s_idopd', $request['filter']['dinas']) : $response;
        $response = $response->where('t_status_validasi_pejabat', 'Y');
        $response = $response->whereNotNull('t_tglvalidasi_pejabat');
        $response = $response->whereNotNull('t_tglpengesahan');
        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);

        $dataArr = [];
        foreach ($response as $v) {
            if (isset($v['t_lokasi_file'])) {
                $lokasi_blm_ttdArr = explode("/", $v['t_lokasi_file']);
                // dd($lokasi_blm_ttdArr);
                $nama_file = str_replace("_signed", "", $lokasi_blm_ttdArr[3]);
                $lokasi_blm_ttd = '/surat-izin/preview/' . $nama_file;
            } else {
                $lokasi_blm_ttd = '';
            }

            $aksi = $v['t_statuscetak'] == 1
                ? '<a href="' . url($v['t_lokasi_file']) . '" class="btn btn-success btn-sm" title="Unduh Surat" target="_blank"><i class="fas fa-download"></i> Unduh</a>'
                : '<a href="' . url($lokasi_blm_ttd) . '" class="btn btn-success btn-sm" title="Unduh Surat" target="_blank"><i class="fas fa-download"></i> Unduh</a>' . ' <button type="button" class="btn btn-secondary btn-sm" onclick="openModalUpload(' . $v["pengesahanId"] . ')" title="Unggah Surat" target="_blank"><i class="fas fa-upload"></i> Unggah</button>';


            $aksi .= auth()->user()->hasRole('admin')
                ? ' <button type="button" class="btn btn-danger btn-sm" onclick="openModalDelete(' . $v["pengesahanId"] . ')" title="Hapus Pengesahan"><i class="fas fa-ban"></i> Batal</button>'
                : '';

            $aksi .= ' <a href="' . route('pendaftaran.detail-permohonan', $v['uuid']) . '" class="btn btn-info btn-sm m-1" title="Lihat Detail Permohoann" target="_blank">
                <span class="fas fa-eye"></span> Detail</a>';

            $dataArr[] = [
                'aksi' => $aksi,
                'nopermohonan' => '<center><strong class="text-red align-middle">' . $v['nopermohonan'] . '</strong></center>',
                'tglpengesahan' => $v['t_tglpengesahan'],
                'namapemohon' => $v['t_nama_pemohon'],
                'jenisperizinan' => $v['s_namaperizinan'],
                'dinas' => $v['s_namaopd'],
            ];
        }

        $response = $this->datagridResponse($dataArr, $response);

        return response()->json($response, 200);
    }

    public function perview($uuid)
    {
        $data = $this->cetakSuratIzin($uuid, true);

        if (!$data) {
            Alert::error('Gagal', 'Proses Gagal');
            return redirect()->back();
        }
        $headers = array('Content-Type: application/pdf');
        // return response()->file($data, $headers);
        return redirect($data);
    }

    public function uploadIzin(Request $request)
    {
        $validator = Validator::make($request->file(), [
            'fileIzin' => 'mimes:jpg,png,pdf'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'data' => $validator->errors(),
                'success' => false,
                'message' => 'File gagal diupload pastika tipe Filenya JPG,JPEG,PNG atau PDF'
            ]);
        }

        $file = $request->file('fileIzin');
        $file->storeAs('', $file->getClientOriginalName(), ['disk' => 'izin_terbit']);
        $data['t_lokasi_file'] = '/surat-izin/terbit/' . $file->getClientOriginalName();
        $data['t_statuscetak'] = 1;

        Pengesahan::where('id', $request->pengesahan_id)->update($data);

        // $destinationPath = '/surat-izin/terbit';
        // $file = Storage::putFile($destinationPath, $file);

        return response()->json([
            'success' => true
        ]);
    }

    public function batalPengesahaan($pengesahanId)
    {
        DB::beginTransaction();
        try {
            DB::commit();

            $pengesahan = Pengesahan::find($pengesahanId);

            $statusPermohoanan = $pengesahan->permohonan->jenisperizinan->s_biayaretribusi == 2
                ? 6
                : 5;

            if ($pengesahan->delete()) {
                Permohonan::whereId($pengesahan->permohonan->id)->update([
                    't_status_permohonan' => $statusPermohoanan
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Pengesahaan sudah dibatalkan'
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahaan di server'
            ], 500);
        }
    }

    public function verifyIzin(string $id)
    {
        try {
            $permohonan = Permohonan::where('uuid', $id)->first();
            if (!$permohonan) {
                die('Data tidak ditemukan');
            }
            $file = public_path() . $permohonan->pengesahan->t_lokasi_file;
            $verify = (new EsignBsreHelper)->signVerification($file, $file);
        } catch (\Throwable $th) {
            Log::error($th);
            echo 'Data tidak ditemukan';
        }
    }

    public function pengesahanMasal(Request $request)
    {
        $ping = (new EsignBsreHelper)->pingEsignServer();
        if ($ping['health'] == 404) {
            Alert::error('Proses Pengesahan Gagal', 'Terjadi masalah di server Esign!');
            return redirect()->back();
        }

        $passphrase = base64_decode($request->passphrase);
        $adaError = false;

        foreach ($request->listId as $key => $uuid) {
            $permohonan = Permohonan::with('jenisperizinan')->firstWhere('uuid', $uuid)->toArray();
            $masaberlaku = $permohonan['jenisperizinan']['s_masaberlaku'];
            $pengesahan = new Pengesahan;
            $now = Carbon::now();
            $noijin = $pengesahan->whereRaw("to_char(t_tglpengesahan, 'YYYY-MM') = '" . $now->format('Y-m') . "'")
                ->max('t_nourut_izin');
            $cekSudahsah = $pengesahan->where('t_idpermohonan', $permohonan['id'])->whereNotNull('t_tglpengesahan')->first();

            if (!$cekSudahsah) {
                $attr_data = [
                    't_tglpengesahan' => Carbon::now(),
                    't_iduser_pengesahan' => Auth::user()->id,
                    't_nourut_izin' => $noijin + 1,
                ];

                $pengesahan = Pengesahan::where('t_idpermohonan', $permohonan['id'])->update($attr_data);
                $tgl_masa_awal = Carbon::now()->format('Y-m-d');
                $tgl_masa_akhir = Carbon::now()->addYears($masaberlaku)->format('Y-m-d');

                Permohonan::where('uuid', $uuid)->update([
                    't_status_permohonan' => 7,
                    't_masaberlaku_awal' => $tgl_masa_awal,
                    't_masaberlaku_akhir' => $tgl_masa_akhir,
                ]);
            }
            $data = $this->cetakSuratIzin($uuid, false, $pengesahan);
            $pejabat = Pejabat::where('s_ttd', true)->first();

            $esign = (new EsignBsreHelper)->signVisible(
                $pejabat->s_nip,
                $passphrase,
                $data['nama_file'],
                $data['nama_file']
            );

            if (array_key_exists('error', $esign)) {
                $reset = [
                    't_tglpengesahan' => null,
                    't_iduser_pengesahan' => null,
                    't_nourut_izin' => null,
                    't_lokasi_file' => null,
                ];

                Pengesahan::where('t_idpermohonan', $permohonan['id'])->update($reset);
                // Alert::error('Proses Pengesahan Gagal', 'Proses signing gagal : Passphrase anda salah 2031');
                // return redirect()->back();
                $adaError = true;
            }
            Pengesahan::where('t_idpermohonan', $permohonan['id'])->update(['t_statuscetak' => 1]);
        }

        return response()->json([
            'success' => $adaError ? false : true,
            'message' => $adaError ? 'Ada sebagian permohonan gagal di Tanda Tangan Elektronik' : 'Semua Berhasil diproses'
        ], 200);
    }
}
