<?php

namespace App\Http\Controllers\Pendaftaran;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\Pendaftaran\PemohonRequest;
use App\Http\Requests\Pendaftaran\PermohonanRequest;
use App\Http\Requests\Pendaftaran\PersetujuanPermohonanRequest;
use App\Http\Traits\KswpdApiTrait;
use App\Models\Dropdown\Golongan;
use App\Models\Permohonan\{DetailPermohonan, FilePersyaratanPermohonan, Koordinat, Pemohon, Permohonan};
use App\Models\Setting\JenisObjek;
use App\Models\View\PermohonanView;
use App\Models\Setting\JenisPerizinan;
use App\Models\Setting\Kecamatan;
use App\Models\Setting\Pemda;
use App\Models\Setting\SettingPersyaratan;
use App\Models\View\TrackingView;
use Illuminate\Support\Facades\Session;
use Ramsey\Uuid\Uuid;
use Throwable;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use MPDF;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Http\Traits\DetailPermohonan\DetailPermohonan as DetailPerizinan;
use App\Http\Traits\DukcapilApi;
use App\Http\Traits\EstimasiWaktuTrait;
use App\Models\DetailImb\GunaBangunan;
use App\Models\DetailImb\JenisPembangunan;
use App\Models\DetailImb\PapanNamaBangunan;
use App\Models\DetailImb\PembatasBangunan;
use App\Models\DetailImb\PenandaMasukBangunan;
use App\Models\DetailImb\TarifBangunan;
use App\Models\DetailImb\TingkatBangunan;
use App\Models\DetailIzjinGangguan\IndexGangguan;
use App\Models\DetailPermohonan\DetailImb;
use App\Models\Pengesahan\PersetujuanBupati;
use App\Models\Setting\Kelurahan;
use App\Models\Setting\Kswpd;
use App\Models\User;
use App\Models\Validasi\RekomendasiDesa;
use App\Models\Validasi\ValidasiBerkas;
use App\Models\Validasi\ValidasiPejabat;
use App\Models\Validasi\ValidasiTeknis;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PendaftaranController extends Controller
{
    use KswpdApiTrait, DetailPerizinan, EstimasiWaktuTrait, DukcapilApi;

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
        return view('pendaftaran.index');
    }

    public function create(string $uuid)
    {
        return view('pendaftaran.create', [
            'pemohon' => new Pemohon(),
            'jenisizin' => JenisPerizinan::where('uuid', $uuid)->first(),
            'golongan' => Golongan::orderBy('id', 'asc')->get(),
            'kswpd' => Kswpd::first()
        ]);
    }

    public function store(PemohonRequest $pemohonRequest, string $uuid)
    {
        $attr = $pemohonRequest->except('_token');
        if (auth()->user()->s_idrole == 3) {
            $attr['t_userid'] = auth()->user()->id;
        }

        DB::beginTransaction();
        try {
            $jenisizin = JenisPerizinan::where('uuid', $uuid)->first();
            $attr['uuid'] = Uuid::uuid4()->getHex();
            $pemohon = Pemohon::create($attr);

            $permohonan = (new Permohonan())->savePermohonan(1, $jenisizin->id, $pemohon->id);

            DB::commit();
            return Redirect::route('pendaftaran.kedua', $permohonan->uuid);
        } catch (Throwable $e) {
            DB::rollBack();
            Log::error("error =>\n" . $e);
            session::flash('error', $e->getMessage());
            return redirect()->back();
        }
    }

    public function pertama(string $uuid)
    {
        return view('pendaftaran.pertama', [
            'pemohon' => new Pemohon(),
            'golongan' => Golongan::orderBy('id', 'asc')->get(),
            'permohonan' => Permohonan::where('uuid', $uuid)->first()
        ]);
    }

    public function storepertama(PemohonRequest $pemohonRequest, string $uuid)
    {
        $attr = $pemohonRequest->except('_token');

        if (auth()->user()->s_idrole == 3) {
            $attr['t_userid'] = auth()->user()->id;
        }

        try {
            $permohonan = Permohonan::where('uuid', $uuid)->first();
            ($permohonan->t_tahap_pendaftaran != 1) ?? Permohonan::where('id', $permohonan->id)->update(['t_tahap_pendaftaran' => 1]);
            Pemohon::where('id', $permohonan->t_idpemohon)->update($attr);
        } catch (Throwable $e) {
            session::flash('error', $e->getMessage());
        }

        return Redirect::route('pendaftaran.kedua', $permohonan->uuid);
    }

    public function kedua(string $uuid)
    {
        $permohonan = Permohonan::where('uuid', $uuid)->first();
        $jenisPerizinan = JenisPerizinan::where('id', $permohonan->t_idperizinan)->with('objekPerizinan', function ($q) {
            $q->where('s_tahap_permohonan', 1)->orderBy('id');
        })->first();

        $dataView = [
            'permohonan' => $permohonan,
            'jenisobjek' => $jenisPerizinan->objekPerizinan,
            'jenisperizinan' => $jenisPerizinan,
            'detail_permohonan' => DetailPermohonan::where('t_idpermohonan', $permohonan->id)->get(),
            'kecamatans' => Kecamatan::get(),
        ];

        if ($jenisPerizinan['s_namasingkatperizinan'] == "HO" || $jenisPerizinan['s_namasingkatperizinan'] == "HO-MT") {
            $dataView['index_gangguna'] = IndexGangguan::get();
        } elseif (in_array($jenisPerizinan['s_namasingkatperizinan'], ["IMB", "IMB-MT"])) {
            $dataView['jenis_pembangunan'] = JenisPembangunan::orderBy('id')->get();
            $dataView['guna_bangunan'] = GunaBangunan::orderBy('id')->get();
            $dataView['tingkat_bangunan'] = TingkatBangunan::orderBy('id')->get();
            $dataView['pembatas_bangunan'] = PembatasBangunan::orderBy('id')->get();
            $dataView['pintumasuk_bangunan'] = PenandaMasukBangunan::orderBy('id')->get();
            $dataView['papannama_bangunan'] = PapanNamaBangunan::orderBy('id')->get();
            $dataView['detail_imb'] = DetailImb::where('t_permohonan_id', $permohonan->id)->first();
        }

        return view('pendaftaran.kedua', $dataView);
    }

    public function storekedua(Request $request, string $uuid)
    {
        $validated = $request->validate([
            't_kecamatanid' => 'required',
            't_namakecamatan_objek' => 'required',
            't_kelurahanid' => 'required',
            't_namakelurahan_objek' => 'required',
            't_noppbb_objek' => 'required'
        ]);

        $post = $request->except('_token');
        $permohonan = Permohonan::with('jenisperizinan')->where('uuid', $uuid)->first();

        try {

            $updatePermohonan = [
                't_jalanobjek' => $post['t_jalanobjek'],
                't_rtobjek' => $post['t_rtobjek'],
                't_rwobjek' => $post['t_rwobjek'],
                't_kecamatanid' => $post['t_kecamatanid'],
                't_namakecamatan_objek' => $post['t_namakecamatan_objek'],
                't_kelurahanid' => $post['t_kelurahanid'],
                't_namakelurahan_objek' => $post['t_namakelurahan_objek'],
                't_noppbb_objek' => $post['t_noppbb_objek']
            ];

            if ($permohonan->jenisperizinan->s_namasingkatperizinan == "HO") {
                $this->detailIzinGangguan($post, $permohonan->id);
            } elseif ($permohonan->jenisperizinan->s_namasingkatperizinan == "IMB") {
                $this->detailImb($post, $permohonan->id);
            } elseif ($permohonan->jenisperizinan->s_namasingkatperizinan == "IMB-MT") {
                $this->detailImb($post, $permohonan->id, true);
            }


            if ($permohonan->t_tahap_pendaftaran < 2) {
                $updatePermohonan['t_tahap_pendaftaran'] = 2;
            }

            Permohonan::where('id', $permohonan->id)->update($updatePermohonan);

            foreach ($post as $key => $value) {
                $jenisObjek = JenisObjek::where('s_field_name', $key)->first();

                if (!is_null($value)) {
                    if ($jenisObjek) {
                        $detail = DetailPermohonan::where(['t_idpermohonan' => $permohonan->id, 't_idobjek' => $jenisObjek->id])->first();
                        if ($detail) {
                            DetailPermohonan::where('id', $detail->id)->update(['t_isiobjek' => $value]);
                        } else {
                            $attr = [
                                'uuid' => Uuid::uuid4()->getHex(),
                                't_idpermohonan' => $permohonan->id,
                                't_idperizinan' => $permohonan->t_idperizinan,
                                't_idobjek' => $jenisObjek->id,
                                't_isiobjek' => $value
                            ];

                            DetailPermohonan::create($attr);
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            session::flash('error', $e->getMessage());
            Log::info($e);
        }

        return Redirect::route('pendaftaran.ketiga', $uuid);
    }

    public function ketiga(string $uuid)
    {
        $permohonan = Permohonan::where('uuid', $uuid)->first();
        $kecamatan = Kecamatan::where('id', $permohonan->t_kecamatanid)->first();
        $kelurahan = Kelurahan::where('id', $permohonan->t_kelurahanid)->first();

        if ($permohonan->t_tahap_pendaftaran == 1) {
            return Redirect::route('pendaftaran.kedua', $uuid);
        } else {
            return view('pendaftaran.ketiga', [
                'permohonan' => $permohonan,
                'jenisizin' => JenisPerizinan::where('id', $permohonan->t_idperizinan)->first(),
                'kecamatan' => $kecamatan,
                'kelurahan' => $kelurahan
            ]);
        }
    }

    // public function storeketiga(Request $request, string $uuid)
    // {
    //     $request->validate([
    //         'latitude.*' => 'required_without_all:latitude.*',
    //         'longitude.*' => 'required_without_all:longitude.*',
    //     ]);
    // 
    //     if (is_null($request->latitude)) {
    //         return redirect()->back()->with('error', 'Tambahkan koordinat dahulu');
    //     }
    // 
    //     $permohonan = Permohonan::where('uuid', $uuid)->first();
    //     try {
    // 
    //         Koordinat::where('t_idpermohonan', $permohonan->id)->delete();
    //         foreach ($request->latitude as $key => $latitude) {
    //             Koordinat::create([
    //                 't_idpermohonan' => $permohonan->id,
    //                 't_latitude' => $latitude,
    //                 't_longitude' => $request->longitude[$key],
    //             ]);
    //         }
    // 
    //         // if ($permohonan->t_tahap_pendaftaran < 3) {
    //         $attr['t_tahap_pendaftaran'] = 3;
    //         // }
    //         Permohonan::where('uuid', $uuid)->update($attr);
    //     } catch (Throwable $e) {
    //         session::flash('error', $e->getMessage());
    //     }
    // 
    //     return Redirect::route('pendaftaran.keempat', $uuid);
    // }
    
    public function storeketiga(PermohonanRequest $permohonanRequest, string $uuid)
    {
        $attr = $permohonanRequest->validated();
        $permohonan = Permohonan::where('uuid', $uuid)->first();
        try {

            if ($permohonan->t_tahap_pendaftaran < 3) {
                $attr['t_tahap_pendaftaran'] = 3;
            }
            Permohonan::where('uuid', $uuid)->update($attr);
        } catch (Throwable $e) {
            session::flash('error', $e->getMessage());
        }

        return Redirect::route('pendaftaran.keempat', $uuid);
    }

    public function keempat(string $uuid)
    {
        $permohonan = Permohonan::where('uuid', $uuid)->first();
        if ($permohonan->t_tahap_pendaftaran == 1) {
            return Redirect::route('pendaftaran.kedua', $uuid);
        } elseif ($permohonan->t_tahap_pendaftaran == 2) {
            return Redirect::route('pendaftaran.ketiga', $uuid);
        } else {
            return view('pendaftaran.keempat', [
                'permohonan' => $permohonan,
                'persyaratan' => SettingPersyaratan::where([
                    ['s_idperizinan', $permohonan->t_idperizinan],
                    ['s_idjenispermohonan', $permohonan->t_jenispermohonan],
                    ['s_is_aktip', true]
                ])->get()
            ]);
        }
    }

    public function storekeempat(Request $request, string $uuid)
    {
        try {
            $permohonan = Permohonan::where('uuid', $uuid)->first();
            $persyaratan = SettingPersyaratan::where([
                's_idperizinan' => $permohonan->t_idperizinan,
                's_idjenispermohonan' => $permohonan->t_jenispermohonan,
                's_is_aktip' => true
            ])->get();

            if ($permohonan->t_tahap_pendaftaran < 4) {
                Permohonan::where('id', $permohonan->id)->update(['t_tahap_pendaftaran' => 4]);
            }

            foreach ($persyaratan as $v) {
                if ($v['s_is_wajib']) {
                    $getUploadFilesyarat = FilePersyaratanPermohonan::where([
                        't_idpermohonan' => $permohonan->id,
                        't_idpersyaratan' => $v['id']
                    ])->count();

                    if ($getUploadFilesyarat == 0) {
                        session::flash('error', 'Mohon cek kembali data yang anda upload. Upload file berkas harus lengkap.');
                        return Redirect::route('pendaftaran.keempat', $uuid);
                    }
                }
            }
        } catch (Throwable $e) {
            Log::info('error : ' . $e->getMessage());
            session::flash('error', $e->getMessage());
        }
        return Redirect::route('pendaftaran.kelima', $uuid);
    }

    public function kelima(string $uuid)
    {
        $permohonan = Permohonan::with('pemohon')->where('uuid', $uuid)->first();

        if ($permohonan->t_tahap_pendaftaran == 1) {
            return Redirect::route('pendaftaran.kedua', $uuid);
        } elseif ($permohonan->t_tahap_pendaftaran == 2) {
            return Redirect::route('pendaftaran.ketiga', $uuid);
        } elseif ($permohonan->t_tahap_pendaftaran == 3) {
            return Redirect::route('pendaftaran.keempat', $uuid);
        } else {
            return view('pendaftaran.kelima', [
                'permohonan' => $permohonan,
                'kswpd' => Kswpd::first()
            ]);
        }
    }

    public function storekelima(PersetujuanPermohonanRequest $request, string $uuid)
    {
        $attr = $request->validated();
        $pendaftaran = new Permohonan;
        $dataPendaftaran = $pendaftaran->firstWhere('uuid', $uuid);

        try {
            if ($attr['t_persetujuan']) {
                $attr['t_persetujuan'] = 1;
                $attr['t_tahap_pendaftaran'] = 5;
                $attr['t_tglpermohonan'] = Carbon::now();
                if ($dataPendaftaran['t_status_permohonan'] == 4) {
                    $attr['t_status_permohonan'] = 1;
                    ValidasiBerkas::where('t_idpermohonan', '=', $dataPendaftaran['id'])->delete();
                } else {
                    if ($dataPendaftaran['t_jenispermohonan'] == 2) {
                        $attr['t_status_permohonan'] = 2;
                    }
                }
                $pendaftaran->where('uuid', $uuid)->update($attr);
            }

            session::flash('success', 'Terima kasih, permohonan anda akan segera diproses!');
        } catch (Throwable $e) {
            session::flash('error', $e->getMessage());
        }

        try {
            event(new \App\Events\PermohonanEvent(
                Auth::user(),
                $pendaftaran->firstWhere('uuid', $uuid)
            ));
        } catch (\Throwable $th) {
            Log::error($th);
        }

        return Redirect::route('pendaftaran');
    }

    public function perpanjangan(string $uuid = null)
    {
        // dd(Golongan::orderBy('id', 'asc')->get());
        return view('pendaftaran.perpanjangan', [
            'golongan' => Golongan::orderBy('id', 'asc')->get(),
            'permohonan' => is_null($uuid) ? null : Permohonan::where('uuid', $uuid)->first()
        ]);
    }

    public function storeperpanjangan(PemohonRequest $pemohonRequest, string $uuid)
    {

        $attr = $pemohonRequest->except('_token');

        if (auth()->user()->s_idrole == 3) {
            $attr['t_userid'] = auth()->user()->id;
        }

        try {
            $permohonan = is_null($attr['t_idperizinan']) ? null : Permohonan::firstWhere('uuid', $uuid);

            $attr['uuid'] = Uuid::uuid4()->getHex();
            $pemohon = Pemohon::create($attr);

            $permohonan_perpanjangan = is_null($attr['t_idperizinan'])
                ? (new Permohonan())->savePermohonan(2, $permohonan->t_idperizinan, $pemohon->id)
                : (new Permohonan())->savePermohonan(2, $attr['t_idperizinan'], $pemohon->id);
        } catch (Throwable $e) {
            session::flash('error', $e->getMessage());
        }

        return Redirect::route('pendaftaran.kedua', $permohonan_perpanjangan->uuid);
    }

    public function datagrid(Request $request)
    {
        $response = (new PermohonanView)->datagrid($request);
        if (Auth::user()->s_idrole == 3) {
            $response = $response->where('t_iduser_permohonan', Auth::user()->id);
        }

        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {

            $waktuPengerjaan = $v['s_waktupengerjaan'];
            $startDate = Carbon::parse($v['t_tglpermohonan'])->addDays($waktuPengerjaan);

            $estimasiWaktu = $this->waktuPelayanan($startDate, $waktuPengerjaan);
            $btnUploadStts = '';
            $buttonDelete = '';

            if (!empty($v['t_persetujuan'])) {
                $printBukti = '<a href="' . url('pendaftaran') . '/cetakbuktipermohonan/' . $v['uuid'] . '" target="_blank" class="dropdown-item" title="Cetak Bukti Permohonan"><i class="fa fa-print"></i> Bukti Permohonan</a>';
                $buttonEdit = '';
                $buttonLacak = '<a href="javascript:lacakPermohonan(' . $v['id'] . ')" class="dropdown-item" title="Lacak Permohonan izin"><i class="fa fa-sitemap"></i> Lacak Permohonan</a>';
                if ($v['t_status_permohonan'] == 1) {
                    if ($v['s_rekomendasi_kecamatan'] == true) {
                        $status = '<span class="btn btn-xs btn-warning" title="Menunggu Rekomendasi Kecamatan"><i class="fa fa-refresh"></i> Proses Kecamatan</span>';
                    } else {
                        $status = '<span class="btn btn-xs btn-warning" title="Menunggu Proses Verifikasi Berkas"><i class="fa fa-refresh"></i> Verifikasi Berkas</span>';
                    }
                    $printPenolakan = '';
                    $buttonPerpanjangan = '';
                    $estimasiWaktuPelayanan = $estimasiWaktu;
                } elseif ($v['t_status_permohonan'] == 2) {
                    $status = '<span class="btn btn-xs btn-warning" title="Menunggu Proses Verifikasi Berkas"><i class="fa fa-refresh"></i> Verifikasi Berkas</span>';
                    $printPenolakan = '';
                    $buttonPerpanjangan = '';
                    $estimasiWaktuPelayanan = $estimasiWaktu;
                } elseif ($v['t_status_permohonan'] == 4) {
                    if ($v['t_status_validasi_berkas'] == 'Y') {
                        if ($v['s_rekomendasi'] == 1) {
                            $status = '<span class="btn btn-xs btn-warning" title="Menunggu Proses Verifikasi Rekomendasi Teknis"><i class="fa fa-refresh"></i> Verifikasi Teknis</span>';
                        } else {
                            $status = '<span class="btn btn-xs btn-warning" title="Menunggu Proses Validasi"><i class="fa fa-refresh"></i> Validasi</span>';
                        }
                        $printPenolakan = '';
                        $estimasiWaktuPelayanan = $estimasiWaktu;
                    } else {
                        $buttonEdit = '<a href="' . route('pendaftaran.pertama', $v['uuid']) . '" class="dropdown-item"><i class="fa fa-edit"></i>Edit</a>';
                        $status = '<span class="btn btn-xs btn-danger" title="Proses Verifikasi Berkas Ditolak"><i class="fa fa-close"></i> Ditolak</span>';
                        $printPenolakan = '<a href="' . url('pendaftaran') . '/cetakbuktipenolakan/' . $v['uuid'] . '" target="_blank" class="dropdown-item" title="Cetak Bukti Penolakan"><i class="fa fa-print"></i> Bukti Penolakan</a>';
                        $estimasiWaktuPelayanan = '-';
                    }
                    $buttonPerpanjangan = '';
                } elseif ($v['t_status_permohonan'] == 3) {
                    if ($v['t_status_validasi_teknis'] == 'Y') {
                        $status = '<span class="btn btn-xs btn-warning" title="Menunggu Proses Validasi"><i class="fa fa-refresh"></i> Validasi</span>';
                        $printPenolakan = '';
                        $estimasiWaktuPelayanan = $estimasiWaktu;
                    } else {
                        $status = '<span class="btn btn-xs btn-danger" title="Proses Verifikasi Berkas Ditolak"><i class="fa fa-close"></i> Ditolak</span>';
                        $printPenolakan = '<a href="' . url('pendaftaran') . '/cetakbuktipenolakan/' . $v['uuid'] . '" target="_blank" class="dropdown-item" title="Cetak Bukti Penolakan"><i class="fa fa-print"></i> Bukti Penolakan</a>';
                        $estimasiWaktuPelayanan = '-';
                    }
                    $buttonPerpanjangan = '';
                } elseif ($v['t_status_permohonan'] == 5) {
                    if ($v['s_biayaretribusi'] == 1) {
                        $status = '<span class="btn btn-xs btn-info" title="Menunggu Proses Pengesahan"><i class="fa fa-refresh"></i> Pengesahan Izin</span>';
                    } else {
                        $btnUploadStts = is_null($v['t_stts_retribusi'])
                            ? '<a href="javascript:openUploadModalStts(' . $v['id'] . ')" class="dropdown-item"><i class="fa fa-upload"></i> Upload STTS</a>'
                            : '';
                        $status = '<span class="btn btn-xs btn-warning" title="Menunggu Proses Pembayaran"><i class="fa fa-refresh"></i> Pembayaran</span>';
                    }
                    $printPenolakan = '';
                    $buttonPerpanjangan = '';
                    $estimasiWaktuPelayanan = $estimasiWaktu;
                } elseif ($v['t_status_permohonan'] == 6) {
                    $status = '<span class="btn btn-xs btn-info" title="Menunggu Proses Pengesahan"><i class="fa fa-refresh"></i> Pengesahan Izin</span>';
                    $printPenolakan = '';
                    $buttonPerpanjangan = '';
                    $estimasiWaktuPelayanan = $estimasiWaktu;
                } else {
                    $status = '<span class="btn btn-xs btn-success" title="Selesai"><i class="fa fa-check-circle"></i> Selesai</span>';
                    $printPenolakan = '';
                    $buttonPerpanjangan = '<a href="' . route('pendaftaran.perpanjangan', $v['uuid']) . '" class="dropdown-item"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</a>';
                    $estimasiWaktuPelayanan = '-';
                }
            } else {
                $status = '<span class="btn btn-xs btn-secondary" title="Menunggu Persetujuan Permohonan"><i class="fa fa-eye"></i> Belum Diajukan</span>';
                $printBukti = '';
                $buttonLacak = '';
                $printPenolakan = '';
                $buttonPerpanjangan = '';
                $estimasiWaktuPelayanan = '-';

                if ($v['t_tahap_pendaftaran'] == 1) {
                    $buttonEdit = '<a href="' . route('pendaftaran.kedua', $v['uuid']) . '" class="dropdown-item"><i class="fa fa-edit"></i>Edit</a>';
                } elseif ($v['t_tahap_pendaftaran'] == 2) {
                    $buttonEdit = '<a href="' . route('pendaftaran.ketiga', $v['uuid']) . '" class="dropdown-item"><i class="fa fa-edit"></i>Edit</a>';
                } elseif ($v['t_tahap_pendaftaran'] == 3) {
                    $buttonEdit = '<a href="' . route('pendaftaran.keempat', $v['uuid']) . '" class="dropdown-item"><i class="fa fa-edit"></i>Edit</a>';
                } elseif ($v['t_tahap_pendaftaran'] == 4) {
                    $buttonEdit = '<a href="' . route('pendaftaran.kelima', $v['uuid']) . '" class="dropdown-item"><i class="fa fa-edit"></i>Edit</a>';
                } else {
                    $buttonEdit = '<a href="' . route('pendaftaran.pertama', $v['uuid']) . '" class="dropdown-item"><i class="fa fa-edit"></i>Edit</a>';
                }
                $buttonDelete = "<a href=\"javascript:showDeleteDialog('" . $v['uuid'] . "')\" class='dropdown-item'><i class='fa fa-trash'> Hapus</i></a>";
            }

            $btnLihatData = empty($v['t_persetujuan']) ?
                '' : '<a href="' . route('pendaftaran.detail-permohonan', $v['uuid']) . '" class="dropdown-item"><i class="fa fa-eye"></i> Lihat Detail</a>';

            if (auth()->user()->hasRole('admin')) {
                $buttonDelete = "<a href=\"javascript:showDeleteDialog('" . $v['uuid'] . "')\" class='dropdown-item'><i class='fa fa-trash'> Hapus</i></a>";
            }

            $actionList = '<div class="input-group-prepend">
                        <button type="button" class="btn btn-xs btn-primary dropdown-toggle" data-toggle="dropdown" aria-expanded="true">Perintah</button>
                        <div class="dropdown-menu" x-placement="bottom-start" style="position: absolute; will-change: transform; top: 0px; left: 0px; transform: translate3d(0px, 38px, 0px);border:1px solid red;">
                            ' . $buttonEdit . '
                            ' . $btnLihatData . '
                            ' . $buttonLacak . '
                            ' . $btnUploadStts . '
                            ' . $printBukti . '
                            ' . $printPenolakan . '
                            ' . $buttonPerpanjangan . '
                            ' . $buttonDelete . '
                        </div>
                    </div>';


            $dataArr[] = [
                'jenispermohonan' => ($v['t_jenispermohonan'] == 1) ? '<span class="btn btn-xs btn-success"><i class="fa fa-check-circle"></i> Baru</span>' : '<span class="btn btn-xs btn-primary"><i class="fa fa-arrow-circle-right"></i> Perpanjangan</span>',
                'nopermohonan' => ($v['t_persetujuan'] == 1) ? '<strong class="text-red">' . $v['nopermohonan'] . '</strong>' : '-',
                'tglpermohonan' => ($v['t_persetujuan'] == 1) ? Carbon::parse($v['t_tglpermohonan'])->format('d-m-Y H:i:s') : '-',
                'jenisperizinan' => $v['s_namaperizinan'],
                'namapemohon' => $v['t_nama_pemohon'],
                'estimasi' => $estimasiWaktuPelayanan,
                'status' => $status,
                'actionList' => $actionList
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

        return response()->json(
            $response,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function datagridizin(Request $request, $perpanjang = false)
    {
        $response = new JenisPerizinan();
        $response = $response->where('s_status', 1);

        if (!empty($request['sorting'])) {
            $response = $response->orderBy($request['sorting']['key'], $request['sorting']['order']);
        } else {
            $response = $response->orderBy('s_nourut');
        }
        if ($request['filter']['nama'] != null) {
            $response = $response->where('s_namaperizinan', 'ilike', "%" . $request['filter']['nama'] . "%");
        }
        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {
            $dataArr[] = [
                'namaperizinan' => $v['s_namaperizinan'],
                'waktupelayanan' => $v['s_waktupengerjaan'] . ' Hari',
                'biayaretribusi' => $v->biayaRetribusi['s_keterangan'],
                'rekomendasi' => $v->rekomendasi['s_keterangan'],
                'actionList' => [
                    [
                        'actionName' => 'pilih',
                        'actionUrl' => $perpanjang ? 'javascript:pilihIzin(\'' . $v['uuid'] . '\')' : 'pendaftaran/create/' . $v['uuid'] . '',
                        'actionActive' => true
                    ]
                ]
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
        return response()->json(
            $response,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function getdataPemohon(Request $request)
    {
        $attr = $request->all();

        $response = [];
        if ($attr['golongan'] == '1') {
            $data = Pemohon::where('t_golonganpemohon', $attr['golongan'])
                ->where('t_nik', $attr['nik'])
                ->whereNotNull('t_nik')
                ->first();
        } elseif ($attr['golongan'] == '2') {
            $data = Pemohon::where('t_golonganpemohon', $attr['golongan'])
                ->where('t_nib', $attr['nib'])
                ->orWhere('t_npwp', $attr['npwp'])
                ->whereNull('t_nik')
                ->first();
        }

        if (!empty($data)) {
            $status = true;
            $response = $data;
        } else {
            $status = false;
            $response = $response;
        }

        return response()->json([
            'data' => $response,
            'status' => $status
        ]);
    }

    public function getKswpd(Request $request)
    {
        $attr = $request->all();
        $pemohon = Pemohon::select('t_npwpd')->where('uuid', $attr['pemohonId'])->first();

        // HOTEL
        $response_hotel_grid = '';
        if ($pemohon) {
            $response_hotel = $this->getPdl(1, $pemohon->t_npwpd);
            if ($response_hotel == null) {
                $response_hotel_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
            } else {
                if ($response_hotel['success'] == true) {
                    $jmlhpajak = 0;
                    foreach ($response_hotel['data']['pdl'] as $key => $v) {
                        $response_hotel_grid .= '<tr>
                        <td class="text-center">' . $v['jenispajak'] . '</td>
                        <td class="text-center">' . $v['namaobjek'] . '</td>
                        <td class="text-center">' . $v['periodepajak'] . '</td>
                        <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                        <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                        </tr>';
                        $jmlhpajak += $v['jmlhpajak'];
                    }
                    $response_hotel_grid .= '<tr class="bg-danger">
                        <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                        <th class="text-right">' . number_format($jmlhpajak) . '</th>
                        </tr>';
                } else {
                    $response_hotel_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
                }
            }
        } else {
            $response_hotel_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
        }

        // RESTORAN
        $response_resto_grid = '';
        if ($pemohon) {
            $response_resto = $this->getPdl(2, $pemohon->t_npwpd);
            if ($response_resto == null) {
                $response_resto_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
            } else {
                if ($response_resto['success'] == true) {
                    $jmlhpajak = 0;
                    foreach ($response_resto['data']['pdl'] as $key => $v) {
                        $response_resto_grid .= '<tr>
                        <td class="text-center">' . $v['jenispajak'] . '</td>
                        <td class="text-center">' . $v['namaobjek'] . '</td>
                        <td class="text-center">' . $v['periodepajak'] . '</td>
                        <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                        <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                        </tr>';
                        $jmlhpajak += $v['jmlhpajak'];
                    }
                    $response_resto_grid .= '<tr class="bg-danger">
                        <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                        <th class="text-right">' . number_format($jmlhpajak) . '</th>
                        </tr>';
                } else {
                    $response_resto_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
                }
            }
        } else {
            $response_resto_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
        }

        // HIBURAN
        $response_hiburan_grid = '';
        if ($pemohon) {
            $response_hiburan = $this->getPdl(3, $pemohon->t_npwpd);
            if ($response_hiburan == null) {
                $response_hiburan_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
            } else {
                if ($response_hiburan['success'] == true) {
                    $jmlhpajak = 0;
                    foreach ($response_hiburan['data']['pdl'] as $key => $v) {
                        $response_hiburan_grid .= '<tr>
                        <td class="text-center">' . $v['jenispajak'] . '</td>
                        <td class="text-center">' . $v['namaobjek'] . '</td>
                        <td class="text-center">' . $v['periodepajak'] . '</td>
                        <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                        <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                        </tr>';
                        $jmlhpajak += $v['jmlhpajak'];
                    }
                    $response_hiburan_grid .= '<tr class="bg-danger">
                        <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                        <th class="text-right">' . number_format($jmlhpajak) . '</th>
                        </tr>';
                } else {
                    $response_hiburan_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
                }
            }
        } else {
            $response_hiburan_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
        }

        // REKLAME
        $response_reklame_grid = '';
        if ($pemohon) {
            $response_reklame = $this->getPdl(4, $pemohon->t_npwpd);
            if ($response_reklame == null) {
                $response_reklame_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
            } else {
                if ($response_reklame['success'] == true) {
                    $jmlhpajak = 0;
                    foreach ($response_reklame['data']['pdl'] as $key => $v) {
                        $response_reklame_grid .= '<tr>
                        <td class="text-center">' . $v['jenispajak'] . '</td>
                        <td class="text-center">' . $v['namaobjek'] . '</td>
                        <td class="text-center">' . $v['periodepajak'] . '</td>
                        <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                        <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                        </tr>';
                        $jmlhpajak += $v['jmlhpajak'];
                    }
                    $response_reklame_grid .= '<tr class="bg-danger">
                        <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                        <th class="text-right">' . number_format($jmlhpajak) . '</th>
                        </tr>';
                } else {
                    $response_reklame_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
                }
            }
        } else {
            $response_reklame_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
        }

        // PPJ
        $response_ppj_grid = '';
        if ($pemohon) {
            $response_ppj = $this->getPdl(5, $pemohon->t_npwpd);
            if ($response_ppj == null) {
                $response_ppj_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
            } else {
                if ($response_ppj['success'] == true) {
                    $jmlhpajak = 0;
                    foreach ($response_ppj['data']['pdl'] as $key => $v) {
                        $response_ppj_grid .= '<tr>
                        <td class="text-center">' . $v['jenispajak'] . '</td>
                        <td class="text-center">' . $v['namaobjek'] . '</td>
                        <td class="text-center">' . $v['periodepajak'] . '</td>
                        <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                        <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                        </tr>';
                        $jmlhpajak += $v['jmlhpajak'];
                    }
                    $response_ppj_grid .= '<tr class="bg-danger">
                        <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                        <th class="text-right">' . number_format($jmlhpajak) . '</th>
                        </tr>';
                } else {
                    $response_ppj_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
                }
            }
        } else {
            $response_ppj_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
        }

        // MBLB
        $response_mblb_grid = '';
        if ($pemohon) {
            $response_mblb = $this->getPdl(6, $pemohon->t_npwpd);
            if ($response_mblb == null) {
                $response_mblb_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
            } else {
                if ($response_mblb['success'] == true) {
                    $jmlhpajak = 0;
                    foreach ($response_mblb['data']['pdl'] as $key => $v) {
                        $response_mblb_grid .= '<tr>
                        <td class="text-center">' . $v['jenispajak'] . '</td>
                        <td class="text-center">' . $v['namaobjek'] . '</td>
                        <td class="text-center">' . $v['periodepajak'] . '</td>
                        <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                        <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                        </tr>';
                        $jmlhpajak += $v['jmlhpajak'];
                    }
                    $response_mblb_grid .= '<tr class="bg-danger">
                        <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                        <th class="text-right">' . number_format($jmlhpajak) . '</th>
                        </tr>';
                } else {
                    $response_mblb_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
                }
            }
        } else {
            $response_mblb_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
        }

        //PARKIR
        $response_parkir_grid = '';
        if ($pemohon) {
            $response_parkir = $this->getPdl(7, $pemohon->t_npwpd);
            if ($response_parkir == null) {
                $response_parkir_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
            } else {
                if ($response_parkir['success'] == true) {
                    $jmlhpajak = 0;
                    foreach ($response_parkir['data']['pdl'] as $key => $v) {
                        $response_parkir_grid .= '<tr>
                        <td class="text-center">' . $v['jenispajak'] . '</td>
                        <td class="text-center">' . $v['namaobjek'] . '</td>
                        <td class="text-center">' . $v['periodepajak'] . '</td>
                        <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                        <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                        </tr>';
                        $jmlhpajak += $v['jmlhpajak'];
                    }
                    $response_parkir_grid .= '<tr class="bg-danger">
                        <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                        <th class="text-right">' . number_format($jmlhpajak) . '</th>
                        </tr>';
                } else {
                    $response_parkir_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
                }
            }
        } else {
            $response_parkir_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
        }

        //AIR TABAH
        $response_airtanah_grid = '';
        if ($pemohon) {
            $response_airtanah = $this->getPdl(8, $pemohon->t_npwpd);
            if ($response_airtanah == null) {
                $response_airtanah_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
            } else {
                if ($response_airtanah['success'] == true) {
                    $jmlhpajak = 0;
                    foreach ($response_airtanah['data']['pdl'] as $key => $v) {
                        $response_airtanah_grid .= '<tr>
                        <td class="text-center">' . $v['jenispajak'] . '</td>
                        <td class="text-center">' . $v['namaobjek'] . '</td>
                        <td class="text-center">' . $v['periodepajak'] . '</td>
                        <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                        <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                        </tr>';
                        $jmlhpajak += $v['jmlhpajak'];
                    }
                    $response_airtanah_grid .= '<tr class="bg-danger">
                        <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                        <th class="text-right">' . number_format($jmlhpajak) . '</th>
                        </tr>';
                } else {
                    $response_airtanah_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
                }
            }
        } else {
            $response_airtanah_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
        }

        //WALET
        $response_walet_grid = '';
        if ($pemohon) {
            $response_walet = $this->getPdl(9, $pemohon->t_npwpd);
            if ($response_walet == null) {
                $response_walet_grid .= '<tr><td class="text-center" colspan="5">Server Error</td></tr>';
            } else {
                if ($response_walet['success'] == true) {
                    $jmlhpajak = 0;
                    foreach ($response_walet['data']['pdl'] as $key => $v) {
                        $response_walet_grid .= '<tr>
                        <td class="text-center">' . $v['jenispajak'] . '</td>
                        <td class="text-center">' . $v['namaobjek'] . '</td>
                        <td class="text-center">' . $v['periodepajak'] . '</td>
                        <td class="text-center">' . Carbon::parse($v['masapajak'])->format('d-m-Y') . '</td>
                        <td class="text-right">' . number_format($v['jmlhpajak']) . '</td>
                        </tr>';
                        $jmlhpajak += $v['jmlhpajak'];
                    }
                    $response_walet_grid .= '<tr class="bg-danger">
                        <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                        <th class="text-right">' . number_format($jmlhpajak) . '</th>
                        </tr>';
                } else {
                    $response_walet_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
                }
            }
        } else {
            $response_walet_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
        }

        //BPHTB
        $response_bphtb_grid = '';
        if (isset($attr['nik'])) {
            $response_bphtb = $this->getBphtb($attr['nik']);
            if (isset($response_bphtb['success']) && $response_bphtb['success'] == true) {
                foreach ($response_bphtb['data']['spt'] as $key => $v) {
                    $response_bphtb_grid .= '<tr>
                        <td class="text-left">' . $v['s_namajenistransaksi'] . '</td>
                        <td class="text-center">' . $v['t_periodespt'] . '</td>
                        <td class="text-center">' . $v['t_nopbphtbsppt'] . '</td>
                        <td class="text-center">' . $v['t_thnsppt'] . '</td>
                        <td class="text-right">' . number_format($v['t_totalspt']) . '</td>
                    </tr>';
                }
                $response_bphtb_grid .= '<tr class="bg-danger">
                        <th class="text-center" colspan="4">TOTAL TUNGGAKAN (Rp)</th>
                        <th class="text-right">' . number_format($v['t_totalspt']) . '</th>
                    </tr>';
            } else {
                $response_bphtb_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
            }
        } else {
            $response_bphtb_grid .= '<tr><td class="text-center" colspan="5">Tidak Ada Data</td></tr>';
        }

        // PBB
        $response_pbb_grid = '';
        if (isset($attr['nop'])) {

            $attr['nop'] = str_replace('.', '', $attr['nop']);
            $response_pbb = $this->getPbb($attr['nop']);
            if (isset($response_pbb['success']) && $response_pbb['success'] == true) {
                foreach ($response_pbb['data'] as $key => $v) {
                    $response_pbb_grid .= '<table class="table table-sm table-striped table-bordered">
                    <thead>
                        <tr>
                            <th colspan="5" class="text-left">NOP : ' . $v['kd_propinsi'] . '.' . $v['kd_dati2'] . '.' . $v['kd_kecamatan'] . '.' . $v['kd_kelurahan'] . '.' . $v['kd_blok'] . '.' . $v['no_urut'] . '.' . $v['kd_jns_op'] . '</th>
                        </tr>
                        <tr class="bg-primary">
                            <th>Tahun</th>
                            <th>Tgl Jatuh Tempo</th>
                            <th>Pokok</th>
                            <th>Denda</th>
                            <th>Jmlh Tunggakan</th>
                        </tr>
                    </thead>
                    <tbody>';
                    if ($v['tunggakan'] == []) {
                        $response_pbb_grid .= '<tr><td colspan="5" class="text-center">Tidak ada tunggakan</td></tr>';
                    } else {
                        foreach ($v['tunggakan'] as $key => $row) {
                            # code...
                            $response_pbb_grid .= '<tr>
                                <td class="text-center">' . $row['thn_pajak'] . '</td>
                                <td class="text-center">' . date('d-m-Y', strtotime($row['tgl_jatuh_tempo_sppt'])) . '</td>
                                <td class="text-right">' . number_format($row['pokok']) . '</td>
                                <td class="text-right">' . number_format($row['denda']) . '</td>
                                <td class="text-right">' . number_format($row['jml_sppt']) . '</td>
                            </tr>';
                        }
                    }
                    $response_pbb_grid .= '</tbody>
                </table>';
                }
            } else {
                $response_pbb_grid = '<span class="text-blue">Tidak ada data tunggakan</span>';
            }
        } else {
            $response_pbb_grid = '<span class="text-blue">Tidak ada data tunggakan</span>';
        }

        $response_failad = [
            'success' => FALSE,
            'data' => [],
            'message' => 'Tidak ada tunggakan'
        ];


        return response()->json([
            'hotel' => $response_hotel ?? $response_failad,
            'hotel_grid' => $response_hotel_grid,
            'resto' => $response_resto ?? $response_failad,
            'resto_grid' => $response_resto_grid,
            'hiburan' => $response_hiburan ?? $response_failad,
            'hiburan_grid' => $response_hiburan_grid,
            'reklame' => $response_reklame ?? $response_failad,
            'reklame_grid' => $response_reklame_grid,
            'ppj' => $response_ppj ?? $response_failad,
            'ppj_grid' => $response_ppj_grid,
            'mblb' => $response_mblb ?? $response_failad,
            'mblb_grid' => $response_mblb_grid,
            'parkir' => $response_parkir ?? $response_failad,
            'parkir_grid' => $response_parkir_grid,
            'airtanah' => $response_airtanah ?? $response_failad,
            'airtanah_grid' => $response_airtanah_grid,
            'walet' => $response_walet ?? $response_failad,
            'walet_grid' => $response_walet_grid,
            'bphtb' => $response_bphtb ?? $response_failad,
            'bphtb_grid' => $response_bphtb_grid,
            'pbb' => $response_pbb ?? $response_failad,
            'pbb_grid' => $response_pbb_grid
        ]);
    }

    public function detailTracking(Request $request)
    {
        $data = (new TrackingView())->getdataByIdpermohonan($request->query('id'));
        $nopermohonan = date('Ym', strtotime($data->t_tglpermohonan)) . str_pad($data->t_nopermohonan, 6, '0', STR_PAD_LEFT);
        return response()->json([
            'nopermohonan' => $nopermohonan,
            'data' => $data
        ]);
    }

    public function cetakKswpd(Request $request)
    {
        $qrcode = QrCode::size(120)->generate(0);
        $config = [
            'title' => 'KSWPD',
            'format' => 'A4'
        ];
        $pdf = MPDF::loadView('pendaftaran.exports.cetakkswpd', [
            // 'data' => $data,
            'qrcode' => $qrcode,
            'pemda' => Pemda::first()
        ], [], $config);
        return $pdf->stream();
    }

    public function cetakBuktipermohonan(string $uuid)
    {
        $data = Permohonan::where('uuid', $uuid)->first();
        $nopermohonan = date('Ym', strtotime($data->t_tglpermohonan)) . str_pad($data->t_nopermohonan, 6, '0', STR_PAD_LEFT);
        $qrcode = QrCode::size(120)->generate($nopermohonan);
        $config = [
            'title' => 'Bukti Permohonan',
            'format' => 'A4'
        ];
        $pdf = MPDF::loadView('pendaftaran.exports.cetakbuktipermohonan', [
            'data' => $data,
            'nopermohonan' => $nopermohonan,
            'qrcode' => $qrcode,
            'pemda' => Pemda::first()
        ], [], $config);
        return $pdf->stream();
    }

    public function cetakBuktipenolakan(string $uuid)
    {
        $data = Permohonan::where('uuid', $uuid)->first();
        $nopermohonan = date('Ym', strtotime($data->t_tglpermohonan)) . str_pad($data->t_nopermohonan, 6, '0', STR_PAD_LEFT);
        $qrcode = QrCode::size(120)->generate($nopermohonan);

        $persyaratan = SettingPersyaratan::where([['s_idperizinan', $data->t_idperizinan], ['s_idjenispermohonan', $data->t_jenispermohonan]]);
        if (!empty($data->verifikasiBerkas['t_persyaratan_validasi_berkas'])) {
            $persyaratan_noTin = $persyaratan->whereNotIn('id', explode(',', $data->verifikasiBerkas['t_persyaratan_validasi_berkas']))->orderBy('s_order')->get();
        } else {
            $persyaratan_noTin = $persyaratan->orderBy('s_order')->get();
        }

        $config = [
            'title' => 'Bukti Penolakan Permohonan',
            'format' => 'A4'
        ];

        $pdf = MPDF::loadView('pendaftaran.exports.cetakbuktipenolakan', [
            'data' => $data,
            'nopermohonan' => $nopermohonan,
            'persyaratan' => $persyaratan_noTin,
            'qrcode' => $qrcode,
            'pemda' => Pemda::first()
        ], [], $config);
        return $pdf->stream();
    }

    public function fetchpersyaratan(Request $Request)
    {
        $attr = $Request->all();
        $ar_filesyaratupload = (new Permohonan())->getsyaratFileupload($attr);
        $output = '';
        $output .= '<table class="table table-bordered table-striped" width="100%">
                    <tr class="bg-gray">
                        <th width="5%">No</th>
                        <th width="10%">Gambar</th>
                        <th width="15%">Tgl. Upload</th>
                        <th>Nama</th>
                        <th width="20%">Keterangan</th>
                        <th width="10%">#</th>
                    </tr>
            ';
        if (count($ar_filesyaratupload) > 0) {
            $count = 0;
            foreach ($ar_filesyaratupload as $row) {

                $count++;
                $extensiFIle = substr($row->t_nama_file, -3);
                if ($extensiFIle == 'pdf') {
                    $fileImage = '<i class="fas fa-file-pdf-o text-red" style="font-size:18pt;"></i>';
                } else {
                    $fileImage = '<img src="' . asset('storage/' . $row->t_directory_file) . '" class="img-thumbnail" width="50" height="50" />';
                }
                $output .= '<tr>';
                $output .= '<td>' . $count . '</td>';
                $output .= '<td class="text-center">' . $fileImage . '</td>';
                $output .= '<td class="text-center">' . date('d-m-Y H:i:s', strtotime($row->t_tglupload)) . '</td>';
                $output .= '<td>
                                <a style="display:none;" data-ng-href="' . asset('storage/' . $row->t_directory_file) . '" title="' . $row->t_nama_file . '" download="' . $row->t_nama_file . '" data-gallery="" href="' . asset('storage/' . $row->t_directory_file) . '"><img data-ng-src="' . asset('storage/' . $row->t_directory_file) . '" alt="" src="' . asset('storage/' . $row->t_directory_file) . '"></a>
                                <a data-ng-switch-when="true" data-ng-href="' . asset('storage/' . $row->t_directory_file) . '" title="' . $row->t_nama_file . '" download="' . $row->t_nama_file . '" data-gallery="" class="ng-binding ng-scope" href="' . asset($row->t_directory_file) . '">' . $row->t_nama_file . ' </a>
                            </td>';
                $output .= '<td>' . $row->t_keterangan_file . '</td>';
                $hapus = '<button type="button" class="btn btn-danger btn-xs delete' . $row->t_idpersyaratan . '" id="' . $row->id . '" data-image_name="' . $row->t_directory_file . '"><i class="fa fa-trash"></i> Hapus</button>';
                $output .= '<td style="text-align:center">' . $hapus . '</td>';
                $output .= '</tr>';
            }
        } else {
            $output .= '<tr><td colspan="6" align="center">Tidak ada data</td></tr>';
        }
        $output .= '</table>';

        return response()->json([
            'tampildata' => $output
        ]);
    }

    public function uploadSttsRetribusi(Request $request)
    {
        $this->validate($request, ['t_stts_retribusi' => 'mimes:jpeg,jpg,png,pdf']);
        $permohonan = Permohonan::where('id', $request->permohonanId)->first();
        $file = $request->file('t_stts_retribusi');
        // dd($file);
        $destinationPath = 'upload/stts/' . $permohonan->id . Carbon::parse($permohonan->t_tglpermohonan)->format('dY');
        $file = Storage::putFile($destinationPath, $file);

        $data = [
            't_stts_retribusi' => $file,
            't_tglupload_stts' => Carbon::now()
        ];

        try {
            $permohonan->update($data);
        } catch (\Throwable $th) {
            Log::error('Error : ' . $th);
        }

        return response()->json(['success' => true, 'message' => 'File berjasil disimpan'], 200);
    }

    public function uploadpersyaratan(Request $Request)
    {

        $session = Auth::user();
        $validator = Validator::make($Request->file(), [
            // 'file' => 'mimetypes:image/jpeg,image/png,application/pdf'
            'file.*' => 'mimes:jpg,png,pdf'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'data' => $validator->errors(),
                'success' => false,
                'message' => 'File gagal diupload pastika tipe Filenya JPG,JPEG,PNG atau PDF'
            ]);
        }

        $attr = $Request->all();
        $idpermohonan = $Request->query('t_idpermohonan');

        $ar_datapermohonan = Permohonan::where('id', $idpermohonan)->first();

        try {
            if (count($attr["file"]) > 0) {
                sleep(3);
                for ($count = 0; $count < count($attr["file"]); $count++) {

                    if ($Request->hasFile('file')) {
                        $files = $Request->file('file')[$count];
                        $destinationPath = 'upload/filepersyaratan/' . $ar_datapermohonan->id . Carbon::parse($ar_datapermohonan->t_tglpermohonan)->format('dY');
                        $file = Storage::putFile($destinationPath, $files);

                        $data_create = array(
                            'uuid' => Uuid::uuid4()->getHex(),
                            't_idpermohonan' => $ar_datapermohonan->id,
                            't_idpersyaratan' => $Request->query('t_idpersyaratan'),
                            't_idperizinan' => $Request->query('t_idperizinan'),
                            't_iduser_upload' => $session->id,
                            't_directory_file' => $file,
                            't_nama_file' => $attr["file"][$count]->getClientOriginalName(),
                            't_tglupload' => Carbon::now()
                        );
                        FilePersyaratanPermohonan::create($data_create);
                    }
                }
            }

            return response()->json([
                'success' => true
            ]);
        } catch (\Throwable $th) {
            report($th);

            return response()->json([
                'success' => false
            ]);
        }
    }

    public function upoadImagePermohonan(Request $request, Permohonan $permohonan)
    {
        $user = auth()->user();
        $attr = $request->all();
        $validator = Validator::make($request->file(), [
            'image' => 'mimes:jpg,png,jpeg',
            'image' => 'max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'data' => $validator->errors(),
                'success' => false,
                'message' => 'File gagal diupload pastika tipe Filenya JPG,JPEG, dan PNG dan tidak lebih dari 2 MB per image'
            ]);
        }

        try {
            //code...
            dd($attr, $permohonan);
        } catch (\Throwable $th) {
            report($th);

            return response()->json([
                'success' => false
            ]);
        }
    }

    function fileAlreadyUploadedPersyaratan($file_name)
    {
        $number_of_rows = (new Permohonan())->getImageuploadPersyaratan($file_name);
        if ($number_of_rows > 0) {
            return true;
        } else {
            return false;
        }
    }

    public function deleteuploadpersyaratan(Request $Request)
    {
        $data_get = $Request->all();
        //var_dump($data_get); exit();
        if (isset($data_get["image_id"])) {

            $destinationPath = 'storage/' . $data_get["image_name"];
            if (unlink($destinationPath)) {
                $result = FilePersyaratanPermohonan::where('id', $data_get["image_id"])->delete();
            }
        }

        return response()->json([$result]);
    }

    public function getTarifKonstruksiImb(Request $request)
    {
        $tarifBangunan = TarifBangunan::where('jenispembangunanid', $request->pembangunan_id)->get();

        return response()->json($tarifBangunan);
    }

    public function deletePermohonan(Permohonan $permohonan)
    {
        DB::beginTransaction();
        try {
            PersetujuanBupati::where('t_idpermohonan', $permohonan->id)->delete();
            RekomendasiDesa::where('t_idpermohonan', $permohonan->id)->delete();
            ValidasiBerkas::where('t_idpermohonan', $permohonan->id)->delete();
            ValidasiPejabat::where('t_idpermohonan', $permohonan->id)->delete();
            ValidasiTeknis::where('t_idpermohonan', $permohonan->id)->delete();
            DetailPermohonan::where('t_idpermohonan', $permohonan->id)->delete();
            FilePersyaratanPermohonan::where('t_idpermohonan', $permohonan->id)->delete();
            $permohonan->delete();

            DB::commit();
            return response()->json(
                [
                    'success' => true,
                    'message' => 'Data berhasil dihapus'
                ],
                200
            );
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahaan di server'
            ], 500);
        }
    }

    public function lihatDetail(Permohonan $permohonan)
    {
        $jenis_objek = DetailPermohonan::with(['objek' => function ($query) {
            $query->select('id', 's_field_name', 's_label', 's_input_type', 's_data_input_type', 's_list_data', 's_is_active', 's_required');
        }])->where('t_idpermohonan', $permohonan->id)->orderBy('id')->get();

        $jenis_objek = JenisPerizinan::find($permohonan->jenisperizinan->id)->objekPerizinan()->where('s_is_active', true)->get();

        $persyaratan = SettingPersyaratan::where([
            's_idperizinan' => $permohonan->t_idperizinan,
            's_idjenispermohonan' => $permohonan->t_jenispermohonan
        ])->get();

        return view('pendaftaran.detail-permohonan', compact('permohonan', 'jenis_objek', 'persyaratan'));
    }

    public function cekDataCapil(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "nikPemohon" => 'required',
            "namaPemohon" => 'required',
            "jalanPemohon" => 'required',
            "provinsiPemohon" => 'required',
            "kabkotaPemohon" => 'required',
            "kecamatanPemohon" => 'required',
        ]);

        $cekDataCapil = $this->cekData($request->all());

        return response()->json($cekDataCapil);
    }
}
