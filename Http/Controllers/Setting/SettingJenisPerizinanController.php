<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\Setting\JenisPerizinanRequest;
use App\Models\Dropdown\{Status, Rekomendasi, BiayaRetribusi, JenisIzin};
use App\Models\Setting\JenisPerizinan;
use App\Models\Setting\Opd;
use App\Models\Setting\PosisiEsign;
use Ramsey\Uuid\Uuid;
use Throwable;

class SettingJenisPerizinanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('setting-jenis-perizinan.index', [
            'jenisPerizinan' => new JenisPerizinan(),
            'jenis' => JenisIzin::orderBy('id', 'asc')->get(),
            'biaya' => BiayaRetribusi::orderBy('id', 'asc')->get(),
            'rekomendasi' => Rekomendasi::orderBy('id', 'asc')->get(),
            'opd' => Opd::orderBy('id')->get(),
            'status' => Status::orderBy('s_id_status', 'asc')->get()
        ]);
    }

    public function edit(JenisPerizinan $jenisPerizinan, string $uuid)
    {
        return view('setting-jenis-perizinan.edit', [
            'jenisPerizinan' => $jenisPerizinan::with('posisiEsign')->where('uuid', $uuid)->first(),
            'jenis' => JenisIzin::orderBy('id', 'asc')->get(),
            'biaya' => BiayaRetribusi::orderBy('id', 'asc')->get(),
            'rekomendasi' => Rekomendasi::orderBy('id', 'asc')->get(),
            'opd' => Opd::orderBy('id')->get(),
            'status' => Status::orderBy('s_id_status', 'asc')->get(),
            'submit' => 'Update'
        ]);
    }

    public function store(JenisPerizinanRequest $jenisPerizinanRequest)
    {
        $attr = $jenisPerizinanRequest->validated();
        $attr['format_noizin_baru'] = $jenisPerizinanRequest['format_noizin_baru'];
        $attr['format_noizin_perpanjang'] = $jenisPerizinanRequest['format_noizin_perpanjang'];
        $attr['page_esign'] = $jenisPerizinanRequest['page_esign'];
        $attr['llx_esign'] = $jenisPerizinanRequest['llx_esign'];
        $attr['lly_esign'] = $jenisPerizinanRequest['lly_esign'];
        $attr['urx_esign'] = $jenisPerizinanRequest['urx_esign'];
        $attr['ury_esign'] = $jenisPerizinanRequest['ury_esign'];

        try {
            if ($jenisPerizinanRequest->hasFile('s_file_template')) {
                $files = $jenisPerizinanRequest->file('s_file_template');
                // $destinationPath = 'upload';
                $files->storeAs('', $files->getClientOriginalName(), ['disk' => 'izin_terbit']);

                $attr['s_file_template'] = $files->getClientOriginalName();
            }

            $attr['uuid'] = Uuid::uuid4()->getHex();
            JenisPerizinan::create($attr);

            session()->flash('success', 'Data Berhasil ditambahkan.');
        } catch (Throwable $e) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-jenis-perizinan');
    }

    public function update(JenisPerizinanRequest $jenisPerizinanRequest, string $uuid)
    {
        $attr = $jenisPerizinanRequest->validated();

        $attr['format_noizin_baru'] = $jenisPerizinanRequest['format_noizin_baru'];
        $attr['format_noizin_perpanjang'] = $jenisPerizinanRequest['format_noizin_perpanjang'];
        // $attr['page_esign'] = $jenisPerizinanRequest['page_esign'];
        // $attr['llx_esign'] = $jenisPerizinanRequest['llx_esign'];
        // $attr['lly_esign'] = $jenisPerizinanRequest['lly_esign'];
        // $attr['urx_esign'] = $jenisPerizinanRequest['urx_esign'];
        // $attr['ury_esign'] = $jenisPerizinanRequest['ury_esign'];

        try {

            if ($jenisPerizinanRequest->hasFile('s_file_template')) {
                $files = $jenisPerizinanRequest->file('s_file_template');
                $files->storeAs('', $files->getClientOriginalName(), ['disk' => 'template']);

                $attr['s_file_template'] = $files->getClientOriginalName();
            }

            $jenisPerizinan = JenisPerizinan::where('uuid', $uuid)->first();
            $jenisPerizinan->update($attr);

            foreach ($jenisPerizinanRequest->page_esign as $key => $v) {
                if (
                    $jenisPerizinanRequest->page_esign[$key] == null ||
                    $jenisPerizinanRequest->llx_esign[$key] == null ||
                    $jenisPerizinanRequest->lly_esign[$key] == null ||
                    $jenisPerizinanRequest->urx_esign[$key] == null ||
                    $jenisPerizinanRequest->ury_esign[$key] == null
                ) {
                    continue;
                }

                $sign_data = [
                    'page_esign' => $v,
                    'llx_esign' => $jenisPerizinanRequest->llx_esign[$key],
                    'lly_esign' => $jenisPerizinanRequest->lly_esign[$key],
                    'urx_esign' => $jenisPerizinanRequest->urx_esign[$key],
                    'ury_esign' => $jenisPerizinanRequest->ury_esign[$key],
                ];

                if (! is_null($jenisPerizinanRequest->sign_id[$key])) {
                    PosisiEsign::where('id', $jenisPerizinanRequest->sign_id[$key])->update($sign_data);
                } else {
                    $sign_data['s_jenisperizinan_id'] = $jenisPerizinan->id;

                    PosisiEsign::create($sign_data);
                }
            }

            session()->flash('success', 'Data Berhasil diupdate.');
        } catch (\Exception $ex) {
            report($ex);
            session()->flash('error', 'Data gagal diupdate.');
        }
        return redirect('setting-jenis-perizinan');
    }

    public function datagrid(Request $request)
    {
        $response = new JenisPerizinan();
        if (!empty($request['sorting'])) {
            $response = $response->orderBy($request['sorting']['key'], $request['sorting']['order']);
        } else {
            $response = $response->orderBy('s_nourut', 'desc');
        }
        if ($request['filter']['nama'] != null) {
            $response = $response->where('s_namaperizinan', 'ilike', "%" . $request['filter']['nama'] . "%");
        }
        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {
            $downloadActionStatus = is_null($v['s_file_template']) ? false : true;

            $dataArr[] = [
                'jenisizin' => ($v['s_jenisizin'] == 1) ? 'Perizinan' : 'Non Perizinan',
                'namaperizinan' => $v['s_namaperizinan'],
                'namasingkat' => $v['s_namasingkatperizinan'],
                'masaberlaku' => $v['s_masaberlaku'] . ' Tahun',
                'waktupelayanan' => $v['s_waktupengerjaan'] . ' Hari',
                'biayaretribusi' => $v->biayaRetribusi['s_keterangan'],
                'rekomendasi' => $v->rekomendasi['s_keterangan'],
                'status' => ($v['s_status'] == 1) ? '<strong class="text-green">Aktif</strong>' : '<strong class="text-red">Tidak Aktif</strong>',
                'actionList' => [
                    [
                        'actionName' => 'edit',
                        'actionUrl' => 'setting-jenis-perizinan/edit/' . $v['uuid'] . '',
                        'actionActive' => true
                    ],
                    [
                        'actionName' => 'delete',
                        'actionUrl' => 'javascript:showDeleteDialog(' . $v['id'] . ')',
                        'actionActive' => true
                    ],
                    [
                        'actionName' => 'download-tempalte',
                        'actionUrl' => url('template/' . $v['s_file_template']),
                        'actionActive' => $downloadActionStatus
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

    public function detail(Request $request)
    {
        $res = JenisPerizinan::where('id', '=', $request->query('id'))->get();
        return response()->json(
            $res,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function delete(Request $request)
    {
        JenisPerizinan::where('id', '=', $request->query('id'))->delete();
    }

    public function getJenisIzin(Request $request)
    {
        $response = JenisPerizinan::firstWhere('uuid', $request->uuid);

        return response()->json(
            $response,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }
}
