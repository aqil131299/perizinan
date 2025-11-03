<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\Setting\PersyaratanRequest;
use App\Models\Dropdown\JenisPermohonan;
use App\Models\Setting\{
    JenisPerizinan,
    SettingPersyaratan
};
use Ramsey\Uuid\Uuid;
use Throwable;

class SettingPersyaratanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('setting-persyaratan.index', [
            'persyaratan' => new SettingPersyaratan(),
            'jenispermohonan' => JenisPermohonan::orderBy('id', 'asc')->get(),
            'jenis' => JenisPerizinan::orderBy('id', 'asc')->get()
        ]);
    }

    public function edit(SettingPersyaratan $settingPersyaratan, string $uuid)
    {
        return view('setting-persyaratan.edit', [
            'persyaratan' => $settingPersyaratan::where('uuid', $uuid)->first(),
            'jenispermohonan' => JenisPermohonan::orderBy('id', 'asc')->get(),
            'jenis' => JenisPerizinan::orderBy('id', 'asc')->get(),
            'submit' => 'Update'
        ]);
    }

    public function store(PersyaratanRequest $persyaratanRequest)
    {

        $attr = $persyaratanRequest->validated();

        try {
            $attr['uuid'] = Uuid::uuid4()->getHex();
            SettingPersyaratan::create($attr);

            session()->flash('success', 'Data Berhasil ditambahkan.');
        } catch (Throwable $e) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-persyaratan');
    }

    public function update(PersyaratanRequest $persyaratanRequest, string $uuid)
    {
        $attr = $persyaratanRequest->validated();

        try {
            SettingPersyaratan::where('uuid', $uuid)->update($attr);

            session()->flash('success', 'Data Berhasil diupdate.');
        } catch (\Exception $ex) {
            report($ex);
            session()->flash('error', 'Data gagal diupdate.');
        }
        return redirect('setting-persyaratan');
    }

    public function datagrid(Request $request)
    {
        $response = SettingPersyaratan::select('s_persyaratan.id', 's_persyaratan.uuid', 's_idjenispermohonan', 's_persyaratan.s_order', 's_persyaratan.s_namapersyaratan', 's_jenisperizinan.s_namaperizinan')
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id', '=', 's_persyaratan.s_idperizinan');
        if (!empty($request['sorting'])) {
            $response = $response->orderBy($request['sorting']['key'], $request['sorting']['order']);
        } else {
            $response = $response->orderBy('s_idperizinan', 'asc')->orderBy('s_order', 'desc');
        }
        if ($request['filter']['jenispermohonan'] != null) {
            $response = $response->where('s_idjenispermohonan', '=', $request['filter']['jenispermohonan']);
        }
        if ($request['filter']['jenisperizinan'] != null) {
            $response = $response->where('s_namaperizinan', 'ilike', "%" . $request['filter']['jenisperizinan'] . "%");
        }
        if ($request['filter']['namasyarat'] != null) {
            $response = $response->where('s_namapersyaratan', 'ilike', "%" . $request['filter']['namasyarat'] . "%");
        }
        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {
            $dataArr[] = [
                'jenispermohonan' => $v->jenispermohonan['name'],
                'namaperizinan' => $v['s_namaperizinan'],
                'namapersyaratan' => $v['s_namapersyaratan'],
                'actionList' => [
                    [
                        'actionName' => 'edit',
                        'actionUrl' => 'setting-persyaratan/edit/' . $v['uuid'] . '',
                        'actionActive' => true
                    ],
                    [
                        'actionName' => 'delete',
                        'actionUrl' => 'javascript:showDeleteDialog(' . $v['id'] . ')',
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

    public function detail(Request $request)
    {
        $res = SettingPersyaratan::select('s_persyaratan.id', 's_persyaratan.s_namapersyaratan', 's_jenisperizinan.s_namaperizinan')
            ->leftJoin('s_jenisperizinan', 's_jenisperizinan.id', '=', 's_persyaratan.s_idperizinan')
            ->where('s_persyaratan.id', '=', $request->query('id'))->get();
        return response()->json(
            $res,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function delete(Request $request)
    {
        SettingPersyaratan::where('id', '=', $request->query('id'))->delete();
    }
}
