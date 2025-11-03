<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\OpdRequest;
use App\Models\Setting\Opd;
use Illuminate\Http\Request;
use Ramsey\Uuid\Uuid;
use Throwable;

class SettingOpdController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('setting-opd.index', [
            'opd' => new Opd()
        ]);
    }

    public function edit(Opd $opd, string $uuid)
    {
        return view('setting-opd.edit', [
            'opd' => $opd::where('uuid', $uuid)->first(),
        ]);
    }

    public function store(OpdRequest $opdRequest)
    {
        $attr = $opdRequest->validated();
        try {
            $attr['uuid'] = Uuid::uuid4()->getHex();
            Opd::create($attr);

            session()->flash('success', 'Data Berhasil ditambahkan.');
        } catch (Throwable $th) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-opd');
    }

    public function update(OpdRequest $opdRequest, string $uuid)
    {
        $attr = $opdRequest->validated();
        try {
            Opd::where('uuid', $uuid)->update($attr);

            session()->flash('success', 'Data Berhasil diupdate.');
        } catch (Throwable $th) {
            session()->flash('error', 'Data gagal diupdate.');
        }

        return redirect('setting-opd');
    }

    public function datagrid(Request $request)
    {
        $response = new Opd();
        if (!empty($request['sorting'])) {
            $response = $response->orderBy($request['sorting']['key'], $request['sorting']['order']);
        } else {
            $response = $response->orderBy('id', 'desc');
        }
        if ($request['filter']['singkat'] != null) {
            $response = $response->where('s_singkatanopd', 'ilike', "%" . $request['filter']['singkat'] . "%");
        }
        if ($request['filter']['nama'] != null) {
            $response = $response->where('s_namaopd', 'ilike', "%" . $request['filter']['nama'] . "%");
        }
        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {
            $dataArr[] = [
                'kode' => $v['s_kodeopd'],
                'singkat' => $v['s_singkatanopd'],
                'nama' => $v['s_namaopd'],
                'actionList' => [
                    [
                        'actionName' => 'edit',
                        'actionUrl' => 'setting-opd/edit/' . $v['uuid'] . '',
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
        $res = Opd::where('id', '=', $request->query('id'))->get();
        return response()->json(
            $res,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function delete(Request $request)
    {
        Opd::where('id', '=', $request->query('id'))->delete();
    }
}
