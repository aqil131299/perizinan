<?php

namespace App\Http\Controllers\Setting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setting\PejabatRequest;
use App\Models\Setting\Pejabat;
use Illuminate\Http\Request;
use Ramsey\Uuid\Uuid;
use Throwable;

class SettingPejabatController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('setting-pejabat.index');
    }

    public function create()
    {
        return view('setting-pejabat.create', [
            'pejabat' => new Pejabat()
        ]);
    }

    public function edit(Pejabat $pejabat, string $uuid)
    {
        return view('setting-pejabat.edit', [
            'pejabat' => $pejabat::where('uuid', $uuid)->first()
        ]);
    }

    public function store(PejabatRequest $pejabatRequest)
    {
        $attr = $pejabatRequest->validated();
        try {
            $attr['uuid'] = Uuid::uuid4()->getHex();
            Pejabat::create($attr);

            session()->flash('success', 'Data Berhasil ditambahkan.');
        } catch (Throwable $th) {
            session()->flash('error', 'Mohon cek kembali data yang anda masukkan.');
        }

        return redirect('setting-pejabat');
    }

    public function update(PejabatRequest $pejabatRequest, string $uuid)
    {
        $attr = $pejabatRequest->validated();
        // dd($attr);
        try {
            Pejabat::where('uuid', $uuid)->update($attr);

            session()->flash('success', 'Data Berhasil diupdate.');
        } catch (Throwable $th) {
            session()->flash('error', 'Data gagal diupdate.');
        }

        return redirect('setting-pejabat');
    }

    public function datagrid(Request $request)
    {
        $response = new Pejabat();
        if (!empty($request['sorting'])) {
            $response = $response->orderBy($request['sorting']['key'], $request['sorting']['order']);
        } else {
            $response = $response->orderBy('id', 'desc');
        }
        if ($request['filter']['nama'] != null) {
            $response = $response->where('s_namapejabat', 'ilike', "%" . $request['filter']['nama'] . "%");
        }
        $response = $response->paginate($request['pagination']['pageSize'], ['*'], 'page', $request['pagination']['pageNumber'] + 1);
        $dataArr = [];
        foreach ($response as $v) {
            $dataArr[] = [
                'nip' => $v['s_nippejabat'],
                'nama' => $v['s_namapejabat'],
                'jabatan' => $v['s_jabatanpejabat'],
                'pangkat' => $v['s_pangkatpejabat'],
                'ttd' => $v['s_ttd'] ? 'Iya' : 'Tidak',
                'status' => ($v['s_active']) ? 'Aktif' : 'Tidak Aktif',
                'actionList' => [
                    [
                        'actionName' => 'edit',
                        'actionUrl' => 'setting-pejabat/edit/' . $v['uuid'] . '',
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
        $res = Pejabat::where('id', '=', $request->query('id'))->get();
        return response()->json(
            $res,
            200,
            ['Content-Type' => 'application/json;charset=UTF-8', 'Charset' => 'utf-8'],
            JSON_UNESCAPED_UNICODE
        );
    }

    public function delete(Request $request)
    {
        Pejabat::where('id', '=', $request->query('id'))->delete();
    }
}
